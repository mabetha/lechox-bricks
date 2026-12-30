<?php
declare(strict_types=1);

function overviewRange(array $filters, int $days): array
{
    $today = new DateTimeImmutable('today');
    $end = $today;
    $fallback = $days === 30 ? 'month' : 'week';
    $preset = is_string($filters['period'] ?? null) ? $filters['period'] : $fallback;
    $error = null;
    if (isset($filters['from']) || isset($filters['to'])) {
        $dates = [];
        foreach (['from','to'] as $key) {
            $raw = $filters[$key] ?? null;
            if (!is_string($raw) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',$raw)) break;
            $date = DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
            if (!$date || $date->format('Y-m-d') !== $raw || $date > $today) break;
            $dates[] = $date;
        }
        if (count($dates)===2 && $dates[0]<=$dates[1]) {
            [$start,$end] = $dates;
            $preset = 'custom';
        } else {
            $error = 'Choose valid dates up to today, with From on or before To. Showing the last 7 days.';
            $preset = 'week';
        }
    }
    if (!isset($start)) {
        if (!in_array($preset,['today','week','month','mtd'],true)) $preset = $fallback;
        $start = match ($preset) {
            'today'=>$today, 'month'=>$today->modify('-29 days'),
            'mtd'=>$today->modify('first day of this month'), default=>$today->modify('-6 days'),
        };
    }
    $days = $start->diff($end)->days+1;
    return ['from'=>$start->format('Y-m-d'),'to'=>$end->format('Y-m-d'),'days'=>$days,
        'step'=>(int)ceil($days/31),'preset'=>$preset,'error'=>$error];
}

// Long ranges use at most 31 bars, each covering consecutive workdays.
function productionSeries(PDO $db, int $days, ?string $last=null): array
{
    if ($days < 1) throw new InvalidArgumentException('Invalid production period.');
    $end = new DateTimeImmutable($last ?? 'today');
    $start = $end->modify('-'.($days-1).' days');
    $step = (int)ceil($days/31);
    $rows = query($db,"SELECT FLOOR(DATEDIFF(COALESCE(production_date,DATE(created_at)),?)/?) AS bucket,
        SUM(units) FROM activity WHERE action='produce'
        AND COALESCE(production_date,DATE(created_at)) BETWEEN ? AND ? GROUP BY bucket",
        [$start->format('Y-m-d'),$step,$start->format('Y-m-d'),$end->format('Y-m-d')])->fetchAll(PDO::FETCH_KEY_PAIR);
    $series = [];
    for ($i=0;$i<$days;$i+=$step) {
        $series[$start->modify("+$i days")->format('Y-m-d')] = (int)($rows[intdiv($i,$step)] ?? 0);
    }
    return $series;
}

function periodProfit(PDO $db, string $first, string $last): array
{
    $paid = $vat = $count = $stacking = $delivery = $sieving = $salesPay = $idle = 0;
    $sold = $costs = $prior = [];
    $incomplete = false;
    foreach (query($db,'SELECT o.product,i.total_cents,i.vat_cents,i.snapshot FROM paid_invoices i
        JOIN orders o ON o.id=i.order_id WHERE i.paid_on BETWEEN ? AND ?',[$first,$last]) as $row) {
        $paid += $row['total_cents'];
        $vat += $row['vat_cents'];
        $product = $row['product'];
        $sold[$product] = ($sold[$product] ?? 0) + json_decode($row['snapshot'],true,8,JSON_THROW_ON_ERROR)['units'];
        $count++;
    }
    $days = query($db,"SELECT COALESCE(production_date,DATE(created_at)) AS work_day FROM activity
        WHERE action='produce' AND COALESCE(production_date,DATE(created_at)) BETWEEN ? AND ?
        UNION SELECT work_day FROM attendance WHERE work_day BETWEEN ? AND ?",[$first,$last,$first,$last])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($days as $day) {
        $register = attendanceRegister($db,$day);
        if (completedLabour($register) === null) $incomplete = true;
        foreach ($register['roster'] as $row) {
            if ($row['mark'] !== 'present') continue;
            $stacking += $row['duties']['stacking']['cost'] ?? 0;
            $delivery += $row['duties']['delivery']['cost'] ?? 0;
            $sieving += $row['duties']['sieving']['cost'] ?? 0;
            $salesPay += $row['duties']['sales']['cost'] ?? 0;
        }
        // Include known wages even when the register is only partially marked.
        $register['unmarked'] = 0;
        $lines = dailyMargins($db,$day,$register);
        if (!$lines) $idle += $register['production_labour'] ?? 0;
        foreach ($lines as $line) {
            if (!$line['is_total']) $costs[$line['product']][] = $line;
        }
    }
    foreach ($sold as $product=>$units) {
        if (isset($costs[$product])) continue;
        $day = query($db,"SELECT MAX(COALESCE(production_date,DATE(created_at))) FROM activity
            WHERE action='produce' AND product=? AND COALESCE(production_date,DATE(created_at))<?",[$product,$first])->fetchColumn();
        if (!$day) continue;
        $prior[$product] = $day;
        $register = attendanceRegister($db,$day);
        if (completedLabour($register) === null) $incomplete = true;
        $register['unmarked'] = 0;
        foreach (dailyMargins($db,$day,$register) as $line) {
            if ($line['product'] === $product) $costs[$product][] = $line;
        }
    }
    // Legacy invoices predate the payment ledger. Count their single receipt once.
    $receipts = (int)query($db,'SELECT
        (SELECT COALESCE(SUM(amount_cents),0) FROM order_payments WHERE paid_on BETWEEN ? AND ?) +
        (SELECT COALESCE(SUM(i.total_cents),0) FROM paid_invoices i WHERE i.paid_on BETWEEN ? AND ?
         AND NOT EXISTS (SELECT 1 FROM order_payments p WHERE p.order_id=i.order_id))',
        [$first,$last,$first,$last])->fetchColumn();
    $sales = $paid-$vat;
    $expense = estimatedSoldCost($sold,$costs);
    $overheads = (int)query($db,'SELECT SUM(amount_cents) FROM yard_expenses
        WHERE overhead=1 AND void_reason IS NULL AND paid_on BETWEEN ? AND ?',[$first,$last])->fetchColumn();
    $profit = $expense === null ? null : $sales-$expense-$stacking-$delivery-$sieving-$salesPay-$idle-$overheads;
    return compact('receipts','paid','vat','count','sales','expense','stacking','delivery','sieving','salesPay','idle','overheads','profit','prior','incomplete');
}

function estimatedSoldCost(array $sold, array $costs): ?int
{
    $total = 0;
    foreach ($sold as $product=>$quantity) {
        $units = $cents = 0;
        foreach ($costs[$product] ?? [] as $line) {
            if ($line['production_cost'] === null) return null;
            $units += $line['units'];
            $cents += (int)round($line['production_cost']*100);
        }
        if (!$units) return null;
        $total += (int)round($cents*$quantity/$units);
    }
    return $total;
}
