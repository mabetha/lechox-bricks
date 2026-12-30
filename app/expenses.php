<?php
declare(strict_types=1);

function addExpenseCategory(PDO $db, array $data): string
{
    $name = trim(preg_replace('/\s+/u',' ',field($data,'category',240)) ?? '');
    if (!preg_match('/^.{1,60}$/uD',$name)) throw new DomainException('Enter a category name of up to 60 characters.');
    try {
        query($db,'INSERT INTO expense_categories (name) VALUES (?)',[$name]);
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) !== 1062) throw $error;
        throw new DomainException('That expense category already exists.');
    }
    return $name;
}

function recordExpense(PDO $db, int $actor, string $action, array $data, ?array $photo = null): string
{
    if ($action === 'void_expense') {
        $id = filter_var(field($data,'expense_id'),FILTER_VALIDATE_INT);
        $reason = field($data,'reason');
        if (!$id || !query($db,'UPDATE yard_expenses SET void_reason=? WHERE id=? AND void_reason IS NULL',
            [$reason,$id])->rowCount()) throw new DomainException('This expense is unavailable or already voided.');
        return "#$id · $reason";
    }
    $paid = field($data,'paid_on',10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$paid);
    if (!$date || $date->format('Y-m-d') !== $paid || $paid < '1000-01-01' || $paid > date('Y-m-d')) {
        throw new DomainException('Choose a valid payment date up to today.');
    }
    $category = query($db,'SELECT name FROM expense_categories WHERE name=?',[field($data,'category',240)])->fetchColumn();
    $method = field($data,'method');
    $type = field($data,'treatment');
    if ($category === false || !isset(PAYMENT_METHODS[$method])
        || !in_array($type,['overhead','tracking'],true)) throw new DomainException('Check the expense options.');
    if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D',field($data,'amount'),$parts)) {
        throw new DomainException('Enter a rand amount with up to two decimal places.');
    }
    $amount = (int)$parts[1]*100 + (int)str_pad($parts[2] ?? '',2,'0');
    if (!$amount) throw new DomainException('Enter an amount above zero.');
    $receipt = trim($data['receipt'] ?? '') === '' ? '' : field($data,'receipt',80);
    $id = insertId($db,'INSERT INTO yard_expenses
        (paid_on,category,description,payee,method,receipt,amount_cents,overhead,actor) VALUES(?,?,?,?,?,?,?,?,?)',
        [$paid,$category,field($data,'description',200),field($data,'payee',120),$method,$receipt,$amount,(int)($type==='overhead'),$actor]);
    if ($photo !== null) saveReceipt($db,'expense',$id,$photo);
    return "#$id · $paid · $category · ".invoiceRand($amount);
}

function expenseRegister(PDO $db, array $range): array
{
    $expenses = query($db,'SELECT x.*,u.username,r.expense_id AS receipt_id,r.mime_type AS receipt_type
        FROM yard_expenses x JOIN users u ON u.id=x.actor
        LEFT JOIN expense_receipts r ON r.expense_id=x.id
        WHERE paid_on BETWEEN ? AND ? ORDER BY paid_on DESC,id DESC',[$range['from'],$range['to']])->fetchAll();
    $categories = [];
    $overheads = 0;
    foreach ($expenses as $row) {
        if ($row['void_reason'] !== null) continue;
        $key = $row['category'];
        $categories[$key] = ($categories[$key] ?? 0) + $row['amount_cents'];
        if ($row['overhead']) $overheads += $row['amount_cents'];
    }
    arsort($categories);
    $options = $db->query('SELECT name FROM expense_categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    return compact('options','range','expenses','categories','overheads');
}
