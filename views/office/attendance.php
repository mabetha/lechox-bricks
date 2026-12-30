<?php $size = count($data['roster']); $today = date('Y-m-d') ?>
<link rel="stylesheet" href="/css/form-dialog.css">
<link rel="stylesheet" href="/css/attendance.css?v=2">
<script defer src="/js/attendance.js?v=6"></script>
<div class="attendance-tools">
  <form class="inline" method="get">
    <input type="hidden" name="page" value="attendance">
    <label>Work date<input name="day" type="date" required min="1000-01-01" max="<?= $today ?>" value="<?= e($data['day']) ?>"></label>
    <button>View day</button>
    <?php if ($data['day'] !== $today): ?><a href="?page=attendance">Today</a><?php endif ?>
  </form>
  <div>
    <a href="?page=employees"><?php icon('employees') ?> Employees</a>
    <a href="?page=margins&amp;day=<?= e($data['day']) ?>">Daily costs <?php icon('arrow') ?></a>
  </div>
</div>
<div class="section-heading">
  <h2><?= e(date('l, d M Y',strtotime($data['day']))) ?></h2>
  <small id="attendance-count" role="status"><?= $size ?> employees</small>
</div>
<div class="attendance-bar">
  <div class="attendance-total" aria-live="polite">
    <small>Total pay · all duties</small>
    <strong id="labour"><?= $data['labour'] === null ? '—' : 'R'.number_format($data['labour']/100,2) ?></strong>
  </div>
  <div class="attendance-total" aria-live="polite">
    <small>Production only</small>
    <strong id="production-labour"><?= $data['production_labour'] === null ? '—' : 'R'.number_format($data['production_labour']/100,2) ?></strong>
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
  <input type="search" id="attendance-search" aria-label="Search employees" placeholder="Search by name, duty, role or number">
  <button type="button" id="attendance-clear" hidden>Clear filters</button>
  <small>Default shifts count as production. Use Set duties to record stacking, delivery, sand sieving or sales separately.</small>
</div>
<section class="maxi-pay">
  <strong>Maxi Brick piece pay · <?= number_format($data['maxiUnits']) ?> / <?= number_format(MAXI_TARGET) ?> bricks</strong>
  <p>Each selected worker earns their full production rate × <?= number_format($data['maxiUnits']) ?> ÷ <?= number_format(MAXI_TARGET) ?>.
    <?php if (!$data['maxiUnits']): ?>Record a Maxi Brick batch in Production &amp; stock first.
    <?php else: ?>Choose Set duties → Production → Maxi Brick piece pay. Save attendance to record pay.<?php endif ?>
  </p>
