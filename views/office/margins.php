<?php
$reportDate = new DateTimeImmutable($data['day']);
$today = date('Y-m-d');
$dailyProducts = array_column($data['margins'], null, 'product');
$total = $data['margins'] ? $data['margins'][array_key_last($data['margins'])] : null;
?>
<link rel="stylesheet" href="/css/margins.css">
<script src="/js/margins.js" defer></script>
<div class="margin-toolbar">
  <div>
    <small>DAILY PRODUCTION</small>
    <h2><?= e($reportDate->format('l, d M Y')) ?></h2>
  </div>
  <form method="get" class="report-date">
    <input type="hidden" name="page" value="margins">
    <?php if ($data['day'] > '0001-01-01'): ?>
      <a aria-label="Previous day" href="?page=margins&amp;day=<?= $reportDate->modify('-1 day')->format('Y-m-d') ?>">←</a>
    <?php endif ?>
    <input name="day" aria-label="Production date" type="date" value="<?= e($data['day']) ?>" min="0001-01-01" max="<?= $today ?>" required>
    <?php if ($data['day'] < $today): ?>
      <a aria-label="Next day" href="?page=margins&amp;day=<?= $reportDate->modify('+1 day')->format('Y-m-d') ?>">→</a>
    <?php endif ?>
    <button>View day</button>
    <?php if ($data['day'] !== $today): ?><a href="?page=margins">Today</a><?php endif ?>
  </form>
</div>
<?php if ($total): ?>
  <div class="margin-summary">
    <?php foreach (['revenue'=>'Potential sales','production_cost'=>($total['labour'] === null ? 'Materials only' : 'Materials + labour'),'profit'=>'Estimated profit','margin'=>'Profit margin'] as $key=>$label): ?>
      <?php $value = $total[$key] ?>
      <div class="metric">
        <?= e($label) ?>
        <strong class="<?= $value !== null && in_array($key,['profit','margin'],true) ? ($value < 0 ? 'negative' : 'positive') : '' ?>">
          <?= $value === null ? '—' : ($key === 'margin' ? e($value).'%' : 'R'.number_format($value,2)) ?>
        </strong>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
<?php require __DIR__.'/margin-report.php' ?>
<?php if ($manager) require __DIR__.'/labour.php' ?>

<div class="section-heading">
  <h2>Current selling prices</h2>
  <a href="?page=purchasing">Purchasing <?php icon('arrow') ?></a>
</div>
<p>Prices are per brick or paver. A backdated price changes estimates from its effective date until the next price change.</p>
<div class="columns selling-cards">
  <?php foreach ($products as $slug=>$product): ?>
    <?php
      $current = $data['selling'][$slug] ?? null;
      $production = $dailyProducts[$slug] ?? null;
    ?>
    <section>
      <div class="product-name">
        <img src="/<?= e($product['image']) ?>" alt="">
        <h2><?= e($product['name']) ?></h2>
      </div>
      <p class="current-price"><?= $current ? 'R'.e($current['price']).' from '.date('d M Y',strtotime($current['effective_on'])) : 'No selling price set' ?></p>
      <details <?= !$current ? 'open' : '' ?>>
        <summary><?= $current ? 'Edit price' : 'Set price' ?></summary>
        <form method="post" data-day="<?= e($data['day']) ?>" data-cost="<?= e($production['unit_cost'] ?? '') ?>">
          <?php fields('selling') ?>
          <input type="hidden" name="product" value="<?= e($slug) ?>">
          <label>Selling price per unit (R)
            <input type="number" name="selling_price" inputmode="decimal" required min="0.01" max="999999.99" step="0.01" placeholder="0.00" value="<?= e($current['price'] ?? '') ?>">
          </label>
          <label>Effective from
            <input type="date" name="effective_on" required value="<?= $today ?>" min="0001-01-01" max="<?= $today ?>">
          </label>
          <output aria-live="polite" hidden></output>
          <button>Save price</button>
        </form>
      </details>
    </section>
  <?php endforeach ?>
</div>
