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