</section>
<form id="attendance" data-maxi="<?= $data['maxiUnits'] ?>" data-target="<?= MAXI_TARGET ?>" method="post" action="?page=attendance&amp;day=<?= e($data['day']) ?>">
  <?php fields('attendance') ?>
  <input type="hidden" name="work_day" value="<?= e($data['day']) ?>">
  <div class="table">
    <table class="attendance-register" aria-label="Daily employee attendance">
      <thead><tr>
        <th scope="col">Employee</th>
        <th scope="col">Default role</th>
        <th scope="col">Default rate</th>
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
            data-role="<?= e($person['job_role']) ?>" data-search="<?= e($person['full_name'].' '.$person['job_role'].' #'.$id) ?>">
          <td>
            <input type="hidden" name="version_<?= $id ?>" value="<?= $person['version'].'-'.$person['revision'] ?>">
            <strong><?= e($person['full_name']) ?></strong><small>Employee #<?= $id ?></small>
            <?php if ($person['added_later']): ?>
              <small>Added later · first recorded rate<?= !$person['revision'] ? ' · optional' : '' ?></small>
            <?php endif ?>
          </td>
          <td><?= e($person['job_role']) ?></td>
          <td>R<?= e($person['rate']) ?><small>per <?= e(strtolower(PAY_PERIODS[$basis])) ?></small>
            <?php if ($basis === 'day'): ?><small>≈ R<?= number_format($person['rate']/MAXI_TARGET,6) ?> / Maxi Brick</small><?php endif ?>
          </td>
          <td>
            <fieldset aria-label="<?= e($person['full_name']) ?> attendance">
              <?php foreach (['present'=>'Present','absent'=>'Absent'] as $value=>$text): ?>
                <label><input type="radio" name="mark_<?= $id ?>" value="<?= $value ?>" <?= $person['mark']===$value ? 'checked' : '' ?>><?= $text ?></label>
              <?php endforeach ?>
            </fieldset>
          </td>
          <td>
            <input class="duty-data" type="hidden" name="duties_<?= $id ?>" value="<?= e(json_encode($person['duties'], JSON_THROW_ON_ERROR)) ?>">
            <button type="button" class="set-duties" aria-haspopup="dialog">Set duties</button>
            <small class="duty-summary"><?php foreach ($person['duties'] as $key=>$duty): ?>
              <?= e(WORK_DUTIES[$key]) ?> · R<?= number_format($duty['cost']/100,2) ?>
            <?php endforeach ?></small>
            <div class="standard-work" <?= $person['duties'] ? 'hidden' : '' ?>>
              <?php if (!empty($person['needs_quantity'])): ?>
                <small>Pay basis changed. Confirm attendance and enter the new quantity.</small>
              <?php endif ?>
              <?php if ($basis !== 'day'): ?>
                <?php [$label,$max] = ATTENDANCE_INPUTS[$basis]; $step = $basis === 'hour' ? '0.01' : '1' ?>
                <label><?= e($label) ?><input type="number" name="qty_<?= $id ?>" min="<?= $step ?>" step="<?= $step ?>" max="<?= $max ?>"
                  value="<?= $person['mark']==='present' && !$person['duties'] ? e(amount($person['quantity'])) : '' ?>"></label>
              <?php else: ?>
                <span class="day-quantity"><?= $person['mark']==='present' ? '1 day' : '—' ?></span>
              <?php endif ?>
            </div>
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
<template id="duty-template">
  <dialog class="form-dialog" aria-labelledby="duty-title">
    <header><h2 id="duty-title"></h2><button type="button" data-close aria-label="Cancel">×</button></header>
    <form>
      <div class="dialog-fields">
        <p><?= e($data['day']) ?> · Choose all duties worked. Only Production pay goes into batch costs. Changes apply to this day only.</p>
        <datalist id="duty-roles">
          <?php foreach ($data['dutyRoles'] ?? [] as $role): ?><option value="<?= e($role) ?>"></option><?php endforeach ?>
        </datalist>
        <?php foreach (WORK_DUTIES as $key=>$name): ?>
          <div class="wide duty" data-key="<?= $key ?>">
            <label class="duty-toggle"><input type="checkbox"> <?= e($name) ?></label>
            <fieldset hidden disabled>
              <label>Job role<input data-role list="duty-roles" maxlength="100" required></label>
              <label><span>Rate (R)</span><input data-rate type="number" step="0.01" min="0.01" max="999999.99" required></label>
              <label>Pay per<select>
                <?php foreach (PAY_PERIODS as $basis=>$label): ?>
                  <option value="<?= $basis ?>" data-label="<?= e(ATTENDANCE_INPUTS[$basis][0] ?? '') ?>" data-max="<?= ATTENDANCE_INPUTS[$basis][1] ?? 1 ?>"><?= $basis === 'unit' ? match ($key) { 'sieving'=>'Unit sieved', 'sales'=>'Sale', default=>'Brick' } : e($label) ?></option>
                <?php endforeach ?>
                <?php if ($key === 'production'): ?>
                  <option value="maxi" <?= !$data['maxiUnits'] ? 'disabled' : '' ?>>Maxi Brick piece pay</option>
                <?php endif ?>
              </select></label>
              <label><span></span><input data-quantity type="number" required></label>
            </fieldset>
          </div>
        <?php endforeach ?>
        <output aria-live="polite"></output>
        <small>Apply duties, then save attendance to record the changes.</small>
      </div>
      <footer>
        <button type="button" class="secondary-action" data-default>Use default role</button>
        <button type="submit">Apply duties</button>
      </footer>
    </form>
  </dialog>
</template>
