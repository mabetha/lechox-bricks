<?php
declare(strict_types=1);

const MATERIAL_UNITS = ['cement'=>'bags', 'crusher'=>'t', 'sand'=>'m³'];

function materialBalances(PDO $db): array
{
    return $db->query('SELECT material, balance FROM material_stock')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function amount(string $number): string
{
    return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
}

function materialEntry(PDO $db, string $action, array $data): array
{
    $material = field($data, 'material');
    if (!isset(MATERIAL_UNITS[$material])) throw new DomainException('Select a material.');
    if ($action === 'material_adjust') {
        $qty = decimalInput($data, 'amount', false, 6);
        $change = match ($data['direction'] ?? '') {
            'add' => $qty,
            'remove' => '-'.$qty,
            default => throw new DomainException('Choose add or remove.'),
        };
        return [$material => ['change'=>$change]];
    }

    $loads = filter_var($data['loads'] ?? '', FILTER_VALIDATE_INT);
    if (!$loads || $loads < 1 || $loads > 10000) {
        throw new DomainException('Enter a whole number of loads between 1 and 10,000.');
    }
    $perLoad = decimalInput($data, 'per_load', false, 4);
    $loss = $material === 'sand' ? (currentRates($db)['sieve_loss'] ?? '2') : '0';
    if ($material === 'sand' && (string)($data['loss_pct'] ?? '') !== $loss) {
        throw new DomainException('The sieving rate changed. Check the sand receipt and submit again.');
    }
    $change = query($db, 'SELECT round(CAST(? AS DECIMAL(20,6)) * CAST(? AS DECIMAL(20,6)) * (1 - CAST(? AS DECIMAL(20,6)) / 100),6)',
        [$loads, $perLoad, $loss])->fetchColumn();
    if ((float)$change <= 0) throw new DomainException('The usable quantity is too small.');
    return [$material=>['change'=>$change, 'loads'=>$loads, 'per_load'=>$perLoad, 'loss_pct'=>$loss]];
}

// Use a consistent lock order. Each balance and journal row belongs to record()'s transaction.
function postMaterials(PDO $db, int $activityId, array $entries): void
{
    foreach (MATERIAL_UNITS as $material=>$unit) {
        $entry = $entries[$material] ?? null;
        if (!$entry || (float)$entry['change'] == 0) continue;
        $updated = query($db, 'UPDATE material_stock SET balance=balance+CAST(? AS DECIMAL(20,6))
            WHERE material=? AND balance+CAST(? AS DECIMAL(20,6)) >= 0',
            [$entry['change'], $material, $entry['change']])->rowCount();
        if (!$updated) {
            $available = amount(materialBalances($db)[$material] ?? '0');
            throw new DomainException("Insufficient $material. Available: $available $unit. No stock changed.");
        }
        $balance = query($db, 'SELECT balance FROM material_stock WHERE material=?', [$material])->fetchColumn();
        query($db, 'INSERT INTO material_movements(activity_id,material,`change`,balance,loads,per_load,loss_pct)
            VALUES(?,?,?,?,?,?,?)', [$activityId,$material,$entry['change'],$balance,
                $entry['loads'] ?? null,$entry['per_load'] ?? null,$entry['loss_pct'] ?? null]);
    }
}
