<div class="columns kpis">
  <?php foreach ([
      ['yard','Produced today',$data['totals']['produce'] ?? 0,'units','yard'],
      ['orders','Dispatched today',$data['totals']['dispatch'] ?? 0,'units','orders'],
      ['list','Open orders',$data['open'],'orders','orders']
  ] as [$symbol,$label,$total,$unit,$target]): ?>
    <a class="metric" href="?page=<?= e($target) ?>">
      <span class="metric-icon"><?php icon($symbol) ?></span>
      <div><?= e($label) ?><strong><?= number_format($total) ?> <small><?= e($unit) ?></small></strong></div>
      <?php icon('arrow') ?>
    </a>
  <?php endforeach ?>
</div>
<?php require __DIR__.'/overview-charts.php' ?>
<div class="inventory-grid">
  <div>
    <?php require __DIR__.'/stock.php' ?>
  </div>
  <div>
    <?php require __DIR__.'/material-balances.php' ?>
  </div>
</div>
<?php if ($manager): ?>
  <div class="section-heading">
    <h2>Estimated margins</h2>
    <a href="?page=margins">Prices &amp; report <?php icon('arrow') ?></a>
  </div>
  <?php require __DIR__.'/margin-report.php' ?>
<?php endif ?>
<div class="section-heading">
  <h2>Recent activity</h2>
  <a href="?page=history">All activity <?php icon('arrow') ?></a>
</div>
<?php require __DIR__.'/history.php' ?>
