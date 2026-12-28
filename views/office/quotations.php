<?php
$customerId = $data['customerId'];
$supplier = $data['supplier'];
$taxRate = $supplier && $supplier['vat_number'] ? STANDARD_VAT : 0;
?>
<link rel="stylesheet" href="/css/sales.css">
<section>
  <div class="sales-bar">
    <h2>New quotation</h2>
    <a href="?page=customers">Manage customers</a>
  </div>
  <?php if (!$supplier): ?>
    <p>Ask an admin to complete <a href="?page=orders#payment">invoice settings</a> before issuing quotations.</p>
  <?php elseif (!$data['customers']): ?>
    <p><a href="?page=customers">Add a customer</a> to get started.</p>
  <?php else: ?>
    <form id="quote-form" method="post" data-vat="<?= $taxRate ?>">
      <?php fields('quote') ?>
      <input type="hidden" name="supplier_version" value="<?= e($supplier['version']) ?>">
      <div class="inline">
        <label>Customer<select name="customer_id" required>
          <option value="">Choose a customer</option>
          <?php foreach ($data['customers'] as $client): ?>
            <option value="<?= e($client['id']) ?>" <?= $customerId===$client['id'] ? 'selected' : '' ?>><?= e($client['name'].' · '.$client['phone']) ?></option>
          <?php endforeach ?>
        </select></label>
        <label>Product<select name="product" required>
          <option value="">Choose a product</option>
          <?php foreach ($data['prices'] as $slug=>$price): ?>
            <option value="<?= e($slug) ?>" data-price="<?= e($price ?? '') ?>"><?= e($products[$slug]['name'] ?? $slug) ?></option>
          <?php endforeach ?>
        </select></label>
      </div>
      <div class="inline">
        <label>Units<input name="units" type="number" min="1" max="100000000" required></label>
        <label>Unit price (R<?= $taxRate ? ', incl. VAT' : '' ?>)<input type="number" name="unit_price" step="0.01" min="0.01" max="999999.99" required></label>
        <label>Valid through<input type="date" name="valid_until" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d',strtotime('+14 days')) ?>" required></label>
      </div>
      <label>Terms or delivery arrangements (optional)<input name="terms" maxlength="400" placeholder="For example, collection from the yard"></label>
      <div class="sales-bar">
        <output aria-live="polite">Enter units and price to see the total.</output>
        <button>Create quotation</button>
      </div>
    </form>
    <script defer src="/js/quotations.js"></script>
  <?php endif ?>
</section>
<div class="section-heading">
  <h2><?= $customerId ? 'Quotations for customer #'.e($customerId) : 'Quotation register' ?></h2>
  <?php if ($customerId): ?><a href="?page=quotations">All quotations</a><?php endif ?>
</div>
<?php if (!$data['quotes']): ?>
  <section>No quotations on this page.</section>
<?php else: ?>
<div class="table">
  <table aria-label="Customer quotations">
    <thead><tr><th scope="col">Quotation</th><th scope="col">Customer</th><th scope="col">Product</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($data['quotes'],0,25) as $quote):
        $bill = json_decode($quote['snapshot'],true,8,JSON_THROW_ON_ERROR);
        $state = quotationStatus($quote);
        $url = '?page=quotations&amp;quote='.e($quote['id']);
    ?>
      <tr>
        <td><a href="<?= $url ?>"><?= e(quotationNumber($quote['id'])) ?></a><small><?= e(substr($quote['issued_at'],0,10)) ?></small></td>
        <td><a href="?page=customers&amp;history=<?= e($quote['customer_id']) ?>"><?= e($bill['customer']) ?></a></td>
        <td><?= e($bill['product']) ?><small><?= number_format($bill['units']) ?> × <?= invoiceRand($bill['price']) ?></small></td>
        <td><?= invoiceRand($quote['total_cents']) ?></td>
        <td><?= $state ?><small>Valid through <?= e($quote['valid_until']) ?></small></td>
        <td>
          <a href="<?= $url ?>&amp;download=pdf">Download PDF</a>
          <?php if ($quote['order_id']): ?>
            <small><a href="?page=orders&amp;q=%23<?= e($quote['order_id']) ?>">Order #<?= e($quote['order_id']) ?></a></small>
          <?php elseif ($state==='Open'): ?>
            <details>
              <summary>Record decision</summary>
              <form method="post">
                <?php fields('accept_quote') ?>
                <input type="hidden" name="quotation" value="<?= e($quote['id']) ?>">
                <button>Accept &amp; create order</button>
              </form>
              <form method="post">
                <?php fields('decline_quote') ?>
                <input type="hidden" name="quotation" value="<?= e($quote['id']) ?>">
                <button class="quiet">Mark declined</button>
              </form>
            </details>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>
<?php pagination($data['quotes'],$page,$offset,$customerId ? ['customer'=>$customerId] : []) ?>
