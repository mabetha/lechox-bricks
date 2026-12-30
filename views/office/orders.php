<link rel="stylesheet" href="/css/sales.css">
<?php if ($manager): ?>
  <?php require __DIR__.'/order-form.php' ?>
  <?php require __DIR__.'/payment.php' ?>
  <script defer src="/js/payment.js?v=instalments1"></script>
<?php endif ?>
<script src="/js/order-actions.js" defer></script>
<div class="order-summary" aria-label="All orders">
  <div>Open orders<strong><?= number_format($data['openOrders']) ?></strong></div>
  <div>Outstanding units<strong><?= number_format($data['pendingUnits']) ?></strong></div>
  <div>Ready to dispatch<strong><?= number_format($data['dispatchable']) ?></strong></div>
  <div>Waiting for stock<strong><?= number_format($data['pendingUnits'] - $data['dispatchable']) ?></strong></div>
</div>
<div class="section-heading"><h2>Order register</h2><small>Open orders first</small></div>
<?php
$filters = $data['filters'];
$filtered = $filters['status'] !== 'all' || $filters['q'] !== '';
$states = ['all'=>'All orders','open'=>'Open orders','ready'=>'Can dispatch','waiting'=>'Waiting for stock',
    'partial'=>'Partially dispatched','complete'=>'Complete','cancelled'=>'Cancelled'];
if ($manager) $states += ['paid'=>'Paid','partpaid'=>'Partially paid','unpaid'=>'Unpaid'];
?>
<form method="get" class="order-filters">
  <input type="hidden" name="page" value="orders">
  <label>Search orders<input name="q" type="search" placeholder="Order #, customer or product" value="<?= e($filters['q']) ?>"></label>
  <label>Status
    <select name="status">
      <?php foreach ($states as $key=>$name): ?>
        <option value="<?= e($key) ?>" <?= $filters['status']===$key ? 'selected' : '' ?>><?= e($name) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <button>Apply filters</button>
  <?php if ($filtered): ?><a href="?page=orders">Clear filters</a><?php endif ?>
</form>
<?php if (!$data['orders']): ?>
  <section class="order-empty">
    <h2><?= $filtered ? 'No matching orders' : 'No orders yet' ?></h2>
    <?php if ($filtered): ?><a href="?page=orders">Show all orders</a>
    <?php elseif ($manager): ?><p>Choose Create an order to add a customer, product and quantity.</p>
    <?php else: ?><p>New orders will appear here for dispatch.</p><?php endif ?>
  </section>
<?php else: ?>
<div class="table order-register">
<table class="order-log" aria-label="Orders and dispatches">
  <thead><tr>
    <th scope="col">Order</th>
    <th scope="col">Customer</th>
    <th scope="col">Product</th>
    <th scope="col" class="qty">Ordered</th>
    <th scope="col" class="qty">Dispatched</th>
    <th scope="col" class="qty">Outstanding</th>
    <th scope="col">Status</th>
    <?php if ($manager): ?><th scope="col">Payment</th><?php endif ?>
    <th scope="col">Actions</th>
  </tr></thead>
  <tbody>
