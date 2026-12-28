<?php
$needsRates = !$batch['rate_id'];
$preview = $needsRates ? $data['previews'][$batch['id']] : $batch;
$combined = $preview['total'] + ($share ?? 0);
$dialogId = 'recalculate-'.$batch['id'];
?>
<button type="button" class="secondary-action" aria-haspopup="dialog" aria-controls="<?= e($dialogId) ?>">Recalculate costs</button>
<dialog class="form-dialog" id="<?= e($dialogId) ?>" aria-labelledby="<?= e($dialogId) ?>-title">
  <header>
    <h2 id="<?= e($dialogId) ?>-title" tabindex="-1" autofocus>Recalculate costs</h2>
    <button type="button" data-dismiss aria-label="Close">×</button>
  </header>
  <form method="<?= $needsRates ? 'post' : 'get' ?>" <?= $needsRates ? '' : 'action="#cost-cards"' ?>>
    <?php if ($needsRates): ?>
    <?php fields('recalculate') ?>
    <input type="hidden" name="batch_id" value="<?= e($batch['id']) ?>">
    <input type="hidden" name="rate_id" value="<?= e($data['rates']['id']) ?>">
    <?php else: ?>
      <input type="hidden" name="page" value="yard">
      <input type="hidden" name="day" value="<?= e($batch['produced_on']) ?>">
    <?php endif ?>
    <div class="dialog-fields">
      <div class="wide">
        <strong><?= e($batch['note']) ?> · <?= number_format($batch['units']) ?> <?= e($products[$batch['product']]['name'] ?? $batch['product']) ?></strong>
        <small>Produced <?= e($batch['produced_on']) ?></small>
      </div>
      <?php if ($needsRates): ?>
      <p>Apply price list #<?= e($data['rates']['id']) ?> to the recorded quantities. The original cement price stays the same.</p>
      <?php else: ?>
        <p>Using saved price list #<?= e($batch['rate_id']) ?> and the original cement price.</p>
      <?php endif ?>
      <?php foreach (['cement'=>'Cement (unchanged)','crusher'=>'Crusher','transport'=>'Crusher transport','sand'=>'Sand after sieving'] as $key=>$label): ?>
        <div><?= e($label) ?><br><strong>R<?= number_format((float)$preview[$key.'_total'],2) ?></strong></div>
      <?php endforeach ?>
      <div>Materials<br><strong>R<?= number_format((float)$preview['material_total'],2) ?></strong></div>
      <div>Allocated labour<br><strong><?= $share === null ? 'Pending' : 'R'.number_format($share,2) ?></strong></div>
      <div class="wide cost-summary"><?= $share === null ? 'Materials only' : 'Total cost' ?> R<?= number_format($combined,2) ?> · R<?= number_format($combined / $batch['units'],4) ?> per unit</div>
      <?php if ($share === null): ?>
        <small><a href="?page=attendance&amp;day=<?= e($batch['produced_on']) ?>">Complete attendance</a> to include labour.</small>
      <?php else: ?>
        <small>Production labour is shared by units produced and updates with attendance corrections.</small>
      <?php endif ?>
      <small>Stock and material balances stay unchanged.</small>
    </div>
    <footer>
      <button type="button" class="secondary-action" data-dismiss>Cancel</button>
      <button type="submit"><?= $needsRates ? 'Apply costs' : 'Refresh daily summary' ?></button>
    </footer>
  </form>
</dialog>
