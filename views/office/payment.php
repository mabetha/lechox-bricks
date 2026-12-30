<?php $supplier = $data['supplier']; $sale = $data['paymentOrder'] ?? null ?>
<section id="payment">
  <?php if ($user['role']==='admin'): ?>
    <details <?= !$supplier ? 'open' : '' ?>>
      <summary>Invoice settings · <?= $supplier ? e($supplier['name']) : 'Set up before recording payments' ?></summary>
      <form method="post" action="?page=orders">
        <?php fields('supplier') ?>
        <div class="inline">
          <label>Registered business name<input name="supplier_name" maxlength="150" required value="<?= e($supplier['name'] ?? '') ?>"></label>
          <label>Business address<input name="supplier_address" maxlength="400" required value="<?= e($supplier['address'] ?? '') ?>"></label>
        </div>
        <div class="inline">
          <label>VAT status<select name="vat_status" required>
            <option value="">Choose status</option>
            <option value="registered" <?= !empty($supplier['vat_number']) ? 'selected' : '' ?>>VAT registered</option>
            <option value="unregistered" <?= $supplier && !$supplier['vat_number'] ? 'selected' : '' ?>>Not VAT registered</option>
          </select></label>
          <label>VAT number if registered<input name="supplier_vat" pattern="4[0-9]{9}" maxlength="10" value="<?= e($supplier['vat_number'] ?? '') ?>"></label>
          <button>Save invoice settings</button>
        </div>
      </form>
    </details>
  <?php elseif (!$supplier): ?>
    Ask an admin to complete invoice settings before recording payments.
  <?php else: ?>
    <?= e($supplier['name']) ?> · <?= $supplier['vat_number'] ? 'VAT registered' : 'No VAT charged' ?>
  <?php endif ?>
  <?php if ($sale && $sale['invoice_id']): ?>
    <p>Already paid. <a href="?page=orders&amp;invoice=<?= e($sale['id']) ?>">View invoice</a></p>
  <?php elseif ($sale && $supplier && (!$sale['cancelled'] || $sale['shipped'])): ?>
    <?php
    $lastPayment = end($sale['payments']);
    $paidCents = $lastPayment ? $lastPayment['total_cents']-$lastPayment['balance_cents'] : 0;
    $locked = $lastPayment ? 'readonly' : '';
    $supplier = $sale['terms']['supplier'] ?? $supplier;
    $billUnits = $sale['cancelled'] ? $sale['shipped'] : $sale['units']; $tax = $supplier['vat_number'] ? STANDARD_VAT : 0 ?>
    <h2>Record payment · Order #<?= e($sale['id']) ?></h2>
    <p><strong><?= e($sale['customer']) ?></strong> · <?= number_format($billUnits) ?> <?= e($products[$sale['product']]['name'] ?? $sale['product']) ?><?= $sale['cancelled'] ? ' · Dispatched units only' : '' ?></p>
    <p><?= e($supplier['name']) ?> · <?= e($supplier['address']) ?> · <?= $tax ? 'VAT '.e($supplier['vat_number']) : 'No VAT charged' ?></p>
    <?php if ($sale['quotation_id']): ?><p>Price from <a href="?page=quotations&amp;quote=<?= e($sale['quotation_id']) ?>"><?= e(quotationNumber($sale['quotation_id'])) ?></a></p><?php endif ?>
    <?php if ($lastPayment): ?>
      <details><summary>Payment history (<?= count($sale['payments']) ?>)</summary>
        <?php foreach ($sale['payments'] as $entry): ?>
          <p><?= e($entry['paid_on']) ?> · <?= invoiceRand($entry['amount_cents']) ?> · <?= e(PAYMENT_METHODS[$entry['method']]) ?> · <?= e($entry['reference']) ?> · Balance <?= invoiceRand($entry['balance_cents']) ?></p>
        <?php endforeach ?>
      </details>
    <?php endif ?>
    <form method="post" id="full-payment" data-paid="<?= $paidCents ?>" data-vat="<?= $tax ?>">
      <?php fields('payment') ?>
      <input type="hidden" name="last_payment" value="<?= $lastPayment['id'] ?? 0 ?>">
      <div class="order-summary payment-balances" aria-live="polite">
        <div>Order total<strong data-total><?= $lastPayment ? invoiceRand($lastPayment['total_cents']) : '—' ?></strong></div>
        <div>Already paid<strong><?= invoiceRand($paidCents) ?></strong></div>
        <div>Balance due<strong data-balance><?= $lastPayment ? invoiceRand($lastPayment['balance_cents']) : '—' ?></strong></div>
        <div>After this payment<strong data-remaining>—</strong></div>
      </div>
      <input type="hidden" name="order" value="<?= e($sale['id']) ?>">
      <input type="hidden" name="bill_units" value="<?= e($billUnits) ?>">
      <input type="hidden" name="supplier_version" value="<?= e($supplier['version']) ?>">
      <div class="inline">
        <label>Customer billing address<input name="billing_address" <?= $locked ?> maxlength="400" required value="<?= e($sale['address']) ?>"></label>
        <label>Customer VAT number if registered<input name="customer_vat" <?= $locked ?> value="<?= e($sale['terms']['customer_vat'] ?? '') ?>" pattern="4[0-9]{9}" maxlength="10"></label>
      </div>
      <div class="inline">
        <label>Selling price per brick (R<?= $tax ? ', incl. VAT' : '' ?>)<input name="unit_price" <?= $locked ?> type="number" step="0.01" min="0.01" max="999999.99" value="<?= e($sale['price'] ?? '') ?>" required></label>
        <label>Transport cost per brick (R)<input name="transport_cost" <?= $locked ?> type="number" step="0.01" min="0" max="999999.99" value="<?= e($sale['transport_cost']) ?>" required></label>
        <label>This payment (R)<input name="received" type="number" step="0.01" min="0.01" required></label>
        <label>Payment date<input name="paid_on" type="date" min="<?= e($lastPayment['paid_on'] ?? substr($sale['created_at'],0,10)) ?>" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
      </div>
      <div class="inline">
        <label>Payment method<select name="method" required><option value="">Choose method</option>
          <?php foreach (PAYMENT_METHODS as $key=>$name): ?><option value="<?= $key ?>"><?= e($name) ?></option><?php endforeach ?>
        </select></label>
        <label>Payment reference or receipt number<input name="reference" maxlength="150" required></label>
      </div>
      <div class="inline"><button type="button" data-settle hidden>Pay remaining balance</button></div>
      <output data-pricing aria-live="polite"></output>
      <small>Confirm only money received. The first payment fixes the price and billing details. The invoice is issued when the balance reaches zero.</small>
      <div class="inline"><button>Confirm payment</button><a href="?page=orders">Cancel</a></div>
    </form>

  <?php elseif (array_key_exists('paymentOrder',$data)): ?>
    <p>Payment unavailable. Check the order and invoice settings.</p>
  <?php endif ?>
</section>
