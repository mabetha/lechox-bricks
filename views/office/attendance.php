<?php $size = count($data['roster']); $today = date('Y-m-d') ?>
<link rel="stylesheet" href="/css/attendance.css">
<script defer src="/js/attendance.js"></script>
<div class="attendance-tools">
  <form class="inline" method="get">
    <input type="hidden" name="page" value="attendance">
    <label>Work date<input name="day" type="date" required min="1000-01-01" max="<?= $today ?>" value="<?= e($data['day']) ?>"></label>
    <button>View day</button>
    <?php if ($data['day'] !== $today): ?><a href="?page=attendance">Today</a><?php endif ?>
  </form>
  <div>
    <a href="?page=employees"><?php icon('employees') ?> Employee register</a>
    <a href="?page=margins&amp;day=<?= e($data['day']) ?>">Daily costs <?php icon('arrow') ?></a>
  </div>
</div>
<div class="section-heading">
  <h2><?= e(date('l, d M Y',strtotime($data['day']))) ?></h2>
  <small id="attendance-count" role="status"><?= $size ?> employees</small>
</div>
<div class="attendance-bar">
  <div class="attendance-total" aria-live="polite">
    <small>Daily labour</small>
    <strong id="labour"><?= $data['labour'] === null ? '—' : 'R'.number_format($data['labour']/100,2) ?></strong>
  </div>
  <div class="attendance-filters" role="group" aria-label="Filter attendance">
    <?php foreach (['all'=>'All','present'=>'Present','absent'=>'Absent','unmarked'=>'Unmarked'] as $key=>$label): ?>
      <button type="button" data-filter="<?= $key ?>" aria-pressed="<?= $key==='all' ? 'true' : 'false' ?>" <?= !$size ? 'disabled' : '' ?>>
        <?= $label ?><strong><?= $key==='all' ? $size : $data[$key] ?></strong>
      </button>
    <?php endforeach ?>
  </div>
  <button class="save-attendance" type="submit" form="attendance" <?= !$size ? 'disabled' : '' ?>>Save attendance</button>
</div>
<div class="attendance-search" <?= !$size ? 'hidden' : '' ?>>
  <input type="search" id="attendance-search" aria-label="Search employees" placeholder="Search by name, role or number">
  <button type="button" id="attendance-clear" hidden>Clear filters</button>
  <small>Totals and changes cover the full register.</small>
</div>
<form id="attendance" method="post" action="?page=attendance&amp;day=<?= e($data['day']) ?>">
  <?php fields('attendance') ?>
  <input type="hidden" name="work_day" value="<?= e($data['day']) ?>">
  <div class="table">
    <table class="attendance-register" aria-label="Daily employee attendance">
      <thead><tr>
        <th scope="col">Employee</th>
        <th scope="col">Job role</th>
        <th scope="col">Pay rate</th>
        <th scope="col">Attendance</th>
        <th scope="col">Work details</th>
        <th scope="col" class="qty">Labour cost</th>
      </tr></thead>
      <tbody>
      <?php foreach ($data['roster'] as $person):
          $id = $person['employee_id'];
          $basis = $person['rate_basis'];
      ?>
        <tr class="attendance-row" data-rate="<?= e($person['rate']) ?>" data-basis="<?= e($basis) ?>"
            data-search="<?= e($person['full_name'].' '.$person['job_role'].' #'.$id) ?>">
          <td>
            <input type="hidden" name="version_<?= $id ?>" value="<?= $person['version'].'-'.$person['revision'] ?>">
            <strong><?= e($person['full_name']) ?></strong><small>Employee #<?= $id ?></small>
          </td>
          <td><?= e($person['job_role']) ?></td>
          <td>R<?= e($person['rate']) ?><small>per <?= e(strtolower(PAY_PERIODS[$basis])) ?></small></td>
          <td>
            <fieldset aria-label="<?= e($person['full_name']) ?> attendance">
              <?php foreach (['present'=>'Present','absent'=>'Absent'] as $value=>$text): ?>
                <label><input type="radio" name="mark_<?= $id ?>" value="<?= $value ?>" <?= $person['mark']===$value ? 'checked' : '' ?>><?= $text ?></label>
              <?php endforeach ?>
            </fieldset>
          </td>
          <td>
            <?php if (!empty($person['needs_quantity'])): ?>
              <small>Pay basis changed. Confirm attendance and enter the new quantity.</small>
            <?php endif ?>
            <?php if ($basis !== 'day'): ?>
              <?php [$label,$max] = ATTENDANCE_INPUTS[$basis]; $step = $basis === 'hour' ? '0.01' : '1' ?>
              <label><?= e($label) ?><input type="number" name="qty_<?= $id ?>" min="<?= $step ?>" step="<?= $step ?>" max="<?= $max ?>"
                value="<?= $person['mark']==='present' ? e(amount($person['quantity'])) : '' ?>"></label>
            <?php else: ?>
              <span class="day-quantity"><?= $person['mark']==='present' ? '1 day' : '—' ?></span>
            <?php endif ?>
          </td>
          <td class="qty"><output><?= $person['cost_cents'] === null ? '—' : 'R'.number_format($person['cost_cents']/100,2) ?></output></td>
        </tr>
      <?php endforeach ?>
        <tr id="attendance-empty" <?= $size ? 'hidden' : '' ?>>
          <td colspan="6">
            <?php if ($size): ?>No employees match these filters.
            <?php else: ?>No active employees for this date. <a href="?page=employees">Add an employee</a><?php endif ?>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</form>
<?php if ($size): ?>
  <p>Absences contribute R0. For weekly or monthly rates, enter the paid working days in that period.</p>
<?php endif ?>
