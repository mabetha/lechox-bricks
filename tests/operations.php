<?php
declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['common','db','operations','dashboard','session','navigation'] as $file) require "$root/app/$file.php";
$products = require "$root/app/products.php";
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
function reject(callable $operation): void
{
    try {
        $operation();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Expected rejection');
}

$db = database();
// Only a fresh, isolated test database may receive fixtures.
check($db->query('SELECT DATABASE()')->fetchColumn()==='lechox_test', 'Use compose.test.yaml');
check(!$db->query('SHOW TABLES')->fetchColumn(), 'Tests require an empty test database');
$db->exec("CREATE TEMPORARY TABLE users (id INT PRIMARY KEY, email VARCHAR(190)) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$db->exec("INSERT INTO users VALUES (1,'sam@example.com'),(2,'Sam@example.net')");
setupUsernames($db);
setupUsernames($db);
check($db->query('SELECT username FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)===['sam','Sam-2'],'Unique names across domains');
$db->exec('DROP TEMPORARY TABLE users');
$db->exec(file_get_contents("$root/app/schema.sql"));
$db->exec("INSERT INTO stock(product) VALUES ('maxi-bricks')");
$password = bin2hex(random_bytes(12));
createAccount($db, 'admin@example.com', 'admin', $password);
$admin = $db->query('SELECT * FROM users')->fetch();
foreach (['manager','supervisor'] as $role) {
    record($db,$admin,'create',['email'=>"$role@example.com",'role'=>$role,'password'=>$password]);
}
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
session_start();
reject(fn()=>login($db,'supervisor@example.com','incorrect'));
login($db,'Supervisor@example.com',$password);
$supervisor = currentUser($db);
$managerUser = $db->query("SELECT * FROM users WHERE role='manager'")->fetch();
check($supervisor['username']==='supervisor','Default staff username');
reject(fn()=>record($db,$supervisor,'rename_user',['user'=>(string)$admin['id'],'username'=>'other']));
reject(fn()=>record($db,$admin,'rename_user',['user'=>(string)$admin['id'],'username'=>'invalid@example.com']));
record($db,$admin,'rename_user',['user'=>(string)$admin['id'],'username'=>'YardLead']);
$admin = $db->query("SELECT * FROM users WHERE role='admin'")->fetch();
$history = dashboard($db,'history',0,true)['history'];
check($history[0]['username']==='YardLead' && $history[0]['note']==='admin → YardLead','Username change audit');
check($history[1]['username']==='YardLead' && $history[1]['note']==='supervisor (supervisor)','Account audit uses usernames');
$entry = ['product'=>'maxi-bricks','units'=>100,'batch'=>'B1','crusher_tonnes'=>'0','sand_volume'=>'0','production_date'=>date('Y-m-d'),'cement_bags'=>'2.50','bag_price'=>'89.95','customer'=>'A & B','phone'=>'0123456780','address_line1'=>'Jamela','address_line2'=>'Stand 3'];
$delivery = ['loads'=>'2','per_load'=>'10','reference'=>'Truck 1','loss_pct'=>'2'];
reject(fn()=>record($db,$supervisor,'produce',$entry));
reject(fn()=>record($db,$supervisor,'receive',['material'=>'sand','loads'=>'-1']+$delivery));
reject(fn()=>record($db,$supervisor,'material_adjust',['material'=>'cement','direction'=>'add','amount'=>'1','reason'=>'Test']));
foreach (MATERIAL_UNITS as $material=>$unit) {
    record($db,$supervisor,'receive',['material'=>$material]+$delivery);
}
$initial = materialBalances($db);
check($initial['sand']==='19.600000' && $initial['crusher']==20 && $initial['cement']==20,'Truck quantities');
reject(fn()=>record($db,$supervisor,'produce',['crusher_tonnes'=>'1','sand_volume'=>'20']+$entry));
check(materialBalances($db)===$initial && $db->query('SELECT units FROM stock')->fetchColumn()==0,'Shortage rollback');
check($db->query('SELECT count(*) FROM material_movements')->fetchColumn()==3,'No partial movements');
record($db,$managerUser,'material_adjust',['material'=>'cement','direction'=>'add','amount'=>'10','reason'=>'Opening count']);
record($db,$managerUser,'material_adjust',['material'=>'cement','direction'=>'remove','amount'=>'1','reason'=>'Damage']);
check(materialBalances($db)['cement']==29,'Corrections');
reject(fn()=>record($db,$supervisor,'order',$entry));
reject(fn()=>record($db,$supervisor,'adjust',$entry+['reason'=>'count']));
reject(fn()=>record($db,$managerUser,'toggle',['user'=>(string)$admin['id']]));
foreach (['0', '-1', '1.999', 'abc', ''] as $invalid) {
    reject(fn()=>record($db,$supervisor,'produce',['cement_bags'=>$invalid]+$entry));
    reject(fn()=>record($db,$supervisor,'produce',['bag_price'=>$invalid]+$entry));
}
reject(fn()=>record($db,$supervisor,'produce',['units'=>0]+$entry));
foreach (['', '2025-02-29', date('Y-m-d', strtotime('tomorrow'))] as $invalidDate) {
    reject(fn()=>record($db,$supervisor,'produce',['production_date'=>$invalidDate]+$entry));
}
foreach (['24','-1','9:30'] as $invalidHour) {
    reject(fn()=>record($db,$supervisor,'produce',['production_hour'=>$invalidHour]+$entry));
}
record($db,$supervisor,'produce',['production_hour'=>'0']+$entry);
$hourReport = dashboard($db,'yard',0,false);
check($hourReport['hourly'] === [0=>['maxi-bricks'=>100]] && $hourReport['untimed']===0,'Midnight production');
check(!dashboard($db,'yard',0,false,date('Y-m-d',strtotime('yesterday')))['hourly'],'Hourly date filter');
$batch = dashboard($db,'yard',0,false)['batches'][0];
check($batch['cement_total']==='224.88' && $batch['cost_per_unit']==='2.2488','Fractional bags and unit cost');
record($db,$managerUser,'order',['units'=>125,'unit_price'=>'5.00','transport_cost'=>'0.50']+$entry);
$pricing = paymentOrder($db,1);
check($pricing['price']==='5.00' && $pricing['transport_cost']==='0.50','Order pricing saved');
$dispatch = ['order'=>'1','reference'=>'D1'];
check($batch['curing'] && dashboard($db,'overview',0,true)['totals']['produce']==100,'New production starts curing');
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>1]+$dispatch));
reject(fn()=>record($db,$managerUser,'adjust',['units'=>-1,'reason'=>'Count']+$entry));
$db->exec("UPDATE activity SET production_date=CURRENT_DATE - INTERVAL 6 DAY WHERE action='produce'");
$curing = dashboard($db,'orders',0,true);
check($curing['stock'][0]['curing']==100 && $curing['orders'][0]['available']==0,'Still curing after six days');
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>1]+$dispatch));
$db->exec("UPDATE activity SET production_date=CURRENT_DATE - INTERVAL 7 DAY WHERE action='produce'");
$ready = dashboard($db,'yard',0,true);
$week = productionSeries($db,7);
$month = productionSeries($db,30);
check(count($week)===7 && array_sum($week)===0,'Week excludes production seven days ago');
check(count($month)===30 && array_sum($month)===100 && $month[date('Y-m-d',strtotime('-7 days'))]==100,'Month uses production date');
check(!$ready['batches'][0]['curing'] && $ready['stock'][0]['finished']==100,'Ready on day seven');
record($db,$supervisor,'dispatch',['units'=>50]+$dispatch);
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>51]+$dispatch));
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>-1]+$dispatch));
$summary = dashboard($db,'overview',0,true);
check($summary['stockValues']===dashboard($db,'overview',0,true,null,30)['stockValues'],'Stock valuation independent of chart period');
$partial = dashboard($db,'orders',0,false,filters:['status'=>'partial','q'=>'#1']);
check(count($partial['orders'])===1 && $partial['dispatchable']===50 && $partial['pendingUnits']===75,'Partial dispatch summary');
check($summary['stock'][0]['units'] == 50 && $summary['stock'][0]['pending'] == 75,'Partial dispatch rollback');
check($summary['totals']['produce']===0 && $summary['totals']['dispatch'] == 50,'Daily totals');
record($db,$managerUser,'adjust',['units'=>40,'reason'=>'Opening balance']+$entry);
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>76]+$dispatch));
record($db,$supervisor,'dispatch',['units'=>75]+$dispatch);
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>1]+$dispatch));
record($db,$managerUser,'order',$entry);
record($db,$managerUser,'cancel',['order'=>'2','reason'=>'Cancelled by customer']);
reject(fn()=>record($db,$supervisor,'dispatch',['units'=>1,'order'=>'2']+$dispatch));
check(dashboard($db,'overview',0,true)['open']==0,'Closed orders');
check($db->query('SELECT units FROM stock')->fetchColumn()==15,'Stock balance');
record($db,$managerUser,'order',$entry);
$clients = dashboard($db,'customers',0,true)['customers'];
check($clients[0]['address_line1']==='Jamela' && $clients[0]['address_line2']==='Stand 3','Order customer address');
reject(fn()=>record($db,$managerUser,'customer',['customer'=>'No phone']));
reject(fn()=>record($db,$managerUser,'order',['phone'=>'  ']+$entry));
reject(fn()=>record($db,$managerUser,'customer',['address_line1'=>'Unknown']+$entry));
check(count($clients)===1 && (int)$clients[0]['order_count']===3,'Reuse exact customer details');
check(!isset(dashboard($db,'orders',0,false)['customers']),'Private contacts');
reject(fn()=>record($db,$supervisor,'customer',$entry));
reject(fn()=>record($db,$managerUser,'order',['customer_id'=>'99999']+$entry));
reject(fn()=>record($db,$managerUser,'order',['customer'=>'Draft','product'=>'missing']+$entry));
check(count(dashboard($db,'customers',0,true)['customers'])===1,'Rollback new customer');
record($db,$managerUser,'customer',['customer'=>'Example','phone'=>'0123456789']);
$clientId = $db->query("SELECT id FROM customers WHERE name='Example'")->fetchColumn();
record($db,$managerUser,'order',['customer_id'=>$clientId]+$entry);
record($db,$admin,'customer',['customer_id'=>$clientId,'customer'=>'Updated','phone'=>'0123456789','address_line1'=>'Test Village','create_village'=>'1','address_line2'=>'Stand 7']);
check(in_array('Test Village', dashboard($db,'orders',0,true)['villages'],true),'New village available for orders');
record($db,$admin,'customer',['customer_id'=>$clientId,'customer'=>'Updated','phone'=>'0123456789','address_line1'=>'test village','address_line2'=>'Stand 7']);
check(query($db,'SELECT address_line1 FROM customers WHERE id=?',[$clientId])->fetchColumn()==='Test Village','Reuse village');
check(query($db,'SELECT address_line2 FROM customers WHERE id=?',[$clientId])->fetchColumn()==='Stand 7','Edit address');
check(query($db,'SELECT customer FROM orders WHERE customer_id=?',[$clientId])->fetchColumn()==='Example','Order name preserved');
$register = dashboard($db,'orders',0,false,filters:['status'=>'ready','q'=>'maxi bricks']);
check($register['openOrders']===2 && $register['dispatchable']===15 && $register['pendingUnits']===200,'Shared stock counted once');
check(count($register['orders'])===2,'Dispatchable product search');
foreach (['cancelled'=>1,'complete'=>1,'waiting'=>0,'partial'=>0] as $filter=>$expected) {
    check(count(dashboard($db,'orders',0,false,filters:['status'=>$filter])['orders'])===$expected,'Filter '.$filter);
}
check(count(dashboard($db,'orders',0,false,filters:['q'=>'Example'])['orders'])===1,'Customer search');
$pages = ['overview'=>'Overview','yard'=>'Yard','materials'=>'Material inventory','orders'=>'Orders','users'=>'Team','history'=>'History','mixtures'=>'Mixtures','purchasing'=>'Purchasing'];
$offset = 0;
require __DIR__.'/expenses.php';
$_SESSION['token']='test';
foreach ([$admin,$managerUser,$supervisor] as $user) {
    $navigation = officeNavigation($user['role']);
    $manager = permitted($user['role'],'order');
    $routes = array_merge(...array_values($navigation));
    check(isset($routes['customers']) === $manager, 'Customer directory visibility');
    check(isset($routes['videos']) === ($user['role']==='admin'), 'Videos visibility');
    check(isset($routes['users']) === ($user['role']==='admin'), 'Staff accounts visibility');
    check(isset($navigation['People']) === $manager, 'People group visibility');
    check(isset($routes['margins']) === $manager && isset($routes['purchasing']) === $manager, 'Commercial visibility');
    check(isset($routes['expenses']) === $manager, 'Expense menu permissions');
    check(isset($routes['profit']) === $manager, 'Profit menu permissions');
    if (!$manager) check(dashboard($db,'profit',0,false)===[], 'Restricted profit data');
    foreach ($routes as $page=>$expectedTitle) {
        $pages = $routes;
        $data = dashboard($db,$page,0,$manager);
        ob_start();
        require "$root/views/office/layout.php";
        $html = ob_get_clean();
        check(str_contains($html,'<h1>'.e($expectedTitle).'</h1>'),"Missing view $page");
        check(substr_count($html,'aria-current="page"')===1,'One active menu link');
        check(substr_count($html,'<details class="nav-group"')===count($navigation),'Only accessible submenu groups');
        check(substr_count($html,'class="nav-group" open')===1 && str_contains($html,'id="sidebar-toggle"'),'Current submenu and sidebar control');
        foreach ($routes as $route=>$label) {
            check(str_contains($html,'id="i-'.$route.'"') && str_contains($html,'href="#i-'.$route.'"'),'Missing menu icon');
        }
        if (in_array($page,['yard','orders'],true)) {
            $dialogCount = substr_count($html,'class="form-dialog"');
            check(str_contains($html,'/css/form-dialog.css') && $dialogCount > 0
                && substr_count($html,'class="dialog-fields"') === $dialogCount
                && substr_count($html,'<footer>') === $dialogCount
                && substr_count($html,'data-dismiss aria-label="Close"') === $dialogCount,'Shared form dialogs');
        }
        if ($page==='yard') {
            check(str_contains($html,'<dialog class="form-dialog" id="record-production"')
                && str_contains($html,'aria-controls="record-production"'),'Production dialog and trigger');
            check(str_contains($html,'id="adjust-stock"') === $manager
                && str_contains($html,'aria-controls="adjust-stock"') === $manager,'Stock correction access');
        }
        if ($page==='timesheet') {
            check(substr_count($html,'id="slot-')===12 && str_contains($html,'06:00–07:00')
                && str_contains($html,'17:00–18:00'),'Twelve working hours');
            check(substr_count($html,'name="count_')===12 && str_contains($html,'name="count_6_maxi-bricks"'),
                'New day shows one input per hour for the default product');
        }
        if ($page==='overview') {
            check(str_contains($html,'Last 30 days') && str_contains($html,'Stock on hand'),'Dashboard charts');
            if ($manager) {
                $productionAt = strpos($html,'id="production-heading"');
                $expensesAt = strpos($html,'id="expense-heading"');
                check($productionAt!==false && $productionAt<$expensesAt && $expensesAt<strpos($html,'class="overview-values"'),'Production followed by expenses and stock values');
            }
            check(str_contains($html,'Value of products in stock')===$manager && str_contains($html,'Raw materials in stock')===$manager,'Overview valuation permissions');
            check(isset($data['spending'])===$manager && str_contains($html,'id="expense-heading"')===$manager,'Overview expense permissions');
            check(!isset($data['profit']) && !str_contains($html,'class="period-profit"'),'Profit removed from overview');
        }
        if ($page==='expenses') {
            check(str_contains($html,'aria-controls="new-category">+ Create new category')
                && str_contains($html,'<dialog id="new-category"')
                && str_contains($html,'/js/create-option.js'),'Create category from expense picker');
        }
        if ($page==='profit') {
            check(isset($data['profit']) && str_contains($html,'class="period-profit"')
                && str_contains($html,'?page=profit&amp;period=month'),'Standalone profit report');
        }
        if ($page==='materials') {
            check(str_contains($html,'19.6 m³'),'Material history');
            check(substr_count($html,'name="per_load"')===1 && substr_count($html,'value="receive"')===1,'Shared receipt form');
            foreach (['Bags per truck','Tonnes per truck','Raw m³ per truck'] as $label) {
                check(str_contains($html, 'data-label="'.$label.'"'), 'Delivery quantity labels');
            }
            check(str_contains($html,'Apply adjustment')===$manager,'Adjustment access');
        }
        if ($page==='orders') {
            foreach (['ready','complete','cancelled'] as $state) {
                check(str_contains($html, 'class="order-status '.$state.'"'), 'Order badge '.$state);
            }
            check(str_contains($html,'15 of 100 ready'),'Partial stock availability');
            check(str_contains($html,'<th scope="col">Actions</th>'),'Order table');
            check(substr_count($html,'aria-controls="dispatch-')===2,'Dispatch only open orders');
            check(substr_count($html,'aria-controls="cancel-')===($manager ? 2 : 0),'Cancellation permissions');
            check(str_contains($html,'A &amp; B'),'Customer escaping');
            check(str_contains($html,'<dialog id="new-order"')===$manager,'New order modal access');
            check(str_contains($html,'data-fill') && str_contains($html,'dispatch-preview'),'Dispatch helpers');
            check(str_contains($html,'Create an order')===$manager,'Order role');
        }
    }
}
record($db,$admin,'toggle',['user'=>(string)$supervisor['id']]);
check(currentUser($db)===null,'Disabled login');
reject(fn()=>record($db,$supervisor,'produce',$entry));
record($db,$admin,'toggle',['user'=>(string)$supervisor['id']]);
check(currentUser($db)===null,'Old session after reactivation');
record($db,$admin,'reset',['user'=>(string)$supervisor['id'],'password'=>bin2hex(random_bytes(10))]);
reject(fn()=>login($db,'supervisor@example.com',$password));
record($db,$managerUser,'produce',['batch'=>'B2','bag_price'=>'100.00']+$entry);
$batches = dashboard($db,'yard',0,true)['batches'];
check($batches[0]['cost_per_unit']==='2.5000' && $batches[1]['cost_per_unit']==='2.2488','Historical cost');
$db->exec("INSERT INTO activity(actor,action,units,note) VALUES(1,'produce',100,'Legacy')");
check(dashboard($db,'yard',0,true)['batches'][0]['cost_per_unit']===null,'Legacy costs');
check(dashboard($db,'yard',0,true)['batches'][0]['produced_on']===date('Y-m-d'),'Legacy production date');
$before = dashboard($db,'overview',0,true,filters:['period'=>'today']);
$yesterday = date('Y-m-d', strtotime('yesterday'));
record($db,$managerUser,'produce',['batch'=>'B3','production_date'=>$yesterday]+$entry);
$after = dashboard($db,'overview',0,true,filters:['period'=>'today']);
check($before['totals']===$after['totals'],'Backdated production must not inflate daily totals');
check($after['stock'][0]['finished']==15 && $after['stock'][0]['curing']==200,'Separate finished and curing stock');
check($after['stock'][0]['units']==$before['stock'][0]['units']+100,'Backdated stock');
check(dashboard($db,'yard',0,true)['batches'][0]['produced_on']===$yesterday,'Saved production date');
$rates = ['bag_price'=>'100', 'crusher_price'=>'200', 'transport_price'=>'600',
    'load_tonnes'=>'10', 'sand_price'=>'980', 'sieve_loss'=>'2'];
