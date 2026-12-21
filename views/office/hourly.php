<?php
$hourTotals = array_map('array_sum', $data['hourly']);
$timedUnits = array_sum($hourTotals);
?>
<section id="hourly">
  <h2>Production batches by hour</h2>
  <form class="inline" method="get" action="#hourly">
    <input type="hidden" name="page" value="yard">
    <label>Report date
      <input type="date" name="day" value="<?= e($data['day']) ?>" max="<?= date('Y-m-d') ?>" required>
    </label>
    <button>View day</button>
    <a href="?page=timesheet&amp;day=<?= e($data['day']) ?>">Hourly counts for this day →</a>
  </form>
  <p><strong><?= number_format($timedUnits + $data['untimed']) ?> units</strong> produced on <?= e(date('d M Y', strtotime($data['day']))) ?>.
    <?php if ($hourTotals): ?>
      <?= number_format($timedUnits / count($hourTotals), 1) ?> units per recorded hour on average.
    <?php endif ?>
    <?php if ($data['untimed']): ?>
      <?= number_format($data['untimed']) ?> units without an hour are excluded from hourly figures.
    <?php endif ?>
  </p>
  <?php if ($hourTotals): ?>
    <div class="table">
      <table aria-label="Hourly production by product">
        <thead><tr><th>Hour (SAST)</th><th>Product breakdown</th><th>Units</th><th>Output relative to peak</th></tr></thead>
        <tbody>
          <?php foreach ($data['hourly'] as $hour => $counts): ?>
            <tr>
              <td><?= productionWindow($hour) ?></td>
              <td><?php foreach ($counts as $slug => $count): ?>
                <div><?= e($products[$slug]['name'] ?? $slug) ?> · <?= number_format($count) ?></div>
              <?php endforeach ?></td>
              <td><strong><?= number_format($hourTotals[$hour]) ?></strong></td>
              <td><progress aria-label="Output relative to peak" value="<?= $hourTotals[$hour] ?>" max="<?= max($hourTotals) ?>"></progress></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p>No hourly entries for this day.</p>
  <?php endif ?>
</section>
