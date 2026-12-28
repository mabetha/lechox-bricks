<?php
declare(strict_types=1);

// Session-only fixtures isolate the price history and stock balances.
function testOverviewValues(PDO $db): void
{
    $stock = [
        ['product'=>'brick','finished'=>80,'curing'=>20,'pending'=>30],
        ['product'=>'paver','finished'=>0,'curing'=>15,'pending'=>0],
        ['product'=>'empty','finished'=>0,'curing'=>0,'pending'=>0],
    ];
    $prices = ['brick'=>['price'=>'3.25'],'paver'=>['price'=>'4.50']];
    $values = productStockValues($stock,$prices);
    check($values['finished']===26000 && $values['curing']===13250 && $values['total']===39250,
        'All available and curing products valued once, including undelivered orders');
    $stock[0]['finished']-=10;
    check(productStockValues($stock,$prices)['total']===36000,'Dispatched products excluded');
    unset($prices['paver']);
    $partial = productStockValues($stock,$prices);
    check($partial['total']===null && $partial['curing']===null && $partial['finished']===22750,'Missing prices affect only stocked categories');
    $db->exec('CREATE TEMPORARY TABLE activity (action VARCHAR(32),product VARCHAR(80),production_date DATE,created_at DATETIME,units INT)');
    $db->exec('CREATE TEMPORARY TABLE selling_prices (id INT,product VARCHAR(80),price DECIMAL(8,2),transport_cost DECIMAL(8,2),effective_on DATE)');
    $db->exec('CREATE TEMPORARY TABLE material_stock (material VARCHAR(16),balance DECIMAL(20,6))');
    $db->exec('CREATE TEMPORARY TABLE purchase_rates (id INT,bag_price DECIMAL(8,2),crusher_price DECIMAL(8,2),
        transport_price DECIMAL(8,2),load_tonnes DECIMAL(8,2),sand_price DECIMAL(8,2),sieve_loss DECIMAL(5,2))');
    try {
        $db->exec("INSERT INTO material_stock VALUES ('cement',0),('crusher',0),('sand',0)");
        check(materialStockValues($db)['sand']['total_value']==='0.00','Empty stock needs no price');
        $db->exec("UPDATE material_stock SET balance=CASE material WHEN 'cement' THEN 2.5 WHEN 'crusher' THEN 2 ELSE 4.9 END");
        check(materialStockValues($db)['sand']['total_value']===null,'Unpriced materials prevent partial totals');
        $db->exec('INSERT INTO purchase_rates VALUES (1,50,100,0,1,100,0),(2,100,200,600,10,980,2)');
        $values = materialStockValues($db);
        check($values['cement']['stock_value']==='250.00' && $values['crusher']['stock_value']==='520.00'
            && $values['sand']['stock_value']==='490.00' && $values['sand']['total_value']==='1260.00','Replacement cost by material');
        $db->exec("INSERT INTO activity VALUES ('produce','brick','2026-01-01','2026-01-02',100),
            ('produce','brick',NULL,'2026-01-02',50),('dispatch','brick',NULL,'2026-01-02',20)");
        $db->exec("INSERT INTO selling_prices VALUES(1,'brick',5.00,0.50,'2026-01-02')");
        check(outputValue($db,'2026-01-01','2026-01-02')===null,'Unpriced output prevents partial totals');
        $db->exec("INSERT INTO selling_prices VALUES(2,'brick',3.25,0,'2026-01-01')");
        check(outputValue($db,'2026-01-01','2026-01-02')==='600.00','Selling prices follow work dates');
        check((float)outputValue($db,'2026-01-03','2026-01-04')===0.0,'Empty period');
    } finally {
        $db->exec('DROP TEMPORARY TABLE activity,selling_prices,material_stock,purchase_rates');
    }
}
