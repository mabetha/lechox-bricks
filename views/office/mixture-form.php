<a href="?page=mixtures">← Saved mixtures</a>
<div class="section-heading">
  <h2><?= $template ? 'Copy of '.e($template['name']) : 'New mixture' ?></h2>
</div>
<section>
  <form method="post" id="recipe-form">
    <?php fields('mixture') ?>
    <label>Mixture name
      <input name="name" maxlength="100" required placeholder="e.g. Maxi brick mix">
    </label>
    <h3>Quantities for one mix</h3>
    <div class="ingredient-grid">
      <?php foreach ([
        'cement_kg'=>['Cement','kg',25],
        'sand_barrows'=>['Sieved sand','wheelbarrows',3],
        'crusher_buckets'=>['Crusher','buckets',2],
        'bucket_litres'=>['Bucket size','litres',20],
      ] as $key=>[$label,$unit,$default]): ?>
        <label><?= e($label) ?>
          <span class="measure">
            <input type="number" name="<?= e($key) ?>" required value="<?= e($template[$key] ?? $default) ?>"
                   min="<?= in_array($key,['sand_barrows','crusher_buckets'],true) ? '0' : '0.01' ?>" max="999999.99" step="0.01">
            <span><?= e($unit) ?></span>
          </span>
        </label>
      <?php endforeach ?>
    </div>
    <div>
      <h3>Production measurements <small>Optional</small></h3>
      <p>Use actual fill levels and material weights without the container. You can enter missing measurements during production.</p>
    </div>
    <div class="ingredient-grid conversions">
      <?php foreach (['bag_kg'=>['Cement per bag','kg'], 'barrow_litres'=>['Sand per wheelbarrow','litres'], 'bucket_kg'=>['Crusher per bucket','kg']] as $key=>[$label,$unit]): ?>
        <label><?= e($label) ?>
          <span class="measure">
            <input type="number" name="<?= e($key) ?>" min="0.01" max="999999.99" step="0.01" value="<?= e($template[$key] ?? '') ?>">
            <span><?= e($unit) ?></span>
          </span>
        </label>
      <?php endforeach ?>
    </div>
    <output class="cost-summary" aria-live="polite" hidden></output>
    <div class="recipe-actions">
      <a href="?page=mixtures">Cancel</a>
      <button><?= $template ? 'Save as new mixture' : 'Save mixture' ?></button>
    </div>
  </form>
</section>
