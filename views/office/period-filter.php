<link rel="stylesheet" href="/css/overview.css?v=overview3">
<?php $range = $data['range']; ?>
<?php if ($range['error']): ?><p role="alert"><?= e($range['error']) ?></p><?php endif ?>
<form class="overview-filter" method="get">
  <input type="hidden" name="page" value="<?= e($page) ?>">
  <?php foreach (['from','to'] as $key): ?>
    <label><?= ucfirst($key) ?><input type="date" name="<?= $key ?>" value="<?= $range[$key] ?>" max="<?= date('Y-m-d') ?>" required></label>
  <?php endforeach ?>
  <button type="submit">Apply dates</button>
  <div class="period-switch" role="group" aria-label="Date range">
    <?php foreach (['today'=>'Today','week'=>'Last 7 days','month'=>'Last 30 days','mtd'=>'This month'] as $key=>$label): ?>
      <a href="?page=<?= e($page) ?>&amp;period=<?= $key ?>" <?= $range['preset']===$key ? 'aria-current="true"' : '' ?>><?= $label ?></a>
    <?php endforeach ?>
  </div>
</form>
