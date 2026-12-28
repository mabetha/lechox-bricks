<?php if ($data['margins']): ?>
  <p>Sales use the selling price plus transport per unit on the production date. Material costs include crusher transport. Overheads are excluded.
    <?php if (completedLabour($data['attendance']) === null): ?>
      Labour excluded until <a href="?page=attendance&amp;day=<?= e($data['day']) ?>">attendance</a> is complete.
    <?php else: ?>
      Production labour is allocated by units produced.
    <?php endif ?>
  </p>
<?php endif ?>
<?php if (!$data['margins']): ?>
  <section>No production recorded for this date. <a href="?page=yard#record-production">Record production →</a></section>
<?php else: ?>
  <div class="table">
    <table class="margins" aria-label="Daily production margins">
      <thead><tr><th scope="col">Product</th><th scope="col">Units</th><th scope="col">Price incl. transport / unit</th><th scope="col">Cost / unit</th><th scope="col">Profit / unit</th><th scope="col">Margin</th><th scope="col">Daily profit</th><th scope="col">Sales value</th><th scope="col">Materials</th><th scope="col">Labour</th><th scope="col">Total cost</th></tr></thead>
      <tbody>
        <?php foreach ($data['margins'] as $row): ?>
          <tr>
            <td><?= $row['is_total'] ? 'Day total' : e($products[$row['product']]['name'] ?? $row['product'] ?? 'Unknown') ?></td>
            <td><?= number_format($row['units']) ?></td>
            <?php foreach (['price','unit_cost','unit_profit','margin','profit','revenue','expense','labour','production_cost'] as $key): ?>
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
    <p class="margin-warning">Daily profit needs a selling price and full material costs for every batch. For cement-only batches, review <a href="?page=yard#batch-costs">material costs by batch</a>.</p>
  <?php endif ?>
<?php endif ?>
