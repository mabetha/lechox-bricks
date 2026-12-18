<details class="new" id="new-order">
  <summary>Create an order</summary>
  <form method="post" id="order-form">
    <?php fields('order') ?>
    <?php foreach (['customer_id','customer','phone','email'] as $key): ?>
      <input type="hidden" name="<?= e($key) ?>">
    <?php endforeach ?>
    <div class="sales-bar selection">
      <div aria-live="polite"><small>Customer</small><strong id="recipient">No customer selected</strong><small id="contact"></small></div>
      <button type="button" id="choose" aria-haspopup="dialog"><?php icon('customers') ?> Choose customer</button>
    </div>
    <div class="order-line">
      <label>Product
        <select name="product" required>
          <option value="">Choose a product</option>
          <?php foreach ($data['stock'] as $item): ?>
            <option value="<?= e($item['product']) ?>" data-stock="<?= e($item['finished']) ?>" data-curing="<?= e($item['curing']) ?>" data-pending="<?= e($item['pending']) ?>"><?= e($products[$item['product']]['name'] ?? $item['product']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <label>Units<input type="number" name="units" min="1" max="100000000" required placeholder="Enter quantity"></label>
      <button>Create order</button>
    </div>
    <output id="availability">Stock leaves the yard only when a dispatch is recorded.</output>
  </form>
</details>
<?php require __DIR__.'/customer-dialog.php' ?>
