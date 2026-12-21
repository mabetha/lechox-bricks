<?php
$totalEmployees = count($data['employees']);
$active = count(array_filter(array_column($data['employees'], 'active')));
?>
<link rel="stylesheet" href="/css/employees.css">
<script defer src="/js/role-picker.js"></script>
<script defer src="/js/employees.js"></script>
<div class="section-heading">
  <h2>Employee directory</h2>
  <a href="?page=roles"><?php icon('roles') ?> Manage job roles</a>
</div>
<div class="employee-filters">
  <div role="group" aria-label="Filter by employee status">
    <?php foreach (['all'=>['All',$totalEmployees], 'active'=>['Active',$active], 'inactive'=>['Inactive',$totalEmployees-$active]] as $key=>[$label,$count]): ?>
      <button type="button" data-filter="<?= $key ?>" aria-pressed="<?= $key==='all' ? 'true' : 'false' ?>"><?= $label ?> <span><?= $count ?></span></button>
    <?php endforeach ?>
  </div>
  <input type="search" id="employee-search" aria-label="Search employees" placeholder="Search by name, role or number">
</div>
<div class="table">
  <table class="employee-register" aria-label="Employee register">
    <thead><tr>
      <th scope="col">Employee</th>
      <th scope="col">Job role</th>
      <th scope="col" class="qty">Pay rate</th>
      <th scope="col">Status</th>
      <th scope="col">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($data['employees'] as $employee): ?>
      <?php $id = $employee['employee_id']; $status = $employee['active'] ? 'active' : 'inactive' ?>
      <tr data-status="<?= $status ?>" data-search="<?= e($employee['full_name'].' '.$employee['current_role'].' #'.$id) ?>">
        <td><strong><?= e($employee['full_name']) ?></strong><small>Employee #<?= e($id) ?></small></td>
        <td><?= e($employee['current_role']) ?></td>
        <td class="qty">R<?= e($employee['rate']) ?> / <?= e(strtolower(PAY_PERIODS[$employee['rate_basis']])) ?></td>
        <td><span class="state <?= $employee['active'] ? '' : 'closed' ?>"><?= ucfirst($status) ?></span></td>
        <td>
          <div class="employee-actions">
            <?php foreach (['employee'=>'Edit','history'=>'History'] as $prefix=>$label): ?>
              <button type="button" class="secondary-action" data-employee-dialog aria-haspopup="dialog"
                aria-controls="<?= $prefix ?>-<?= e($id) ?>" aria-label="<?= $label ?> for <?= e($employee['full_name']) ?>"><?= $label ?></button>
            <?php endforeach ?>
          </div>
        </td>
      </tr>
    <?php endforeach ?>
    <tr id="no-employees" <?= $totalEmployees ? 'hidden' : '' ?>>
      <td colspan="5"><?= $totalEmployees ? 'No employees match these filters.' : 'No employees yet. Choose Add employee to start the register.' ?></td>
    </tr>
    </tbody>
  </table>
</div>
<?php if ($totalEmployees): ?>
  <div class="employee-results">
    <span id="employee-count" role="status"><?= $totalEmployees ?> employees</span>
    <button type="button" id="clear-employees" hidden>Clear filters</button>
  </div>
<?php endif ?>
<?php $employee = null; require __DIR__.'/employee-form.php' ?>
<?php foreach ($data['employees'] as $employee): ?>
  <?php require __DIR__.'/employee-form.php' ?>
  <dialog class="form-dialog employee-history" id="history-<?= e($employee['employee_id']) ?>" aria-labelledby="history-title-<?= e($employee['employee_id']) ?>">
    <header>
      <h2 id="history-title-<?= e($employee['employee_id']) ?>" tabindex="-1" autofocus>Role and rate history · <?= e($employee['full_name']) ?></h2>
      <button type="button" data-dismiss aria-label="Close">×</button>
    </header>
    <div class="history-body">
      <div class="table">
        <table class="pay-log" aria-label="Role and rate history">
          <thead><tr><th scope="col">Recorded (SAST)</th><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Rate</th><th scope="col">Per</th><th scope="col">Status</th><th scope="col">Recorded by</th></tr></thead>
          <tbody>
          <?php foreach ($data['changes'][$employee['employee_id']] as $change): ?>
            <tr>
              <td><?php tableTimestamp($change['recorded_at']) ?></td><td><?= e($change['full_name']) ?></td>
              <td><?= e($change['job_role']) ?></td><td>R<?= e($change['rate']) ?></td>
              <td><?= e(PAY_PERIODS[$change['rate_basis']]) ?></td><td><span class="state <?= $change['active'] ? '' : 'closed' ?>"><?= $change['active'] ? 'Active' : 'Inactive' ?></span></td>
              <td><?= e($change['email']) ?></td>
            </tr>
          <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </div>
  </dialog>
<?php endforeach ?>
<dialog id="new-role" aria-labelledby="role-title">
  <h2 id="role-title">Create job role</h2>
  <p>The new role will be selected for this employee and available to the team.</p>
  <form method="post">
    <?php fields('job_role') ?>
    <label>Role name<input name="name" required maxlength="100" pattern=".*\S.*" placeholder="e.g. Machine operator" autofocus></label>
    <div role="alert" hidden></div>
    <div class="role-actions">
      <button type="button" data-dismiss>Cancel</button>
      <button type="submit">Create and select</button>
    </div>
  </form>
</dialog>
