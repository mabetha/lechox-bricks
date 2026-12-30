<?php
$rates = $data['rates'];
$materials = [
    'Cement' => [
        'bag_price' => ['Price per bag', 'R'],
    ],
    'Crusher' => [
        'crusher_price' => ['Price per tonne', 'R'],
        'transport_price' => ['Transport per load', 'R'],
        'load_tonnes' => ['Load weight', 't'],
    ],
    'Sand' => [
        'sand_price' => ['Price per 10 m³ truck', 'R'],
        'sieve_loss' => ['Sieving loss', '%'],
    ],
];
?>
<link rel="stylesheet" href="/css/purchasing.css?v=2">
<script defer src="/js/purchasing.js?v=4"></script>
<form method="post" id="purchasing" enctype="multipart/form-data">
  <?php fields('pricing') ?>
  <section class="price-editor">
    <div class="price-heading">
      <h2>Material prices</h2>
      <?php if ($rates): ?>
        <a href="#price-history">Current list #<?= e($rates['id']) ?> · <?= date('d M Y', strtotime($rates['created_at'])) ?></a>
      <?php endif ?>
    </div>
    <p>Saving creates a new price list. Recorded batches keep their original prices.</p>
    <?php foreach ($materials as $material=>$inputs): ?>
      <fieldset class="material-group">
        <legend><?= e($material) ?></legend>
        <div class="price-fields">
          <?php foreach ($inputs as $name=>[$label,$unit]): ?>
            <label>
              <?= e($label) ?>
              <span class="price-input">
                <input type="number" inputmode="decimal" name="<?= e($name) ?>" required step="0.01"
                  min="<?= in_array($name,['transport_price','sieve_loss'],true) ? '0' : '0.01' ?>"
                  max="<?= $name === 'sieve_loss' ? '99.99' : '999999.99' ?>"
                  placeholder="0.00" value="<?= e($rates[$name] ?? ($name === 'sieve_loss' ? '2' : '')) ?>">
                <span><?= e($unit) ?></span>
              </span>
            </label>
          <?php endforeach ?>
        </div>
        <?php if ($material === 'Crusher'): ?>
          <p>Delivery included? Enter R0 for transport. For a per-tonne fee, set load weight to 1 t.</p>
        <?php elseif ($material === 'Sand'): ?>
          <p>Sieving loss reduces the usable sand per truck.</p>
        <?php endif ?>
        <details class="material-attachment">
          <summary>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11 11 20a6 6 0 0 1-8-9l9-9a4 4 0 0 1 6 6L9 17a2 2 0 0 1-3-3l8-8"/></svg>
            <span data-attachment-label>Attach receipt</span>
            <small>Photo or PDF · 2 MB</small>
          </summary>
          <?php
          $receiptLabel = $material.' receipt';
          $receiptField = 'receipt_'.strtolower($material);
          require __DIR__.'/receipt-upload.php';
          ?>
        </details>
      </fieldset>
    <?php endforeach ?>
  </section>
  <section class="price-review">
    <div class="price-heading"><h2>Unit costs</h2><?php icon('purchasing') ?></div>
    <div class="price-preview" aria-live="polite" hidden>
      <div>Cement per bag<strong data-cost="cement"></strong></div>
      <div>Crusher per tonne<strong data-cost="crusher"></strong>
        <small data-cost="delivery"></small>
      </div>
      <div>Sand per usable m³<strong data-cost="sand"></strong>
        <small data-cost="volume"></small>
      </div>
    </div>
    <p id="receipt-count" hidden></p>
    <p id="price-status" role="status"></p>
    <button type="submit">Save purchasing prices <?php icon('arrow') ?></button>
    <button type="reset" hidden>Reset changes</button>
  </section>
</form>
<div class="section-heading" id="price-history"><h2>Price history</h2><small>Newest first · SAST</small></div>
<div class="table">
  <table class="price-log" aria-label="Price history">
    <thead><tr><th scope="col">Saved</th><th scope="col">List</th><th scope="col">Cement / bag</th><th scope="col">Crusher / t</th><th scope="col">Transport / load</th><th scope="col">Load (t)</th><th scope="col">Sand / truck</th><th scope="col">Loss</th><th scope="col">Staff</th></tr></thead>
    <tbody>
      <?php foreach (array_slice($data['prices'], 0, 25) as $row): ?>
      <tr>
        <td><?php tableTimestamp($row['created_at']) ?></td><td>#<?= e($row['id']) ?>
          <?php if ($row['receipt_type']): ?>
            <a href="?page=purchasing&amp;receipt_photo=<?= e($row['id']) ?>" aria-haspopup="dialog"
               aria-controls="receipt-viewer" data-type="<?= e($row['receipt_type']) ?>"
               data-record="Price list #<?= e($row['id']) ?>">View receipt</a>
          <?php endif ?>
        </td>
        <?php foreach (['cement'=>'bag_price','crusher'=>'crusher_price','sand'=>'sand_price'] as $key=>$price): ?>
          <td>R<?= e($row[$price]) ?>
            <?php if (isset($data['materialReceipts'][$row['id']][$key])): ?>
              <small><a href="?page=purchasing&amp;receipt_photo=<?= e($row['id']) ?>&amp;material=<?= e($key) ?>"
                 aria-haspopup="dialog" aria-controls="receipt-viewer"
                 data-type="<?= e($data['materialReceipts'][$row['id']][$key]) ?>"
                 data-record="<?= ucfirst($key) ?> · List #<?= e($row['id']) ?>">View <?= e($key) ?> receipt</a></small>
            <?php endif ?>
          </td>
          <?php if ($key === 'crusher'): ?>
            <td>R<?= e($row['transport_price']) ?></td><td><?= e($row['load_tonnes']) ?></td>
          <?php endif ?>
        <?php endforeach ?>
        <td><?= e($row['sieve_loss']) ?>%</td><td><?= e($row['username']) ?></td>
      </tr>
      <?php endforeach ?>
      <?php if (!$data['prices']): ?><tr><td colspan="9">No prices saved yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<?php pagination($data['prices'], 'purchasing', $offset) ?>
<?php require __DIR__.'/receipt-viewer.php' ?>
