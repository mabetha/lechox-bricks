<?php
$bill = json_decode($invoice['snapshot'],true,8,JSON_THROW_ON_ERROR);
$seller = $bill['supplier'];
$isQuote = isset($invoice['valid_until']);
$number = $isQuote ? quotationNumber($invoice['id']) : invoiceNumber($invoice['id']);
$download = $isQuote ? '?page=quotations&amp;quote='.e($invoice['id']) : '?page=orders&amp;invoice='.e($invoice['order_id']);
$title = $isQuote ? 'Quotation' : ($bill['vat_rate'] ? 'Tax invoice' : 'Invoice');
$total = $invoice['total_cents'];
$vat = $invoice['vat_cents'];
?>
<!doctype html>
<html lang="en-ZA">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $title ?> <?= e($number) ?></title>
  <link rel="stylesheet" href="/css/invoice.css">
  <script defer src="/js/invoice.js"></script>
</head>
<body>
<nav>
  <?php if ($isQuote): ?>
    <a href="?page=quotations&amp;customer=<?= e($invoice['customer_id']) ?>">← Customer quotations</a>
  <?php else: ?>
    <a href="?page=orders&amp;q=<?= e($invoice['order_id']) ?>">← Back to order</a>
  <?php endif ?>
  <a href="<?= $download ?>&amp;download=pdf">Download PDF</a><button type="button">Print</button>
</nav>
<?php if (!empty($printFallback)): ?>
  <nav>This document needs browser printing to preserve the full text. Choose Print and select Save as PDF.</nav>
<?php endif ?>
<main>
  <header>
    <img src="/img/logo.jpg" alt="Lechox Bricks">
    <div><h1><?= $title ?></h1><strong><?= e($number) ?></strong></div>
  </header>
  <div class="meta">
    <span>Issued <?= e(substr($invoice['issued_at'],0,10)) ?></span>
    <?php if ($isQuote): ?>
      <strong>Valid through <?= e($invoice['valid_until']) ?></strong>
    <?php else: ?>
    <span>Order #<?= e($invoice['order_id']) ?></span>
    <strong>Paid in full</strong>
    <?php endif ?>
  </div>
  <section>
    <div><h2>Supplier</h2><strong><?= e($seller['name']) ?></strong><p><?= e($seller['address']) ?></p>
      <?php if ($seller['vat_number']): ?>VAT No. <?= e($seller['vat_number']) ?><?php endif ?>
    </div>
    <div><h2><?= $isQuote ? 'Prepared for' : 'Bill to' ?></h2><strong><?= e($bill['customer']) ?></strong><p><?= e($bill['address']) ?></p>
      <?php if ($bill['customer_vat']): ?>VAT No. <?= e($bill['customer_vat']) ?><?php endif ?>
    </div>
  </section>
  <table>
    <thead><tr><th>Description</th><th>Qty</th><th>Unit price<?= $bill['vat_rate'] ? ' incl. VAT' : '' ?></th><th>Amount (ZAR)</th></tr></thead>
    <tbody><tr><td><?= e($bill['product']) ?><?php if (!empty($bill['transport'])): ?><br><small><?= e(invoiceTransportLine($bill)) ?></small><?php endif ?></td><td><?= number_format($bill['units']) ?></td><td><?= invoiceRand($bill['price']) ?></td><td><?= invoiceRand($total) ?></td></tr></tbody>
  </table>
  <dl>
    <?php if ($bill['vat_rate']): ?>
      <dt>Excluding VAT</dt><dd><?= invoiceRand($total-$vat) ?></dd>
      <dt>VAT (<?= e($bill['vat_rate']) ?>%)</dt><dd><?= invoiceRand($vat) ?></dd>
    <?php endif ?>
    <dt>Total</dt><dd><?= invoiceRand($total) ?></dd>
    <?php if (!$isQuote): ?>
    <dt>Paid</dt><dd><?= invoiceRand($total) ?></dd>
    <dt>Balance due</dt><dd>R0.00</dd>
    <?php endif ?>
  </dl>
  <footer>
    <?php if ($isQuote): ?>
      <h2>Quotation terms</h2>
      <?= e($bill['terms']) ?>
      <p>To accept, call 063 917 6329 or email info@lechoxbricks.co.za and quote <?= e($number) ?>.</p>
    <?php else: ?>
    <h2><?= ($bill['payment_count'] ?? 1)>1 ? 'Paid in '.$bill['payment_count'].' payments · Final payment' : 'Payment received' ?></h2>
    <?= e($invoice['paid_on']) ?> · <?= e(PAYMENT_METHODS[$invoice['method']]) ?> · <?= e($invoice['reference']) ?>
    <p>Thank you for your business.</p>
    <?php endif ?>
  </footer>
</main>
</body>
</html>
