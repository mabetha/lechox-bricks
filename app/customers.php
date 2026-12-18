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
    $phone = trim($data['phone'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    if (strlen($phone) > 40 || ($email !== '' && (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)))) {
        throw new DomainException('Check the customer phone number and email.');
    }
    if ($edit) {
        $id = customerId($data);
        query($db, 'UPDATE customers SET name=?,phone=?,email=? WHERE id=?', [$name,$phone,$email,$id]);
    } else {
        $id = insertId($db, 'INSERT INTO customers(name,phone,email) VALUES(?,?,?)
            ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$name,$phone,$email]);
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
