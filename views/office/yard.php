<script defer src="/js/mixture-math.js"></script>
<script defer src="/js/production.js"></script>
<script defer src="/js/yard.js"></script>
<div class="yard-summary">
  <?php foreach (['finished'=>'Ready to dispatch', 'curing'=>'Curing', 'pending'=>'On order'] as $key=>$label): ?>
    <div><?= e($label) ?><strong><?= number_format(array_sum(array_column($data['stock'], $key))) ?></strong></div>
  <?php endforeach ?>
</div>
<div class="yard-tools">
  <span>New batches cure for <?= CURING_DAYS ?> days before dispatch.</span>
  <?php if (permitted($user['role'], 'adjust')): ?>
    <button type="button" class="secondary-action" aria-haspopup="dialog" aria-controls="adjust-stock">Adjust finished stock</button>
  <?php endif ?>
</div>
<?php require __DIR__.'/stock.php' ?>
<?php require __DIR__.'/material-balances.php' ?>
<?php require __DIR__.'/hourly.php' ?>
<?php if ($manager) require __DIR__.'/labour.php' ?>
<?php if ($manager && $data['margins']) require __DIR__.'/cost-cards.php' ?>
<?php foreach (['produce','adjust'] as $action): ?>
  <?php if (permitted($user['role'], $action)) require __DIR__.'/entry.php' ?>
<?php endforeach ?>
<h2 id="batch-costs">Cost by batch</h2>
<p>Costs include the recorded materials and crusher transport. <?php if ($manager): ?>Completed attendance adds each batch’s share of production labour.<?php else: ?>Labour is excluded.<?php endif ?> Overheads are excluded.</p>
<div class="table">
  <table class="batch-log" aria-label="Production batches">
    <thead>
      <tr><th scope="col">Production date</th><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Produced</th><th scope="col">Batch status</th><th scope="col">Cost / unit</th><th scope="col">Total</th><th scope="col">Breakdown</th></tr>
    </thead>
    <tbody>
    <?php foreach (array_slice($data['batches'], 0, 25) as $batch): ?>
      <tr>
        <td><?= e(date('d M Y',strtotime($batch['produced_on']))) ?>
          <?php if ($batch['production_hour'] !== null): ?><small><?= productionWindow((int)$batch['production_hour']) ?></small><?php endif ?>
        </td>
        <td><?= e($batch['note']) ?>
          <?php if ($batch['mixture_name'] !== null): ?><br><?= e(amount($batch['mix_count'])) ?> × <?= e($batch['mixture_name']) ?><?php endif ?>
        </td>
        <td><?= e($products[$batch['product']]['name'] ?? $batch['product'] ?? '—') ?></td>
        <td><?= number_format($batch['units']) ?></td>
        <td>
          <span class="batch-state <?= $batch['curing'] ? 'curing' : '' ?>"><?= $batch['curing'] ? 'Curing' : 'Finished' ?></span>
          <small>Ready <?= e(date('d M Y',strtotime($batch['ready_on']))) ?></small>
        </td>
        <?php
          $share = $data['batchLabour'][$batch['id']] ?? null;
          $includeLabour = $share !== null && $batch['rate_id'] && $batch['total'] !== null
              && $batch['crusher_total'] !== null && $batch['sand_total'] !== null && $batch['units'] > 0;
          $amountDue = $includeLabour ? $batch['total'] + $share : $batch['material_total'];
          $unitCost = $includeLabour ? number_format($amountDue / $batch['units'],4,'.','') : $batch['cost_per_unit'];
        ?>
        <td><?= $unitCost === null ? '—' : 'R'.e($unitCost) ?></td>
        <td><?= $amountDue === null ? '—' : 'R'.number_format($amountDue,2,'.','') ?>
          <?php if ($manager && $batch['rate_id']): ?>
            <small><?= $includeLabour ? 'Incl. R'.e($share).' labour' : 'Materials only' ?></small>
          <?php endif ?>
        </td>
        <td>
          <?php if ($batch['cement_total'] === null): ?>
            No cost recorded
          <?php else: ?>
            <details>
              <summary><?= $batch['rate_id'] ? 'Price list #'.e($batch['rate_id']) : 'Cement only' ?></summary>
              Cement · <?= e(amount($batch['cement_bags'])) ?> bags × R<?= e($batch['bag_price']) ?> = R<?= e($batch['cement_total']) ?>
              <?php if ($batch['rate_id']): ?>
                <br>Crusher · <?= e(amount($batch['crusher_tonnes'])) ?> t = R<?= e($batch['crusher_total']) ?>
                <br>Transport · R<?= e($batch['transport_total']) ?>
                <br>Sand · <?= e(amount($batch['sand_volume'])) ?> m³ usable at <?= e($batch['sieve_loss']) ?>% loss = R<?= e($batch['sand_total']) ?>
              <?php endif ?>
            </details>
            <?php if (isset($data['previews'][$batch['id']]) || ($manager && $batch['rate_id'] && $batch['crusher_total'] !== null && $batch['sand_total'] !== null && $batch['units'] > 0)): ?>
              <?php require __DIR__.'/recalculate.php' ?>
            <?php elseif (!$batch['rate_id'] && $manager): ?>
              <?php if (!$data['rates']): ?><a href="?page=purchasing">Set purchasing prices</a>
              <?php else: ?><small>Missing material quantities</small><?php endif ?>
            <?php endif ?>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    <?php if (!$data['batches']): ?><tr><td colspan="8">No production batches recorded yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<?php pagination($data['batches'], 'yard', $offset) ?>
