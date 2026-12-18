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

// Share the unrounded material costs between production and the margin report.
function productionCostsSql(bool $byDay): string
{
    $scope = $byDay ? 'AND COALESCE(a.production_date,DATE(a.created_at))=CAST(? AS DATE)'
                    : 'ORDER BY a.id DESC LIMIT 26 OFFSET ?';
    return "WITH costs AS (
        SELECT a.id, m.name AS mixture_name, a.mix_count, COALESCE(a.production_date, DATE(a.created_at)) AS produced_on,
               a.product, a.note, a.units, a.cement_bags, a.bag_price, a.rate_id,
               a.crusher_tonnes, a.sand_volume, r.sieve_loss,
               a.cement_bags * a.bag_price AS cement,
               a.crusher_tonnes * r.crusher_price AS crusher,
               a.crusher_tonnes * r.transport_price / r.load_tonnes AS transport,
               a.sand_volume * r.sand_price / (10 - r.sieve_loss / 10) AS sand
        FROM activity a LEFT JOIN mixtures m ON m.id=a.mixture_id
        LEFT JOIN purchase_rates r ON r.id = a.rate_id
        WHERE a.action='produce' $scope
    ), totals AS (
        SELECT *, cement + COALESCE(crusher + transport + sand, 0) AS total FROM costs
    )";
}

function batchCosts(PDO $db, int $offset): array
{
    return query($db, productionCostsSql(false) . "
    SELECT *, produced_on + INTERVAL ".CURING_DAYS." DAY AS ready_on,
           produced_on + INTERVAL ".CURING_DAYS." DAY > CURRENT_DATE AS curing, ROUND(cement,2) AS cement_total, ROUND(crusher,2) AS crusher_total,
           ROUND(transport,2) AS transport_total, ROUND(sand,2) AS sand_total,
           ROUND(total,2) AS material_total, ROUND(total / NULLIF(units,0),4) AS cost_per_unit
    FROM totals ORDER BY id DESC", [$offset])->fetchAll();
}

// A missing price or incomplete material costs must not silently inflate the day's margin.
function dailyMargins(PDO $db, string $day): array
{
    return query($db, productionCostsSql(true) . ",
    priced AS (
        SELECT t.product,t.units,
            (SELECT p.price FROM selling_prices p WHERE p.product=t.product AND p.effective_on<=t.produced_on
             ORDER BY p.effective_on DESC,p.id DESC LIMIT 1) AS price,
            CASE WHEN t.rate_id IS NOT NULL AND t.crusher IS NOT NULL AND t.sand IS NOT NULL
                THEN t.total END AS cost
        FROM totals t
    ), grouped AS (
        SELECT CASE WHEN levels.is_total=0 THEN product END AS item, levels.is_total, SUM(units) AS units,
            CASE WHEN levels.is_total=0 THEN MAX(price) END AS price,
            CASE WHEN COUNT(cost)=COUNT(*) THEN SUM(cost) END AS expense,
            CASE WHEN COUNT(price)=COUNT(*) THEN SUM(price*units) END AS revenue
        FROM priced CROSS JOIN (SELECT 0 AS is_total UNION ALL SELECT 1) levels
        GROUP BY levels.is_total,item
        HAVING COUNT(*)>0
    )
    SELECT item AS product,is_total,units,price,ROUND(expense/units,4) AS unit_cost,
        ROUND((revenue-expense)/units,4) AS unit_profit,
        ROUND(expense,2) AS expense,ROUND(revenue,2) AS revenue,
        ROUND(revenue-expense,2) AS profit,
        ROUND(100*(revenue-expense)/NULLIF(revenue,0),2) AS margin
    FROM grouped ORDER BY is_total,product", [$day])->fetchAll();
}
