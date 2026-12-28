<?php
$reportDate = new DateTimeImmutable($data['day']);
$today = date('Y-m-d');
$total = $data['margins'] ? $data['margins'][array_key_last($data['margins'])] : null;
?>
<link rel="stylesheet" href="/css/margins.css?v=cards1">
<script src="/js/margins.js?v=transport3" defer></script>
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
  <h2>Current selling prices &amp; margins</h2>
  <a href="?page=purchasing">Purchasing <?php icon('arrow') ?></a>
</div>
<p>Transport is added to the selling price per brick or paver. Card margins compare current prices with the latest production costs on or before the selected date. A backdated price changes estimates from its effective date until the next price change.</p>
<div class="columns selling-cards">
  <?php foreach ($products as $slug=>$product): ?>
    <?php
      $current = $data['selling'][$slug] ?? null;
      $production = $data['cardCosts'][$slug] ?? null;
      $cost = $production['unit_cost'] ?? null;
      $price = $current['delivered_price'] ?? null;
      $profit = $cost !== null && $price !== null ? round($price - $cost,4) : null;
      $tone = $profit === null || $profit == 0 ? '' : ($profit < 0 ? 'negative' : 'positive');
    ?>
    <section>
      <div class="product-name">
        <img src="/<?= e($product['image']) ?>" alt="">
        <h2><?= e($product['name']) ?></h2>
      </div>
      <p class="current-price"><?= $current ? 'R'.e($current['price']).' from '.date('d M Y',strtotime($current['effective_on'])) : 'No selling price set' ?></p>
      <?php if ($current): ?>
        <p>Transport per unit R<?= e($current['transport_cost']) ?><br><strong>Total per unit R<?= e($current['delivered_price']) ?></strong></p>
      <?php endif ?>
      <dl class="card-margin">
        <div><dt>Production cost per unit</dt><dd><?= $cost === null ? '—' : 'R'.number_format($cost,4) ?></dd></div>
        <div><dt>Profit per unit</dt><dd class="<?= $tone ?>"><?= $profit === null ? '—' : ($profit < 0 ? '−' : '').'R'.number_format(abs($profit),4) ?></dd></div>
        <div><dt>Estimated margin</dt><dd class="<?= $tone ?>"><?= $profit === null ? '—' : number_format(100*$profit/$price,2).'%' ?></dd></div>
      </dl>
      <p class="cost-basis">
        <?php if (!$production): ?>
          No production recorded by <?= e($reportDate->format('d M Y')) ?>.
        <?php else: ?>
          <?= e(date('d M Y',strtotime($production['date']))) ?> ·
          <?= $cost === null ? 'Missing material costs' : ($production['materials_only'] ? 'Materials only, labour excluded' : 'Materials and production labour') ?>
        <?php endif ?>
      </p>
      <details <?= !$current ? 'open' : '' ?>>
        <summary><?= $current ? 'Edit price' : 'Set price' ?></summary>
        <form method="post" data-day="<?= e($production['date'] ?? $data['day']) ?>" data-cost="<?= e($cost ?? '') ?>">
          <?php fields('selling') ?>
          <input type="hidden" name="product" value="<?= e($slug) ?>">
          <label>Selling price per unit (R)
            <input type="number" name="selling_price" inputmode="decimal" required min="0.01" max="999999.99" step="0.01" placeholder="0.00" value="<?= e($current['price'] ?? '') ?>">
          </label>
          <label>Transport per unit (R)
            <input type="number" name="transport_cost" inputmode="decimal" required min="0" max="999999.99" step="0.01" value="<?= e($current['transport_cost'] ?? '0.00') ?>">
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
