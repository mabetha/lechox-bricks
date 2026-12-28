<?php
declare(strict_types=1);

function testQuotations(PDO $db, int $actor): void
{
    require_once __DIR__.'/../app/invoice-pdf.php';
    foreach (['quote','accept_quote','decline_quote'] as $action) {
        check(permitted('manager',$action) && permitted('admin',$action) && !permitted('supervisor',$action),'Quotation permissions');
    }
    $db->beginTransaction();
    try {
        $fixtureCustomerId = insertId($db,'INSERT INTO customers(name,phone) VALUES(?,?)',['Example & Co '.bin2hex(random_bytes(5)),'0123456789']);
        saveSupplier($db,['supplier_name'=>'Test Supplier','supplier_address'=>'Test Street','vat_status'=>'registered','supplier_vat'=>'4000000000']);
        $input = ['customer_id'=>$fixtureCustomerId,'product'=>'maxi-bricks','units'=>'100','unit_price'=>'11.50',
            'terms'=>'Collect at yard','valid_until'=>date('Y-m-d',strtotime('+14 days')),
            'supplier_version'=>(string)$db->query('SELECT version FROM invoice_supplier WHERE id=1')->fetchColumn()];
        reject(fn()=>issueQuotation($db,$actor,['valid_until'=>date('Y-m-d',strtotime('yesterday'))]+$input));
        reject(fn()=>issueQuotation($db,$actor,['unit_price'=>'0']+$input));
        $quoteId = issueQuotation($db,$actor,$input);
        check(!query($db,'SELECT 1 FROM orders WHERE customer_id=?',[$fixtureCustomerId])->fetchColumn(),'Quotation does not create an order');
        $data = dashboard($db,'quotations',0,true,filters:['customer'=>$fixtureCustomerId]);
        $invoice = $data['quotes'][0];
        check(count($data['quotes'])===1 && $invoice['vat_cents']===15000 && $invoice['total_cents']===115000,'VAT inclusive quotation');
        $page='quotations';
        $offset=0;
        $products=require __DIR__.'/../app/products.php';
        ob_start();
        require __DIR__.'/../views/office/quotations.php';
        $html=ob_get_clean();
        check(str_contains($html,'Accept &amp; create order') && str_contains($html,'Example &amp; Co'),'Register and decision');
        ob_start();
        require __DIR__.'/../views/office/invoice.php';
        $html=ob_get_clean();
        check(str_contains($html,'Collect at yard') && !str_contains($html,'Paid in full') && !str_contains($html,'Tax invoice'),'Quotation document');
        check(str_starts_with(invoicePdf($invoice),'%PDF-'),'PDF quotation');
        $order = resolveQuotation($db,$quoteId,true);
        $sale = paymentOrder($db,$order);
        check($sale['price']==='11.50' && !$sale['invoice_id'] && !$sale['shipped'] && $sale['units']==100,'Quoted price and unpaid order');
        reject(fn()=>resolveQuotation($db,$quoteId,true));
        $declined = issueQuotation($db,$actor,$input);
        resolveQuotation($db,$declined,false);
        reject(fn()=>resolveQuotation($db,$declined,true));
        $expired = issueQuotation($db,$actor,$input);
        query($db,'UPDATE quotations SET valid_until=CURRENT_DATE - INTERVAL 1 DAY WHERE id=?',[$expired]);
        reject(fn()=>resolveQuotation($db,$expired,true));
        check((int)query($db,'SELECT COUNT(*) FROM orders WHERE customer_id=?',[$fixtureCustomerId])->fetchColumn()===1,'Single conversion');
    } finally {
        $db->rollBack();
    }
}
