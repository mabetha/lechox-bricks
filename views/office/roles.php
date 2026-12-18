<?php
$editing = null;
foreach ($data['roles'] as $role) {
    if (($_GET['edit'] ?? '') === (string)$role['id']) {
        $editing = $role;
        break;
    }
}
?>
<section id="role-editor">
  <h2><?= $editing ? 'Edit job role' : 'Add job role' ?></h2>
  <form method="post" class="inline">
    <?php fields('job_role') ?>
    <label>Role name
      <input name="name" maxlength="100" placeholder="e.g. Machine operator" required
             value="<?= e($editing['name'] ?? '') ?>" <?= $editing ? 'autofocus' : '' ?>>
    </label>
    <?php if ($editing): ?>
      <input type="hidden" name="role_id" value="<?= e($editing['id']) ?>">
      <input type="hidden" name="version" value="<?= e($editing['version']) ?>">
      <label>Status<select name="status">
        <option value="active" <?= $editing['active'] ? 'selected' : '' ?>>Active</option>
        <option value="retired" <?= $editing['active'] ? '' : 'selected' ?>>Retired</option>
      </select></label>
      <a href="?page=roles">Cancel</a>
    <?php endif ?>
    <button><?= $editing ? 'Save role' : 'Add role' ?></button>
  </form>
</section>
<div class="section-heading">
  <h2>Role directory</h2>
  <a href="?page=employees">Assign roles in Employees <?php icon('arrow') ?></a>
</div>
<p>Retiring a role keeps existing assignments and prevents new ones. Renaming a role preserves past records.</p>
<div class="table">
  <table class="role-directory" aria-label="Job roles">
    <thead>
      <tr>
        <th scope="col">Job role</th>
        <th scope="col">Status</th>
        <th scope="col">Assignments</th>
        <th scope="col">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($data['roles'] as $role): ?>
        <tr>
          <td><?= e($role['name']) ?></td>
          <td><span class="state <?= $role['active'] ? '' : 'closed' ?>"><?= $role['active'] ? 'Active' : 'Retired' ?></span></td>
          <td><?= number_format($role['assigned']) ?> active <?= $role['assigned'] == 1 ? 'employee' : 'employees' ?></td>
          <td>
            <a href="?page=roles&amp;edit=<?= e($role['id']) ?>#role-editor" aria-label="Edit role <?= e($role['name']) ?>">Edit role</a>
          </td>
        </tr>
      <?php endforeach ?>
      <?php if (!$data['roles']): ?><tr><td colspan="4">No roles yet. Add your first job role above.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
