<?php
$series = $data['production'];
$period = count($series);
$peak = max($series);
$tick = max(2, 10 ** max(0,strlen((string)$peak)-2) * 2);
$ceiling = max($tick, ceil($peak / $tick) * $tick);
$ticks = array_map(static fn(int $n): int => (int)round($n * ($period - 1) / 4), range(0,4));
$dates = date('d M Y',strtotime($range['from']));
if ($range['from'] !== $range['to']) $dates .= ' – '.date('d M Y',strtotime($range['to']));
$finished = array_sum(array_column($data['stock'], 'finished'));
$curing = array_sum(array_column($data['stock'], 'curing'));
$onHand = $finished + $curing;
$finishedShare = $onHand ? 100 * $finished / $onHand : 0;
if ($manager):
    $stockValues = $data['stockValues'];
    $stockMoney = static fn(?int $cents): string => $cents === null ? 'Price needed' : 'R'.number_format($cents/100,2);
endif;
?>
<div class="overview-charts">
  <section aria-labelledby="production-heading">
    <div class="chart-heading">
      <h2 id="production-heading">Production</h2>
      <small><?= $dates ?></small>
    </div>
    <div class="chart-value"><?= number_format(array_sum($series)) ?> <small>units produced</small>
    </div>
    <?php if ($manager): ?>
      <small><?= $data['periodValue'] === null ? 'Missing selling prices' : 'R'.number_format($data['periodValue'],2).' at selling prices incl. transport' ?></small>
    <?php endif ?>
    <?php if ($range['step']>1): ?><small><?= $manager ? ' ·' : '' ?> <?= $range['step'] ?>-day totals</small><?php endif ?>
    <?php if ($peak): ?>
      <div class="daily-chart">
        <div class="chart-scale" aria-hidden="true">
          <span><?= number_format($ceiling) ?></span><span><?= number_format($ceiling/2) ?></span><span>0</span>
        </div>
        <div class="daily-bars<?= $period > 7 ? ' long-range' : '' ?>">
          <?php $i = 0; foreach ($series as $date=>$units):
            $time = strtotime($date);
            $height = 100 * $units / $ceiling;
            $end = min($range['to'],date('Y-m-d',strtotime('+'.($range['step']-1).' days',$time)));
            $description = date('d M Y', $time).($end>$date ? ' – '.date('d M Y',strtotime($end)) : '').' · '.number_format($units).' units';
          ?>
            <div class="daily-bar<?= $units === $peak ? ' peak-output' : '' ?>" tabindex="0" role="img" aria-label="<?= e($description) ?>">
              <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <rect width="100" y="<?= 100-$height ?>" height="<?= $height ?>"/>
              </svg>
              <span class="bar-detail" aria-hidden="true"><?= e($description) ?></span>
              <?php if ($period <= 7 || in_array($i,$ticks,true)): ?>
                <span class="bar-day" aria-hidden="true"><?= date($period <= 7 ? 'D' : 'd M', $time) ?></span>
              <?php endif ?>
            </div>
          <?php $i++; endforeach ?>
        </div>
      </div>
      <div class="production-peak">Highest <?= $range['step'] > 1 ? 'period total' : 'daily output' ?> <strong><?= number_format($peak) ?> units</strong></div>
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
    <?php foreach (['finished'=>['ready','Available',$finished], 'curing'=>['waiting','Curing',$curing]] as $state=>[$tone,$label,$quantity]): ?>
      <div class="stock-key <?= $tone ?>"><?= $label ?>
        <strong><?= number_format($quantity) ?>
          <?php if ($manager): ?><small><?= $stockMoney($stockValues[$state]) ?></small><?php endif ?>
        </strong>
      </div>
    <?php endforeach ?>
  </section>
</div>
<?php if ($manager):
    require __DIR__.'/overview-expenses.php';
?>
<div class="overview-values">
  <section>
    <div class="chart-heading"><h2>Value of products in stock</h2><a href="?page=margins">Selling prices</a></div>
    <div class="chart-value"><?= $stockValues['total'] === null ? 'Missing selling price' : $stockMoney($stockValues['total']) ?></div>
    <small><?= number_format($onHand) ?> units at current selling prices incl. transport</small>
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
