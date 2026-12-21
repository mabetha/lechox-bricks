<?php
$today = date('Y-m-d');
$current = $data['day'] === $today ? (int)date('G') : SHIFT_END;
$totals = array_map('array_sum', $data['counts']);
?>
<link rel="stylesheet" href="/css/timesheet.css">
<script defer src="/js/timesheet.js"></script>
<form class="inline" method="get">
  <input type="hidden" name="page" value="timesheet">
  <label>Production date<input type="date" name="day" value="<?= e($data['day']) ?>" max="<?= $today ?>" required></label>
  <button>View day</button>
  <a id="jump-hour" href="#slot-<?= max(SHIFT_START, min($current, SHIFT_END - 1)) ?>"><?= $current < SHIFT_START ? 'Jump to first hour' : ($current >= SHIFT_END ? 'Jump to last hour' : 'Jump to current hour') ?></a>
</form>
<p>Enter the number made during each hour. Leave unrecorded hours blank and enter 0 for a stop. To correct a count, replace it and save.</p>
<p>These counts track performance only. Record the batch once in <a href="?page=yard#record-production">Production &amp; stock</a> to update inventory and costs.</p>
<form method="post" id="counts" action="?page=timesheet&amp;day=<?= e($data['day']) ?>">
  <?php fields('hour_count') ?>
  <input type="hidden" name="production_date" value="<?= e($data['day']) ?>">
  <div class="count-summary">
    <div><strong id="day-total"><?= number_format(array_sum($totals)) ?></strong> units
      <small id="hour-average"><?= count($totals) ?> hours recorded</small>
    </div>
    <button>Save counts</button>
  </div>
  <div class="count-grid">
    <div class="count-row count-head">
      <span>Hour (SAST)</span>
      <?php foreach ($products as $product): ?><span><?= e($product['name']) ?></span><?php endforeach ?>
      <span>Total</span>
    </div>
    <?php for ($hour = SHIFT_START; $hour < SHIFT_END; $hour++):
      $future = $hour > $current;
      $window = productionWindow($hour);
    ?>
      <div id="slot-<?= $hour ?>" data-hour="<?= $hour ?>" class="count-row <?= $future ? 'upcoming' : '' ?>">
        <strong><?= $window ?><?php if ($future): ?><small>Upcoming</small><?php elseif ($hour === $current && $today === $data['day']): ?><small>Current hour</small><?php endif ?></strong>
        <?php foreach ($products as $slug=>$product):
          $key = $hour.'_'.$slug;
          $value = $data['counts'][$hour][$slug] ?? '';
        ?>
          <label><span><?= e($product['name']) ?></span>
            <input type="number" inputmode="numeric" min="0" max="100000000" name="count_<?= e($key) ?>"
              aria-label="<?= e($product['name'].' '.$window) ?>" value="<?= e($value) ?>" placeholder="—" <?= $future ? 'disabled' : ($value !== '' ? 'required' : '') ?>>
            <input type="hidden" name="previous_<?= e($key) ?>" value="<?= e($value) ?>">
          </label>
        <?php endforeach ?>
        <output><?= isset($totals[$hour]) ? number_format($totals[$hour]) : '—' ?></output>
      </div>
    <?php endfor ?>
  </div>
</form>
