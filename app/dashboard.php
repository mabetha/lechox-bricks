<?php
declare(strict_types=1);

require_once __DIR__.'/period-report.php';

// Use the selling price effective on each production day, including backdated batches.
function outputValue(PDO $db, string $first, string $last): ?string
{
    $result = query($db, "WITH output_by_day AS (
        SELECT COALESCE(production_date,DATE(created_at)) AS produced_on,product,SUM(units) AS units
        FROM activity WHERE action='produce' AND COALESCE(production_date,DATE(created_at)) BETWEEN ? AND ?
        GROUP BY COALESCE(production_date,DATE(created_at)),product
    ), priced AS (
        SELECT d.units,(SELECT p.price+p.transport_cost FROM selling_prices p WHERE p.product=d.product
            AND p.effective_on<=d.produced_on ORDER BY p.effective_on DESC,p.id DESC LIMIT 1) AS price
        FROM output_by_day d
    )
    SELECT CASE WHEN COUNT(*)=COUNT(price) THEN COALESCE(SUM(units*price),0) END FROM priced",
        [$first,$last])->fetchColumn();
    return $result === null ? null : (string)$result;
}

// Value usable balances at replacement cost, using the same units as production.
function materialStockValues(PDO $db): array
{
    return $db->query("WITH valued AS (
        SELECT m.material,m.balance,ROUND(CASE
            WHEN m.balance=0 THEN 0
            WHEN m.material='cement' THEN m.balance*r.bag_price
            WHEN m.material='crusher' THEN m.balance*r.crusher_price + m.balance*r.transport_price/r.load_tonnes
            WHEN m.material='sand' THEN m.balance*r.sand_price/(10-r.sieve_loss/10)
        END,2) AS stock_value
        FROM material_stock m LEFT JOIN (SELECT * FROM purchase_rates ORDER BY id DESC LIMIT 1) r ON TRUE
    )
    SELECT material,balance,stock_value,
        CASE WHEN COUNT(stock_value) OVER ()=COUNT(*) OVER () THEN SUM(stock_value) OVER () END AS total_value
    FROM valued")->fetchAll(PDO::FETCH_UNIQUE);
}

// Finished and curing are mutually exclusive parts of physical stock. Open
// orders stay in stock until dispatch. Keep all values in integer cents.
function productStockValues(array $stock, array $prices): array
{
    $values = ['finished'=>0, 'curing'=>0, 'products'=>[]];
    foreach ($stock as $row) {
        $product = $row['product'];
        $price = $prices[$product]['delivered_price'] ?? $prices[$product]['price'] ?? null;
        $cents = $price === null ? null : (int)round((float)$price*100);
        $units = $row['finished'] + $row['curing'];
        $values['products'][$product] = $units && $cents === null ? null : $units * ($cents ?? 0);
        foreach (['finished','curing'] as $state) {
            if (!$row[$state] || $values[$state] === null) continue;
            $values[$state] = $cents === null ? null : $values[$state] + $row[$state]*$cents;
        }
    }
    $values['total'] = isset($values['finished'],$values['curing']) ? $values['finished']+$values['curing'] : null;
    return $values;
}

