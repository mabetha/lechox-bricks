<?php
$spending = $data['spending'];
$spent = array_sum(array_column($spending,'cents'));
$colours = ['#235575','#107b72','#cc9038','#736699','#b85a4c','#8495a7'];
$share = static function (int $cents) use ($spent): string {
    $percent = 100 * $cents / $spent;
    if ($percent < 0.05) return '<0.1%';
    if ($percent > 99.95 && $cents < $spent) return '>99.9%';
    return rtrim(rtrim(number_format($percent,1),'0'),'.').'%';
};
?>
<section class="expense-card" aria-labelledby="expense-heading">
  <div class="chart-heading">
    <h2 id="expense-heading">Expenses</h2>
    <a href="?page=expenses&amp;from=<?= $range['from'] ?>&amp;to=<?= $range['to'] ?>">View expenses <?php icon('arrow') ?></a>
  </div>
  <?php if (!$spent): ?>
    <div class="chart-value">R0.00</div>
    <small>No expenses recorded for these dates.</small>
  <?php else:
    $top = $spending[0];
    $leaders = array_filter($spending,static fn($item)=>$item['cents']===$top['cents']);
    $slices = $spending;
    if (count($spending)>6) {
        $slices = array_slice($spending,0,5);
        $slices[] = ['category'=>'Remaining '.(count($spending)-5).' categories',
            'cents'=>array_sum(array_column(array_slice($spending,5),'cents'))];
    }
    $start = 0;
  ?>
    <div class="expense-breakdown">
      <div class="expense-summary">
        <small>Total recorded spend</small>
        <div class="chart-value"><?= invoiceRand($spent) ?></div>
        <small><?= count($leaders)>1 ? 'Tied for largest share' : 'Largest category' ?></small>
        <strong><?= e($top['category']) ?><?= count($leaders)>1 ? ' + '.(count($leaders)-1).' more' : '' ?></strong>
        <?= invoiceRand((int)$top['cents']) ?><?= count($leaders)>1 ? ' each' : '' ?>
      </div>
      <svg class="expense-donut" viewBox="0 0 120 120" aria-hidden="true">
        <?php foreach ($slices as $i=>$item):
          $size = 100 * $item['cents'] / $spent; ?>
          <circle cx="60" cy="60" r="49" fill="none" stroke="<?= $colours[$i] ?>" stroke-width="18"
            transform="rotate(-90 60 60)" pathLength="100" stroke-dasharray="<?= $size ?> 100" stroke-dashoffset="<?= -$start ?>">
            <title><?= e($item['category']) ?> · <?= e($share((int)$item['cents'])) ?></title>
          </circle>
        <?php $start += $size; endforeach ?>
        <text x="60" y="60" text-anchor="middle" font-size="16" font-weight="700"><?= e($share((int)$top['cents'])) ?></text>
        <text x="60" y="72" text-anchor="middle" font-size="8">Largest share</text>
      </svg>
      <ul class="expense-key">
        <?php foreach ($slices as $i=>$item): ?>
          <li>
            <svg width="10" height="10" aria-hidden="true"><rect width="10" height="10" fill="<?= $colours[$i] ?>"/></svg>
            <span><?= e($item['category']) ?></span>
            <strong><?= invoiceRand((int)$item['cents']) ?></strong>
            <span><?= e($share((int)$item['cents'])) ?></span>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
  <?php endif ?>
</section>
