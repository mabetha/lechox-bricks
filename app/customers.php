<?php
declare(strict_types=1);

function customerId(array $data): int
{
    $id = filter_var($data['customer_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || $id > 2147483647) throw new DomainException('Choose a customer.');
    return $id;
}

function saveCustomer(PDO $db, array $data, bool $edit): array
{
    $name = field($data, 'customer');
    $phone = field($data, 'phone', 40);
    if (!preg_match('/[0-9]/', $phone)) throw new DomainException('Enter a phone number.');
    $village = $data['address_line1'] ?? '';
    $address = $data['address_line2'] ?? '';
    if ($village !== '') {
        $village = field($data, 'address_line1', 100);
        $builtins = require __DIR__.'/villages.php';
        $match = array_search(strtolower($village), array_map('strtolower', $builtins), true);
        if ($match !== false) {
            $village = $builtins[$match];
        } else {
            if (($data['create_village'] ?? '') === '1') {
                if (!preg_match("/^[\p{L}\p{N} .'’()–-]+$/u", $village) || !preg_match('/\p{L}/u', $village)) {
                    throw new DomainException('Enter a valid village name.');
                }
                query($db, 'INSERT INTO customer_villages(name) VALUES(?) ON DUPLICATE KEY UPDATE name=name', [$village]);
            }
            $village = query($db, 'SELECT name FROM customer_villages WHERE name=?', [$village])->fetchColumn();
            if ($village === false) throw new DomainException('Choose a village or create one.');
        }
    }
    if (!is_string($address) || strlen(trim($address)) > 255) {
        throw new DomainException('Check address line 2.');
    }
    $address = trim($address);
    $email = strtolower(trim($data['email'] ?? ''));
    if (($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)))) {
        throw new DomainException('Check the customer phone number and email.');
    }
    if ($edit) {
        $id = customerId($data);
        query($db, 'UPDATE customers SET name=?,phone=?,email=?,address_line1=?,address_line2=? WHERE id=?', [$name,$phone,$email,$village,$address,$id]);
    } else {
        $id = insertId($db, 'INSERT INTO customers(name,phone,email,address_line1,address_line2) VALUES(?,?,?,?,?)
            ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$name,$phone,$email,$village,$address]);
    }
    $row = query($db, 'SELECT id,name FROM customers WHERE id=?', [$id])->fetch();
    if (!$row) throw new DomainException('Customer no longer exists.');
    return $row;
}

function orderCustomer(PDO $db, array $data): array
{
    if (($data['customer_id'] ?? '') === '') return saveCustomer($db,$data,false);
    $row = query($db,'SELECT id,name FROM customers WHERE id=? FOR UPDATE',[customerId($data)])->fetch();
    if (!$row) throw new DomainException('Choose an existing customer.');
    return $row;
}

// Order ownership survives a customer rename. Invoices retain the original billing details.
function customerHistory(PDO $db, int $id, int $offset, bool $invoicesOnly): array
{
    $customer = query($db,'SELECT * FROM customers WHERE id=?',[$id])->fetch();
    if (!$customer) return ['historyCustomer'=>null];
    $summary = query($db,'SELECT COUNT(*) AS orders,
        COUNT(CASE WHEN NOT o.cancelled AND o.shipped<o.units THEN 1 END) AS open_orders,
        COUNT(i.id) AS invoices, COALESCE(SUM(COALESCE(i.total_cents,op.total_cents-op.balance_cents)),0) AS paid
        FROM orders o LEFT JOIN paid_invoices i ON i.order_id=o.id '.PAYMENT_JOIN.' WHERE o.customer_id=?',[$id])->fetch();
    $filter = $invoicesOnly ? ' AND i.id IS NOT NULL ORDER BY i.id DESC' : ' ORDER BY o.id DESC';
    $orders = query($db,'SELECT o.*, '.PAYMENT_FIELDS.', i.id AS invoice_id,i.issued_at,i.paid_on,i.total_cents,i.method,i.reference
        FROM orders o LEFT JOIN paid_invoices i ON i.order_id=o.id '.PAYMENT_JOIN.'
        WHERE o.customer_id=?'.$filter.' LIMIT 26 OFFSET ?',[$id,$offset])->fetchAll();
    $ids = array_column(array_slice($orders,0,25),'id');
    $events = $payments = [];
    if ($ids) {
        $marks = implode(',',array_fill(0,count($ids),'?'));
        $payments = query($db,"SELECT order_id,paid_on,method,reference,amount_cents,balance_cents
            FROM order_payments WHERE order_id IN ($marks) ORDER BY id",$ids)->fetchAll(PDO::FETCH_GROUP);
        $events = query($db,"SELECT order_id,action,created_at,units,note FROM activity
            WHERE order_id IN ($marks) AND action IN ('dispatch','cancel') ORDER BY id DESC",$ids)->fetchAll(PDO::FETCH_GROUP);
    }
    return ['historyCustomer'=>$customer,'summary'=>$summary,'orders'=>$orders,'events'=>$events,'payments'=>$payments,'invoicesOnly'=>$invoicesOnly];
}
