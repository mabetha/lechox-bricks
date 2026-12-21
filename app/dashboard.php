<?php
declare(strict_types=1);

function productionSeries(PDO $db, int $days): array
{
    if (!in_array($days, [7, 30], true)) throw new InvalidArgumentException('Invalid production period.');
    return query($db, "WITH RECURSIVE dates AS (
        SELECT CURRENT_DATE AS day, 1 AS depth
        UNION ALL SELECT day - INTERVAL 1 DAY, depth+1 FROM dates WHERE depth < ?
    ), daily AS (
        SELECT COALESCE(production_date, DATE(created_at)) AS day, SUM(units) AS total
        FROM activity WHERE action='produce'
          AND COALESCE(production_date, DATE(created_at)) >= (SELECT MIN(day) FROM dates)
        GROUP BY 1
    )
    SELECT dates.day, COALESCE(daily.total,0)
    FROM dates LEFT JOIN daily USING(day) ORDER BY dates.day", [$days])->fetchAll(PDO::FETCH_KEY_PAIR);
}

function dashboard(PDO $db, string $page, int $offset, bool $manager, ?string $day = null, int $days = 7, array $filters = []): array
{
    $data = [];
    if ($page === 'timesheet') {
        $day ??= date('Y-m-d');
        return ['day'=>$day, 'counts'=>hourlyCounts($db, $day)];
    }
    if ($page === 'attendance' && $manager) return attendanceRegister($db, $day ?? date('Y-m-d'));
    if ($page === 'roles' && $manager) return ['roles'=>jobRoles($db)];
    if ($page === 'employees' && $manager) return employeeDirectory($db);
    if ($manager && in_array($page, ['overview','margins','yard'], true)) {
        $data['day'] = $page !== 'overview' && $day ? $day : date('Y-m-d');
        $attendance = attendanceRegister($db, $data['day']);
        unset($attendance['roster']);
        $data['attendance'] = $attendance;
        $data['margins'] = dailyMargins($db, $data['day'], $attendance);
    }
    if ($manager && $page === 'margins') {
        $data['selling'] = $db->query('SELECT s.product,s.price,s.effective_on FROM selling_prices s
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
    if (in_array($page, ['yard','materials','overview'], true)) {
        $data['materials'] = materialBalances($db);
    }
    if ($page === 'materials') {
        $data['movements'] = query($db, 'SELECT m.*, a.action, a.note, a.created_at, a.production_date, u.email
            FROM material_movements m JOIN activity a ON a.id=m.activity_id JOIN users u ON u.id=a.actor
            ORDER BY m.id DESC LIMIT 26 OFFSET ?', [$offset])->fetchAll();
    }
    if (in_array($page, ['yard','materials'], true) || ($page === 'purchasing' && $manager)) {
        $data['rates'] = currentRates($db);
    }
    if ($page === 'purchasing' && $manager) {
        $data['prices'] = query($db, 'SELECT r.*, u.email FROM purchase_rates r JOIN users u ON u.id=r.actor
            ORDER BY r.id DESC LIMIT 26 OFFSET ?', [$offset])->fetchAll();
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
        $data['production'] = productionSeries($db, $days);
        $data['totals'] = $db->query("SELECT action,SUM(units) FROM activity
            WHERE (action='produce' AND COALESCE(production_date, DATE(created_at))=CURRENT_DATE)
               OR (action='dispatch' AND created_at>=CURRENT_DATE)
            GROUP BY action")->fetchAll(PDO::FETCH_KEY_PAIR);
        $data['open'] = $db->query('SELECT COUNT(*) FROM orders WHERE cancelled=FALSE AND shipped<units')->fetchColumn();
    }
    if ($page === 'history' || $page === 'overview') {
        $filter = $manager ? '' : "WHERE a.action NOT IN ('reset','toggle','create','recalculate','selling','employee','attendance','job_role','customer')";
        $limit = $page === 'overview' ? 'LIMIT 5' : "LIMIT 26 OFFSET $offset";
        $data['history'] = $db->query("SELECT a.*,u.email FROM activity a JOIN users u ON u.id=a.actor
            $filter ORDER BY a.id DESC $limit")->fetchAll();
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
        $data['orders'] = query($db, "SELECT o.*, s.finished available, s.curing, s.next_ready
            FROM orders o JOIN (".stockBalancesSql().") s ON s.product=o.product WHERE $where
            ORDER BY ($open) DESC,o.id DESC LIMIT 26 OFFSET $offset", $params)->fetchAll();
        $data['openOrders'] = (int)$db->query("SELECT COUNT(*) FROM orders o WHERE $open")->fetchColumn();
        $data['pendingUnits'] = $data['dispatchable'] = 0;
        foreach ($data['stock'] as $stock) {
            $data['pendingUnits'] += (int)$stock['pending'];
            // Finished units are shared by every open order for this product.
            $data['dispatchable'] += min((int)$stock['pending'], (int)$stock['finished']);
        }
    }
    if ($page === 'users') {
        $data['users'] = $db->query('SELECT id,email,role,active FROM users ORDER BY email')->fetchAll();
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
