<?php
declare(strict_types=1);

function quotationNumber(int $id): string
{
    return sprintf('QT-%06d',$id);
}

function quotationStatus(array $quote): string
{
    return match (true) {
        (bool)$quote['order_id'] => 'Converted',
        (bool)$quote['declined'] => 'Declined',
        $quote['valid_until'] < date('Y-m-d') => 'Expired',
        default => 'Open',
    };
}

function issueQuotation(PDO $db, int $actor, array $data): int
{
    $customer = query($db,'SELECT * FROM customers WHERE id=? FOR UPDATE',[customerId($data)])->fetch();
    if (!$customer) throw new DomainException('Select a customer.');
    $supplier = $db->query('SELECT * FROM invoice_supplier WHERE id=1 FOR UPDATE')->fetch();
    if (!$supplier || (string)$supplier['version'] !== ($data['supplier_version'] ?? '')) {
        throw new DomainException('Review the current invoice settings before issuing a quotation.');
    }
    $products = require __DIR__.'/products.php';
    $product = field($data,'product',80);
    if (!isset($products[$product]) || !query($db,'SELECT 1 FROM stock WHERE product=?',[$product])->fetchColumn()) {
        throw new DomainException('Select an available product.');
    }
    $expires = field($data,'valid_until',10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$expires);
    if (!$date || $date->format('Y-m-d') !== $expires || $expires < date('Y-m-d')) {
        throw new DomainException('Choose a valid expiry date from today onwards.');
    }
    $terms = trim($data['terms'] ?? '');
    if (strlen($terms)>400) throw new DomainException('Shorten the quotation terms.');
    $units = quantity($data,false);
    $price = decimalInput($data,'unit_price');
    $priceCents = (int)round((float)$price*100);
    $total = $priceCents*$units;
    $rate = $supplier['vat_number'] ? STANDARD_VAT : 0;
    $snapshot = [
        'supplier'=>$supplier,'customer'=>$customer['name'],'customer_vat'=>null,
        'address'=>implode(', ',array_filter([$customer['address_line2'],$customer['address_line1'],$customer['phone']], 'strlen')),
        'product'=>$products[$product]['name'],'units'=>$units,'price'=>$priceCents,'vat_rate'=>$rate,'terms'=>$terms,
    ];
    return insertId($db,'INSERT INTO quotations(customer_id,product,units,unit_price,valid_until,total_cents,vat_cents,snapshot,actor)
        VALUES(?,?,?,?,?,?,?,?,?)',[$customer['id'],$product,$units,$price,$expires,$total,includedVat($total,$rate),
            json_encode($snapshot,JSON_THROW_ON_ERROR),$actor]);
}

// Called inside record() so conversion and its activity entry commit together.
function resolveQuotation(PDO $db, int $id, bool $accept): ?int
{
    $quote = query($db,'SELECT * FROM quotations WHERE id=? FOR UPDATE',[$id])->fetch();
    if (!$quote || quotationStatus($quote)!=='Open') throw new DomainException('This quotation is no longer open.');
    if (!$accept) {
        query($db,'UPDATE quotations SET declined=1 WHERE id=?',[$id]);
        return null;
    }
    $bill = json_decode($quote['snapshot'],true,8,JSON_THROW_ON_ERROR);
    $order = insertId($db,'INSERT INTO orders(customer_id,customer,product,units) VALUES(?,?,?,?)',
        [$quote['customer_id'],$bill['customer'],$quote['product'],$quote['units']]);
    query($db,'UPDATE quotations SET order_id=? WHERE id=?',[$order,$id]);
    return $order;
}

function quotationRegister(PDO $db, int $offset, array $filters): array
{
    $id = filter_var($filters['customer'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 0;
    $rows = query($db,'SELECT * FROM quotations '.($id ? 'WHERE customer_id=? ' : '').'ORDER BY id DESC LIMIT 26 OFFSET ?',
        $id ? [$id,$offset] : [$offset])->fetchAll();
    return [
        'quotes'=>$rows,'customerId'=>$id,
        'customers'=>$db->query('SELECT id,name,phone FROM customers ORDER BY name,id')->fetchAll(),
        'supplier'=>$db->query('SELECT * FROM invoice_supplier WHERE id=1')->fetch(),
        'prices'=>$db->query('SELECT s.product,(SELECT price+transport_cost FROM selling_prices p WHERE p.product=s.product
            AND effective_on<=CURRENT_DATE ORDER BY effective_on DESC,id DESC LIMIT 1) FROM stock s')->fetchAll(PDO::FETCH_KEY_PAIR),
    ];
}
