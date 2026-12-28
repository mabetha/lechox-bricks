<link rel="stylesheet" href="/css/sales.css">
<?php
if (array_key_exists('historyCustomer',$data)) {
    require __DIR__.'/customer-history.php';
    return;
}
?>
<div class="sales-bar">
  <input type="search" data-search placeholder="Search contacts or address" aria-label="Search customers">
  <button data-add><?php icon('plus') ?> New customer</button>
</div>
<section class="directory">
  <?php foreach ($data['customers'] as $person): ?>
    <div class="client" data-person="<?= e(json_encode($person)) ?>">
      <div><strong><?= e($person['name']) ?></strong>
        <small><?= e($person['order_count']) ?> orders · <?= e($person['open_count']) ?> open</small>
      </div>
      <div><?= e($person['phone']) ?><small><?= e($person['email']) ?></small>
        <small><?= e(implode(' · ', array_filter([$person['address_line1'], $person['address_line2']], 'strlen'))) ?></small>
      </div>
      <a class="primary quiet" href="?page=customers&amp;history=<?= e($person['id']) ?>">History</a>
      <a href="?page=quotations&amp;customer=<?= e($person['id']) ?>">Quote</a>
      <button class="quiet" data-edit>Edit</button>
      <a class="primary" href="?page=orders&amp;customer=<?= e($person['id']) ?>">New order</a>
    </div>
  <?php endforeach ?>
  <p data-empty>No customers found. Use New customer to add one.</p>
</section>
<?php require __DIR__.'/customer-dialog.php' ?>
