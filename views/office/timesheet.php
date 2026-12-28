<?php
$today = date('Y-m-d');
$day = $data['day'];
$current = $day === $today ? (int)date('G') : SHIFT_END;
$selected = $data['product'];
$unit = $selected === 'interlocking-pavers' ? 'Pavers' : 'Bricks';
$values = array_column($data['counts'], $selected);
$total = array_sum($values);
$hours = count($values);
$peak = max([1, ...$values]);
$sheetUrl = '?page=timesheet&day='.$day.'&product=';
?>
<link rel="stylesheet" href="/css/timesheet.css?v=2">
<script defer src="/js/timesheet.js?v=2"></script>
<div class="shift-tools">
  <form method="get" id="shift-date">
    <input type="hidden" name="page" value="timesheet">
    <label>Production date<input type="date" name="day" min="1000-01-01" value="<?= e($day) ?>" max="<?= $today ?>" required></label>
    <button>View day</button>
  </form>
  <div><strong><?= date('l, d M Y', strtotime($day)) ?></strong><small>06:00–18:00 · SAST</small></div>
</div>
<h2>Product for the day</h2>
<div class="shift-products" role="group" aria-label="Product for the day">
  <?php foreach ($products as $slug=>$product):
    $saved = array_column($data['counts'], $slug);
  ?>
    <a href="<?= e($sheetUrl.$slug) ?>" <?= $slug === $selected ? 'aria-current="true"' : '' ?>>
      <img src="/<?= e($product['image']) ?>" alt="">
      <span><?= e($product['name']) ?><small><?= $saved ? number_format(array_sum($saved)).' recorded' : 'No counts yet' ?></small></span>
    </a>
  <?php endforeach ?>
</div>
<form method="post" id="counts" action="<?= e($sheetUrl.$selected) ?>">
  <?php fields('hour_count') ?>
  <input type="hidden" name="production_date" value="<?= e($day) ?>">
  <div class="count-summary">
    <div><small><?= $unit ?> made</small><strong id="day-total"><?= number_format($total) ?></strong></div>
    <div><small>Hours logged</small><strong id="logged"><?= $hours ?></strong> / <?= SHIFT_END-SHIFT_START ?></div>
    <div><small>Avg. per hour</small><strong id="hour-average"><?= $hours ? number_format($total / $hours, 1) : '—' ?></strong></div>
    <button>Save counts</button>
  </div>
  <div class="shift-caption">
    <strong><?= e($products[$selected]['name']) ?> · <?= date('d M', strtotime($day)) ?></strong>
    <a id="jump-hour" href="#slot-<?= max(SHIFT_START, min($current, SHIFT_END - 1)) ?>"><?= $current < SHIFT_START ? 'First hour' : ($current >= SHIFT_END ? 'Last hour' : 'Current hour') ?> ↓</a>
  </div>
  <p>Enter 0 for a stop. Leave unrecorded hours blank. To correct a count, replace it and save.</p>
  <div class="count-grid">
    <div class="count-row count-head">
      <span>Hour</span><span><?= $unit ?> made</span><span class="relative-output">Output vs. best hour</span><span>Status</span>
    </div>
    <?php for ($hour = SHIFT_START; $hour < SHIFT_END; $hour++):
      $future = $hour > $current;
      $window = productionWindow($hour);
      $key = $hour.'_'.$selected;
      $value = $data['counts'][$hour][$selected] ?? '';
    ?>
      <div id="slot-<?= $hour ?>" data-hour="<?= $hour ?>" class="count-row<?= $future ? ' upcoming' : '' ?><?= $current === $hour ? ' current' : '' ?>">
        <label for="qty-<?= $hour ?>"><?= $window ?><small><?= $current === $hour ? 'Current hour' : '' ?></small></label>
        <input type="number" id="qty-<?= $hour ?>" inputmode="numeric" min="0" max="100000000" name="count_<?= e($key) ?>"
          aria-label="<?= e($products[$selected]['name'].' '.$window) ?>" value="<?= e($value) ?>" placeholder="—" <?= $future ? 'disabled' : ($value !== '' ? 'required' : '') ?>>
        <input type="hidden" name="previous_<?= e($key) ?>" value="<?= e($value) ?>">
        <progress class="relative-output" aria-label="Output relative to best hour" max="<?= $peak ?>" value="<?= (int)$value ?>"></progress>
        <span class="count-state"><?= $future ? 'Upcoming' : ($value === '' ? 'Pending' : ($value === 0 ? 'Stopped' : 'Saved')) ?></span>
      </div>
    <?php endfor ?>
  </div>
</form>
<p class="shift-note">Hourly counts track performance only. Record the batch once in <a href="?page=yard#record-production">Production &amp; stock</a> to update inventory and costs.</p>