reject(fn()=>record($db,$supervisor,'pricing',$rates));
foreach (['sieve_loss'=>'100','load_tonnes'=>'0','transport_price'=>'-1','sand_price'=>'0'] as $key=>$value) {
    reject(fn()=>record($db,$managerUser,'pricing',[$key=>$value]+$rates));
}
$beforeUpload = currentRates($db);
reject(fn()=>record($db,$managerUser,'pricing',$rates,['receipt_sand'=>['error'=>UPLOAD_ERR_INI_SIZE]]));
check(currentRates($db)===$beforeUpload,'Failed receipt upload rolls back prices');
record($db,$managerUser,'pricing',$rates);
$ratesId = currentRates($db)['id'];
$mix = ['rate_id'=>$ratesId,'crusher_tonnes'=>'2','sand_volume'=>'4.90','bag_price'=>'1']+$entry;
reject(fn()=>record($db,$managerUser,'produce',['crusher_tonnes'=>'-1']+$mix));
record($db,$managerUser,'produce',$mix);
$priced = dashboard($db,'yard',0,true)['batches'][0];
check($priced['cement_total']==='250.00' && $priced['crusher_total']==='400.00','Saved material rates');
check($priced['transport_total']==='120.00' && $priced['sand_total']==='490.00','Transport and sieving');
check($priced['material_total']==='1260.00' && $priced['cost_per_unit']==='12.6000','Batch total');
record($db,$admin,'pricing',['sieve_loss'=>'0','transport_price'=>'0']+$rates);
reject(fn()=>record($db,$managerUser,'produce',$mix));
record($db,$managerUser,'produce',['rate_id'=>currentRates($db)['id']]+$mix);
$data = dashboard($db,'yard',0,true);
check($data['batches'][0]['material_total']==='1130.20','No loss or transport');
check($data['batches'][1]['material_total']==='1260.00','Unchanged historical rates');
$user = $managerUser;
$navigation = officeNavigation($user['role']);
$pages = array_merge(...array_values($navigation));
$manager = true;
foreach (['yard','purchasing'] as $page) {
    $data = dashboard($db,$page,0,true);
    ob_start();
    require "$root/views/office/layout.php";
    $html = ob_get_clean();
    if ($page==='purchasing') {
        check(str_contains($html,'multipart/form-data') && substr_count($html,'capture="environment"')===3
            && str_contains($html,'application/pdf') && str_contains($html,'id="receipt-viewer"'),'Purchasing receipt controls');
    }
    check(str_contains($html, $page==='yard' ? 'R1260.00' : 'name="sieve_loss"'),'Purchasing display');
}
$recipe = ['name'=>'Mix A','cement_kg'=>'25','sand_barrows'=>'3','crusher_buckets'=>'2','bucket_litres'=>'20'];
reject(fn()=>record($db,$supervisor,'mixture',$recipe));
reject(fn()=>record($db,$admin,'mixture',['bucket_litres'=>'0']+$recipe));
record($db,$managerUser,'mixture',$recipe);
$saved = dashboard($db,'mixtures',0,false)['mixtures'][0];
check($saved['bucket_litres']*$saved['crusher_buckets']==40 && $saved['bucket_kg']===null,'Recipe quantities');
$batchData = ['mixture_id'=>$saved['id'],'bag_kg'=>'50','barrow_litres'=>'65','bucket_kg'=>'28','rate_id'=>currentRates($db)['id'],
    'cement_bags'=>'0.5','crusher_tonnes'=>'0','sand_volume'=>'0']+$entry;