function dashboard(PDO $db, string $page, int $offset, bool $manager, ?string $day = null, int $days = 7, array $filters = []): array
{
    $data = [];
    if ($page === 'quotations') return $manager ? quotationRegister($db,$offset,$filters) : [];
    if ($page === 'timesheet') {
        $day ??= date('Y-m-d');
        $products = require __DIR__.'/products.php';
        $selected = $filters['product'] ?? null;
        if (!is_string($selected) || !isset($products[$selected])) {
            $selected = query($db, "SELECT product FROM activity WHERE action='hour_count'
                AND production_date=? AND production_hour >= ? AND production_hour < ?
                ORDER BY id DESC LIMIT 1", [$day, SHIFT_START, SHIFT_END])->fetchColumn();
        }
        return ['day'=>$day, 'counts'=>hourlyCounts($db, $day),
            'product'=>isset($products[$selected]) ? $selected : array_key_first($products)];
    }
    if ($page === 'attendance' && $manager) {
        return attendanceRegister($db, $day ?? date('Y-m-d'), includeLateEntries: true)
            + ['maxiUnits'=>maxiOutput($db,$day ?? date('Y-m-d')), 'dutyRoles'=>$db->query('SELECT name FROM job_roles WHERE active=1 ORDER BY name')->fetchAll(PDO::FETCH_COLUMN)];
    }
    if ($page === 'roles' && $manager) return ['roles'=>jobRoles($db)];
    if ($page === 'employees' && $manager) {
        $historyId = filter_var($filters['history'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $historyId ? employeeHistory($db,$historyId,$offset) : employeeDirectory($db);
    }
    if ($page === 'expenses') return $manager ? expenseRegister($db,overviewRange($filters,$days)) : [];
    if ($page === 'profit' && !$manager) return [];
    if ($page === 'overview' || $page === 'profit') {
        $range = overviewRange($filters,$days);
        $data['range'] = $range;
        $first = $range['from'];
        $last = $range['to'];
        if ($page === 'profit') return $data + ['profit'=>periodProfit($db,$first,$last)];
    }
    if ($manager && in_array($page, ['margins','yard'], true)) {
        $data['day'] = $day ?: date('Y-m-d');
        $attendance = attendanceRegister($db, $data['day']);
        unset($attendance['roster']);
        $data['attendance'] = $attendance;
        $data['margins'] = dailyMargins($db, $data['day'], $attendance);
        if ($page === 'margins') $data['cardCosts'] = priceCardCosts($db,$data['day'],$data['margins']);
    }
    if ($manager && in_array($page, ['overview','margins','orders'], true)) {
        $data['selling'] = $db->query('SELECT s.product,s.price,s.transport_cost,s.price+s.transport_cost AS delivered_price,s.effective_on FROM selling_prices s
            WHERE s.id=(SELECT p.id FROM selling_prices p WHERE p.product=s.product
                AND p.effective_on<=CURRENT_DATE ORDER BY p.effective_on DESC,p.id DESC LIMIT 1)')
            ->fetchAll(PDO::FETCH_UNIQUE);
    }
    if (in_array($page, ['overview','yard','orders'], true)) {
        $data['stock'] = $db->query('SELECT s.*, COALESCE(o.pending,0) pending
            FROM ('.stockBalancesSql().') s LEFT JOIN (
                SELECT product, SUM(units-shipped) pending FROM orders WHERE NOT cancelled GROUP BY product
            ) o ON o.product=s.product ORDER BY s.product')->fetchAll();
    }
    if ($page === 'overview' && $manager) {
        $values = materialStockValues($db);
        $data['materials'] = array_map(static fn($row)=>$row['balance'],$values);
        $data['materialValues'] = array_map(static fn($row)=>$row['stock_value'],$values);
        $data['materialValue'] = reset($values)['total_value'] ?? null;
    } elseif (in_array($page, ['yard','materials','overview'], true)) {
        $data['materials'] = materialBalances($db);
    }
    if ($page === 'materials') {
        $data['movements'] = query($db, 'SELECT m.*, a.action, a.note, a.created_at, a.production_date, u.username
            FROM material_movements m JOIN activity a ON a.id=m.activity_id JOIN users u ON u.id=a.actor
            ORDER BY m.id DESC LIMIT 26 OFFSET ?', [$offset])->fetchAll();
    }
    if (in_array($page, ['yard','materials'], true) || ($page === 'purchasing' && $manager)) {
        $data['rates'] = currentRates($db);
    }
    if ($page === 'purchasing' && $manager) {
        $data['prices'] = query($db, 'SELECT r.*, u.username, p.mime_type AS receipt_type
            FROM purchase_rates r JOIN users u ON u.id=r.actor
            LEFT JOIN purchase_receipts p ON p.rate_id=r.id
            ORDER BY r.id DESC LIMIT 26 OFFSET ?', [$offset])->fetchAll();
        $data['materialReceipts'] = [];
        $ids = array_column($data['prices'],'id');
        if ($ids) {
            $marks = implode(',',array_fill(0,count($ids),'?'));
            foreach (query($db,"SELECT rate_id,material,mime_type FROM purchase_material_receipts
                WHERE rate_id IN ($marks)",$ids) as $receipt) {
                $data['materialReceipts'][$receipt['rate_id']][$receipt['material']] = $receipt['mime_type'];
            }
        }
    }
    if (in_array($page, ['mixtures','yard'], true)) {
        $data['mixtures'] = $db->query('SELECT * FROM mixtures ORDER BY id DESC')->fetchAll();
    }
    if ($page === 'yard') {
        $data['day'] = $day ?? date('Y-m-d');
        $data['hourly'] = [];
        $data['untimed'] = 0;
        $rows = query($db, "SELECT production_hour, product, SUM(units) AS units
            FROM activity WHERE action='produce' AND COALESCE(production_date,DATE(created_at))=?
            GROUP BY production_hour,product ORDER BY production_hour,product", [$data['day']]);
        foreach ($rows as $row) {
            if ($row['production_hour'] === null) {
                $data['untimed'] += (int)$row['units'];
            } else {
                $data['hourly'][(int)$row['production_hour']][$row['product']] = (int)$row['units'];
            }
        }
        $data['batches'] = batchCosts($db, $offset);
        if ($manager) $data['batchLabour'] = batchLabour($db,$data['batches'],$data['attendance']);
        if ($manager && $data['rates'] && in_array(null, array_column($data['batches'], 'rate_id'), true)) {
            foreach (batchCosts($db, $offset, (int)$data['rates']['id']) as $preview) {
                if ($preview['rate_id'] === null && $preview['cement_total'] !== null
                    && $preview['crusher_total'] !== null && $preview['sand_total'] !== null && $preview['units'] > 0) {
                    $data['previews'][$preview['id']] = $preview;
                }
            }
        }
    }
    if ($page === 'overview') {
        $data['production'] = productionSeries($db,$range['days'],$last);
        if ($manager) {
            $data['spending'] = query($db,'SELECT category, SUM(amount_cents) AS cents
                FROM yard_expenses WHERE paid_on BETWEEN ? AND ? AND void_reason IS NULL
                GROUP BY category ORDER BY cents DESC, category',[$first,$last])->fetchAll();
            $data['stockValues'] = productStockValues($data['stock'],$data['selling']);
            $data['periodValue'] = outputValue($db,$first,$last);
        }
        $data['totals'] = ['produce'=>array_sum($data['production']), 'dispatch'=>(int)query($db,
            "SELECT COALESCE(SUM(units),0) FROM activity WHERE action='dispatch'
             AND created_at>=? AND created_at<DATE_ADD(?,INTERVAL 1 DAY)",[$first,$last])->fetchColumn()];
        $data['open'] = $db->query('SELECT COUNT(*) FROM orders WHERE cancelled=FALSE AND shipped<units')->fetchColumn();
    }
    if ($page === 'history' || $page === 'overview') {
        $filter = $manager ? '' : "WHERE a.action NOT IN ('expense_category','expense','void_expense','quote','accept_quote','decline_quote','payment','supplier','save_video','delete_video','rename_user','reset','toggle','create','recalculate','selling','employee','attendance','job_role','customer')";
        $params = [];
        if ($page === 'overview') {
            $filter .= ($filter ? ' AND ' : 'WHERE ').'a.created_at>=? AND a.created_at<DATE_ADD(?,INTERVAL 1 DAY)';
            $params = [$first,$last];
        }
        $limit = $page === 'overview' ? 'LIMIT 5' : "LIMIT 26 OFFSET $offset";
        // Resolve email prefixes in older account notes without rewriting the audit trail.
        $data['history'] = query($db,"SELECT a.*,u.username,
            CASE WHEN target.id IS NULL THEN a.note
                ELSE CONCAT(target.username, SUBSTRING(a.note, CHAR_LENGTH(target.email)+1)) END AS display_note
            FROM activity a JOIN users u ON u.id=a.actor
            LEFT JOIN users target ON a.action IN ('create','toggle','reset')
                AND target.email=SUBSTRING_INDEX(a.note,' ',1)
            $filter ORDER BY a.id DESC $limit",$params)->fetchAll();
    }
    if ($page === 'customers' && $manager && isset($filters['history'])) {
        $id = filter_var($filters['history'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        return $id ? customerHistory($db,$id,$offset,($filters['show'] ?? '') === 'invoices') : ['historyCustomer'=>null];
    }
    if ($page === 'orders' && $manager) {
        $data['supplier'] = $db->query('SELECT * FROM invoice_supplier WHERE id=1')->fetch() ?: null;
        $pay = filter_var($filters['pay'] ?? null,FILTER_VALIDATE_INT);
        if ($pay) $data['paymentOrder'] = paymentOrder($db,$pay);
    }
    if ($manager && in_array($page, ['customers','orders'], true)) {
        $villages = require __DIR__.'/villages.php';
        $custom = $db->query('SELECT name FROM customer_villages')->fetchAll(PDO::FETCH_COLUMN);
        $data['villages'] = array_merge(array_diff($villages, ['Other']), $custom);
        natcasesort($data['villages']);
        $data['villages'][] = 'Other';
        $data['customers'] = $db->query('SELECT c.*, COUNT(o.id) AS order_count,
            COUNT(CASE WHEN NOT o.cancelled AND o.shipped<o.units THEN 1 END) AS open_count
            FROM customers c LEFT JOIN orders o ON o.customer_id=c.id GROUP BY c.id,c.name,c.email,c.phone ORDER BY lower(c.name),c.id')->fetchAll();
    }
    if ($page === 'orders') {
        $open = 'o.cancelled=FALSE AND o.shipped<o.units';
        $conditions = [
            'all'=>'1=1',
            'open'=>$open,
            'ready'=>"$open AND s.finished>0",
            'waiting'=>"$open AND s.finished=0",
            'partial'=>"$open AND o.shipped>0",
            'complete'=>'o.cancelled=FALSE AND o.shipped=o.units',
            'cancelled'=>'o.cancelled=TRUE',
        ];
        if ($manager) {
            $conditions['paid'] = 'i.id IS NOT NULL';
            $conditions['partpaid'] = 'i.id IS NULL AND op.id IS NOT NULL';
            $conditions['unpaid'] = 'i.id IS NULL AND op.id IS NULL AND (o.cancelled=FALSE OR o.shipped>0)';
        }
        $status = is_string($filters['status'] ?? null) && isset($conditions[$filters['status']])
            ? $filters['status'] : 'all';
        $term = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        $data['filters'] = ['status'=>$status, 'q'=>$term];
        $where = $conditions[$status];
        $params = [];
        if ($term !== '') {
            $where .= " AND (LOCATE(?,o.customer)>0 OR CAST(o.id AS CHAR)=? OR LOCATE(?,REPLACE(o.product,'-',' '))>0)";
            $params = [$term, ltrim($term,'#'), str_replace('-', ' ', $term)];
        }
        $paymentFields = $manager ? PAYMENT_FIELDS.',' : '';
        $paymentJoin = $manager ? PAYMENT_JOIN : '';
        $data['orders'] = query($db, "SELECT o.*, $paymentFields i.id invoice_id, s.finished available, s.curing, s.next_ready
            FROM orders o LEFT JOIN paid_invoices i ON i.order_id=o.id $paymentJoin JOIN (".stockBalancesSql().") s ON s.product=o.product WHERE $where
            ORDER BY ($open) DESC,o.id DESC LIMIT 26 OFFSET $offset", $params)->fetchAll();
        $data['openOrders'] = (int)$db->query("SELECT COUNT(*) FROM orders o WHERE $open")->fetchColumn();
        $data['pendingUnits'] = $data['dispatchable'] = 0;
        foreach ($data['stock'] as $stock) {
            $data['pendingUnits'] += (int)$stock['pending'];
            // Finished units are shared by every open order for this product.
            $data['dispatchable'] += min((int)$stock['pending'], (int)$stock['finished']);
        }
    }
    if ($page === 'videos') {
        $data['videos'] = $db->query('SELECT * FROM site_videos ORDER BY position,id')->fetchAll();
    }
    if ($page === 'users') {
        $data['users'] = $db->query('SELECT id,username,email,role,active FROM users ORDER BY username')->fetchAll();
    }
    return $data;
}

function fields(string $action): void
{
    echo '<input type="hidden" name="token" value="'.e($_SESSION['token']).'">';
    echo '<input type="hidden" name="action" value="'.e($action).'">';
}

function pagination(array $rows, string $page, int $offset, array $filters = []): void
{
    $suffix = $filters ? '&amp;'.e(http_build_query($filters)) : '';
    $more = count($rows) > 25;
    if (!$more && $offset === 0) return;
    echo '<div class="table-pages" role="group" aria-label="Pagination">';
    if ($offset >= 25) echo '<a rel="prev" href="?page='.e($page).$suffix.'&amp;offset='.($offset-25).'">← Previous</a>';
    echo '<span>Page '.(intdiv($offset,25)+1).'</span>';
    if ($more) echo '<a rel="next" href="?page='.e($page).$suffix.'&amp;offset='.($offset+25).'">Next →</a>';
    echo '</div>';
}
