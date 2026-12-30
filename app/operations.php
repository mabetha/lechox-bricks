<?php
declare(strict_types=1);
require_once __DIR__.'/receipts.php';
require_once __DIR__.'/expenses.php';
require_once __DIR__.'/videos.php';
require_once __DIR__.'/invoices.php';
require_once __DIR__.'/quotations.php';
require_once __DIR__.'/usernames.php';
require_once __DIR__.'/purchasing.php';
require_once __DIR__.'/materials.php';
require_once __DIR__.'/employees.php';
require_once __DIR__.'/attendance.php';
require_once __DIR__.'/customers.php';
require_once __DIR__.'/stock.php';
require_once __DIR__.'/hourly.php';
require_once __DIR__.'/mixture-usage.php';

function permitted(string $role, string $action): bool
{
    return match ($action) {
        'hour_count', 'produce', 'dispatch', 'receive' => in_array($role, ['admin', 'manager', 'supervisor'], true),
        'expense_category', 'expense', 'void_expense', 'quote', 'accept_quote', 'decline_quote', 'payment', 'customer', 'attendance', 'employee', 'job_role', 'order', 'cancel', 'adjust', 'pricing', 'recalculate', 'selling', 'mixture', 'material_adjust' => in_array($role, ['admin', 'manager'], true),
        'supplier', 'create', 'toggle', 'reset', 'rename_user', 'save_video', 'delete_video' => $role === 'admin',
        default => false,
    };
}

function field(array $data, string $key, int $max = 150): string
{
    $value = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    if ($value === '' || strlen($value) > $max) {
        throw new DomainException("Please check the $key field.");
    }
    return $value;
}

function passwordHash(string $password): string
{
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Use a password of 12–72 bytes.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function createAccount(PDO $db, string $email, string $role, string $password, ?string $username = null): string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190
        || !in_array($role, ['admin', 'manager', 'supervisor'], true)) {
        throw new DomainException('Check the email and role.');
    }
    $username = staffUsername($username ?? defaultUsername($email));
    query($db, 'INSERT INTO users(email,username,role,password_hash) VALUES(?,?,?,?)',
        [$email, $username, $role, passwordHash($password)]);
    return $username;
}

function manageAccount(PDO $db, int $actor, string $action, array $data): string
{
    if ($action === 'create') {
        $email = field($data, 'email', 190);
        $role = field($data, 'role');
        $username = createAccount($db, $email, $role, $data['password'] ?? '', $data['username'] ?? null);
        return "$username ($role)";
    }
    $target = query($db, 'SELECT * FROM users WHERE id=? FOR UPDATE', [(int)field($data, 'user')])->fetch();
    if ($target && $action === 'rename_user') {
        $name = staffUsername(field($data, 'username', 48));
        if ($name === $target['username']) throw new DomainException('Enter a different username.');
        query($db, 'UPDATE users SET username=? WHERE id=?', [$name, $target['id']]);
        return $target['username'].' → '.$name;
    }
    if (!$target || $target['id'] == $actor) {
        throw new DomainException('Select another account.');
    }
    if ($action === 'reset') {
        query($db, 'UPDATE users SET password_hash=?,version=version+1 WHERE id=?',
            [passwordHash($data['password'] ?? ''), $target['id']]);
        return $target['username'];
    }
    query($db, 'UPDATE users SET active=NOT active,version=version+1 WHERE id=?', [$target['id']]);
    return $target['username'] . ($target['active'] ? ' disabled' : ' enabled');
}

function decimalInput(array $data, string $key, bool $allowZero = false, int $places = 2): string
{
    $value = trim((string)($data[$key] ?? ''));
    if (!preg_match("/^(?:[0-9]{1,6}(?:[.][0-9]{1,$places})?|[.][0-9]{1,$places})$/", $value)
        || (!$allowZero && (float)$value <= 0)) {
        $label = str_replace('_', ' ', $key);
        throw new DomainException("Check $label. Use up to $places decimal places.");
    }
    return $value;
}

function quantity(array $data, bool $signed): int
{
    $units = filter_var($data['units'] ?? '', FILTER_VALIDATE_INT);
    if (!$units || abs($units) > 100000000 || ($units < 0 && !$signed)) {
        throw new DomainException('Enter a valid whole number of units.');
    }
    return $units;
}

function openOrder(PDO $db, array $data): array
{
    $order = query($db, 'SELECT * FROM orders WHERE id=? FOR UPDATE', [(int)field($data, 'order')])->fetch();
    if (!$order || $order['cancelled'] || $order['shipped'] >= $order['units']) {
        throw new DomainException('This order is no longer open.');
    }
    return $order;
}

