<?php
$custom = overviewRange(['from'=>'2024-02-29','to'=>'2024-03-01'],7);
check($custom['days']===2 && !$custom['error'],'Leap day inclusive range');
check(overviewRange(['from'=>'2024-03-02','to'=>'2024-03-01'],7)['error']!==null,'Reject reversed dates');
check(overviewRange(['period'=>'today'],7)['days']===1,'Today only');
check(estimatedSoldCost(['a'=>20],['a'=>[
    ['units'=>10,'production_cost'=>'10.00'],['units'=>30,'production_cost'=>'60.00']
]])===3500,'Weight costs by units');
check(estimatedSoldCost(['b'=>1],[])===null,'Missing cost');
check(estimatedSoldCost([],[])===0,'No paid sales');
