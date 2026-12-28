<?php
$series = $data['production'];
$period = count($series);
$peak = max($series);
$ceiling = max(2, ceil($peak / 2) * 2);
$finished = array_sum(array_column($data['stock'], 'finished'));
$curing = array_sum(array_column($data['stock'], 'curing'));
$onHand = $finished + $curing;
$finishedShare = $onHand ? 100 * $finished / $onHand : 0;
?>

<?php if ($manager):
    $stockValues = $data['stockValues'];
    $stockMoney = static fn(?int $cents): string => $cents === null ? 'Price needed' : 'R'.number_format($cents/100,2);
?>
<div class="overview-values">
  <section>
    <div class="chart-heading"><h2>Value of products in stock</h2><a href="?page=margins">Selling prices</a></div>
    <div class="chart-value"><?= $stockValues['total'] === null ? 'Missing selling price' : $stockMoney($stockValues['total']) ?></div>
    <small><?= number_format($onHand) ?> units · Available and curing stock at current selling prices including transport</small>
    <dl>
      <?php foreach ($data['stock'] as $line): ?>
        <div><dt><?= e($products[$line['product']]['name'] ?? $line['product']) ?> · <?= number_format($line['units']) ?></dt>
          <dd><?= $stockMoney($stockValues['products'][$line['product']]) ?></dd></div>
      <?php endforeach ?>
    </dl>
  </section>
  <section>
    <div class="chart-heading"><h2>Raw materials in stock</h2><a href="?page=purchasing">Purchasing prices</a></div>
    <div class="chart-value"><?= $data['materialValue'] === null ? 'Missing purchasing prices' : 'R'.number_format($data['materialValue'],2) ?></div>
    <small>Current replacement cost including crusher transport and sand sieving loss</small>
    <dl>
      <?php foreach (MATERIAL_UNITS as $material=>$unit): ?>
        <div><dt><?= $material === 'sand' ? 'Usable sand' : ucfirst($material) ?> · <?= e(amount($data['materials'][$material])) ?> <?= e($unit) ?></dt>
          <dd><?= $data['materialValues'][$material] === null ? 'Price needed' : 'R'.number_format($data['materialValues'][$material],2) ?></dd></div>
      <?php endforeach ?>
    </dl>
  </section>
</div>
<?php endif ?>
<div class="overview-charts">
  <section aria-labelledby="production-heading">
    <div class="chart-heading">
      <h2 id="production-heading">Production</h2>
      <?php if ($range['step']>1): ?><small><?= $range['step'] ?>-day totals</small><?php endif ?>
    </div>
    <div class="chart-value"><?= number_format(array_sum($series)) ?> <small>units produced</small>
      <?php if ($manager): ?><small> · <?= $data['periodValue'] === null ? 'Missing selling prices' : 'R'.number_format($data['periodValue'],2).' at selling prices including transport' ?></small><?php endif ?>
    </div>
    <small><?= date('d M',strtotime(array_key_first($series))) ?> – <?= date('d M Y',strtotime($range['to'])) ?></small>
    <?php if ($peak): ?>
      <div class="daily-chart">
        <div class="chart-scale" aria-hidden="true">
          <span><?= number_format($ceiling) ?></span><span><?= number_format($ceiling/2) ?></span><span>0</span>
        </div>
        <div class="daily-bars">
          <?php $i = 0; foreach ($series as $date=>$units):
            $time = strtotime($date);
            $height = 100 * $units / $ceiling;
            $end = min($range['to'],date('Y-m-d',strtotime('+'.($range['step']-1).' days',$time)));
            $description = date('d M Y', $time).($end>$date ? ' – '.date('d M Y',strtotime($end)) : '').' · '.number_format($units).' units';
          ?>
            <div class="daily-bar" tabindex="0" role="img" aria-label="<?= e($description) ?>">
              <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <rect width="100" y="<?= 100-$height ?>" height="<?= $height ?>"/>
              </svg>
              <span class="bar-detail" aria-hidden="true"><?= e($description) ?></span>
              <?php if ($period === 7 || $i % 6 === 0 || $i === $period-1): ?>
                <span class="bar-day" aria-hidden="true"><?= date($period === 7 ? 'D' : 'd', $time) ?></span>
              <?php endif ?>
            </div>
          <?php $i++; endforeach ?>
        </div>
      </div>
    <?php else: ?>
      <p class="chart-empty">No production recorded for the selected dates.</p>
    <?php endif ?>
  </section>
  <section aria-labelledby="stock-heading">
    <div class="chart-heading"><h2 id="stock-heading">Stock on hand</h2><small>Current</small></div>
    <div class="chart-value"><?= number_format($onHand) ?> <small>units</small></div>
    <small><?= $onHand ? number_format($finishedShare,1).'% ready for dispatch' : 'No stock on hand' ?></small>
    <svg class="stock-split" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">
      <?php if ($onHand): ?>
        <rect class="ready" width="<?= $finishedShare ?>" height="10"/>
        <rect class="waiting" x="<?= $finishedShare ?>" width="<?= 100-$finishedShare ?>" height="10"/>
      <?php endif ?>
    </svg>
    <div class="stock-key ready">Available <strong><?= number_format($finished) ?><?= $manager ? ' · '.$stockMoney($stockValues['finished']) : '' ?></strong></div>
    <div class="stock-key waiting">Curing <strong><?= number_format($curing) ?><?= $manager ? ' · '.$stockMoney($stockValues['curing']) : '' ?></strong></div>
  </section>
</div>
