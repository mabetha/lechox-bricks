<?php
$canCreate = permitted($user['role'], 'mixture');
$recipes = $data['mixtures'];
$copy = $canCreate ? filter_var($_GET['copy'] ?? null, FILTER_VALIDATE_INT) : null;
$template = $copy ? (array_column($recipes, null, 'id')[$copy] ?? null) : null;
?>
<link rel="stylesheet" href="/css/mixtures.css">
<script defer src="/js/mixture-math.js"></script>
<script defer src="/js/mixtures.js"></script>
<?php if ($canCreate && (isset($_GET['new']) || $template)): ?>
  <?php require __DIR__.'/mixture-form.php' ?>
<?php else: ?>
  <div class="recipe-toolbar">
    <h2>Saved mixtures <span><?= count($recipes) ?></span></h2>
    <?php if (count($recipes) > 1): ?>
      <input type="search" aria-label="Search mixtures" placeholder="Search by name or number" id="recipe-search" hidden>
    <?php endif ?>
    <?php if ($canCreate): ?>
      <a class="primary" href="?page=mixtures&amp;new=1"><?php icon('plus') ?> New mixture</a>
    <?php endif ?>
  </div>
  <?php if (!$recipes): ?>
    <section>No recipes yet. <?= $canCreate ? 'Create a mixture to reuse it in production.' : 'Ask a manager to add a mixture.' ?></section>
  <?php endif ?>
  <p id="empty-search" role="status" hidden>No matching mixtures. Try another name or number.</p>
  <?php foreach ($recipes as $index=>$mix): ?>
    <?php
      $complete = $mix['bag_kg'] && ($mix['sand_barrows']==0 || $mix['barrow_litres'])
        && ($mix['crusher_buckets']==0 || $mix['bucket_kg']);
      $id = e($mix['id']);
    ?>
    <details class="recipe" <?= $index === 0 ? 'open' : '' ?>>
      <summary>
        <span class="recipe-name">
          <span class="recipe-mark"><?php icon('mixtures') ?></span>
          <span><small>Recipe #<?= $id ?></small><b><?= e($mix['name']) ?></b></span>
        </span>
        <span><small>Cement</small><?= e(amount($mix['cement_kg'])) ?> kg</span>
        <span><small>Sand</small><?= e(amount($mix['sand_barrows'])) ?> wheelbarrows</span>
        <span><small>Crusher</small><?= e(amount($mix['crusher_buckets'])) ?> × <?= e(amount($mix['bucket_litres'])) ?> L</span>
        <span class="expand" aria-hidden="true"><?php icon('arrow') ?></span>
      </summary>
      <div class="recipe-body">
        <div class="recipe-facts">
          <h3>Measurements</h3>
          <dl>
            <?php foreach (['bag_kg'=>['Cement bag','kg'], 'barrow_litres'=>['Sand per wheelbarrow','L'], 'bucket_kg'=>['Crusher per bucket','kg']] as $key=>[$title,$unit]): ?>
              <div><dt><?= e($title) ?></dt><dd><?= $mix[$key] ? e(amount($mix[$key])).' '.$unit : 'Not set' ?></dd></div>
            <?php endforeach ?>
          </dl>
          <?php if (!$complete): ?><p>Enter missing measurements when you record production.</p><?php endif ?>
          <?php if ($canCreate): ?>
            <a href="?page=mixtures&amp;copy=<?= $id ?>">Copy and adjust →</a>
          <?php endif ?>
        </div>
        <form class="batch-planner" method="get" action="/office/#record-production" data-recipe="<?= e(json_encode($mix)) ?>">
          <input type="hidden" name="page" value="yard">
          <input type="hidden" name="mixture" value="<?= $id ?>">
          <?php if ($mix['bag_kg']): ?>
            <label hidden>Cement bags
              <input type="number" name="bags" value="1" required min="0.000001" max="999999.99" step="0.000001" disabled>
            </label>
            <output aria-live="polite" hidden></output>
          <?php else: ?>
            <p>Add the bag weight in production to calculate quantities.</p>
          <?php endif ?>
          <button>Use in production <?php icon('arrow') ?></button>
        </form>
      </div>
    </details>
  <?php endforeach ?>
<?php endif ?>
