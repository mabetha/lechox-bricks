<?php $customer = $data['historyCustomer']; ?>
<div class="sales-bar">
  <a href="?page=customers">← All customers</a>
  <?php if ($customer): ?><a href="?page=quotations&amp;customer=<?= e($customer['id']) ?>">Quotations</a><a class="primary" href="?page=orders&amp;customer=<?= e($customer['id']) ?>">New order</a><?php endif ?>
</div>
<?php
if (!$customer) {
    echo '<section>Customer not found.</section>';
    return;
}
$id = $customer['id'];
$summary = $data['summary'];
$only = $data['invoicesOnly'];
?>
<section>
  <h2><?= e($customer['name']) ?> · Customer #<?= e($id) ?></h2>
  <p><?= e(implode(' · ',array_filter([$customer['phone'],$customer['email'],$customer['address_line2'],$customer['address_line1']]))) ?></p>
</section>
<div class="order-summary" aria-label="Customer totals">
  <div>Orders<strong><?= e($summary['orders']) ?></strong></div>
  <div>Open orders<strong><?= e($summary['open_orders']) ?></strong></div>
  <div>Invoices<strong><?= e($summary['invoices']) ?></strong></div>
  <div>Total paid<strong><?= invoiceRand((int)$summary['paid']) ?></strong></div>
</div>
<div class="section-heading">
  <h2><?= $only ? 'Customer invoices' : 'Order history' ?></h2>
  <a href="?page=customers&amp;history=<?= e($id) ?><?= $only ? '' : '&amp;show=invoices' ?>"><?= $only ? 'Show all orders' : 'Show invoices only' ?></a>
</div>
<?php if (!$data['orders']): ?>
  <section><?= $only ? 'No invoices on this page. An invoice is issued when full payment is recorded.' : 'No orders on this page.' ?></section>
<?php else: ?>
<div class="table">
  <table aria-label="Customer order and payment history">
    <thead><tr><th scope="col">Order</th><th scope="col">Product</th><th scope="col">Dispatch</th><th scope="col">Payment</th><th scope="col">Invoice</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($data['orders'],0,25) as $order):
        $orderId = $order['id'];
        $cancelled = $order['cancelled'] && !$order['shipped'];
        $status = match (true) {
            (bool)$order['cancelled'] => $cancelled ? 'Cancelled' : 'Remainder cancelled',
            $order['shipped']===$order['units'] => 'Complete',
            $order['shipped']>0 => 'Partial',
            default => 'Pending',
        };
    ?>
      <tr>
        <td><a href="?page=orders&amp;q=%23<?= e($orderId) ?>">#<?= e($orderId) ?></a>
          <small><?= e(substr($order['created_at'],0,10)) ?></small>
          <?php if ($customer['name'] !== $order['customer']): ?><small>Ordered as <?= e($order['customer']) ?></small><?php endif ?>
        </td>
        <td><?= e($products[$order['product']]['name'] ?? $order['product']) ?><small><?= number_format($order['units']) ?> units</small></td>
        <td><?= e($status) ?><small><?= number_format($order['shipped']) ?> dispatched</small>
          <?php if (!empty($data['events'][$orderId])): ?>
            <details><summary>Details</summary>
              <?php foreach ($data['events'][$orderId] as $event): ?>
                <p><?= e($event['created_at']) ?> SAST<br><?= $event['action']==='cancel' ? 'Cancelled' : number_format($event['units']).' dispatched' ?> · <?= e($event['note']) ?></p>
              <?php endforeach ?>
            </details>
          <?php endif ?>
        </td>
        <td>
          <?php if ($cancelled): ?>—
          <?php else: ?>
            <strong><?= $order['invoice_id'] ? 'Paid' : ($order['payment_id'] ? 'Partially paid' : 'Unpaid') ?></strong>
            <small>Paid <?= invoiceRand((int)$order['received_cents']) ?></small>
            <?php if ($order['due_cents'] !== null): ?><small><strong>Balance <?= invoiceRand((int)$order['due_cents']) ?></strong></small><?php endif ?>
            <?php if (!empty($data['payments'][$orderId])): ?>
              <details><summary>Payment history</summary>
              <?php foreach ($data['payments'][$orderId] as $receipt): ?>
                <p><?= e($receipt['paid_on']) ?> · <?= invoiceRand($receipt['amount_cents']) ?> · <?= e(PAYMENT_METHODS[$receipt['method']]) ?> · <?= e($receipt['reference']) ?><br>Balance <?= invoiceRand($receipt['balance_cents']) ?></p>
              <?php endforeach ?>
              </details>
            <?php elseif ($order['invoice_id']): ?>
              <small><?= e($order['paid_on']) ?> · <?= e(PAYMENT_METHODS[$order['method']]) ?> · <?= e($order['reference']) ?></small>
            <?php endif ?>
          <?php endif ?>
        </td>
        <?php if ($order['invoice_id']): ?>
          <td><a href="?page=orders&amp;invoice=<?= e($orderId) ?>"><?= e(invoiceNumber($order['invoice_id'])) ?></a>
            <small>Issued <?= e(substr($order['issued_at'],0,10)) ?></small>
            <a href="?page=orders&amp;invoice=<?= e($orderId) ?>&amp;download=pdf" aria-label="Download <?= e(invoiceNumber($order['invoice_id'])) ?> PDF">Download PDF</a>
          </td>
        <?php else: ?>
          <td><?php if (!$cancelled): ?><a href="?page=orders&amp;pay=<?= e($orderId) ?>#payment">Record payment</a><?php else: ?>—<?php endif ?></td>
        <?php endif ?>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>
<?php pagination($data['orders'],'customers',$offset,['history'=>$id,'show'=>$only ? 'invoices' : 'all']) ?>
