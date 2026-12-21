<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="preload" as="font" type="font/woff2" href="/fonts/dm-sans-latin.woff2" crossorigin>
  <title><?= $user ? e($pages[$page]) : 'Sign in' ?> | Lechox Operations</title>
  <link rel="stylesheet" href="/css/office.css">
  <?php if ($user): ?>
    <link rel="stylesheet" href="/css/tables.css">
    <?php if (in_array($page, ['yard','orders','employees'], true)): ?><link rel="stylesheet" href="/css/form-dialog.css"><?php endif ?>
    <?php if ($page === 'yard'): ?><link rel="stylesheet" href="/css/yard.css"><?php endif ?>
    <script defer src="/js/tables.js"></script>
    <link rel="stylesheet" href="/css/dropdowns.css">
    <script defer src="/js/dropdowns.js"></script>
  <?php endif ?>
</head>
<body class="<?= $user ? 'workspace' : 'signin' ?>">
<?php require __DIR__.'/icons.php' ?>
<?php if ($user): ?>
<aside>
  <div class="brand-bar">
    <a href="/" title="Lechox Bricks website"><img src="/img/logo.jpg" alt="Lechox Bricks"></a>
    <button id="menu-toggle" aria-expanded="false" aria-controls="office-menu" hidden>
      <?php icon('menu') ?> Menu
    </button>
  </div>
  <nav id="office-menu" aria-label="Operations">
    <?php foreach ($navigation as $category=>$links): ?>
      <?php if (isset($links[$page])) $currentGroup = $category ?>
      <div class="nav-group" role="group" aria-label="<?= e($category) ?>">
        <small><?= e($category) ?></small>
        <?php foreach ($links as $key=>$label): ?>
          <a href="?page=<?= e($key) ?>" <?= $page === $key ? 'aria-current="page"' : '' ?>>
            <?php icon($key) ?><?= e($label) ?>
          </a>
        <?php endforeach ?>
      </div>
    <?php endforeach ?>
  </nav>
</aside>
<script defer src="/js/office-menu.js"></script>
<header class="topbar">
  <div class="crumb"><?php icon($page) ?> <?= e($currentGroup) ?> <span>/</span> <b><?= e($pages[$page]) ?></b></div>
  <div class="account">
    <span class="monogram" aria-hidden="true"><?= e(strtoupper(substr($user['email'],0,1))) ?></span>
    <div><b><?= e($user['email']) ?></b><span><?= e(ucfirst($user['role'])) ?></span></div>
  </div>
  <form method="post"><?php fields('logout') ?><button title="Sign out"><?php icon('signout') ?> Sign out</button></form>
</header>
<?php endif ?>
<main>
  <?php if (isset($_SESSION['error'])): ?>
    <p class="error" role="alert"><?= e($_SESSION['error']) ?></p>
  <?php elseif (isset($_SESSION['notice'])): ?>
    <p class="notice" role="status"><?= e($_SESSION['notice']) ?></p>
  <?php endif; unset($_SESSION['error'], $_SESSION['notice']) ?>
  <?php if (!$user): ?>
    <section class="login">
      <a href="/"><img src="/img/logo.jpg" alt="Lechox Bricks"></a>
      <small>Operations portal</small>
      <h1>Staff sign in</h1>
      <form method="post">
        <?php fields('login') ?>
        <label>Email address<input type="email" name="email" autocomplete="username" required></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button>Sign in →</button>
      </form>
    </section>
  <?php else: ?>
    <div class="page-heading">
      <div>
        <h1><?= e($pages[$page]) ?></h1>
        <div class="date"><?php icon('calendar') ?> <?= e(date('l, j F Y')) ?> · SAST</div>
      </div>
      <?php if ($page === 'overview'): ?>
        <a class="primary" href="?page=yard#record-production"><?php icon('plus') ?> Record production</a>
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