reject(fn()=>record($db,$managerUser,'produce',['bag_kg'=>'0']+$batchData));
record($db,$managerUser,'produce',$batchData);
$page = 'yard';
$data = dashboard($db,$page,0,true);
check($data['batches'][0]['mixture_name']==='Mix A' && $data['batches'][0]['crusher_total']==='11.20','Recipe cost precision');
ob_start();
require "$root/views/office/layout.php";
check(str_contains(ob_get_clean(),'name="mixture_id"'),'Mixture selector');
$balance = materialBalances($db);
check($balance['cement']==='16.000000' && $balance['crusher']==='15.944000' && $balance['sand']==='9.605000','Production movement totals');
reject(fn()=>record($db,$managerUser,'receive',['material'=>'sand']+$delivery));
record($db,$managerUser,'receive',['material'=>'sand','loss_pct'=>'0.00']+$delivery);
check(materialBalances($db)['sand']==='29.605000','Updated sand loss applies to future deliveries only');
record($db,$managerUser,'mixture',['name'=>'Measured mix','bag_kg'=>'50','barrow_litres'=>'65','bucket_kg'=>'25']+$recipe);
$measured = dashboard($db,'mixtures',0,false)['mixtures'][0];
$auto = ['mixture_id'=>$measured['id'],'rate_id'=>currentRates($db)['id'],'cement_bags'=>'1',
    'product'=>'maxi-bricks','batch'=>'Auto','production_date'=>date('Y-m-d'),'units'=>100];
