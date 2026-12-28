<?php $rand = static fn($amount) => $amount === null ? '—' : 'R'.number_format((float)$amount, 2); ?>
<div class="cost-cards" id="cost-cards">
  <?php foreach ($data['margins'] as $result): ?>
    <?php
      if ($result['is_total']) continue;
      $unit = $result['product'] === 'interlocking-pavers' ? 'paver' : 'brick';
      $complete = $result['profit'] !== null;
    ?>
    <article class="cost-card">
      <header>
        <div>
          <small>Lechox Bricks · <?= e(date('d M Y',strtotime($data['day']))) ?></small>
          <h2><?= e($products[$result['product']]['name'] ?? $result['product'] ?? 'Unknown product') ?></h2>
          <?= number_format($result['units']) ?> units produced
        </div>
        <button type="button" data-print-card>Print summary</button>
      </header>
      <dl>
        <div><dt>Material cost</dt><dd><?= $rand($result['expense']) ?></dd></div>
        <div><dt>Allocated labour</dt><dd><?= $rand($result['labour']) ?></dd></div>
        <div><dt><?= $result['labour'] === null ? 'Materials only' : 'Total production cost' ?></dt><dd><?= $rand($result['production_cost']) ?></dd></div>
        <div><dt>Cost per <?= $unit ?></dt><dd><?= $rand($result['unit_cost']) ?></dd></div>
        <div><dt>Price incl. transport per <?= $unit ?></dt><dd><?= $rand($result['price']) ?></dd></div>
        <div><dt>Estimated sales value</dt><dd><?= $rand($result['revenue']) ?></dd></div>
        <div class="profit-band <?= $result['profit'] < 0 ? 'loss' : '' ?>">
          <dt>Estimated gross profit</dt>
          <dd><?= $rand($result['profit']) ?><?php if ($complete): ?> <small><?= e($result['margin']) ?>% margin</small><?php endif ?></dd>
        </div>
      </dl>
      <?php if (!$complete): ?>
        <p><?= $result['expense'] === null ? 'Material costs are incomplete. ' : '' ?><?= $result['price'] === null ? 'Selling price is missing.' : '' ?></p>
      <?php endif ?>
      <p><?= $result['labour'] === null ? 'Labour excluded until attendance is complete.' : 'Production labour is allocated by units produced.' ?> Includes crusher transport. Assumes all units sell at list price. Excludes overheads.</p>
    </article>
  <?php endforeach ?>
</div>
