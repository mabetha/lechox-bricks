<dialog id="new-order" class="form-dialog" aria-labelledby="order-title">
  <header>
    <h2 id="order-title" tabindex="-1" autofocus>Create an order</h2>
    <button type="button" data-dismiss aria-label="Close">×</button>
  </header>
  <form method="post" id="order-form">
    <?php fields('order') ?>
    <?php foreach (['customer_id','customer','phone','email','address_line1','address_line2','create_village'] as $key): ?>
      <input type="hidden" name="<?= e($key) ?>">
    <?php endforeach ?>
    <div class="dialog-fields">
      <div class="sales-bar selection wide">
        <div aria-live="polite"><small>Customer</small><strong id="recipient">No customer selected</strong><small id="contact"></small></div>
        <button type="button" id="choose" aria-haspopup="dialog"><?php icon('customers') ?> Choose customer</button>
      </div>
      <label>Product
        <select name="product" required>
          <option value="">Choose a product</option>
          <?php foreach ($data['stock'] as $item): ?>
            <option value="<?= e($item['product']) ?>" data-stock="<?= e($item['finished']) ?>" data-curing="<?= e($item['curing']) ?>" data-pending="<?= e($item['pending']) ?>"><?= e($products[$item['product']]['name'] ?? $item['product']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <label>Units<input type="number" name="units" min="1" max="100000000" required placeholder="Enter quantity"></label>
      <output id="availability" aria-live="polite">Stock leaves the yard only when a dispatch is recorded.</output>
    </div>
    <footer>
      <button type="button" class="secondary-action" data-dismiss>Cancel</button>
      <button type="submit">Create order</button>
    </footer>
  </form>
</dialog>
<?php require __DIR__.'/customer-dialog.php' ?>
