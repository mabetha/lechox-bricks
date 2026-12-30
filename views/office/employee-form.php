<?php $dialogId = 'employee-'.($employee['employee_id'] ?? 'new') ?>
<dialog class="form-dialog" id="<?= e($dialogId) ?>" aria-labelledby="<?= e($dialogId) ?>-title">
  <header>
    <h2 id="<?= e($dialogId) ?>-title" tabindex="-1" autofocus><?= $employee ? 'Edit employee #'.e($employee['employee_id']) : 'Add employee' ?></h2>
    <button type="button" data-dismiss aria-label="Close">×</button>
  </header>
  <form method="post" class="employee-form">
    <?php fields('employee') ?>
    <?php if ($employee): ?>
      <input type="hidden" name="employee_id" value="<?= e($employee['employee_id']) ?>">
      <input type="hidden" name="version" value="<?= e($employee['version']) ?>">
    <?php endif ?>
    <div class="dialog-fields">
      <label>Full name
        <input name="full_name" required maxlength="150" value="<?= e($employee['full_name'] ?? '') ?>">
      </label>
      <?php $pickerId = 'role-'.($employee['employee_id'] ?? 'new') ?>
      <div class="dropdown option-picker">
        <label for="<?= e($pickerId) ?>">Job role</label>
        <select id="<?= e($pickerId) ?>" name="job_role_id" required>
          <option value="">Choose a job role</option>
          <?php foreach ($data['roles'] as $role): ?>
            <?php $selected = ($employee['job_role_id'] ?? null) === $role['id']; ?>
            <?php if ($role['active'] || $selected): ?>
              <option value="<?= e($role['id']) ?>" <?= $selected ? 'selected' : '' ?>><?= e($role['name']) ?><?= $role['active'] ? '' : ' (retired)' ?></option>
            <?php endif ?>
          <?php endforeach ?>
        </select>
        <input hidden type="search" autocomplete="off" role="combobox" aria-expanded="false"
          aria-autocomplete="list" aria-controls="<?= e($pickerId) ?>-list" placeholder="Search job roles">
        <div class="dropdown-popup" hidden>
          <div role="status" hidden>No matching roles.</div>
          <div id="<?= e($pickerId) ?>-list" role="listbox" aria-label="Job roles">
            <div class="create-option" id="<?= e($pickerId) ?>-create" role="option" aria-selected="false"
              aria-haspopup="dialog" aria-controls="new-role">+ Create job role</div>
          </div>
        </div>
      </div>
      <label>Pay rate (R)
        <input type="number" name="rate" required min="0.01" max="999999.99" step="0.01" value="<?= e($employee['rate'] ?? '') ?>">
      </label>
      <label>Paid per
        <select name="rate_basis" required>
          <option value="">Choose a basis</option>
          <?php foreach (PAY_PERIODS as $key=>$label): ?>
            <option value="<?= e($key) ?>" <?= ($employee['rate_basis'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <?php if ($employee): ?>
        <label>Status
          <select name="status">
            <option value="active" <?= $employee['active'] ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= !$employee['active'] ? 'selected' : '' ?>>Inactive</option>
          </select>
        </label>
      <?php endif ?>
      <small>Rate changes apply to today’s attendance. Earlier workdays keep their rates. Employee records do not grant staff sign-in access.</small>
    </div>
    <footer>
      <button type="button" class="secondary-action" data-dismiss>Cancel</button>
      <button type="submit"><?= $employee ? 'Save changes' : 'Add employee' ?></button>
    </footer>
  </form>
</dialog>