// Row locks serialize competing dispatches. History commits with the change.
function record(PDO $db, array $actor, string $action, array $data, array $files = []): ?array
{
    $db->beginTransaction();
    try {
        $user = query($db, 'SELECT id,role FROM users WHERE id=? AND active=TRUE AND version=? FOR UPDATE',
            [$actor['id'], $actor['version']])->fetch();
        if (!$user || !permitted($user['role'], $action)) {
            throw new DomainException('You do not have permission for this action.');
        }
        $product = $units = $orderId = $bags = $price = $productionDate = $productionHour = null;
        $rateId = $crusher = $sand = null;
        $mixtureId = $mixCount = null;
        $result = null;
        $entries = [];
        switch ($action) {
            case 'expense_category':
                $note = addExpenseCategory($db,$data);
                $result = ['category'=>$note];
                break;

            case 'expense':
            case 'void_expense':
                $note = recordExpense($db,(int)$user['id'],$action,$data,$files['receipt_photo'] ?? null);
                break;

            case 'hour_count':
                saveHourlyCounts($db, (int)$user['id'], $data);
                $db->commit();
                return null;

            case 'job_role':
                [$note, $result] = saveJobRole($db, $data);
                break;

            case 'attendance':
                $note = saveAttendance($db, (int)$user['id'], $data);
                break;

            case 'employee':
                $note = saveEmployee($db, $user['id'], $data);
                break;

            case 'receive':
            case 'material_adjust':
                $entries = materialEntry($db, $action, $data);
                $material = array_key_first($entries);
                $reference = field($data, $action === 'receive' ? 'reference' : 'reason');
                $note = ucfirst($material).' '.amount($entries[$material]['change']).' '.MATERIAL_UNITS[$material].' · '.$reference;
                break;

            case 'mixture':
                $note = field($data, 'name', 100);
                $optional = static fn(string $key) => ($data[$key] ?? '') === '' ? null : decimalInput($data, $key);
                $mixtureId = insertId($db, 'INSERT INTO mixtures
                    (name,cement_kg,sand_barrows,crusher_buckets,bucket_litres,bag_kg,barrow_litres,bucket_kg,actor)
                    VALUES(?,?,?,?,?,?,?,?,?)', [
                        $note, decimalInput($data, 'cement_kg'), decimalInput($data, 'sand_barrows', true),
                        decimalInput($data, 'crusher_buckets', true), decimalInput($data, 'bucket_litres'),
                        $optional('bag_kg'), $optional('barrow_litres'), $optional('bucket_kg'), $user['id'],
                    ]);
                break;

            case 'selling':
                $product = field($data, 'product', 80);
                $effective = field($data, 'effective_on', 10);
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $effective);
                if (!$date || $date->format('Y-m-d') !== $effective || $effective < '0001-01-01'
                    || $effective > date('Y-m-d')) {
                    throw new DomainException('Choose an effective date on or before today.');
                }
                $selling = decimalInput($data, 'selling_price');
                $transport = decimalInput($data + ['transport_cost'=>'0'],'transport_cost',true);
                brickPricing(['unit_price'=>$selling,'transport_cost'=>$transport]);
                if (!query($db, 'SELECT 1 FROM stock WHERE product=?', [$product])->fetchColumn()) {
                    throw new DomainException('Choose an existing product.');
                }
                query($db, 'INSERT INTO selling_prices(product,price,transport_cost,effective_on,actor) VALUES(?,?,?,?,?)',
                    [$product,$selling,$transport,$effective,$user['id']]);
                $note = "R$selling plus R$transport transport per unit from $effective";
                break;

            case 'recalculate':
                [$rateId, $note] = recalculateMaterials($db, $data);
                break;

            case 'pricing':
                $rateId = saveRates($db, $user['id'], $data);
                // Keep older forms open during the upgrade usable.
                if (isset($files['receipt_photo'])) saveReceipt($db,'pricing',$rateId,$files['receipt_photo']);
                foreach (PURCHASE_RECEIPT_MATERIALS as $material) {
                    $file = $files['receipt_'.$material] ?? null;
                    if ($file !== null) saveReceipt($db,'pricing',$rateId,$file,$material);
                }
                $note = "Saved price list #$rateId";
                break;

            case 'produce':
            case 'adjust':
                $product = field($data, 'product', 80);
                $units = quantity($data, $action === 'adjust');
                $note = field($data, $action === 'adjust' ? 'reason' : 'batch');
                if ($action === 'produce') {
                    $productionDate = field($data, 'production_date', 10);
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $productionDate);
                    if (!$date || $date->format('Y-m-d') !== $productionDate
                        || $productionDate < '0001-01-01' || $productionDate > date('Y-m-d')) {
                        throw new DomainException('Choose a valid production date on or before today.');
                    }
                    if (($data['production_hour'] ?? '') !== '') {
                        $hour = (string)$data['production_hour'];
                        if (!preg_match('/^(?:[01]?[0-9]|2[0-3])$/D', $hour)
                            || ($productionDate === date('Y-m-d') && (int)$hour > (int)date('G'))) {
                            throw new DomainException('Choose a production hour that has already started.');
                        }
                        $productionHour = (int)$hour;
                    }
                    $useRecipe = ($data['mixture_id'] ?? '') !== '';
                    $bags = decimalInput($data, 'cement_bags', false, $useRecipe ? 6 : 2);
                    if ($useRecipe) {
                        $mixtureId = filter_var($data['mixture_id'], FILTER_VALIDATE_INT);
                        $recipe = $mixtureId ? query($db, 'SELECT * FROM mixtures WHERE id=?', [$mixtureId])->fetch() : null;
                        if (!$recipe) throw new DomainException('Select a saved mixture.');
                        [$mixCount, $crusher, $sand] = mixtureUsage($recipe, $bags, $data);
                    } else {
                        $crusher = decimalInput($data, 'crusher_tonnes', true, 6);
                        $sand = decimalInput($data, 'sand_volume', true, 6);
                    }
                    $rates = currentRates($db);
                    if ($rates) {
                        if ((string)$rates['id'] !== (string)($data['rate_id'] ?? '')) {
                            throw new DomainException('Purchasing prices changed. Review the new rates before saving.');
                        }
                        $rateId = $rates['id'];
                        $price = $rates['bag_price'];
                    } else {
                        $price = decimalInput($data, 'bag_price');
                    }
                    $entries = [
                        'cement'=>['change'=>'-'.$bags],
                        'crusher'=>['change'=>'-'.$crusher],
                        'sand'=>['change'=>'-'.$sand],
                    ];
                }
                changeStock($db, $product, $units);
                break;

            case 'quote':
                $quoteId = issueQuotation($db,(int)$user['id'],$data);
                $note = quotationNumber($quoteId);
                $result = ['quotation'=>$quoteId];
                break;

            case 'accept_quote':
            case 'decline_quote':
                $quoteId = filter_var($data['quotation'] ?? '',FILTER_VALIDATE_INT);
                if (!$quoteId) throw new DomainException('Select a quotation.');
                $orderId = resolveQuotation($db,$quoteId,$action === 'accept_quote');
                $note = quotationNumber($quoteId);
                $result = ['order'=>$orderId];
                break;

            case 'supplier':
                $note = saveSupplier($db,$data);
                break;

            case 'payment':
                $orderId = filter_var($data['order'] ?? null,FILTER_VALIDATE_INT);
                if (!$orderId) throw new DomainException('Choose an order.');
                $note = recordPayment($db,(int)$user['id'],$orderId,$data);
                $result = ['settled'=>(bool)query($db,'SELECT id FROM paid_invoices WHERE order_id=?',[$orderId])->fetchColumn(),'message'=>$note];
                break;

            case 'customer':
                $note = saveCustomer($db, $data, ($data['customer_id'] ?? '') !== '')['name'];
                break;

            case 'order':
                $product = field($data, 'product', 80);
                $units = quantity($data, false);
                $customer = orderCustomer($db, $data);
                $note = $customer['name'];
                if (!query($db, 'SELECT 1 FROM stock WHERE product=?', [$product])->fetchColumn()) {
                    throw new DomainException('Choose an existing product.');
                }
                $orderId = insertId($db, 'INSERT INTO orders(customer_id,customer,product,units) VALUES(?,?,?,?)',
                    [$customer['id'], $note, $product, $units]);
                if (isset($data['unit_price']) || isset($data['transport_cost'])) {
                    [$selling,$transport] = brickPricing($data);
                    query($db,'INSERT INTO order_pricing(order_id,selling_cents,transport_cents) VALUES(?,?,?)',
                        [$orderId,$selling,$transport]);
                }
                break;

            case 'cancel':
            case 'dispatch':
                $order = openOrder($db, $data);
                $orderId = $order['id'];
                $product = $order['product'];
                if ($action === 'cancel') {
                    if (query($db,'SELECT id FROM paid_invoices WHERE order_id=? UNION ALL SELECT id FROM order_payments WHERE order_id=?',[$orderId,$orderId])->fetchColumn()) {
                        throw new DomainException('This order has payments and cannot be cancelled.');
                    }
                    $note = field($data, 'reason');
                    query($db, 'UPDATE orders SET cancelled=TRUE WHERE id=?', [$orderId]);
                    break;
                }
                $units = quantity($data, false);
                if ($units > $order['units'] - $order['shipped']) {
                    throw new DomainException('Quantity exceeds the remaining order.');
                }
                $note = field($data, 'reference');
                changeStock($db, $product, -$units);
                query($db, 'UPDATE orders SET shipped=shipped+? WHERE id=?', [$units, $orderId]);
                break;

            case 'save_video':
            case 'delete_video':
                $note = manageVideo($db, $action, $data);
                break;

            case 'create':
            case 'rename_user':
            case 'toggle':
            case 'reset':
                $note = manageAccount($db, $user['id'], $action, $data);
                break;
        }
        $activityId = insertId($db, 'INSERT INTO activity(actor,action,product,units,order_id,note,cement_bags,bag_price,production_date,
            rate_id,crusher_tonnes,sand_volume,mixture_id,mix_count,production_hour) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$user['id'], $action, $product, $units, $orderId, $note, $bags, $price, $productionDate, $rateId, $crusher, $sand,
             $mixtureId, $mixCount, $productionHour]);
        postMaterials($db, $activityId, $entries);
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
