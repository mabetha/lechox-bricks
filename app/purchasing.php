<?php
declare(strict_types=1);

function currentRates(PDO $db): ?array
{
    return $db->query('SELECT * FROM purchase_rates ORDER BY id DESC LIMIT 1')->fetch() ?: null;
}

function saveRates(PDO $db, int $actor, array $data): int
{
    $loss = decimalInput($data, 'sieve_loss', true);
    if ((float)$loss >= 100) {
        throw new DomainException('Sieving loss must be below 100%.');
    }
    return insertId($db, 'INSERT INTO purchase_rates
        (actor, bag_price, crusher_price, transport_price, load_tonnes, sand_price, sieve_loss)
        VALUES (?,?,?,?,?,?,?)', [
            $actor,
            decimalInput($data, 'bag_price'),
            decimalInput($data, 'crusher_price'),
            decimalInput($data, 'transport_price', true),
            decimalInput($data, 'load_tonnes'),
            decimalInput($data, 'sand_price'),
            $loss,
        ]);
}

function recalculateMaterials(PDO $db, array $data): array
{
    $id = filter_var($data['batch_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) throw new DomainException('Select a production batch.');
    $rates = currentRates($db);
    if (!$rates || (string)$rates['id'] !== (string)($data['rate_id'] ?? '')) {
        throw new DomainException('Purchasing prices changed. Review the new preview before saving.');
    }
    // A conditional update prevents concurrent confirmations from repricing a batch.
    $changed = query($db, "UPDATE activity SET rate_id=? WHERE id=? AND action='produce'
        AND rate_id IS NULL AND cement_bags IS NOT NULL AND bag_price IS NOT NULL
        AND crusher_tonnes IS NOT NULL AND sand_volume IS NOT NULL AND units>0", [$rates['id'],$id]);
    if (!$changed->rowCount()) {
        throw new DomainException('This batch is already priced or lacks recorded material quantities.');
    }
    return [$rates['id'], "Applied price list #{$rates['id']} to production #$id. Original cement price retained."];
}

// Share the unrounded material costs between production and the margin report.
function productionCostsSql(bool $byDay, bool $preview = false): string
{
    $rate = $preview ? 'COALESCE(a.rate_id, ?)' : 'a.rate_id';
    $scope = $byDay ? 'AND COALESCE(a.production_date,DATE(a.created_at))=CAST(? AS DATE)'
                    : 'ORDER BY a.id DESC LIMIT 26 OFFSET ?';
    return "WITH costs AS (
        SELECT a.id, a.production_hour, m.name AS mixture_name, a.mix_count, COALESCE(a.production_date, DATE(a.created_at)) AS produced_on,
               a.product, a.note, a.units, a.cement_bags, a.bag_price, a.rate_id,
               a.crusher_tonnes, a.sand_volume, r.sieve_loss,
               a.cement_bags * a.bag_price AS cement,
               a.crusher_tonnes * r.crusher_price AS crusher,
               a.crusher_tonnes * r.transport_price / r.load_tonnes AS transport,
               a.sand_volume * r.sand_price / (10 - r.sieve_loss / 10) AS sand
        FROM activity a LEFT JOIN mixtures m ON m.id=a.mixture_id
        LEFT JOIN purchase_rates r ON r.id = $rate
        WHERE a.action='produce' $scope
    ), totals AS (
        SELECT *, cement + COALESCE(crusher + transport + sand, 0) AS total FROM costs
    )";
}

function batchCosts(PDO $db, int $offset, ?int $previewRate = null): array
{
    $params = $previewRate === null ? [$offset] : [$previewRate, $offset];
    return query($db, productionCostsSql(false, $previewRate !== null) . "
    SELECT *, produced_on + INTERVAL ".CURING_DAYS." DAY AS ready_on,
           produced_on + INTERVAL ".CURING_DAYS." DAY > CURRENT_DATE AS curing, ROUND(cement,2) AS cement_total, ROUND(crusher,2) AS crusher_total,
           ROUND(transport,2) AS transport_total, ROUND(sand,2) AS sand_total,
           ROUND(total,2) AS material_total, ROUND(total / NULLIF(units,0),4) AS cost_per_unit
    FROM totals ORDER BY id DESC", $params)->fetchAll();
}

// Round cumulative shares so the last batch absorbs any fractional cent.
// Allocate across the entire production day, independently of the batch log page.
function allocatedProductionSql(): string
{
    return productionCostsSql(true) . ",
    running AS (
        SELECT t.*, SUM(units) OVER (ORDER BY product,id ROWS UNBOUNDED PRECEDING) AS through_units,
            SUM(units) OVER () AS day_units, CAST(? AS DECIMAL(24,0)) AS day_cents
        FROM totals t
    ), allocated AS (
        SELECT r.*, (ROUND(day_cents*through_units/NULLIF(day_units,0)) -
            ROUND(day_cents*(through_units-units)/NULLIF(day_units,0))) / 100 AS labour
        FROM running r
    )";
}

function completedLabour(array $attendance): ?int
{
    return $attendance['unmarked'] ? null : $attendance['production_labour'];
}

// Keep materials separate. Incomplete attendance yields a labelled materials-only estimate.
function dailyMargins(PDO $db, string $day, ?array $attendance = null): array
{
    $cents = completedLabour($attendance ?? attendanceRegister($db,$day));
    return query($db, allocatedProductionSql() . ",
    priced AS (
        SELECT t.product,t.units,t.labour,
            (SELECT p.price+p.transport_cost FROM selling_prices p WHERE p.product=t.product AND p.effective_on<=t.produced_on
             ORDER BY p.effective_on DESC,p.id DESC LIMIT 1) AS price,
            CASE WHEN t.rate_id IS NOT NULL AND t.crusher IS NOT NULL AND t.sand IS NOT NULL
                THEN t.total END AS cost
        FROM allocated t
    ), grouped AS (
        SELECT CASE WHEN levels.is_total=0 THEN product END AS item, levels.is_total, SUM(units) AS units,
            CASE WHEN levels.is_total=0 THEN MAX(price) END AS price,
            CASE WHEN COUNT(cost)=COUNT(*) THEN SUM(cost) END AS expense,
            SUM(labour) AS labour,
            CASE WHEN COUNT(price)=COUNT(*) THEN SUM(price*units) END AS revenue
        FROM priced CROSS JOIN (SELECT 0 AS is_total UNION ALL SELECT 1) levels
        GROUP BY levels.is_total,item
        HAVING COUNT(*)>0
    ), combined AS (
        SELECT *, expense + COALESCE(labour,0) AS production_cost FROM grouped
    )
    SELECT item AS product,is_total,units,price,ROUND(production_cost/units,4) AS unit_cost,
        ROUND((revenue-production_cost)/units,4) AS unit_profit,
        ROUND(expense,2) AS expense,ROUND(labour,2) AS labour,ROUND(production_cost,2) AS production_cost,
        ROUND(revenue,2) AS revenue, ROUND(revenue-production_cost,2) AS profit,
        ROUND(100*(revenue-production_cost)/NULLIF(revenue,0),2) AS margin
    FROM combined ORDER BY is_total,product", [$day,$cents])->fetchAll();
}

// Compare today's prices with the most recent production costs as of the report date.
function priceCardCosts(PDO $db, string $day, array $daily): array
{
    $days = query($db,"SELECT product, MAX(COALESCE(production_date,DATE(created_at)))
        FROM activity WHERE action='produce' AND COALESCE(production_date,DATE(created_at))<=?
        GROUP BY product",[$day])->fetchAll(PDO::FETCH_KEY_PAIR);
    $reports = [$day=>array_column($daily,null,'product')];
    $costs = [];
    foreach ($days as $product=>$date) {
        $reports[$date] ??= array_column(dailyMargins($db,$date),null,'product');
        $line = $reports[$date][$product] ?? null;
        if ($line) $costs[$product] = ['date'=>$date,'unit_cost'=>$line['unit_cost'],'materials_only'=>$line['labour']===null];
    }
    return $costs;
}

function batchLabour(PDO $db, array $batches, array $attendance): array
{
    $days = array_unique(array_column($batches, 'produced_on'));
    if (!$days) return [];
    $marks = implode(',',array_fill(0,count($days),'?'));
    $recorded = query($db,"SELECT DISTINCT work_day FROM attendance WHERE work_day IN ($marks)",array_values($days));
    $shares = [];
    foreach ($recorded->fetchAll(PDO::FETCH_COLUMN) as $day) {
        $cents = completedLabour($day === $attendance['day'] ? $attendance : attendanceRegister($db,$day));
        if ($cents === null) continue;
        $shares += query($db, allocatedProductionSql().' SELECT id,ROUND(labour,2) FROM allocated',
            [$day,$cents])->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $shares;
}
