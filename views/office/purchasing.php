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
<link rel="stylesheet" href="/css/purchasing.css">
<script defer src="/js/purchasing.js"></script>
<form method="post" id="purchasing">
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
      <fieldset>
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
          <p>Enter R0 if delivery is included. For a per-tonne transport fee, use 1 t as the load weight.</p>
        <?php elseif ($material === 'Sand'): ?>
          <p>Sieving loss reduces the usable volume from each 10 m³ truck.</p>
        <?php endif ?>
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
        <td><?php tableTimestamp($row['created_at']) ?></td><td>#<?= e($row['id']) ?></td>
        <td>R<?= e($row['bag_price']) ?></td><td>R<?= e($row['crusher_price']) ?></td>
        <td>R<?= e($row['transport_price']) ?></td><td><?= e($row['load_tonnes']) ?></td>
        <td>R<?= e($row['sand_price']) ?></td><td><?= e($row['sieve_loss']) ?>%</td><td><?= e($row['username']) ?></td>
      </tr>
      <?php endforeach ?>
      <?php if (!$data['prices']): ?><tr><td colspan="9">No prices saved yet.</td></tr><?php endif ?>
    </tbody>
  </table>
</div>
<?php pagination($data['prices'], 'purchasing', $offset) ?>