record($db,$managerUser,'produce',$auto);
$calculated = dashboard($db,'yard',0,true)['batches'][0];
check($calculated['mix_count']==2 && $calculated['sand_volume']==0.39 && $calculated['crusher_tonnes']==0.1,'Cement-driven recipe');
$final = materialBalances($db);
check($final['cement']==15 && $final['sand']==29.215 && $final['crusher']==15.844,'Automatic inventory deduction');
check(mixtureUsage($measured, '0.125', []) === ['0.250000','0.012500','0.048750'],'Fractional bags');
$day = date('Y-m-d', strtotime('-5 days'));
$db->exec("INSERT INTO stock(product) VALUES ('stock-bricks'),('interlocking-pavers')");
$priceData = ['product'=>'maxi-bricks','selling_price'=>'4.00','effective_on'=>$day];
reject(fn()=>record($db,$managerUser,'selling',['selling_price'=>'0']+$priceData));
reject(fn()=>record($db,$managerUser,'selling',['effective_on'=>'2025-02-29']+$priceData));
$supervisor = $db->query("SELECT * FROM users WHERE role='supervisor'")->fetch();
reject(fn()=>record($db,$supervisor,'selling',$priceData));
reject(fn()=>record($db,$managerUser,'selling',['transport_cost'=>'-1']+$priceData));
record($db,$managerUser,'selling',['selling_price'=>'3.50','transport_cost'=>'0.50']+$priceData);
record($db,$admin,'selling',['product'=>'stock-bricks','selling_price'=>'1']+$priceData);
$production = ['production_date'=>$day, 'units'=>100,'cement_bags'=>'2','rate_id'=>currentRates($db)['id']]+$entry;
record($db,$managerUser,'produce',['production_hour'=>'08']+$production);
record($db,$managerUser,'produce',['product'=>'stock-bricks','production_hour'=>'8']+$production);
record($db,$managerUser,'produce',['product'=>'interlocking-pavers']+$production);
$report = dashboard($db,'yard',0,true,$day);
check($report['hourly'][8] === ['maxi-bricks'=>100,'stock-bricks'=>100] && $report['untimed']===100,'Hourly product split and untimed batches');
check(dailyMargins($db,$day)[3]['profit']===null,'Missing selling price');
record($db,$admin,'selling',['product'=>'interlocking-pavers','selling_price'=>'3.00']+$priceData);
record($db,$admin,'selling',['selling_price'=>'6.00','effective_on'=>date('Y-m-d')]+$priceData);
$results = dailyMargins($db,$day);
check($results[1]['price']==4 && $results[1]['unit_profit']==2 && $results[1]['margin']==50,'Historical price and unit profit');
check($results[2]['profit']==-100 && $results[2]['margin']==-100,'Loss');
$withLabour = dailyMargins($db,$day,['labour'=>30001,'production_labour'=>10001,'unmarked'=>0]);
check($withLabour[3]['profit']==99.99 && $withLabour[3]['production_cost']==700.01,'Labour deducted once');
check(array_column($withLabour,'labour')===['33.34','33.33','33.34','100.01'],'Allocate every cent across products');
check(dailyMargins($db,$day,['labour'=>30001,'production_labour'=>10001,'unmarked'=>1])[3]['labour']===null,'Exclude partial attendance');
$noProductionPay = dailyMargins($db,$day,['labour'=>30001,'production_labour'=>0,'unmarked'=>0]);
check($noProductionPay[3]['labour']==='0.00' && $noProductionPay[3]['profit']==200,'Non-production duties do not reduce production profit');
check($results[3]['profit']==200 && $results[3]['margin']==25,'Weighted daily margin');
check(!isset(dashboard($db,'overview',0,false)['margins']),'Private margin data');
check(!isset(dashboard($db,'yard',0,false,$day)['margins']),'Private cost cards');
$data = dashboard($db,'yard',0,true,$day);
ob_start();
require "$root/views/office/cost-cards.php";
$cards = ob_get_clean();
check(substr_count($cards,'data-print-card')===3 && str_contains($cards,'R4.00') && str_contains($cards,'R2.00'),'Printable product cards use historical prices');
check(dailyMargins($db,date('Y-m-d'))[0]['profit']===null,'Incomplete historical costs');
$page='margins';
$pages[$page]='Prices & margins';
$data=dashboard($db,$page,0,true,$day);
ob_start();
require "$root/views/office/layout.php";
$html=ob_get_clean();
check(str_contains($html,'R6.00 from') && str_contains($html,'25.00%'),'Selling prices and daily report');
check(str_contains($html,'66.67%') && str_contains($html,'−R1.0000') && str_contains($html,'-100.00%'),
    'Current price cards show profit and loss at selected production costs');
