<dialog id="customer-dialog" aria-labelledby="dialog-title">
  <div class="sales-bar">
    <h2 id="dialog-title">Choose a customer</h2>
    <button class="quiet" type="button" data-close aria-label="Close">✕</button>
  </div>
  <?php if ($page === 'orders'): ?>
    <div id="picker">
      <div class="sales-bar">
        <input type="search" data-search placeholder="Search name, phone or email" aria-label="Search customers">
        <button type="button" data-add><?php icon('plus') ?> New customer</button>
      </div>
      <div class="matches">
        <?php foreach ($data['customers'] as $person): ?>
          <button type="button" data-person="<?= e(json_encode($person)) ?>">
            <strong><?= e($person['name']) ?></strong>
            <span><?= e(implode(' · ',array_filter([$person['phone'],$person['email']]))) ?></span>
          </button>
        <?php endforeach ?>
        <p data-empty>No customers found. Add a new customer to continue.</p>
      </div>
    </div>
  <?php endif ?>
  <form id="customer-form" method="post" hidden>
    <?php fields('customer') ?>
    <input type="hidden" name="customer_id">
    <label>Customer or business name<input name="customer" required maxlength="150" pattern=".*\S.*"></label>
    <label>Phone (optional)<input name="phone" type="tel" maxlength="40"></label>
    <label>Email (optional)<input name="email" type="email" maxlength="190"></label>
    <div class="sales-bar">
      <button class="quiet" type="button" data-back>Cancel</button>
      <button><?= $page === 'orders' ? 'Use this customer' : 'Save customer' ?></button>
    </div>
  </form>
</dialog>
<script src="/js/customers.js" defer></script>
