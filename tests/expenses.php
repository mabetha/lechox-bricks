<?php
$expenseInput = ['paid_on'=>'2001-01-02','amount'=>'100.05','method'=>'cash','category'=>'Fuel',
    'description'=>'Loader diesel','payee'=>'Station','treatment'=>'overhead'];
reject(fn()=>record($db,$supervisor,'expense',$expenseInput));
check(dashboard($db,'expenses',0,false)===[],'Restrict expenses');
foreach ([['amount'=>'0'],['amount'=>'10.555'],['paid_on'=>'2001-02-29'],['method'=>'unknown']] as $bad) {
    reject(fn()=>record($db,$admin,'expense',$bad+$expenseInput));
}
record($db,$managerUser,'expense',$expenseInput);
record($db,$admin,'expense',['treatment'=>'tracking','amount'=>'20.5']+$expenseInput);
$register = dashboard($db,'expenses',0,true,null,7,['from'=>'2001-01-02','to'=>'2001-01-02']);
check($register['categories']===['Fuel'=>12055] && $register['overheads']===10005,'Expense totals');
check(periodProfit($db,'2001-01-02','2001-01-02')['profit']===-10005,'Only overheads reduce profit');
check(periodProfit($db,'2001-01-03','2001-01-03')['overheads']===0,'Payment date filter');
$void = ['expense_id'=>(string)$register['expenses'][1]['id'],'reason'=>'Duplicate'];
reject(fn()=>record($db,$supervisor,'void_expense',$void));
record($db,$admin,'void_expense',$void);
reject(fn()=>record($db,$admin,'void_expense',$void));
check(expenseRegister($db,$register['range'])['categories']===['Fuel'=>2050],'Void excluded from spend');
check(periodProfit($db,'2001-01-02','2001-01-02')['profit']===0,'Void excluded from profit');
$newCategory = ['category'=>'  Machine   hire  '];
reject(fn()=>record($db,$supervisor,'expense_category',$newCategory));
reject(fn()=>record($db,$admin,'expense_category',['category'=>'fuel']));
reject(fn()=>record($db,$admin,'expense_category',['category'=>str_repeat('a',61)]));
reject(fn()=>record($db,$admin,'expense',['category'=>'Machine hire']+$expenseInput));
$result = record($db,$managerUser,'expense_category',$newCategory);
check($result['category']==='Machine hire','Normalize new category');
reject(fn()=>record($db,$admin,'expense_category',['category'=>'MACHINE HIRE']));
record($db,$admin,'expense',['category'=>'Machine hire']+$expenseInput);
$updated = expenseRegister($db,$register['range']);
check(in_array('Machine hire',$updated['options'],true) && $updated['categories']['Machine hire']===10005,'Reusable expense category');
$spending = dashboard($db,'overview',0,true,null,7,['from'=>'2001-01-02','to'=>'2001-01-02'])['spending'];
check(array_column($spending,'category')===['Machine hire','Fuel']
    && array_map('intval',array_column($spending,'cents'))===[10005,2050],'Rank spending including tracking and excluding voids');
check(!dashboard($db,'overview',0,true,null,7,['from'=>'2001-01-03','to'=>'2001-01-03'])['spending'],'Overview expenses respect dates');
check(receiptMime(file_get_contents(__DIR__.'/../app/invoice-assets/logo.jpg'))==='image/jpeg','Accept JPEG receipt');
reject(fn()=>receiptMime('Not an image'));
$beforeReceipt = $db->query('SELECT COUNT(*) FROM yard_expenses')->fetchColumn();
reject(fn()=>record($db,$admin,'expense',$expenseInput,['receipt_photo'=>['error'=>UPLOAD_ERR_INI_SIZE]]));
check($db->query('SELECT COUNT(*) FROM yard_expenses')->fetchColumn()===$beforeReceipt,'Failed upload rolls back expense');
require_once __DIR__.'/../app/invoice-pdf.php';
$receiptPage = new InvoicePdfPage();
$receiptPage->text(42,700,'Receipt');
$receiptPdf = $receiptPage->render();
check(receiptMime($receiptPdf)==='application/pdf','Accept PDF receipt');
reject(fn()=>receiptMime(substr($receiptPdf,0,-12)));
reject(fn()=>receiptMime('%PDF-1.4 fake'));