check(str_contains($html,'Estimated profit') && str_contains($html,'class="negative"')
    && str_contains($html,'data-cost="2.0000"'),'Margin summary, loss and price preview');
reject(fn()=>record($db,$supervisor,'job_role',['name'=>'Operator']));
$createdRole = record($db,$managerUser,'job_role',['name'=>'Operator']);
check($createdRole['name']==='Operator' && $createdRole['id']===jobRoles($db)[0]['id'],'Return created role for assignment');
record($db,$admin,'job_role',['name'=>'Driver']);
reject(fn()=>record($db,$managerUser,'job_role',['name'=>' operator ']));
reject(fn()=>record($db,$managerUser,'job_role',['name'=>'  ']));
$roles=array_column(jobRoles($db),'id','name');
$employeeData = ['full_name'=>'Example & Test', 'job_role_id'=>$roles['Operator'], 'rate'=>'375.50', 'rate_basis'=>'day'];
reject(fn()=>record($db,$supervisor,'employee',$employeeData));
reject(fn()=>record($db,$managerUser,'employee',['rate'=>'-1']+$employeeData));
reject(fn()=>record($db,$managerUser,'employee',['rate_basis'=>'other']+$employeeData));
reject(fn()=>record($db,$managerUser,'employee',['job_role_id'=>'9999']+$employeeData));
record($db,$managerUser,'employee',$employeeData);
$page='employees';
$pages[$page]='Employees';
check(!isset(dashboard($db,$page,0,false)['employees']),'Private employees');
check(!in_array('employee',array_column(dashboard($db,'history',0,false)['history'],'action')),'Hidden employee events');
$employeeRow=dashboard($db,$page,0,true)['employees'][0];
$id=$employeeRow['employee_id'];
$update=['employee_id'=>$id,'version'=>1,'status'=>'inactive','rate'=>'50.25','rate_basis'=>'hour','job_role_id'=>$roles['Driver']]+$employeeData;
record($db,$admin,'employee',$update);
reject(fn()=>record($db,$managerUser,'employee',$update));
$data=dashboard($db,$page,0,true);
check(!$data['employees'][0]['active'] && count(employeeHistory($db,$id,0)['profile'])===2,'Inactive and versioned');
check(employeeHistory($db,$id,0)['profile'][1]['rate']==='375.50' && $data['employees'][0]['rate_basis']==='hour','Rate history');
ob_start();
require "$root/views/office/layout.php";
$html=ob_get_clean();
check(substr_count($html,'role="combobox"')===2 && substr_count($html,'aria-controls="new-role"')===2
    && substr_count($html,'<dialog id="new-role"')===1,'Role picker on add and edit forms');
