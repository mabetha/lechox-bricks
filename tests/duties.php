<?php
declare(strict_types=1);

// Exercise the actual register and revision tables without committing fixture rows.
function testDuties(PDO $db, int $actor): void
{
    check(maxiPay('300',7000)===30000 && maxiPay('300',5000)===21429 && maxiPay('300',8400)===36000,'Proportional Maxi pay');
    reject(fn()=>maxiPay('300',0));
    $db->beginTransaction();
    try {
        $day = date('Y-m-d');
        $role = insertId($db,'INSERT INTO job_roles(name) VALUES(?)',['Test '.bin2hex(random_bytes(8))]);
        $profile = ['full_name'=>'Duty fixture','job_role_id'=>$role,'rate'=>'300','rate_basis'=>'day'];
        saveEmployee($db,$actor,$profile);
        $id = (int)query($db,'SELECT employee_id FROM employee_versions WHERE job_role_id=?',[$role])->fetchColumn();
        $base = ['work_day'=>$day,"mark_$id"=>'present'];
        $write = function (string $version, array $items) use ($db,$actor,$base,$id) {
            saveAttendance($db,$actor,$base+["version_$id"=>$version,"duties_$id"=>json_encode($items,JSON_THROW_ON_ERROR)]);
        };
        $read = fn()=>array_column(attendanceRegister($db,$day)['roster'],null,'employee_id')[$id];
        $tasks = [
            'production'=>['role'=>'Operator','rate'=>'40','basis'=>'hour','quantity'=>'5.5'],
            'sales'=>['role'=>'Sales','rate'=>'12.50','basis'=>'unit','quantity'=>'3','cost'=>1],
            'sieving'=>['role'=>'Sand siever','rate'=>'25','basis'=>'unit','quantity'=>'3'],
            'stacking'=>['role'=>'Stacker','rate'=>'0.25','basis'=>'unit','quantity'=>'400','cost'=>1],
        ];
        $before = attendanceRegister($db,$day);
        $previousProduction = $before['production_labour'] ?? 0;
        $baseline = periodProfit($db,$day,$day);
        $write('1-0',$tasks);
        $expenses = periodProfit($db,$day,$day);
        check($expenses['salesPay']===$baseline['salesPay']+3750,'Sales wages expensed separately');
        check($expenses['sieving']===$baseline['sieving']+7500,'Sand sieving expensed separately');
        check($expenses['stacking']===$baseline['stacking']+10000,'Separate stacking expense');
        $after = attendanceRegister($db,$day);
        check($after['present']===$before['present']+1 && $after['labour']===($before['labour']??0)+43250,'One employee, four duty costs');
        check($after['production_labour']===$previousProduction+22000,'Only production pay reaches batch costs');
        check($read()['duties']['stacking']['cost']===10000,'Server calculates stacking pay');
        $history = dashboard($db,'employees',0,true,null,7,['history'=>$id]);
        check($history['shifts'][$day]['current']['duties']['sales']['cost']===3750,'Sales pay in history');
        reject(fn()=>$write('1-1',['sales'=>['rate'=>'0']+$tasks['sales']]));
        check($history['shifts'][$day]['current']['duties']['production']['cost']===22000,'History separates production');
        check(!isset(dashboard($db,'employees',0,false,null,7,['history'=>$id])['profile']),'Private employee history');
        reject(fn()=>$write('1-1',$tasks));
        reject(fn()=>$write('1-0',[]));
        reject(fn()=>$write('1-1',['delivery'=>['quantity'=>'20']+$tasks['production']]+$tasks));
        reject(fn()=>$write('1-1',['unknown'=>$tasks['production']]));
        $write('1-1',['delivery'=>['role'=>'Driver','rate'=>'175','basis'=>'day']]);
        $revised = periodProfit($db,$day,$day);
        check($revised['sieving']===$baseline['sieving'] && $revised['stacking']===$baseline['stacking'] && $revised['delivery']===$baseline['delivery']+17500,'Only latest duties expensed');
        check($revised['salesPay']===$baseline['salesPay'],'Replaced sales duties no longer expensed');
        check($read()['cost_cents']===17500,'Delivery only excludes default pay');
        check(attendanceRegister($db,$day)['production_labour']===$previousProduction,'Exclude delivery from production');
        saveEmployee($db,$actor,['employee_id'=>$id,'version'=>1,'status'=>'active','rate'=>'350']+$profile);
        $revised = periodProfit($db,$day,$day);
        check($revised['sieving']===$baseline['sieving'] && $revised['stacking']===$baseline['stacking'] && $revised['delivery']===$baseline['delivery']+17500,'Only latest duties expensed');
        check($read()['cost_cents']===17500,'Directory edit preserves agreed duty pay');
        $write('2-2',['stacking'=>$tasks['stacking']]);
        check($read()['cost_cents']===10000,'Stacking only');
        check(attendanceRegister($db,$day)['production_labour']===$previousProduction,'Exclude stacking from production');
        $write('2-3',[]);
        check($read()['cost_cents']===35000 && !$read()['duties'],'Return to default rate');
        check(attendanceRegister($db,$day)['production_labour']===$previousProduction+35000,'Standard shift counts as production');
        saveAttendance($db,$actor,['work_day'=>$day,"version_$id"=>'2-4',"mark_$id"=>'absent']);
        check($read()['cost_cents']===0,'Absence clears pay');
        $data = employeeHistory($db,$id,0);
        check(count($data['shifts'])===1 && count($data['shifts'][$day]['previous'])===4,'Corrections grouped under one workday');
        check($data['shifts'][$day]['current']['mark']==='absent','Most recent correction first');
        $offset = 0;
        ob_start();
        require __DIR__.'/../views/office/employee-history.php';
        $html = ob_get_clean();
        foreach (['Earlier entries (4)','Brick stacking','Brick delivery','Sand sieving','R75.00','Sales','3 sales','R12.50 per sale','R432.50','R350.00','Absent'] as $text) {
            check(str_contains($html,$text),'History missing '.$text);
        }
        check((int)query($db,'SELECT COUNT(*) FROM attendance_duties WHERE employee_id=?',[$id])->fetchColumn()===3,'Duties retained in history');
        $beforeUnits = maxiOutput($db,$day);
        query($db,"INSERT INTO activity(actor,action,product,units,production_date,note) VALUES
            (?,'produce','maxi-bricks',5000,?,'test'),(?,'produce','stock-bricks',250,?,'test')",[$actor,$day,$actor,$day]);
        $units = maxiOutput($db,$day);
        check($units===$beforeUnits+5000,'Only Maxi output counts');
        $piece = ['role'=>'Operator','rate'=>'300','basis'=>'maxi','quantity'=>(string)$units];
        reject(fn()=>$write('2-5',['stacking'=>$piece]));
        reject(fn()=>$write('2-5',['production'=>['quantity'=>'1']+$piece]));
        $write('2-5',['production'=>$piece,'stacking'=>$tasks['stacking']]);
        check($read()['cost_cents']===maxiPay('300',$units)+10000,'Separate piece pay and stacking');
        $data=employeeHistory($db,$id,0);
        ob_start();
        require __DIR__.'/../views/office/employee-history.php';
        check(str_contains(ob_get_clean(),'7,000 bricks'),'Piece rate history');
    } finally {
        $db->rollBack();
    }
}
