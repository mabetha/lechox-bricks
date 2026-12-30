<?php
require __DIR__.'/period-filter.php';
$report = $data['profit'];
$money = static fn(?int $amount): string => $amount === null ? 'Unavailable' :
    ($amount<0 ? '−' : '').'R'.number_format(abs($amount)/100,2);
?>
<section class="period-profit">
  <div class="chart-heading">
    <h2>Profit and loss</h2>
    <a href="?page=margins">Daily production margins <?php icon('arrow') ?></a>
  </div>
  <small><?= date('d M Y',strtotime($range['from'])) ?> – <?= date('d M Y',strtotime($range['to'])) ?> · <?= $report['count'] ?> paid invoices</small>
  <div class="profit-lines">
    <dl>
      <?php foreach (['Fully paid invoices'=>$report['paid'],'Less VAT'=>$report['vat'],'Sales excluding VAT'=>$report['sales']] as $label=>$value): ?>
        <div><dt><?= $label ?></dt><dd><?= $money($value) ?></dd></div>
      <?php endforeach ?>
    </dl>
    <dl>
      <?php foreach (['Estimated cost of units sold'=>$report['expense'],'Stacking'=>$report['stacking'],'Delivery'=>$report['delivery'],'Sand sieving'=>$report['sieving'],'Sales wages'=>$report['salesPay'],'Production wages on days without output'=>$report['idle'],'Yard overheads'=>$report['overheads']] as $label=>$value): ?>
        <div><dt><?= $label ?></dt><dd><?= $money($value) ?></dd></div>
      <?php endforeach ?>
    </dl>
  </div>
  <strong class="chart-value <?= $report['profit']<0 ? 'negative' : '' ?>">
    Estimated <?= $report['profit']<0 ? 'loss' : 'profit' ?> <?= $money($report['profit']) ?>
  </strong>
  <?php if ($report['expense']===null): ?><p>Production records or material costs are missing for units sold.</p><?php endif ?>
  <?php if ($report['incomplete']): ?><p>Attendance is incomplete. Only recorded wages are included.</p><?php endif ?>
  <p>Payments received during this period, including instalments <strong><?= $money($report['receipts']) ?></strong></p>
  <p>Profit includes the full sale once, on the final payment date. Each product’s cost uses average materials and production wages per unit made in the period. Stacking, delivery, sand sieving and sales wages use work dates. Yard overheads use the payment date in <a href="?page=expenses&amp;from=<?= $range['from'] ?>&amp;to=<?= $range['to'] ?>">Expenses</a>.</p>
  <?php foreach ($report['prior'] as $code=>$date): ?>
    <p><?= e($products[$code]['name'] ?? $code) ?> had no output in this period. Costs use the last production day, <?= e($date) ?>.</p>
  <?php endforeach ?>
</section>
