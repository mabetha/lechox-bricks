<section>
  <h2>Add expense</h2>
  <?php $selectedCategory = $_SESSION['expense_category'] ?? null; unset($_SESSION['expense_category']); ?>
  <script defer src="/js/create-option.js"></script>
  <noscript><details>
    <summary>Add category</summary>
    <form method="post" class="inline">
      <?php fields('expense_category') ?>
      <label>Category name<input name="category" maxlength="60" placeholder="e.g. Site maintenance" required></label>
      <button>Save category</button>
    </form>
  </details></noscript>
  <dialog id="new-category" class="picker-dialog" aria-labelledby="category-title">
    <h2 id="category-title">Create expense category</h2>
    <form method="post">
      <?php fields('expense_category') ?>
      <label>Category name<input name="category" maxlength="60" required autofocus placeholder="e.g. Machine hire"></label>
      <div role="alert" hidden></div>
      <div class="picker-actions">
        <button type="button" data-dismiss>Cancel</button>
        <button type="submit">Create and select</button>
      </div>
    </form>
  </dialog>
  <p>Record each payment once. Choose “Track only” for materials and wages already included in production or attendance costs.</p>
  <form method="post" class="inline" enctype="multipart/form-data">
    <?php fields('expense') ?>
    <label>Paid on<input type="date" name="paid_on" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
    <label>Amount (R)<input type="number" min="0.01" max="9999999999.99" step="0.01" name="amount" required></label>
    <div class="dropdown option-picker">
      <label for="expense-category">Category</label>
      <select id="expense-category" name="category" required>
      <option value="">Choose category</option>
      <?php foreach ($data['options'] as $category): ?><option value="<?= e($category) ?>" <?= $selectedCategory === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach ?>
      </select>
      <input hidden type="search" autocomplete="off" role="combobox" aria-expanded="false"
        aria-autocomplete="list" aria-controls="category-list" placeholder="Search categories">
      <div class="dropdown-popup" hidden>
        <div role="status" hidden>No matching categories.</div>
        <div id="category-list" role="listbox" aria-label="Expense categories">
          <div class="create-option" id="category-create" role="option" aria-selected="false"
            aria-haspopup="dialog" aria-controls="new-category">+ Create new category</div>
        </div>
      </div>
    </div>
    <label>Paid to<input name="payee" maxlength="120" required></label>
    <label>Description<input name="description" maxlength="200" placeholder="e.g. Diesel for loader" required></label>
    <label>Payment method<select name="method" required>
      <option value="">Choose method</option>
      <?php foreach (PAYMENT_METHODS as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach ?>
    </select></label>
    <label>Receipt or reference (optional)<input name="receipt" maxlength="80"></label>
    <label>Profit &amp; Loss<select name="treatment" required>
      <option value="">Choose how to count it</option>
      <option value="overhead">Deduct as overhead</option>
      <option value="tracking">Track only</option>
    </select></label>
    <?php
    $receiptLabel = 'Receipt';
    $receiptField = 'receipt_photo';
    require __DIR__.'/receipt-upload.php';
    ?>
    <button type="submit">Save expense</button>
  </form>
</section>
<?php require __DIR__.'/period-filter.php'; ?>
<section class="period-profit">
  <h2>Total recorded spend · <?= invoiceRand(array_sum($data['categories'])) ?></h2>
  <p>Only payments entered here are shown. <?= invoiceRand($data['overheads']) ?> deducted as overheads in
    <a href="?page=profit&amp;from=<?= $range['from'] ?>&amp;to=<?= $range['to'] ?>">Profit &amp; Loss</a>.</p>
  <div class="profit-lines"><dl>
    <?php foreach ($data['categories'] as $category=>$total): ?>
      <div><dt><?= e($category) ?></dt><dd><?= invoiceRand($total) ?></dd></div>
    <?php endforeach ?>
  </dl></div>
</section>
<?php if (!$data['expenses']): ?><p>No expenses recorded for these dates.</p>
<?php else: ?>
<div class="table">
  <table aria-label="Expense register">
    <thead><tr><th>Paid on</th><th>Category</th><th>Paid to</th><th>Payment</th><th>Amount</th><th>Recorded by</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($data['expenses'] as $expense): ?>
      <tr>
        <td><?= e($expense['paid_on']) ?><small>#<?= e($expense['id']) ?></small></td>
        <td><?= e($expense['category']) ?><small><?= e($expense['description']) ?></small></td>
        <td><?= e($expense['payee']) ?></td>
        <td><?= e(PAYMENT_METHODS[$expense['method']]) ?><small><?= e($expense['receipt']) ?></small>
          <?php if ($expense['receipt_id']): ?>
            <a href="?page=expenses&amp;receipt_photo=<?= e($expense['id']) ?>" aria-haspopup="dialog"
               aria-controls="receipt-viewer" data-type="<?= e($expense['receipt_type']) ?>" data-record="Expense #<?= e($expense['id']) ?>">View receipt</a>
          <?php endif ?>
        </td>
        <td><?= invoiceRand((int)$expense['amount_cents']) ?><small><?= $expense['overhead'] ? 'Overhead' : 'Track only' ?></small></td>
        <td><?= e($expense['username']) ?></td>
        <td>
          <?php if ($expense['void_reason'] !== null): ?>
            Voided<small><?= e($expense['void_reason']) ?></small>
          <?php else: ?>
            <details><summary>Void entry</summary>
              <form method="post">
                <?php fields('void_expense') ?>
                <input type="hidden" name="expense_id" value="<?= e($expense['id']) ?>">
                <label>Reason<input name="reason" maxlength="150" required></label>
                <button>Remove from totals</button>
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
<?php require __DIR__.'/receipt-viewer.php' ?>
