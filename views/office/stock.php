<div class="section-heading">
  <h2>Stock by product</h2>
  <a href="?page=orders">Orders &amp; dispatch <?php icon('arrow') ?></a>
</div>
<div class="table">
<table class="stock" aria-label="Stock by product">
  <thead><tr><th scope="col">Product</th><th scope="col">On hand</th><th scope="col">Curing</th><th scope="col">Finished stock</th><th scope="col">On order</th><th scope="col">Shortfall</th></tr></thead>
  <tbody>
  <?php foreach ($data['stock'] as $item): ?>
    <?php $product = $products[$item['product']] ?? null; $shortfall = max(0, $item['pending'] - $item['finished']) ?>
    <tr>
      <td><div class="product-name">
        <?php if ($product): ?><img src="/<?= e($product['image']) ?>" alt=""><?php endif ?>
        <?= e($product['name'] ?? $item['product']) ?>
      </div></td>
      <td><?= number_format($item['units']) ?></td>
      <td><?= number_format($item['curing']) ?>
        <?php if ($item['curing']): ?><small>Next <?= e(date('d M',strtotime($item['next_ready']))) ?></small><?php endif ?>
      </td>
      <td class="finished-count"><b><?= number_format($item['finished']) ?></b></td>
      <td><?= number_format($item['pending']) ?></td>
      <td><span class="<?= $shortfall ? 'shortfall' : 'muted' ?>"><?= number_format($shortfall) ?></span></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
</div>
