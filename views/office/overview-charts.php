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
<link rel="stylesheet" href="/css/overview.css">
<div class="overview-charts">
  <section aria-labelledby="production-heading">
    <div class="chart-heading">
      <h2 id="production-heading">Production</h2>
      <div class="period-switch" role="group" aria-label="Production period">
        <?php foreach (['week'=>7,'month'=>30] as $key=>$days): ?>
          <a href="?page=overview&amp;period=<?= $key ?>" <?= $days === $period ? 'aria-current="true"' : '' ?>>Last <?= $days ?> days</a>
        <?php endforeach ?>
      </div>
    </div>
    <div class="chart-value"><?= number_format(array_sum($series)) ?> <small>units produced</small></div>
    <small><?= date('d M',strtotime(array_key_first($series))) ?> – <?= date('d M Y',strtotime(array_key_last($series))) ?></small>
    <?php if ($peak): ?>
      <div class="daily-chart">
        <div class="chart-scale" aria-hidden="true">
          <span><?= number_format($ceiling) ?></span><span><?= number_format($ceiling/2) ?></span><span>0</span>
        </div>
        <div class="daily-bars">
          <?php $i = 0; foreach ($series as $date=>$units):
            $time = strtotime($date);
            $height = 100 * $units / $ceiling;
            $description = date('d M Y', $time).' · '.number_format($units).' units';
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
      <p class="chart-empty">No production recorded in the last <?= $period ?> days.</p>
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
    <div class="stock-key ready">Finished stock <strong><?= number_format($finished) ?></strong></div>
    <div class="stock-key waiting">Curing <strong><?= number_format($curing) ?></strong></div>
  </section>
</div>