check(str_contains($html,'<table class="employee-register"') && str_contains($html,'data-status="inactive"')
    && str_contains($html,'aria-controls="employee-'.$id.'"') && str_contains($html,'?page=employees&amp;history='.$id.'"'),'Employee directory actions');
check(str_contains($html,'Example &amp; Test') && str_contains($html,'R50.25 / hour'),'Employee page');
record($db,$managerUser,'employee',['version'=>2,'status'=>'active']+$update);
check((bool)dashboard($db,$page,0,true)['employees'][0]['active'],'Employee reactivation');
$roleEdit=['name'=>'Truck driver','role_id'=>$roles['Driver'],'version'=>1,'status'=>'retired'];
record($db,$managerUser,'job_role',$roleEdit);
reject(fn()=>record($db,$admin,'job_role',$roleEdit));
reject(fn()=>record($db,$admin,'employee',['job_role_id'=>$roles['Driver']]+$employeeData));
$data=dashboard($db,'employees',0,true);
check($data['employees'][0]['current_role']==='Truck driver' && employeeHistory($db,$id,0)['profile'][0]['job_role']==='Driver','Preserved original job title');
check(!isset(dashboard($db,'roles',0,false)['roles']),'Private job roles');
$page='roles';
$pages[$page]='Job roles';
$data=dashboard($db,$page,0,true);
ob_start();
require "$root/views/office/layout.php";
$html=ob_get_clean();
check(str_contains($html,'1 active employee') && str_contains($html,'Truck driver'),'Role directory');
check(str_contains($html,'<table class="role-directory"') && str_contains($html,'Edit role Truck driver'),'Job role table');
$_GET['edit']=(string)$roles['Driver'];
ob_start();
require "$root/views/office/roles.php";
$html=ob_get_clean();
unset($_GET['edit']);
check(str_contains($html,'value="Truck driver"') && str_contains($html,'value="retired" selected') && str_contains($html,'name="version" value="2"'),'Edit retired role from table');
record($db,$admin,'job_role',['version'=>2,'status'=>'active']+$roleEdit);
record($db,$admin,'employee',['job_role_id'=>$roles['Driver']]+$employeeData);
check(array_column(jobRoles($db),'assigned','name')['Truck driver']==2,'Reactivated role');
$page='mixtures';
$data=dashboard($db,$page,0,true);
ob_start();
require "$root/views/office/mixtures.php";
$html=ob_get_clean();
check(str_contains($html,'Measured mix') && str_contains($html,'name="bags"'),'Recipe planner');
$_GET['copy']=(string)$measured['id'];
ob_start();
require "$root/views/office/mixtures.php";
$html=ob_get_clean();
check(str_contains($html,'Save as new mixture') && str_contains($html,'value="65.00"'),'Copy measurements');
$user=$supervisor;
ob_start();
require "$root/views/office/mixtures.php";
$html=ob_get_clean();
check(!str_contains($html,'Save as new mixture') && str_contains($html,'Use in production'),'Supervisor recipe access');
unset($_GET['copy']);
$sheetDay = date('Y-m-d',strtotime('yesterday'));
$sheet = ['production_date'=>$sheetDay,'count_8_maxi-bricks'=>'120','count_9_maxi-bricks'=>'0','count_8_stock-bricks'=>'30'];
foreach ([5,18] as $outside) {
    reject(fn()=>record($db,$admin,'hour_count',["count_{$outside}_maxi-bricks"=>'15']+$sheet));
}
record($db,$admin,'hour_count',['production_date'=>$sheetDay,'count_6_maxi-bricks'=>'12','count_17_maxi-bricks'=>'20']);
$edges = hourlyCounts($db,$sheetDay);
check($edges[6]['maxi-bricks']===12 && $edges[17]['maxi-bricks']===20,'First and last shift hours');
$physical = $db->query('SELECT * FROM stock ORDER BY product')->fetchAll();
$materials = materialBalances($db);
record($db,$admin,'hour_count',$sheet);
$counts = dashboard($db,'timesheet',0,true,$sheetDay)['counts'];
check(array_sum($counts[8])===150 && $counts[9]['maxi-bricks']===0 && !isset($counts[10]),'Recorded stop differs from blank');
record($db,$admin,'hour_count',['production_date'=>$sheetDay,'count_8_maxi-bricks'=>'130','previous_8_maxi-bricks'=>'120']);
check(array_sum(hourlyCounts($db,$sheetDay)[8])===160,'Correction replaces count');
check(dashboard($db,'timesheet',0,true,$sheetDay)['product']==='maxi-bricks','Reopen the last product saved');
$data = dashboard($db,'timesheet',0,true,$sheetDay,filters:['product'=>'stock-bricks']);
ob_start();
require "$root/views/office/timesheet.php";
$sheetHtml = ob_get_clean();
check(str_contains($sheetHtml,'name="count_8_stock-bricks"') && !str_contains($sheetHtml,'name="count_8_maxi-bricks"')
    && str_contains($sheetHtml,'id="day-total">30</strong>'),'Only show counts and total for the selected product');
