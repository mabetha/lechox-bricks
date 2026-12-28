<section>
  <h2>Add team member</h2>
  <form method="post" class="inline">
    <?php fields('create') ?>
    <label>Username<input name="username" maxlength="48" autocomplete="off" required></label>
    <label>Email<input name="email" type="email" maxlength="190" required></label>
    <label>Role
      <select name="role">
        <option value="supervisor">Supervisor</option>
        <option value="manager">Manager</option>
        <option value="admin">Admin</option>
      </select>
    </label>
    <label>Password<input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
    <button>Create account</button>
  </form>
</section>
<?php foreach ($data['users'] as $member): ?>
  <section>
    <small><?= e($member['role']) ?> · <?= $member['active'] ? 'Active' : 'Disabled' ?></small>
    <h2><?= e($member['username']) ?></h2>
    <p><?= e($member['email']) ?></p>
    <details>
      <summary>Change username</summary>
      <form method="post" class="inline">
        <?php fields('rename_user') ?>
        <input type="hidden" name="user" value="<?= e($member['id']) ?>">
        <label>Username<input name="username" maxlength="48" autocomplete="off" value="<?= e($member['username']) ?>" required></label>
        <button>Save username</button>
      </form>
    </details>
    <?php if ($member['id'] !== $user['id']): ?>
      <details>
        <summary>Manage account</summary>
        <form method="post" class="inline">
          <?php fields('reset') ?>
          <input type="hidden" name="user" value="<?= e($member['id']) ?>">
          <label>New password<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
          <button>Reset password</button>
        </form>
        <form method="post">
          <?php fields('toggle') ?>
          <input type="hidden" name="user" value="<?= e($member['id']) ?>">
          <button><?= $member['active'] ? 'Disable' : 'Enable' ?> account</button>
        </form>
      </details>
    <?php endif ?>
  </section>
<?php endforeach ?>
