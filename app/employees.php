<?php
declare(strict_types=1);

const PAY_PERIODS = ['hour'=>'Hour', 'day'=>'Day', 'week'=>'Week', 'month'=>'Month', 'unit'=>'Unit produced'];

function saveEmployee(PDO $db, int $actor, array $data): string
{
    $name = field($data, 'full_name');
    $roleId = filter_var($data['job_role_id'] ?? null, FILTER_VALIDATE_INT);
    $role = $roleId ? query($db, 'SELECT * FROM job_roles WHERE id=? FOR UPDATE', [$roleId])->fetch() : null;
    if (!$role) throw new DomainException('Select a valid job role.');
    if (!$role['active']) {
        $existing = query($db, 'SELECT 1 FROM employees e JOIN employee_versions v
            ON v.employee_id=e.id AND v.version=e.version
            WHERE e.id=? AND v.job_role_id=? AND (v.active OR ?=1)',
            [(int)($data['employee_id'] ?? 0), $roleId, ($data['status'] ?? '') === 'inactive' ? 1 : 0])->fetchColumn();
        if (!$existing) throw new DomainException('Select an active job role.');
    }
    $rate = decimalInput($data, 'rate');
    $basis = field($data, 'rate_basis');
    if (!isset(PAY_PERIODS[$basis])) throw new DomainException('Choose a valid pay basis.');

    if (!isset($data['employee_id'])) {
        $employee = ['id'=>insertId($db, 'INSERT INTO employees(version) VALUES(1)', []), 'version'=>1];
        $active = 1;
        $event = 'Added';
    } else {
        $active = match ($data['status'] ?? '') {
            'active' => 1,
            'inactive' => 0,
            default => throw new DomainException('Choose an employee status.'),
        };
        $bounds = ['options'=>['min_range'=>1,'max_range'=>2147483647]];
        $id = filter_var($data['employee_id'], FILTER_VALIDATE_INT, $bounds);
        $version = filter_var($data['version'] ?? null, FILTER_VALIDATE_INT, $bounds);
        if (!$id || !$version) throw new DomainException('Select a valid employee record.');
        // A stale edit cannot overwrite another manager's rate change.
        $updated = query($db, 'UPDATE employees SET version=version+1
            WHERE id=? AND version=?', [
                $id, $version,
            ])->rowCount();
        $employee = ['id'=>$id, 'version'=>$version + 1];
        if (!$updated) throw new DomainException('Employee record changed. Review the current details and try again.');
        $event = 'Updated';
    }
    query($db, 'INSERT INTO employee_versions
        (employee_id,version,full_name,job_role,job_role_id,rate,rate_basis,active,actor)
        VALUES(?,?,?,?,?,?,?,?,?)', [
            $employee['id'], $employee['version'], $name, $role['name'], $roleId, $rate, $basis, $active, $actor,
        ]);
    return "$event employee #" . $employee['id'];
}

function employeeDirectory(PDO $db): array
{
    $employees = $db->query('SELECT v.*,r.name AS `current_role` FROM employees e JOIN employee_versions v
        ON v.employee_id=e.id AND v.version=e.version
        JOIN job_roles r ON r.id=v.job_role_id
        ORDER BY v.active DESC, lower(v.full_name), e.id')->fetchAll();
    return ['employees'=>$employees, 'roles'=>jobRoles($db)];
}

function jobRoles(PDO $db): array
{
    return $db->query('SELECT r.*, COUNT(e.id) AS assigned FROM job_roles r
        LEFT JOIN employee_versions v ON v.job_role_id=r.id AND v.active
        LEFT JOIN employees e ON e.id=v.employee_id AND e.version=v.version
        GROUP BY r.id,r.name,r.active,r.version ORDER BY r.active DESC, lower(r.name)')->fetchAll();
}

function saveJobRole(PDO $db, array $data): array
{
    $name = field($data, 'name', 100);
    try {
        if (!isset($data['role_id'])) {
            $role = ['id'=>insertId($db, 'INSERT INTO job_roles(name) VALUES(?)', [$name]), 'name'=>$name];
            return ["Created $name", $role];
        }
        $status = match ($data['status'] ?? '') {
            'active'=>1, 'retired'=>0,
            default=>throw new DomainException('Choose an active or retired status.'),
        };
        $old = query($db, 'SELECT * FROM job_roles WHERE id=? AND version=? FOR UPDATE',
            [(int)$data['role_id'], (int)($data['version'] ?? 0)])->fetch();
        if (!$old) throw new DomainException('Role changed. Review the current list and retry.');
        query($db, 'UPDATE job_roles SET name=?, active=?, version=version+1 WHERE id=?',
            [$name, $status, $old['id']]);
        return [$old['name'].' → '.$name.' ('.$data['status'].')', null];
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) throw new DomainException('That job role already exists. Check active and retired roles.');
        throw $error;
    }
}

// Page by work date so a correction never splits a day across two pages.
function employeeHistory(PDO $db, int $id, int $offset): array
{
    $changes = query($db, 'SELECT v.*,u.username FROM employee_versions v
        JOIN users u ON u.id=v.actor WHERE v.employee_id=? ORDER BY v.version DESC', [$id])->fetchAll();
    if (!$changes) return ['profile'=>[], 'shifts'=>[]];
    $entries = query($db, 'SELECT a.work_day,a.revision,a.mark,a.quantity,a.cost_cents,a.recorded_at,
            a.employee_version AS saved_version,s.rate_basis AS saved_basis,s.job_role,s.rate,s.rate_basis,
            u.username,d.duties
        FROM (SELECT DISTINCT work_day FROM attendance WHERE employee_id=?
            ORDER BY work_day DESC LIMIT 21 OFFSET ?) work_dates
        JOIN attendance a ON a.work_day=work_dates.work_day AND a.employee_id=?
        JOIN users u ON u.id=a.actor
        JOIN employee_versions s ON s.employee_id=a.employee_id AND s.version=a.employee_version
        LEFT JOIN attendance_duties d ON d.employee_id=a.employee_id AND d.work_day=a.work_day AND d.revision=a.revision
        ORDER BY a.work_day DESC,a.revision DESC', [$id,$offset,$id])->fetchAll();
    $shifts = [];
    foreach ($entries as $entry) {
        $day = $entry['work_day'];
        $entry['duties'] = $entry['duties'] === null ? [] : json_decode($entry['duties'],true,5,JSON_THROW_ON_ERROR);
        if (!isset($shifts[$day])) {
            $current = $entry;
            // Resolve the same active profile as the register for standard shifts.
            if (!$entry['duties'] && $entry['mark'] === 'present') {
                foreach ($changes as $change) {
                    if (!$change['active'] || substr($change['recorded_at'],0,10) > $day) continue;
                    if ($change['version'] !== $entry['saved_version']) {
                        foreach (['job_role','rate','rate_basis'] as $field) $current[$field] = $change[$field];
                        $current = revisedAttendance($current);
                        $current['adjusted'] = true;
                    }
                    break;
                }
            }
            $shifts[$day] = ['current'=>$current, 'previous'=>[]];
            if (empty($current['adjusted'])) continue;
        }
        $shifts[$day]['previous'][] = $entry;
    }
    return ['profile'=>$changes, 'shifts'=>array_slice($shifts,0,20,true), 'more'=>count($shifts)>20];
}
