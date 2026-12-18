<?php
declare(strict_types=1);

const CURING_DAYS = 7;

// Stock holds the physical count. Derive availability on every read, including
// after midnight, without a scheduled job or a second inventory movement.
function stockBalancesSql(): string
{
    $days = CURING_DAYS;
    return "SELECT s.product, s.units,
        LEAST(s.units, COALESCE(c.units,0)) curing,
        GREATEST(0, s.units-COALESCE(c.units,0)) finished,
        c.next_ready
        FROM stock s LEFT JOIN (
            SELECT product, SUM(units) units,
                   MIN(COALESCE(production_date, DATE(created_at))) + INTERVAL $days DAY next_ready
            FROM activity WHERE action='produce'
              AND COALESCE(production_date, DATE(created_at)) > CURRENT_DATE - INTERVAL $days DAY
            GROUP BY product
        ) c ON c.product=s.product";
}

function changeStock(PDO $db, string $product, int $delta): void
{
    if ($delta < 0) {
        // Lock before reading production so concurrent batches and dispatches
        // are visible together in the next statement's snapshot.
        query($db, 'SELECT product FROM stock WHERE product=? FOR UPDATE', [$product]);
        $finished = query($db, 'SELECT finished FROM ('.stockBalancesSql().') balances WHERE product=?', [$product])->fetchColumn();
        if ($finished === false || -$delta > $finished) {
            throw new DomainException('Insufficient finished stock. Units still curing are unavailable.');
        }
    }
    $result = query($db, 'UPDATE stock SET units=units+? WHERE product=?', [$delta, $product]);
    if (!$result->rowCount()) throw new DomainException('Choose an existing product.');
}
