<?php
declare(strict_types=1);

const PAYMENT_METHODS = ['eft'=>'EFT','cash'=>'Cash','card'=>'Card','other'=>'Other'];
const STANDARD_VAT = 15;

function includedVat(int $total, int $rate): int
{
    return intdiv($total*$rate+intdiv(100+$rate,2),100+$rate);
}

function invoiceRand(int $cents): string
{
    return 'R'.number_format(intdiv($cents,100)).'.'.sprintf('%02d',$cents%100);
}

function invoiceNumber(int $id): string
{
    return sprintf('LB-%06d',$id);
}

function vatNumber(array $data, string $key): string
{
    $number = field($data,$key,10);
    if (!preg_match('/^4[0-9]{9}$/D',$number)) throw new DomainException('Enter a 10-digit South African VAT number starting with 4.');
    return $number;
}

function saveSupplier(PDO $db, array $data): string
{
    $vat = match ($data['vat_status'] ?? '') {
        'registered'=>vatNumber($data,'supplier_vat'),
        'unregistered'=>null,
        default=>throw new DomainException('Select the business VAT status.'),
    };
    query($db,'INSERT INTO invoice_supplier(id,name,address,vat_number) VALUES(1,?,?,?)
        ON DUPLICATE KEY UPDATE name=VALUES(name),address=VALUES(address),vat_number=VALUES(vat_number),version=version+1',
        [field($data,'supplier_name'),field($data,'supplier_address',400),$vat]);
    return 'Invoice details updated';
}

function brickPricing(array $data): array
{
    $selling = (int)round((float)decimalInput($data,'unit_price')*100);
    $transport = (int)round((float)decimalInput($data + ['transport_cost'=>'0'],'transport_cost',true)*100);
    if ($selling + $transport > 99999999) throw new DomainException('Price including transport cannot exceed R999,999.99 per unit.');
    return [$selling,$transport,$selling+$transport];
}

// Existing invoices retain the original calculation captured at payment.
function invoiceTransportLine(array $bill): string
{
    $operator = $bill['price'] < $bill['selling'] ? ' less ' : ' plus ';
    return invoiceRand($bill['selling']).$operator.invoiceRand($bill['transport']).' transport per brick';
}

function paymentOrder(PDO $db, int $id): ?array
{
    return query($db,"SELECT o.*, (SELECT id FROM paid_invoices WHERE order_id=o.id) invoice_id, CONCAT_WS(', ',NULLIF(c.address_line2,''),NULLIF(c.address_line1,'')) AS address,
        q.id quotation_id, CAST(COALESCE(r.transport_cents,0)/100 AS DECIMAL(8,2)) transport_cost,
        COALESCE(CAST(r.selling_cents/100 AS DECIMAL(8,2)),q.unit_price,(SELECT price FROM selling_prices p WHERE p.product=o.product AND p.effective_on<=DATE(o.created_at)
         ORDER BY effective_on DESC,id DESC LIMIT 1)) AS price
        FROM orders o LEFT JOIN order_pricing r ON r.order_id=o.id LEFT JOIN quotations q ON q.order_id=o.id JOIN customers c ON c.id=o.customer_id WHERE o.id=?",[$id])->fetch() ?: null;
}

function recordPayment(PDO $db, int $actor, int $orderId, array $data): string
{
    $order = query($db,'SELECT * FROM orders WHERE id=? FOR UPDATE',[$orderId])->fetch();
    if (!$order) throw new DomainException('Order not found.');
    if (query($db,'SELECT id FROM paid_invoices WHERE order_id=?',[$orderId])->fetchColumn()) {
        throw new DomainException('Payment already recorded. Open the existing invoice.');
    }
    $units = $order['cancelled'] ? $order['shipped'] : $order['units'];
    if (!$units || (string)$units !== ($data['bill_units'] ?? '')) throw new DomainException('Check the outstanding order before recording payment.');
    $supplier = $db->query('SELECT * FROM invoice_supplier WHERE id=1 FOR UPDATE')->fetch();
    if (!$supplier || (string)$supplier['version'] !== ($data['supplier_version'] ?? '')) {
        throw new DomainException('Confirm the current supplier details before taking payment.');
    }
    $paid = field($data,'paid_on',10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d',$paid);
    if (!$date || $date->format('Y-m-d') !== $paid || $paid < substr($order['created_at'],0,10) || $paid > date('Y-m-d')) {
        throw new DomainException('Choose a payment date between the order date and today.');
    }
    $method = field($data,'method');
    if (!isset(PAYMENT_METHODS[$method])) throw new DomainException('Choose a payment method.');
    if (!isset($data['transport_cost'])) {
        $saved = query($db,'SELECT transport_cents FROM order_pricing WHERE order_id=?',[$orderId])->fetchColumn();
        $data['transport_cost'] = number_format((int)$saved/100,2,'.','');
    }
    [$selling,$transport,$price] = brickPricing($data);
    $total = $price*$units;
    $received = field($data,'received',18);
    if (!preg_match('/^([0-9]{1,14})(?:\.([0-9]{1,2}))?$/D',$received,$parts)
        || (int)$parts[1]*100+(int)str_pad($parts[2]??'',2,'0') !== $total) {
        throw new DomainException('The payment must cover the full invoice total of '.invoiceRand($total).'.');
    }
    $vatRate = $supplier['vat_number'] ? STANDARD_VAT : 0;
    $vat = includedVat($total,$vatRate);
    $products = require __DIR__.'/products.php';
    $snapshot = [
        'supplier'=>$supplier, 'customer'=>$order['customer'], 'address'=>field($data,'billing_address',400),
        'customer_vat'=>trim($data['customer_vat']??'')!=='' ? vatNumber($data,'customer_vat') : null,
        'product'=>$products[$order['product']]['name'] ?? $order['product'],
        'selling'=>$selling, 'transport'=>$transport, 'units'=>$units, 'price'=>$price, 'vat_rate'=>$vatRate,
    ];
    $id = insertId($db,'INSERT INTO paid_invoices(order_id,paid_on,method,reference,total_cents,vat_cents,snapshot,actor)
        VALUES(?,?,?,?,?,?,?,?)',[$orderId,$paid,$method,field($data,'reference'),$total,$vat,json_encode($snapshot,JSON_THROW_ON_ERROR),$actor]);
    return invoiceNumber($id).' · '.invoiceRand($total).' paid';
}
