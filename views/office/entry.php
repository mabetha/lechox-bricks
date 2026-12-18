<section<?= $action === 'produce' ? ' id="record-production"' : '' ?>>
  <h2><?= ['produce'=>'Record production','adjust'=>'Adjust finished stock'][$action] ?></h2>
  <form method="post">
    <?php fields($action) ?>
    <label>Product
      <select name="product" required>
        <option value="">Choose a product</option>
        <?php foreach ($products as $id=>$product): ?>
          <option value="<?= e($id) ?>"><?= e($product['name']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label><?= ['adjust'=>'Unit change (+ to add, − to remove)', 'produce'=>'Bricks or pavers produced'][$action] ?>
      <input type="number" name="units" min="<?= $action === 'adjust' ? -100000000 : 1 ?>" max="100000000" required>
    </label>
    <?php if ($action === 'produce'): ?>
      <label>Production date
        <input type="date" name="production_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
      </label>
      <?php if ($data['mixtures']) require __DIR__.'/mixture-selector.php' ?>
      <label>Cement bags used
        <input type="number" name="cement_bags" min="0.01" max="999999.99" step="0.01" placeholder="e.g. 12.5" required>
      </label>
      <?php if ($data['mixtures']): ?>
        <?php foreach (['bag_kg'=>'Kg per cement bag','barrow_litres'=>'Litres of sieved sand per wheelbarrow','bucket_kg'=>'Kg of crusher per bucket'] as $key=>$label): ?>
          <label hidden><?= e($label) ?>
            <input type="number" name="<?= e($key) ?>" min="0.01" max="999999.99" step="0.01" disabled>
          </label>
        <?php endforeach ?>
        <output id="recipe-summary" class="cost-summary" aria-live="polite" hidden></output>
      <?php endif ?>
      <?php if ($rates = $data['rates']): ?>
        <input type="hidden" name="rate_id" value="<?= e($rates['id']) ?>">
        <p>Price list #<?= e($rates['id']) ?> · R<?= e($rates['bag_price']) ?>/bag · R<?= e($rates['crusher_price']) ?>/t plus R<?= e($rates['transport_price']) ?> per <?= e($rates['load_tonnes']) ?> t load · R<?= e($rates['sand_price']) ?> per sand truck · <?= e($rates['sieve_loss']) ?>% loss</p>
        <p>The current prices apply even for backdated entries.</p>
      <?php else: ?>
        <label>Price per bag (R)
          <input type="number" name="bag_price" min="0.01" max="999999.99" step="0.01" placeholder="e.g. 95.00" required>
        </label>
        <p>Cement only until a manager sets <strong><?php if ($manager): ?><a href="?page=purchasing">purchasing prices</a><?php else: ?>purchasing prices<?php endif ?></strong>.</p>
      <?php endif ?>
        <label>Crusher used (tonnes)
          <input type="number" name="crusher_tonnes" min="0" max="999999.99" step="0.000001" required>
        </label>
        <label>Usable sand after sieving (m³)
          <input type="number" name="sand_volume" min="0" max="999999.99" step="0.000001" required>
        </label>
      <p>Saving deducts these quantities from <a href="?page=materials">material inventory</a>. Select manual entry to enter quantities yourself.</p>
      <output data-stock="<?= e(json_encode($data['materials'])) ?>" class="cost-summary" id="cement-preview" aria-live="polite"
        data-rates="<?= e(json_encode($rates ? array_intersect_key($rates, array_flip(['bag_price','crusher_price','transport_price','load_tonnes','sand_price','sieve_loss'])) : null)) ?>">Enter the batch quantities to preview costs.</output>
    <?php endif ?>
    <?php $key = ['produce'=>'batch','adjust'=>'reason'][$action] ?>
    <label><?= e(ucfirst($key)) ?><input name="<?= e($key) ?>" maxlength="150" required></label>
    <button><?= ['produce'=>'Save production','adjust'=>'Apply correction'][$action] ?></button>
  </form>
</section>
