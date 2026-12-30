<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="preload" as="font" type="font/woff2" href="/fonts/dm-sans-latin.woff2" crossorigin>
  <title><?= $user ? e($pages[$page]) : 'Sign in' ?> | Lechox Operations</title>
  <link rel="stylesheet" href="/css/office.css?v=login4">
  <link rel="stylesheet" href="/css/toasts.css">
  <script defer src="/js/toasts.js"></script>
  <?php if ($user): ?>
    <link rel="stylesheet" href="/css/tables.css">
    <?php if (in_array($page, ['yard','orders','employees'], true)): ?><link rel="stylesheet" href="/css/form-dialog.css"><?php endif ?>
    <?php if ($page === 'yard'): ?><link rel="stylesheet" href="/css/yard.css"><?php endif ?>
    <script defer src="/js/tables.js"></script>
    <link rel="stylesheet" href="/css/dropdowns.css">
    <?php if (in_array($page,['employees','expenses'],true)): ?><link rel="stylesheet" href="/css/create-option.css"><?php endif ?>
    <script defer src="/js/dropdowns.js?v=2"></script>
  <?php endif ?>
</head>
<body class="<?= $user ? 'workspace' : 'signin' ?>">
<?php require __DIR__.'/icons.php' ?>
<?php if ($user): ?>
<aside>
  <div class="brand-bar">
    <a href="/" title="Lechox Bricks website"><img src="/img/logo.jpg" alt="Lechox Bricks"></a>
    <button id="sidebar-toggle" type="button" aria-controls="office-menu" aria-expanded="true"
            aria-label="Collapse sidebar" title="Collapse sidebar" hidden>
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="18" rx="3"/><path d="M9 3v18m7-12-3 3 3 3"/></svg>
    </button>
    <button id="menu-toggle" aria-expanded="false" aria-controls="office-menu" hidden>
      <?php icon('menu') ?> Menu
    </button>
  </div>
  <nav id="office-menu" aria-label="Operations">
    <?php foreach ($navigation as $category=>$links): ?>
      <?php if (isset($links[$page])) $currentGroup = $category ?>
      <details class="nav-group" <?= isset($links[$page]) ? 'open' : '' ?>>
        <summary>
          <?= e($category) ?>
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <?php foreach ($links as $key=>$label): ?>
          <a href="?page=<?= e($key) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>>
            <?php icon($key) ?><span><?= e($label) ?></span>
          </a>
        <?php endforeach ?>
      </details>
    <?php endforeach ?>
  </nav>
</aside>
<script defer src="/js/office-menu.js?v=2"></script>
<header class="topbar">
  <div class="crumb"><?php icon($page) ?> <?= e($currentGroup) ?> <span>/</span> <b><?= e($pages[$page]) ?></b></div>
  <div class="account">
    <span class="monogram" aria-hidden="true"><?= e(strtoupper(substr($user['username'],0,1))) ?></span>
    <div><b><?= e($user['username']) ?></b><span><?= e(ucfirst($user['role'])) ?></span></div>
  </div>
  <form method="post"><?php fields('logout') ?><button title="Sign out"><?php icon('signout') ?> Sign out</button></form>
</header>
<?php endif ?>
<main>
  <div class="toast-stack">
    <?php foreach (['error'=>'Error', 'warning'=>'Warning', 'info'=>'Information', 'notice'=>'Success'] as $kind=>$title): ?>
      <?php if (!isset($_SESSION[$kind])) continue; ?>
      <div class="toast toast-<?= $kind ?>">
        <div role="<?= $kind === 'error' ? 'alert' : 'status' ?>">
          <strong><?= $title ?></strong>
          <div><?= e($_SESSION[$kind]) ?></div>
        </div>
        <button type="button" aria-label="Dismiss notification" hidden>×</button>
      </div>
    <?php unset($_SESSION[$kind]); endforeach ?>
  </div>
  <?php if (!$user): ?>
    <section class="login">
      <a href="/"><img src="/img/logo.jpg" width="2055" height="665" alt="Lechox Bricks"></a>
      <small>Operations portal</small>
      <h1>Staff sign in</h1>
      <form method="post">
        <?php fields('login') ?>
        <label>Email address<input type="email" name="email" autocomplete="username" autocapitalize="none" spellcheck="false" required></label>
        <div class="login-password">
          <label for="login-password">Password</label>
          <input id="login-password" type="password" name="password" autocomplete="current-password" required>
          <button type="button" aria-controls="login-password" hidden>Show password</button>
        </div>
        <button type="submit">Sign in <?php icon('arrow') ?></button>
      </form>
      <a class="website-link" href="/"><?php icon('arrow') ?> Visit the Lechox Bricks website</a>
      <script defer src="/js/login.js"></script>
    </section>
  <?php else: ?>
    <div class="page-heading">
      <div>
        <h1><?= e($pages[$page]) ?></h1>
        <div class="date"><?php icon('calendar') ?> <?= e(date('l, j F Y')) ?> · SAST</div>
      </div>
      <?php if ($page === 'overview'): ?>
        <a class="primary" href="?page=yard#record-production"><?php icon('plus') ?> Record production</a>
      <?php elseif ($page === 'employees' && isset($data['profile'])): ?>
        <a class="primary secondary-action" href="?page=employees">Back to employees</a>
      <?php elseif ($page === 'employees'): ?>
        <div class="employee-actions">
          <a class="primary secondary-action" href="?page=attendance"><?php icon('attendance') ?> Mark attendance</a>
          <button type="button" data-employee-dialog aria-haspopup="dialog" aria-controls="employee-new"><?php icon('plus') ?> Add employee</button>
        </div>
      <?php elseif ($page === 'orders' && $manager): ?>
        <button type="button" aria-haspopup="dialog" aria-controls="new-order"><?php icon('plus') ?> Create an order</button>
      <?php elseif ($page === 'yard'): ?>
        <div class="yard-actions">
          <a class="primary secondary-action" href="?page=timesheet"><?php icon('timesheet') ?> Hourly counts</a>
          <button type="button" aria-haspopup="dialog" aria-controls="record-production"><?php icon('plus') ?> Record production</button>
        </div>
      <?php endif ?>
    </div>
    <?php require __DIR__ . "/$page.php" ?>
  <?php endif ?>
</main>
</body>
</html>