record($db,$admin,'hour_count',['production_date'=>$sheetDay,'count_8_stock-bricks'=>'35','previous_8_stock-bricks'=>'30']);
$data = dashboard($db,'timesheet',0,true,$sheetDay);
check($data['product']==='stock-bricks' && $data['counts'][8]['maxi-bricks']===130,'Product switch preserves the other count');
reject(fn()=>record($db,$admin,'hour_count',$sheet));
reject(fn()=>record($db,$admin,'hour_count',['production_date'=>$sheetDay,'count_10_maxi-bricks'=>'-1']));
reject(fn()=>record($db,$admin,'hour_count',['production_date'=>date('Y-m-d',strtotime('tomorrow'))]+$sheet));
check($physical===$db->query('SELECT * FROM stock ORDER BY product')->fetchAll() && $materials===materialBalances($db),'Hourly sheet leaves inventory alone');
$costDay = '2020-01-01';
$batchId = insertId($db, "INSERT INTO activity(actor,action,production_date,product,units,note,cement_bags,bag_price,crusher_tonnes,sand_volume)
    VALUES(?,'produce',?,'maxi-bricks',7000,'Cost test',80,116,6.4,31.2)",[$admin['id'],$costDay]);
record($db,$admin,'pricing',['bag_price'=>'120','crusher_price'=>'147','transport_price'=>'5554.80',
    'load_tonnes'=>'35','sand_price'=>'1600','sieve_loss'=>'1']);
$data = dashboard($db,'yard',0,true);
check($data['previews'][$batchId]['material_total']==='16278.96','Full cost preview with original cement');
check($data['batches'][0]['material_total']==='9280.00' && dailyMargins($db,$costDay)[0]['expense']===null,'Preview does not change costs');
check(!isset(dashboard($db,'yard',0,false)['previews']),'Hide recalculation from supervisor');
$manager=true;
$user=$admin;
$page='yard';
ob_start();
require "$root/views/office/yard.php";
check(str_contains(ob_get_clean(),'R16,278.96'),'Cost preview rendered');
$reprice = ['batch_id'=>$batchId,'rate_id'=>$data['rates']['id']];
reject(fn()=>record($db,$supervisor,'recalculate',$reprice));
reject(fn()=>record($db,$admin,'recalculate',['rate_id'=>$ratesId]+$reprice));
$legacyId = $db->query("SELECT id FROM activity WHERE note='Legacy'")->fetchColumn();
reject(fn()=>record($db,$admin,'recalculate',['batch_id'=>$legacyId]+$reprice));
record($db,$managerUser,'recalculate',$reprice);
reject(fn()=>record($db,$admin,'recalculate',$reprice));
check(dailyMargins($db,$costDay)[0]['expense']==='16278.96','Recalculated expense');
check(batchCosts($db,0)[0]['cost_per_unit']==='2.3256','Recalculated unit cost');
check($physical===$db->query('SELECT * FROM stock ORDER BY product')->fetchAll() && $materials===materialBalances($db),'Recalculation preserves stock');
check($db->query("SELECT COUNT(*) FROM activity WHERE action='recalculate'")->fetchColumn()==1,'One recalculation audit entry');
$today = date('Y-m-d');
check(attendanceCost('week','1500.00','6')===25000 && attendanceCost('month','10000.00','22')===45455,'Period allocation');
check(attendanceCost('unit','0.35','100')===3500 && attendanceCost('hour','50.25','7.5')===37688,'Piece and hourly costs');
reject(fn()=>attendanceCost('hour','10','25'));
reject(fn()=>attendanceCost('week','10','0'));
check(!isset(dashboard($db,'attendance',0,false)['roster']),'Private register');
$data = dashboard($db,'attendance',0,true,$today);
check($data['labour']===null && $data['unmarked']===2,'Unmarked attendance');
$byBasis = array_column($data['roster'],'employee_id','rate_basis');
$hourlyId = $byBasis['hour'];
$dailyId = $byBasis['day'];
$marks = ['work_day'=>$today,"version_$hourlyId"=>'3-0',"mark_$hourlyId"=>'present',"qty_$hourlyId"=>'7.5',
    "version_$dailyId"=>'1-0',"mark_$dailyId"=>'present'];
reject(fn()=>record($db,$supervisor,'attendance',$marks));
reject(fn()=>record($db,$admin,'attendance',['work_day'=>date('Y-m-d',strtotime('tomorrow'))]+$marks));
record($db,$managerUser,'attendance',$marks);
$beforeCorrection = dashboard($db,'yard',0,true);
check($beforeCorrection['attendance']['labour']===75238,'Saved daily total');
check(round(array_sum($beforeCorrection['batchLabour']),2)===752.38,'All batches share daily labour');
$productionOnly = ['day'=>$today,'unmarked'=>0,'labour'=>75238,'production_labour'=>22000];
$shares = batchLabour($db,[['produced_on'=>$today]],$productionOnly);
check(round(array_sum($shares),2)===220.0,'Batches exclude stacking and delivery wages');
check(!isset(dashboard($db,'yard',0,false)['batchLabour']),'Labour private to management');
reject(fn()=>record($db,$admin,'attendance',$marks));
record($db,$admin,'attendance',['work_day'=>$today,"version_$hourlyId"=>'3-1',"mark_$hourlyId"=>'absent']);
$data = attendanceRegister($db,$today);
$afterCorrection = dashboard($db,'yard',0,true);
check(round(array_sum($afterCorrection['batchLabour']),2)===375.50,'Attendance revisions update batch costs');
check(end($afterCorrection['margins'])['labour']==375.50,'Revised labour in margins');
check($data['labour']===37550 && $data['present']===1 && $data['absent']===1,'Correction replaces cost');
record($db,$admin,'employee',['employee_id'=>$dailyId,'version'=>1,'status'=>'active','rate'=>'900.00','job_role_id'=>$roles['Driver']]+$employeeData);
$data = attendanceRegister($db,$today);
check($data['labour']===90000,'Same-day rate correction updates labour');
$historyDay = employeeHistory($db,$dailyId,0)['shifts'][$today];
check($historyDay['current']['cost_cents']===90000 && $historyDay['previous'][0]['cost_cents']===37550,
    'History uses the corrected workday rate and preserves the recorded amount');
check(end(dashboard($db,'yard',0,true)['margins'])['labour']==900,'Corrected rate flows through to margins');
check(query($db,'SELECT cost_cents FROM attendance WHERE employee_id=? AND revision=1',[$dailyId])->fetchColumn()==37550,'Preserve original attendance revision');
reject(fn()=>record($db,$admin,'attendance',['work_day'=>$today,"version_$dailyId"=>'1-1',"mark_$dailyId"=>'absent']));
ob_start();
$data['maxiUnits'] = maxiOutput($db,$today);
require "$root/views/office/attendance.php";
$html = ob_get_clean();
check(str_contains($html,'R900.00'),'Updated attendance total displayed');
check(str_contains($html,'<table class="attendance-register"') && substr_count($html,'class="attendance-row"')===2,'Attendance table roster');
check(str_contains($html,'id="attendance-search"') && substr_count($html,'data-filter=')===4,'Roster filters');
check(substr_count($html,'type="radio"')===4 && str_contains($html,'name="qty_'.$hourlyId.'"'),'Attendance inputs');
$rateEdit = ['employee_id'=>$dailyId,'status'=>'active','job_role_id'=>$roles['Driver']]+$employeeData;
record($db,$admin,'employee',['version'=>2,'rate_basis'=>'hour','rate'=>'75.00']+$rateEdit);
$data = attendanceRegister($db,$today);
check($data['unmarked']===1 && completedLabour($data)===null,'New basis needs quantity');
record($db,$admin,'attendance',['work_day'=>$today,"version_$dailyId"=>'3-1',"mark_$dailyId"=>'present',"qty_$dailyId"=>'7.5']);
record($db,$admin,'employee',['version'=>3,'rate_basis'=>'hour','rate'=>'80.00']+$rateEdit);
check(attendanceRegister($db,$today)['labour']===60000,'Keep hours on hourly rate change');
query($db,'UPDATE employee_versions SET recorded_at=CURRENT_DATE - INTERVAL 1 DAY WHERE employee_id=? AND version=1',[$dailyId]);
query($db,"INSERT INTO attendance(work_day,employee_id,revision,employee_version,mark,quantity,cost_cents,actor)
    VALUES(CURRENT_DATE - INTERVAL 1 DAY,?,1,1,'present',1,37550,?)",[$dailyId,$admin['id']]);
check(attendanceRegister($db,date('Y-m-d',strtotime('yesterday')))['labour']===37550,'Future changes preserve earlier pay');
$pastDay = date('Y-m-d',strtotime('yesterday'));
$past = dashboard($db,'attendance',0,true,$pastDay);
$people = array_column($past['roster'],null,'employee_id');
check(isset($people[$hourlyId]) && $people[$hourlyId]['added_later'] && $people[$hourlyId]['version']==1,
    'Later registration available for backdating at the first rate');
check(!$people[$dailyId]['added_later'] && $people[$dailyId]['mark']==='present','Existing historical shift retained');
check(completedLabour(attendanceRegister($db,$pastDay))===37550,'Optional rows preserve completed labour');
$backdate = ['work_day'=>$pastDay,"version_$hourlyId"=>'1-0',"mark_$hourlyId"=>'present',"qty_$hourlyId"=>'2'];
record($db,$admin,'attendance',$backdate);
$past = attendanceRegister($db,$pastDay);
check($past['present']===2 && completedLabour($past)===37550+attendanceCost($people[$hourlyId]['rate_basis'],$people[$hourlyId]['rate'],'2'),
    'Backdated entry persists in costs');
reject(fn()=>record($db,$admin,'attendance',$backdate));
require __DIR__.'/period-report.php';
require __DIR__.'/overview-values.php';
testOverviewValues($db);
require __DIR__.'/quotations.php';
testQuotations($db,(int)$admin['id']);
require __DIR__.'/invoices.php';
testInvoices($db,(int)$admin['id']);
require __DIR__.'/duties.php';
testDuties($db,(int)$admin['id']);
require __DIR__.'/videos.php';
echo "Operation, permission, authentication and view checks passed.\n";
