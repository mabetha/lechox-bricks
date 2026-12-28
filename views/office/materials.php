<?php
require __DIR__.'/material-balances.php';
$loss = $data['rates']['sieve_loss'] ?? '2';
$load = $data['rates']['load_tonnes'] ?? '';
?>
<script src="/js/materials.js" defer></script>
<section class="receipt">
  <h2>Receive a delivery</h2>
  <form method="post" id="delivery">
    <?php fields('receive') ?>
    <input type="hidden" name="loss_pct" value="<?= e($loss) ?>">
    <div class="delivery-fields">
      <label>Material
        <select name="material" required>
          <?php foreach (MATERIAL_UNITS as $material=>$unit): ?>
            <option value="<?= e($material) ?>" data-unit="<?= e($unit) ?>"
                    data-balance="<?= e($data['materials'][$material]) ?>"
                    data-default="<?= e(['cement'=>'','crusher'=>$load,'sand'=>'10'][$material]) ?>"
                    data-label="<?= e(['cement'=>'Bags per truck','crusher'=>'Tonnes per truck','sand'=>'Raw m³ per truck'][$material]) ?>">
              <?= ucfirst($material) ?> (<?= e($unit) ?>)
            </option>
          <?php endforeach ?>
        </select>
      </label>
      <label>Delivery reference
        <input name="reference" placeholder="Delivery note or invoice no." maxlength="150" required>
      </label>
      <label>Truckloads
        <input name="loads" type="number" min="1" max="10000" value="1" required>
      </label>
      <label><span id="load-label">Quantity per truck</span>
        <input type="number" name="per_load" min="0.0001" max="999999.9999" step="0.0001"
               placeholder="Enter quantity" aria-describedby="delivery-hint" required>
      </label>
      <p id="delivery-hint">Enter the quantity per truck in bags, tonnes or raw m³. Record different load sizes separately.</p>
    </div>
    <div class="delivery-summary">
      <small>Delivery preview</small>
      <output aria-live="polite" aria-atomic="true">
        <span>On hand <b id="on-hand">—</b></span>
        <span>Incoming <b id="incoming">—</b></span>
        <span>New balance <b id="projected">—</b></span>
      </output>
      <button><?php icon('plus') ?> Receive delivery</button>
    </div>
  </form>
</section>
<?php if ($manager): ?>
  <details class="new">
    <summary>Opening balances and corrections</summary>
    <p>Enter the amount to add or remove. For sand, use the volume already sieved. To start tracking, add the stock physically on hand today.</p>
    <form method="post" class="inline">
      <?php fields('material_adjust') ?>
      <label>Material<select name="material" required>
        <?php foreach (MATERIAL_UNITS as $material=>$unit): ?>
          <option value="<?= e($material) ?>"><?= ucfirst($material) ?> (<?= e($unit) ?>)</option>
        <?php endforeach ?>
      </select></label>
      <label>Direction<select name="direction"><option value="add">Add</option><option value="remove">Remove</option></select></label>
      <label>Quantity<input name="amount" type="number" min="0.000001" step="0.000001" max="999999.999999" required></label>
      <label>Reason<input name="reason" maxlength="150" required></label>
      <button>Apply adjustment</button>
    </form>
  </details>
<?php endif ?>
<div class="section-heading">
  <h2>Material movements</h2>
  <a href="?page=yard#record-production">Record production <?php icon('arrow') ?></a>
</div>
<div class="table">
  <table class="movement-log" aria-label="Material movements">
    <thead><tr><th scope="col">Recorded (SAST)</th><th scope="col">Material</th><th scope="col">Movement</th><th scope="col">Change</th><th scope="col">Balance</th><th scope="col">Details</th><th scope="col">Staff</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($data['movements'],0,25) as $row): ?>
      <?php $unit = MATERIAL_UNITS[$row['material']] ?>
      <tr>
        <td><?php tableTimestamp($row['created_at']) ?></td>
        <td><?= e(ucfirst($row['material'])) ?></td>
        <td><span class="event"><?= ['receive'=>'Delivery','produce'=>'Production','material_adjust'=>'Adjustment'][$row['action']] ?></span></td>
        <td class="<?= $row['change'] > 0 ? 'increase' : 'decrease' ?>"><?= $row['change'] > 0 ? '+' : '' ?><?= e(amount($row['change'])) ?> <?= e($unit) ?></td>
        <td><?= e(amount($row['balance'])) ?> <?= e($unit) ?></td>
        <td><?= e($row['note']) ?>
          <?php if ($row['loads']): ?>
            <br><?= e($row['loads']) ?> × <?= e(amount($row['per_load'])) ?> <?= e($unit) ?>
            <?php if ($row['material'] === 'sand'): ?> · <?= e(amount($row['loss_pct'])) ?>% loss<?php endif ?>
          <?php elseif ($row['production_date']): ?><br>Produced <?= e($row['production_date']) ?><?php endif ?>
        </td>
        <td><?= e($row['username']) ?></td>
      </tr>
    <?php endforeach ?>
    <?php if (!$data['movements']): ?><tr><td colspan="7">No deliveries or production deductions recorded yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<?php pagination($data['movements'], 'materials', $offset) ?>
