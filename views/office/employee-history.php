<?php
if (!$data['profile']) {
    echo '<section>Employee not found.</section>';
    return;
}
$person = $data['profile'][0];
$id = $person['employee_id'];
$money = static fn(int $cents): string => 'R'.number_format($cents / 100,2);
$work = static function (array $entry) use ($money): void {
    if ($entry['mark'] === 'absent') {
        echo 'Absent';
        return;
    }
    if (!empty($entry['needs_quantity'])) {
        echo 'Pay basis changed. Confirm quantity in attendance.';
        return;
    }
    $duties = $entry['duties'] ?: ['production'=>['role'=>$entry['job_role'], 'basis'=>$entry['rate_basis'],
        'quantity'=>$entry['quantity'], 'rate'=>$entry['rate'], 'cost'=>$entry['cost_cents']]];
    foreach ($duties as $key=>$duty):
        $basis = $duty['basis'];
        $quantity = amount($duty['quantity']);
        $units = match ($basis) {
            'maxi'=>number_format((int)$quantity).' Maxi Bricks', 'day'=>'1 day', 'hour'=>$quantity.' hours', 'unit'=>$quantity.($key === 'sales' ? ($quantity === '1' ? ' sale' : ' sales') : ' units'),
            'week','month'=>$quantity.' paid days',
        };
?>
    <div><strong><?= e(WORK_DUTIES[$key]) ?></strong> · <?= e($duty['role']) ?> · <?= $money($duty['cost']) ?>
      <small><?= e($units) ?> · R<?= e($duty['rate']) ?> per <?= $basis === 'maxi' ? number_format(MAXI_TARGET).' bricks (≈ R'.number_format($duty['rate']/MAXI_TARGET,6).' each)' : match ([$key,$basis]) {
          ['sieving','unit']=>'unit sieved', ['sales','unit']=>'sale', default=>e(strtolower(PAY_PERIODS[$basis]))
      } ?></small>
    </div>
<?php endforeach;
};
?>
<div class="section-heading">
  <h2>History · <?= e($person['full_name']) ?></h2>
  <small>Employee #<?= e($id) ?></small>
</div>
<h3>Attendance and pay</h3>
<?php if (!$data['shifts']): ?><section>No attendance recorded on this page.</section>
<?php else: ?>
<div class="table">
  <table aria-label="Attendance and pay">
    <thead><tr><th scope="col">Work date</th><th scope="col">Duties and rates</th><th scope="col" class="qty">Total pay</th><th scope="col" class="qty">Production only</th><th scope="col">Recorded by</th></tr></thead>
    <tbody>
    <?php foreach ($data['shifts'] as $date=>$shift):
        $current = $shift['current'];
        $total = $current['cost_cents'];
        $production = $current['duties'] ? ($current['duties']['production']['cost'] ?? 0) : $total;
    ?>
      <tr>
        <td><a href="?page=attendance&amp;day=<?= e($date) ?>"><?= e($date) ?></a><small><?= e(ucfirst($current['mark'] ?? 'Pending')) ?></small></td>
        <td>
          <?php $work($current) ?>
          <?php if (!empty($current['adjusted'])): ?><small>Updated from the workday profile</small><?php endif ?>
          <?php if ($shift['previous']): ?>
            <details>
              <summary>Earlier entries (<?= count($shift['previous']) ?>)</summary>
              <?php foreach ($shift['previous'] as $prior): ?>
                <p><?= e($prior['recorded_at']) ?> SAST · <?= e($prior['username']) ?> · <?= $money($prior['cost_cents']) ?></p>
                <?php $work($prior) ?>
              <?php endforeach ?>
            </details>
          <?php endif ?>
        </td>
        <td class="qty"><?= $total === null ? '—' : $money($total) ?></td>
        <td class="qty"><?= $production === null ? '—' : $money($production) ?></td>
        <td><?= e($current['username']) ?><small><?php tableTimestamp($current['recorded_at']) ?></small></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>
<div class="section-heading">
  <?php if ($offset): ?><a href="?page=employees&amp;history=<?= e($id) ?>&amp;offset=<?= max(0,$offset-20) ?>">← Newer dates</a><?php endif ?>
  <?php if ($data['more']): ?><a href="?page=employees&amp;history=<?= e($id) ?>&amp;offset=<?= $offset+20 ?>">Older dates →</a><?php endif ?>
</div>
<h3>Role and rate history</h3>
<div class="table">
  <table class="pay-log" aria-label="Role and rate history">
    <thead><tr><th scope="col">Recorded (SAST)</th><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Rate</th><th scope="col">Per</th><th scope="col">Status</th><th scope="col">Recorded by</th></tr></thead>
    <tbody>
    <?php foreach ($data['profile'] as $change): ?>
      <tr>
        <td><?php tableTimestamp($change['recorded_at']) ?></td><td><?= e($change['full_name']) ?></td>
        <td><?= e($change['job_role']) ?></td><td>R<?= e($change['rate']) ?></td>
        <td><?= e(PAY_PERIODS[$change['rate_basis']]) ?></td><td><?= $change['active'] ? 'Active' : 'Inactive' ?></td>
        <td><?= e($change['username']) ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
