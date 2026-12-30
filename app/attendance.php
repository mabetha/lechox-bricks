<?php
declare(strict_types=1);

const ATTENDANCE_INPUTS = [
    'hour'=>['Hours worked',24], 'unit'=>['Units produced',100000000],
    'week'=>['Paid days in week',7], 'month'=>['Paid days in month',31],
];

const WORK_DUTIES = ['production'=>'Production', 'stacking'=>'Brick stacking', 'delivery'=>'Brick delivery', 'sieving'=>'Sand sieving', 'sales'=>'Sales'];

const MAXI_TARGET = 7000;

function maxiOutput(PDO $db, string $day): int
{
    return (int)query($db,"SELECT COALESCE(SUM(units),0) FROM activity
        WHERE action='produce' AND product='maxi-bricks' AND COALESCE(production_date,DATE(created_at))=?",[$day])->fetchColumn();
}

function maxiPay(string $rate, int $units): int
{
    if ($units <= 0) throw new DomainException('Record Maxi Brick production before applying piece pay.');
    $cents = (int)round((float)$rate*100);
    if ($units > intdiv(PHP_INT_MAX-3500,$cents)) throw new DomainException('Check the Maxi Brick quantity.');
    return intdiv($cents*$units + intdiv(MAXI_TARGET,2), MAXI_TARGET);
}

// Only accept role, rate, basis and quantity. Never use costs supplied by a browser.
function attendanceDuties(string $json, int $maxiUnits): array
{
    $items = json_decode($json, true, 5);
    if (!is_array($items) || array_diff_key($items, WORK_DUTIES)) {
        throw new DomainException('Check the selected duties.');
    }
    $duties = [];
    $hours = 0;
    foreach (WORK_DUTIES as $key=>$label) {
        if (!array_key_exists($key, $items)) continue;
        $item = $items[$key];
        if (!is_array($item)) throw new DomainException("Check $label.");
        $role = field($item, 'role', 100);
        $basis = field($item, 'basis');
        if ($basis === 'maxi' && $key === 'production') {
            if (($item['quantity'] ?? '') !== (string)$maxiUnits) {
                throw new DomainException('Maxi Brick output changed. Reload attendance and reapply the production duty.');
            }
        } elseif (!isset(PAY_PERIODS[$basis])) throw new DomainException("Check the pay basis for $label.");
        $rate = number_format((float)decimalInput(['rate'=>field($item,'rate')], 'rate'), 2, '.', '');
        $quantity = $basis === 'day' ? '1' : field($item,'quantity',12);
        $cost = $basis === 'maxi' ? maxiPay($rate,$maxiUnits) : attendanceCost($basis, $rate, $quantity);
        if ($basis === 'hour') $hours += (int)round((float)$quantity * 100);
        $duties[$key] = compact('role','basis','rate','quantity','cost');
    }
    if ($hours > 2400) throw new DomainException('Combined hours cannot exceed 24 per employee per day.');
    return $duties;
}

// Resolve pay as of the work day. A later retirement must not hide a recorded shift.
// The original attendance revision retains the rate and cost recorded at submission.
// Only the editor offers unmarked rows before registration. Cost reports should
// never depend on marking staff added after an already completed workday.
function attendanceRegister(PDO $db, string $day, bool $includeLateEntries = false): array
{
    $rows = query($db, 'SELECT v.employee_id,v.version,v.full_name,v.job_role,v.rate,v.rate_basis,
            a.mark,a.quantity,a.cost_cents,d.duties,COALESCE(a.revision,0) revision,
            v.recorded_at >= DATE_ADD(?, INTERVAL 1 DAY) AS added_later,
            saved.rate_basis AS saved_basis,a.employee_version AS saved_version
        FROM employees e
        LEFT JOIN attendance a ON a.employee_id=e.id AND a.work_day=? AND a.revision=(
            SELECT MAX(t.revision) FROM attendance t WHERE t.work_day=? AND t.employee_id=e.id)
        LEFT JOIN attendance_duties d ON d.work_day=a.work_day AND d.employee_id=a.employee_id AND d.revision=a.revision
        LEFT JOIN employee_versions saved ON saved.employee_id=e.id AND saved.version=a.employee_version
        JOIN employee_versions v ON v.employee_id=e.id AND v.version=COALESCE((
            SELECT MAX(h.version) FROM employee_versions h WHERE h.employee_id=e.id
            AND h.recorded_at < DATE_ADD(?,INTERVAL 1 DAY)
            AND (a.employee_version IS NULL OR h.active=1)),a.employee_version,
            CASE WHEN ?=1 AND EXISTS (
                SELECT 1 FROM employee_versions latest
                WHERE latest.employee_id=e.id AND latest.version=e.version AND latest.active=1
            ) THEN 1 END)
        WHERE v.active=1 ORDER BY lower(v.full_name),e.id',
        [$day,$day,$day,$day,(int)$includeLateEntries])->fetchAll();
    foreach ($rows as $index => $row) {
        $rows[$index]['duties'] = $row['duties'] === null ? [] : json_decode($row['duties'],true,5,JSON_THROW_ON_ERROR);
        // Custom duties have their own rate snapshots, independent of directory changes.
        if ($rows[$index]['duties']) continue;
        if ($row['mark'] !== 'present' || $row['version'] === $row['saved_version']) continue;
        $rows[$index] = revisedAttendance($rows[$index]);
    }
    $marks = array_count_values(array_filter(array_column($rows, 'mark')));
    $marked = array_sum($marks);
    // Standard shifts retain their historical production treatment. For split
    // shifts only the explicitly recorded production component goes to batches.
    $production = 0;
    foreach ($rows as $row) {
        if ($row['mark'] !== 'present') continue;
        $production += $row['duties'] ? ($row['duties']['production']['cost'] ?? 0) : $row['cost_cents'];
    }
    return ['day'=>$day, 'roster'=>$rows, 'present'=>$marks['present'] ?? 0, 'absent'=>$marks['absent'] ?? 0,
        'unmarked'=>count($rows)-$marked, 'production_labour'=>$marked ? $production : null,
        'labour'=>$marked ? array_sum(array_column($rows,'cost_cents')) : null];
}

function revisedAttendance(array $row): array
{
    $basis = $row['rate_basis'];
    if ($basis !== $row['saved_basis'] && $basis !== 'day') {
        // A number of hours, units or paid days cannot be reused for a different basis.
        $row['needs_quantity'] = true;
        $row['mark'] = null;
        $row['quantity'] = null;
        $row['cost_cents'] = null;
        return $row;
    }
    $quantity = $basis === 'day' ? '1' : amount($row['quantity']);
    $row['quantity'] = $quantity;
    $row['cost_cents'] = attendanceCost($basis, $row['rate'], $quantity);
    return $row;
}

function attendanceCost(string $basis, string $rate, string $input): int
{
    // Rates are DECIMAL(8,2). Round once per employee to the nearest cent.
    $cents = (int)round((float)$rate * 100);
    if ($basis === 'day') return $cents;
    [$label,$max] = ATTENDANCE_INPUTS[$basis];
    $pattern = $basis === 'hour' ? '/^[0-9]{1,2}(?:\.[0-9]{1,2})?$/D' : '/^[0-9]{1,9}$/D';
    if (!preg_match($pattern,$input) || (float)$input <= 0 || (float)$input > $max) {
        throw new DomainException("Check $label. Enter a positive value up to $max.");
    }
    if ($basis === 'hour') return intdiv($cents * (int)round((float)$input * 100) + 50, 100);
    $quantity = (int)$input;
    if ($basis === 'unit') return $cents * $quantity;
    return intdiv($cents + intdiv($quantity,2), $quantity);
}

function saveAttendance(PDO $db, int $actor, array $data): string
{
    $day = field($data,'work_day',10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$day);
    if (!$date || $date->format('Y-m-d') !== $day || $day < '1000-01-01' || $day > date('Y-m-d')) {
        throw new DomainException('Choose a valid attendance date up to today.');
    }
    $changed = 0;
    $maxiUnits = maxiOutput($db,$day);
    $register = attendanceRegister($db,$day,includeLateEntries: true);
    foreach ($register['roster'] as $row) {
        $id = $row['employee_id'];
        $mark = $data["mark_$id"] ?? '';
        if ($mark === '') continue;
        if (!in_array($mark,['present','absent'],true)) throw new DomainException('Choose present or absent.');
        if (($data["version_$id"] ?? '') !== $row['version'].'-'.$row['revision']) {
            throw new DomainException('The register changed. Review the latest entries before saving.');
        }
        $duties = [];
        $quantity = '0';
        $cost = 0;
        if ($mark === 'present') {
            if (isset($data["duties_$id"])) {
                $submitted = $data["duties_$id"];
                // Preserve saved piece pay when editing a different worker after a production correction.
                $duties = $submitted === json_encode($row['duties'],JSON_THROW_ON_ERROR)
                    ? $row['duties'] : attendanceDuties($submitted,$maxiUnits);
            } elseif ($row['duties']) {
                throw new DomainException('Reload the register to confirm saved duties.');
            }
            if ($duties) {
                $cost = array_sum(array_column($duties,'cost'));
            } else {
                $basis = $row['rate_basis'];
                $quantity = $basis === 'day' ? '1' : trim($data["qty_$id"] ?? '');
                $cost = attendanceCost($basis,$row['rate'],$quantity);
            }
        }
        if ($mark === $row['mark'] && (float)$row['quantity'] === (float)$quantity
            && $duties == $row['duties'] && $row['version'] === $row['saved_version']) continue;
        try {
            query($db, 'INSERT INTO attendance(work_day,employee_id,revision,employee_version,mark,quantity,cost_cents,actor)
                VALUES(?,?,?,?,?,?,?,?)', [$day,$id,$row['revision']+1,$row['version'],$mark,$quantity,$cost,$actor]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) throw new DomainException('Attendance changed. Refresh and retry.');
            throw $error;
        }
        if ($duties) {
            query($db, 'INSERT INTO attendance_duties(work_day,employee_id,revision,duties) VALUES(?,?,?,?)',
                [$day,$id,$row['revision']+1,json_encode($duties,JSON_THROW_ON_ERROR)]);
        }
        $changed++;
    }
    if (!$changed) throw new DomainException('Mark attendance or change a saved entry before saving.');
    return "Attendance for $day · $changed updated";
}
