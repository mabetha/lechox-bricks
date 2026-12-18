<?php if ($page === 'overview'): ?>
  <p>Profit on today's output at list prices, before labour and overheads.</p>
<?php else: ?>
  <?php if ($total): ?>
    <p>Based on <?= number_format($total['units']) ?> units at the prices in effect that day. Costs include materials and crusher transport. Labour and overheads are excluded.</p>
  <?php endif ?>
<?php endif ?>
<?php if (!$data['margins']): ?>
  <section>No production recorded for this date. <a href="?page=yard#record-production">Record production →</a></section>
<?php else: ?>
  <div class="table">
    <table class="margins" aria-label="Daily production margins">
      <thead><tr><th scope="col">Product</th><th scope="col">Units</th><th scope="col">Price / unit</th><th scope="col">Cost / unit</th><th scope="col">Profit / unit</th><th scope="col">Margin</th><th scope="col">Daily profit</th><th scope="col">Sales value</th><th scope="col">Materials</th></tr></thead>
      <tbody>
        <?php foreach ($data['margins'] as $row): ?>
          <tr>
            <td><?= $row['is_total'] ? 'Day total' : e($products[$row['product']]['name'] ?? $row['product'] ?? 'Unknown') ?></td>
            <td><?= number_format($row['units']) ?></td>
            <?php foreach (['price','unit_cost','unit_profit','margin','profit','revenue','expense'] as $key): ?>
              <?php
                $tone = '';
                if ($row[$key] !== null && in_array($key,['profit','unit_profit','margin'],true)) {
                    $tone = $row[$key] < 0 ? 'negative' : 'positive';
                }
              ?>
              <td class="<?= $tone ?>">
                <?php if ($row['is_total'] && in_array($key,['price','unit_cost','unit_profit'],true)): ?>
                  —
                <?php elseif ($row[$key] === null): ?>
                  <?= ['price'=>'Missing price','unit_cost'=>'Incomplete cost'][$key] ?? '—' ?>
                <?php elseif ($key === 'margin'): ?>
                  <?= e($row[$key]) ?>%
                <?php else: ?>
                  R<?= e($row[$key]) ?>
                <?php endif ?>
              </td>
            <?php endforeach ?>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?php if ($row['profit'] === null): ?>
    <p class="margin-warning">Daily profit needs a selling price and full material costs for every batch. Older cement-only records have incomplete costs.</p>
  <?php endif ?>
<?php endif ?>
