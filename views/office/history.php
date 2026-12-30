<?php $labels = ['expense_category'=>'Expense category added','expense'=>'Expense paid','void_expense'=>'Expense voided','quote'=>'Quotation issued','accept_quote'=>'Quotation converted','decline_quote'=>'Quotation declined','payment'=>'Payment received','supplier'=>'Invoice settings','save_video'=>'Video saved', 'delete_video'=>'Video removed', 'attendance'=>'Attendance', 'recalculate'=>'Material costs recalculated', 'hour_count'=>'Hourly performance', 'customer'=>'Customer saved', 'job_role'=>'Job role', 'employee'=>'Employee record', 'selling'=>'Selling price', 'receive'=>'Delivery', 'material_adjust'=>'Material adjustment', 'mixture'=>'Mixture created', 'pricing'=>'Purchasing prices', 'produce'=>'Production', 'order'=>'Order placed', 'dispatch'=>'Dispatched',
    'cancel'=>'Remainder cancelled', 'adjust'=>'Stock adjustment', 'create'=>'Account created',
    'rename_user'=>'Username changed', 'toggle'=>'Account status', 'reset'=>'Password reset']; ?>
<div class="table">
<table class="activity-log" aria-label="Activity">
  <thead><tr><th scope="col">Time (SAST)</th><th scope="col">Action</th><th scope="col">Product</th><th scope="col">Units</th><th scope="col">Details</th><th scope="col">Staff</th></tr></thead>
  <tbody>
  <?php foreach (array_slice($data['history'],0,25) as $row): ?>
    <tr>
      <td><?php tableTimestamp($row['created_at']) ?></td>
      <td><span class="event"><?= e($labels[$row['action']]) ?></span> <?= $row['order_id'] ? '#'.e($row['order_id']) : '' ?></td>
      <td><?= e($products[$row['product']]['name'] ?? $row['product'] ?? '—') ?></td>
      <td><?= $row['units'] === null ? '—' : number_format($row['units']) ?></td>
      <td><?= e($row['display_note']) ?>
        <?php if ($row['production_date']): ?><small>Produced <?= e($row['production_date']) ?> <?= isset($row['production_hour']) ? productionWindow((int)$row['production_hour']) : '' ?></small><?php endif ?>
      </td><td><?= e($row['username']) ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$data['history']): ?><tr><td colspan="6">No activity recorded yet.</td></tr><?php endif ?>
  </tbody>
</table>
</div>
<?php if ($page === 'history') pagination($data['history'], $page, $offset) ?>
