<?php
declare(strict_types=1);

function testInvoices(PDO $db, int $actor): void
{
    check(!permitted('supervisor','payment') && permitted('manager','payment') && !permitted('manager','supplier'),'Billing permissions');
    $db->beginTransaction();
    try {
        $customer = insertId($db,'INSERT INTO customers(name) VALUES(?)',['Fixture '.bin2hex(random_bytes(8))]);
        $newOrder = fn()=>insertId($db,'INSERT INTO orders(customer_id,customer,product,units) VALUES(?,?,?,?)',
            [$customer,'Example & Co','maxi-bricks',100]);
        $id=$newOrder();
        query($db,'INSERT INTO order_pricing(order_id,selling_cents,transport_cents) VALUES(?,?,?)',[$id,1050,100]);
        $pricing = paymentOrder($db,$id);
        check($pricing['price']==='10.50' && $pricing['transport_cost']==='1.00','Carried order price and transport');
        check(brickPricing(['unit_price'=>'5','transport_cost'=>'6'])[2]===1100,'Transport added even above base price');
        check(invoiceTransportLine(['selling'=>1250,'transport'=>100,'price'=>1150])==='R12.50 less R1.00 transport per brick','Historical deduction');
        reject(fn()=>brickPricing(['unit_price'=>'5','transport_cost'=>'-1']));
        $supplierInput = ['supplier_name'=>'Supplier fixture','supplier_address'=>'Test street','vat_status'=>'registered','supplier_vat'=>'4000000000'];
        reject(fn()=>saveSupplier($db,['supplier_vat'=>'invalid']+$supplierInput));
        saveSupplier($db,$supplierInput);
        $user=['role'=>'admin'];
        $manager=true;
        $products=require __DIR__.'/../app/products.php';
        $page='orders';
        $offset=0;
        $data=dashboard($db,$page,0,true,filters:['pay'=>$id,'status'=>'unpaid','q'=>'#'.$id]);
        check($data['orders'][0]['id']===$id && $data['paymentOrder']['id']===$id,'Unpaid filter and payment form');
        ob_start();
        require __DIR__.'/../views/office/orders.php';
        $html=ob_get_clean();
        check(str_contains($html,'Confirm payment') && str_contains($html,'Record payment'),'Payment controls');
        $pay=['paid_on'=>date('Y-m-d'),'bill_units'=>'100','unit_price'=>'11.50','received'=>'1150.00','method'=>'eft',
            'reference'=>'TEST','supplier_version'=>(string)$data['supplier']['version'],'billing_address'=>'Test address'];
        reject(fn()=>recordPayment($db,$actor,$id,['received'=>'0']+$pay));
        reject(fn()=>recordPayment($db,$actor,$id,['bill_units'=>'5']+$pay));
        $before = periodProfit($db,$pay['paid_on'],$pay['paid_on']);
        reject(fn()=>recordPayment($db,$actor,$id,['unit_price'=>'10.50','transport_cost'=>'1.00','received'=>'1250']+$pay));
        $deposit = ['unit_price'=>'10.50','transport_cost'=>'1.00','received'=>'400.01']+$pay;
        recordPayment($db,$actor,$id,$deposit);
        reject(fn()=>recordPayment($db,$actor,$id,$deposit));
        $partial = dashboard($db,'orders',0,true,filters:['pay'=>$id,'status'=>'partpaid','q'=>'#'.$id]);
        $part = $partial['orders'][0];
        check(!$part['invoice_id'] && $part['received_cents']==40001 && $part['due_cents']==74999,'Partial balance');
        $history = customerHistory($db,$customer,0,false);
        check($history['summary']['paid']==40001 && count($history['payments'][$id])===1,'Partial history');
        $data = $partial;
        ob_start();
        require __DIR__.'/../views/office/orders.php';
        $html = ob_get_clean();
        check(str_contains($html,'R749.99') && str_contains($html,'Partially paid'),'Rendered balance');
        $next = ['last_payment'=>(string)$part['payment_id'],'unit_price'=>'1','reference'=>'FINAL']+$pay;
        reject(fn()=>recordPayment($db,$actor,$id,['received'=>'750.00']+$next));
        recordPayment($db,$actor,$id,['received'=>'749.99']+$next);
        check(count(orderPayments($db,$id))===2,'Two receipts');
        $after = periodProfit($db,$pay['paid_on'],$pay['paid_on']);
        check($after['sales']-$before['sales']===100000 && $after['vat']-$before['vat']===15000,'Paid sales exclude VAT');
        reject(fn()=>recordPayment($db,$actor,$id,$pay));
        check(paymentOrder($db,$id)['shipped']===0,'Payment leaves dispatch unchanged');
        saveSupplier($db,['vat_status'=>'unregistered','supplier_name'=>'New name']+$supplierInput);
        $invoice = query($db,'SELECT * FROM paid_invoices WHERE order_id=?',[$id])->fetch();
        check($invoice['total_cents']===115000 && $invoice['vat_cents']===15000,'VAT inclusive calculation');
        ob_start();
        require __DIR__.'/../views/office/invoice.php';
        $html=ob_get_clean();
        foreach (['Tax invoice','R150.00','R1,150.00','R1,000.00','Supplier fixture','Example &amp; Co','R0.00','R10.50 plus R1.00 transport per brick'] as $item) {
            check(str_contains($html,$item),'Invoice missing '.$item);
        }
        require_once __DIR__.'/../app/invoice-pdf.php';
        $pdf = invoicePdf($invoice);
        check(str_starts_with($pdf,'%PDF-1.4') && str_ends_with($pdf,"%%EOF\n"),'Downloadable invoice');
        $unpaidId = $newOrder();
        query($db,'UPDATE customers SET name=? WHERE id=?',['Renamed '.bin2hex(random_bytes(6)),$customer]);
        $history = dashboard($db,'customers',0,true,filters:['history'=>$customer]);
        check($history['summary']['orders']==2 && $history['summary']['invoices']==1 && $history['summary']['paid']==115000,'History totals after rename');
        check($history['orders'][0]['id']===$unpaidId && !$history['orders'][0]['invoice_id'],'Unpaid order has no invoice');
        check(!isset(dashboard($db,'customers',0,false,filters:['history'=>$customer])['historyCustomer']),'History restricted to management');
        $data = dashboard($db,'customers',0,true,filters:['history'=>$customer,'show'=>'invoices']);
        check(count($data['orders'])===1 && $data['orders'][0]['id']===$id,'Customer invoices filter');
        ob_start();
        require __DIR__.'/../views/office/customers.php';
        $historyHtml = ob_get_clean();
        check(str_contains($historyHtml,'invoice='.$invoice['order_id'].'&amp;download=pdf') && str_contains($historyHtml,'R1,150.00'),'History invoice link and amount');
        $id = $invoice['order_id'];
        $paid=dashboard($db,'orders',0,true,filters:['status'=>'paid','q'=>'#'.$id]);
        check($paid['orders'][0]['invoice_id']===$invoice['id'],'Paid filter');
        $other=$unpaidId;
        reject(fn()=>recordPayment($db,$actor,$other,$pay));
        recordPayment($db,$actor,$other,['supplier_version'=>(string)($pay['supplier_version']+1)]+$pay);
        $invoice=query($db,'SELECT * FROM paid_invoices WHERE order_id=?',[$other])->fetch();
        ob_start();
        require __DIR__.'/../views/office/invoice.php';
        $plain=ob_get_clean();
        check($invoice['vat_cents']===0 && !str_contains($plain,'Tax invoice'),'Unregistered supplier');
    } finally {
        $db->rollBack();
    }
}