<?php foreach (array_slice($data['orders'], 0, 25) as $order): ?>
  <?php
    $remaining = $order['units'] - $order['shipped'];
    $open = !$order['cancelled'] && $remaining > 0;
    $limit = $open ? min($remaining, $order['available']) : 0;
    [$state, $label, $mark] = match (true) {
        (bool)$order['cancelled'] => ['cancelled', $order['shipped'] ? 'Remainder cancelled' : 'Cancelled', 'M5 5l10 10M15 5L5 15'],
        !$open => ['complete', 'Complete', 'M3 10l5 5L17 5'],
        (bool)$order['shipped'] => ['partial', 'Partially dispatched', 'M10 2v8h8M10 2a8 8 0 1 0 8 8'],
        !$limit => ['waiting', 'Waiting for stock', 'M10 5v5l3 2M10 2a8 8 0 1 0 0 16a8 8 0 1 0 0-16'],
        default => ['ready', 'Can dispatch', 'M3 10h14m-6-6 6 6-6 6'],
    };
  ?>
  <tr>
    <td><strong>#<?= e($order['id']) ?></strong><small><?= e(date('d M Y',strtotime($order['created_at']))) ?></small></td>
    <td><strong><?= e($order['customer']) ?></strong>
      <?php if ($manager): ?><small><a href="?page=customers&amp;history=<?= e($order['customer_id']) ?>">Customer history</a></small><?php endif ?>
    </td>
    <td><?= e($products[$order['product']]['name'] ?? $order['product']) ?>
      <?php if ($open): ?><small><?= number_format($order['available']) ?> finished</small>
        <?php if ($order['curing']): ?><small><?= number_format($order['curing']) ?> curing · next <?= e(date('d M',strtotime($order['next_ready']))) ?></small><?php endif ?><?php endif ?>
    </td>
    <td class="qty"><?= number_format($order['units']) ?></td>
    <td class="qty"><?= number_format($order['shipped']) ?>
      <progress aria-label="Units dispatched" max="<?= e($order['units']) ?>" value="<?= e($order['shipped']) ?>"></progress>
    </td>
    <td class="qty"><strong><?= number_format($open ? $remaining : 0) ?></strong>
      <?php if ($order['cancelled']): ?><small><?= number_format($remaining) ?> cancelled</small><?php endif ?>
    </td>
    <td>
      <span class="order-status <?= e($state) ?>">
        <svg aria-hidden="true" viewBox="0 0 20 20"><path d="<?= e($mark) ?>"/></svg>
        <?= e($label) ?>
      </span>
      <?php if ($open): ?>
        <small class="order-readiness"><?= $limit
          ? ($limit === $remaining ? 'All remaining units ready' : number_format($limit).' of '.number_format($remaining).' ready')
          : ($order['curing'] ? 'Stock curing' : 'No finished stock') ?></small>
      <?php endif ?>
    </td>
    <?php if ($manager): ?>
      <td>
        <?php if ($order['invoice_id']): ?>
          <strong class="order-status complete">Paid</strong><small>Balance R0.00</small>
          <small><a href="?page=orders&amp;invoice=<?= e($order['id']) ?>">Invoice <?= e(invoiceNumber($order['invoice_id'])) ?></a></small>
          <small><a href="?page=orders&amp;invoice=<?= e($order['id']) ?>&amp;download=pdf">Download PDF</a></small>
        <?php elseif ($order['cancelled'] && !$order['shipped']): ?>—
        <?php else: ?>
          <strong class="order-status waiting"><?= $order['payment_id'] ? 'Partially paid' : 'Unpaid' ?></strong>
          <?php if ($order['payment_id']): ?><small>Paid <?= invoiceRand((int)$order['received_cents']) ?></small><?php endif ?>
          <?php if ($order['due_cents'] !== null): ?><small><strong>Balance <?= invoiceRand((int)$order['due_cents']) ?></strong></small><?php endif ?>
          <small><a href="?page=orders&amp;pay=<?= e($order['id']) ?>#payment">Record payment</a></small>
        <?php endif ?>
      </td>
    <?php endif ?>
    <td>
      <?php if ($open && ($limit || ($manager && !$order['invoice_id'] && !$order['payment_id']))): ?>
        <div class="order-actions">
          <?php foreach (['dispatch'=>'Dispatch','cancel'=>'Cancel'] as $kind=>$label): ?>
            <?php
              $dispatching = $kind === 'dispatch';
              if ($dispatching ? !$order['available'] : (!$manager || $order['invoice_id'] || $order['payment_id'])) continue;
              $dialogId = $kind.'-'.$order['id'];
            ?>
            <button type="button" class="<?= e($kind) ?>" aria-haspopup="dialog" aria-controls="<?= e($dialogId) ?>"
              aria-label="<?= e($label) ?> order #<?= e($order['id']) ?>"><?= e($label) ?></button>
            <dialog class="form-dialog" aria-labelledby="<?= e($dialogId) ?>-title" id="<?= e($dialogId) ?>">
              <header>
                <h2 id="<?= e($dialogId) ?>-title" tabindex="-1" autofocus><?= $dispatching ? 'Dispatch units' : 'Cancel outstanding units' ?> · #<?= e($order['id']) ?></h2>
                <button type="button" data-dismiss aria-label="Close">×</button>
              </header>
              <form method="post">
                <?php fields($kind) ?>
                <input type="hidden" name="order" value="<?= e($order['id']) ?>">
                <div class="dialog-fields">
                  <div class="selection wide">
                    <strong><?= e($order['customer']) ?></strong>
                    <small><?= e($products[$order['product']]['name'] ?? $order['product']) ?> · <?= number_format($remaining) ?> outstanding</small>
                  </div>
                  <?php if ($dispatching): ?>
                    <div class="dispatch-quantity">
                      <label>Units to dispatch<input name="units" type="number" inputmode="numeric" min="1" max="<?= e($limit) ?>" required></label>
                      <button type="button" class="quiet" data-fill>Use max (<?= number_format($limit) ?>)</button>
                    </div>
                    <label>Dispatch reference<input name="reference" maxlength="150" required></label>
                    <output class="dispatch-preview" data-remaining="<?= e($remaining) ?>" aria-live="polite"><?= number_format($order['available']) ?> finished units in stock</output>
                  <?php else: ?>
                    <p class="cancel-note">This cancels the remaining <?= number_format($remaining) ?> units. Previously dispatched units stay recorded.</p>
                    <label class="wide">Cancellation reason<input name="reason" maxlength="150" required></label>
                  <?php endif ?>
                </div>
                <footer>
                  <button type="button" class="secondary-action" data-dismiss><?= $dispatching ? 'Cancel' : 'Back' ?></button>
                  <button type="submit" class="<?= $dispatching ? 'dispatch-confirm' : 'cancel-confirm' ?>"><?= $dispatching ? 'Confirm dispatch' : 'Confirm cancellation' ?></button>
                </footer>
              </form>
            </dialog>
          <?php endforeach ?>
        </div>
      <?php else: ?>—<?php endif ?>
    </td>
  </tr>
<?php endforeach ?>
  </tbody>
</table>
</div>
<?php endif ?>
<?php pagination($data['orders'], $page, $offset, $filters) ?>
