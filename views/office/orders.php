<link rel="stylesheet" href="/css/sales.css">
<?php if ($manager) require __DIR__.'/order-form.php' ?>
<div class="section-heading"><h2>Order register</h2><small>Open orders first</small></div>
<?php if (!$data['orders']): ?><section>No orders yet.</section><?php else: ?>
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
    <th scope="col">Actions</th>
  </tr></thead>
  <tbody>
<?php foreach (array_slice($data['orders'], 0, 25) as $order): ?>
  <?php
    $remaining = $order['units'] - $order['shipped'];
    $open = !$order['cancelled'] && $remaining > 0;
    $status = $order['cancelled'] ? 'Cancelled remainder' : ($remaining === 0 ? 'Complete' : ($order['shipped'] ? 'Part dispatched' : 'Open'));
  ?>
  <tr>
    <td><strong>#<?= e($order['id']) ?></strong><small><?= e(date('d M Y',strtotime($order['created_at']))) ?></small></td>
    <td><strong><?= e($order['customer']) ?></strong></td>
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
    <td><span class="state <?= $open ? 'pending' : ($order['cancelled'] ? 'closed' : '') ?>"><?= e($status) ?></span></td>
    <td>
      <?php if ($open): ?>
        <div class="order-actions">
          <?php if (!$order['available']): ?><small><?= $order['curing'] ? 'Curing' : 'Out of stock' ?></small><?php endif ?>
          <?php foreach (['dispatch'=>'Dispatch','cancel'=>'Cancel'] as $kind=>$label): ?>
            <?php
              $dispatching = $kind === 'dispatch';
              if ($dispatching ? !$order['available'] : !$manager) continue;
              $dialogId = $kind.'-'.$order['id'];
            ?>
            <button type="button" class="<?= e($kind) ?>" aria-haspopup="dialog" aria-controls="<?= e($dialogId) ?>"
              aria-label="<?= e($label) ?> order #<?= e($order['id']) ?>"><?= e($label) ?></button>
            <dialog aria-labelledby="<?= e($dialogId) ?>-title" id="<?= e($dialogId) ?>">
              <h2 id="<?= e($dialogId) ?>-title"><?= $dispatching ? 'Dispatch units' : 'Cancel outstanding units' ?> · #<?= e($order['id']) ?></h2>
              <strong><?= e($order['customer']) ?></strong>
              <p><?= e($products[$order['product']]['name'] ?? $order['product']) ?> · <?= number_format($remaining) ?> outstanding</p>
              <form method="post">
                <?php fields($kind) ?>
                <input type="hidden" name="order" value="<?= e($order['id']) ?>">
                <?php if ($dispatching): ?>
                  <?php $limit = min($remaining,$order['available']) ?>
                  <label>Units (up to <?= number_format($limit) ?>)<input name="units" type="number" min="1" max="<?= e($limit) ?>" required></label>
                  <label>Dispatch reference<input name="reference" maxlength="150" required></label>
                <?php else: ?>
                  <label>Cancellation reason<input name="reason" maxlength="150" required></label>
                <?php endif ?>
                <div class="sales-bar">
                  <button type="button" class="quiet" data-dismiss>Back</button>
                  <button><?= $dispatching ? 'Confirm dispatch' : 'Confirm cancellation' ?></button>
                </div>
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
<script src="/js/order-actions.js" defer></script>
<?php endif ?>
<?php pagination($data['orders'], $page, $offset) ?>
