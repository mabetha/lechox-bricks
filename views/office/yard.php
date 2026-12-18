<script defer src="/js/mixture-math.js"></script>
<script defer src="/js/production.js"></script>
<p>Production cures for <?= CURING_DAYS ?> days. Only finished stock is available for dispatch.</p>
<?php require __DIR__.'/stock.php' ?>
<?php require __DIR__.'/material-balances.php' ?>
<div class="columns production-forms">
  <?php foreach (['produce','adjust'] as $action): ?>
    <?php if (permitted($user['role'], $action)) require __DIR__.'/entry.php' ?>
  <?php endforeach ?>
</div>
<h2>Material cost by batch</h2>
<p>Costs include the recorded materials and crusher transport. Labour and other costs are excluded.</p>
<div class="table">
  <table class="batch-log" aria-label="Production batches">
    <thead>
      <tr><th scope="col">Production date</th><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Produced</th><th scope="col">Batch status</th><th scope="col">Cost / unit</th><th scope="col">Total</th><th scope="col">Breakdown</th></tr>
    </thead>
    <tbody>
    <?php foreach (array_slice($data['batches'], 0, 25) as $batch): ?>
      <tr>
        <td><?= e(date('d M Y',strtotime($batch['produced_on']))) ?></td>
        <td><?= e($batch['note']) ?>
          <?php if ($batch['mixture_name'] !== null): ?><br><?= e(amount($batch['mix_count'])) ?> × <?= e($batch['mixture_name']) ?><?php endif ?>
        </td>
        <td><?= e($products[$batch['product']]['name'] ?? $batch['product'] ?? '—') ?></td>
        <td><?= number_format($batch['units']) ?></td>
        <td>
          <span class="batch-state <?= $batch['curing'] ? 'curing' : '' ?>"><?= $batch['curing'] ? 'Curing' : 'Finished' ?></span>
          <small>Ready <?= e(date('d M Y',strtotime($batch['ready_on']))) ?></small>
        </td>
        <?php foreach (['cost_per_unit','material_total'] as $key): ?>
          <td><?= $batch[$key] === null ? '—' : 'R'.e($batch[$key]) ?></td>
        <?php endforeach ?>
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
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    <?php if (!$data['batches']): ?><tr><td colspan="8">No production batches recorded yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<?php pagination($data['batches'], 'yard', $offset) ?>
