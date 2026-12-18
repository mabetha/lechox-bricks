<?php $employee = null; $active = count(array_filter(array_column($data['employees'], 'active'))) ?>
<link rel="stylesheet" href="/css/employees.css">
<script defer src="/js/role-picker.js"></script>
<section>
  <div class="section-heading">
    <h2>Add employee</h2>
    <a href="?page=roles"><?php icon('roles') ?> Manage job roles</a>
  </div>
  <p>Assign a job role and set the agreed pay rate. Dashboard access is managed separately.</p>
  <?php require __DIR__.'/employee-form.php' ?>
</section>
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
<h2>Employee directory</h2>
<p><?= $active ?> active · <?= count($data['employees']) - $active ?> inactive</p>
<?php if (!$data['employees']): ?>
  <section>No employees recorded yet. Add your first employee above.</section>
<?php else: ?>
  <script defer src="/js/employees.js"></script>
  <div class="inline employee-filters" hidden>
    <label>Search employees<input type="search" id="employee-search" placeholder="Name, job role or number"></label>
    <label>Show<select id="employee-status"><option value="">All employees</option><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
  </div>
  <p id="no-employees" hidden role="status">No employees match your search.</p>
<?php endif ?>
<?php foreach ($data['employees'] as $employee): ?>
  <section class="employee" data-status="<?= $employee['active'] ? 'active' : 'inactive' ?>">
    <div class="employee-heading">
      <div>
        <small>#<?= e($employee['employee_id']) ?> · <?= $employee['active'] ? 'Active' : 'Inactive' ?></small>
        <h2><?= e($employee['full_name']) ?></h2>
        <?= e($employee['current_role']) ?>
      </div>
      <strong>R<?= e($employee['rate']) ?> / <?= e(strtolower(PAY_PERIODS[$employee['rate_basis']])) ?></strong>
    </div>
    <details>
      <summary>Edit employee</summary>
      <?php require __DIR__.'/employee-form.php' ?>
    </details>
    <details>
      <summary>Role and rate history</summary>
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
    </details>
  </section>
<?php endforeach ?>
