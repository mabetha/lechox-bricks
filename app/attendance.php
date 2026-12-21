<?php
declare(strict_types=1);

const ATTENDANCE_INPUTS = [
    'hour'=>['Hours worked',24], 'unit'=>['Units produced',100000000],
    'week'=>['Paid days in week',7], 'month'=>['Paid days in month',31],
];

// Resolve pay as of the work day. A later retirement must not hide a recorded shift.
// The original attendance revision retains the rate and cost recorded at submission.
function attendanceRegister(PDO $db, string $day): array
{
    $rows = query($db, 'SELECT v.employee_id,v.version,v.full_name,v.job_role,v.rate,v.rate_basis,
            a.mark,a.quantity,a.cost_cents,COALESCE(a.revision,0) revision,
            saved.rate_basis AS saved_basis,a.employee_version AS saved_version
        FROM employees e
        LEFT JOIN attendance a ON a.employee_id=e.id AND a.work_day=? AND a.revision=(
            SELECT MAX(t.revision) FROM attendance t WHERE t.work_day=? AND t.employee_id=e.id)
        LEFT JOIN employee_versions saved ON saved.employee_id=e.id AND saved.version=a.employee_version
        JOIN employee_versions v ON v.employee_id=e.id AND v.version=COALESCE((
            SELECT MAX(h.version) FROM employee_versions h WHERE h.employee_id=e.id
            AND h.recorded_at < DATE_ADD(?,INTERVAL 1 DAY)
            AND (a.employee_version IS NULL OR h.active=1)),a.employee_version)
        WHERE v.active=1 ORDER BY lower(v.full_name),e.id', [$day,$day,$day])->fetchAll();
    foreach ($rows as $index => $row) {
        if ($row['mark'] !== 'present' || $row['version'] === $row['saved_version']) continue;
        $basis = $row['rate_basis'];
        if ($basis !== $row['saved_basis'] && $basis !== 'day') {
            // A number of hours, units or paid days cannot be reused for a different basis.
            $rows[$index]['needs_quantity'] = true;
            $rows[$index]['mark'] = null;
            $rows[$index]['quantity'] = null;
            $rows[$index]['cost_cents'] = null;
            continue;
        }
        $quantity = $basis === 'day' ? '1' : amount($row['quantity']);
        $rows[$index]['quantity'] = $quantity;
        $rows[$index]['cost_cents'] = attendanceCost($basis, $row['rate'], $quantity);
    }
    $marks = array_count_values(array_filter(array_column($rows, 'mark')));
    $marked = array_sum($marks);
    return ['day'=>$day, 'roster'=>$rows, 'present'=>$marks['present'] ?? 0, 'absent'=>$marks['absent'] ?? 0,
        'unmarked'=>count($rows)-$marked, 'labour'=>$marked ? array_sum(array_column($rows,'cost_cents')) : null];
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
    $register = attendanceRegister($db,$day);
    foreach ($register['roster'] as $row) {
        $id = $row['employee_id'];
        $mark = $data["mark_$id"] ?? '';
        if ($mark === '') continue;
        if (!in_array($mark,['present','absent'],true)) throw new DomainException('Choose present or absent.');
        if (($data["version_$id"] ?? '') !== $row['version'].'-'.$row['revision']) {
            throw new DomainException('The register changed. Review the latest entries before saving.');
        }
        $basis = $row['rate_basis'];
        $quantity = $mark === 'absent' ? '0' : ($basis === 'day' ? '1' : trim($data["qty_$id"] ?? ''));
        $cost = $mark === 'absent' ? 0 : attendanceCost($basis,$row['rate'],$quantity);
        if ($mark === $row['mark'] && (float)$row['quantity'] === (float)$quantity
            && $row['version'] === $row['saved_version']) continue;
        try {
            query($db, 'INSERT INTO attendance(work_day,employee_id,revision,employee_version,mark,quantity,cost_cents,actor)
                VALUES(?,?,?,?,?,?,?,?)', [$day,$id,$row['revision']+1,$row['version'],$mark,$quantity,$cost,$actor]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) throw new DomainException('Attendance changed. Refresh and retry.');
            throw $error;
        }
        $changed++;
    }
    if (!$changed) throw new DomainException('Mark attendance or change a saved entry before saving.');
    return "Attendance for $day · $changed updated";
}
