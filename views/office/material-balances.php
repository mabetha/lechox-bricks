<?php if ($page !== 'materials'): ?>
  <div class="section-heading">
    <h2>Raw materials</h2>
    <a href="?page=materials">Inventory <?php icon('arrow') ?></a>
  </div>
<?php endif ?>
<div class="columns balances">
  <?php foreach (MATERIAL_UNITS as $material=>$unit): ?>
    <section class="metric">
      <?= $material === 'sand' ? 'Usable sand' : ucfirst($material) ?>
      <strong><?= e(amount($data['materials'][$material])) ?> <small><?= e($unit) ?></small></strong>
    </section>
  <?php endforeach ?>
</div>
