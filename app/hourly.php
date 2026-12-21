<?php
declare(strict_types=1);

const SHIFT_START = 6;
const SHIFT_END = 18;

// Each correction is a new activity. Only the latest count for each slot contributes.
function hourlyCounts(PDO $db, string $day): array
{
    $rows = query($db, "SELECT a.id,a.production_hour,a.product,a.units FROM activity a
        JOIN (SELECT MAX(id) id FROM activity WHERE action='hour_count' AND production_date=?
              AND production_hour >= ? AND production_hour < ?
              GROUP BY production_hour,product) latest ON latest.id=a.id", [$day, SHIFT_START, SHIFT_END]);
    $counts = [];
    foreach ($rows as $row) {
        $counts[$row['production_hour']][$row['product']] = (int)$row['units'];
    }
    return $counts;
}

function saveHourlyCounts(PDO $db, int $actor, array $data): void
{
    $day = field($data, 'production_date', 10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    if (!$date || $date->format('Y-m-d') !== $day || $day < '1000-01-01' || $day > date('Y-m-d')) {
        throw new DomainException('Choose a valid day up to today.');
    }
    $products = require __DIR__.'/products.php';
    $saved = false;
    foreach ($products as $slug => $product) {
        $locked = false;
        for ($hour = 0; $hour < 24; $hour++) {
            $key = $hour.'_'.$slug;
            $raw = $data['count_'.$key] ?? '';
            $before = (string)($data['previous_'.$key] ?? '');
            if ($raw === '' || (string)$raw === $before) continue;
            if ($hour < SHIFT_START || $hour >= SHIFT_END) {
                throw new DomainException('Record hourly counts only between 06:00 and 18:00.');
            }
            if ($day === date('Y-m-d') && $hour > (int)date('G')) {
                throw new DomainException('Cannot record a future hour.');
            }
            if (!preg_match('/^[0-9]{1,9}$/D', (string)$raw) || (int)$raw > 100000000) {
                throw new DomainException('Enter whole units from 0 to 100,000,000.');
            }
            // Serialize concurrent submissions for the same product, including first entries.
            if (!$locked) {
                if (!query($db,'SELECT product FROM stock WHERE product=? FOR UPDATE',[$slug])->fetchColumn()) {
                    throw new DomainException('Unknown product.');
                }
                $current = hourlyCounts($db, $day);
                $locked = true;
            }
            $old = (string)($current[$hour][$slug] ?? '');
            if ($old === (string)(int)$raw) continue;
            if ($before !== $old) throw new DomainException('Another entry changed. Review the refreshed sheet and retry.');
            query($db, "INSERT INTO activity(actor,action,product,units,note,production_date,production_hour)
                VALUES(?,'hour_count',?,?,?,?,?)", [$actor,$slug,(int)$raw,
                $old === '' ? 'Hourly count' : "Hourly count revised from $old",$day,$hour]);
            $saved = true;
        }
    }
    if (!$saved) throw new DomainException('Enter a new or changed count before saving.');
}
