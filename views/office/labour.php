<?php
$attendance = $data['attendance'];
$cost = $attendance['production_labour'] === null ? null : $attendance['production_labour'] / 100;
$daily = $data['margins'] ? $data['margins'][array_key_last($data['margins'])] : null;
?>
<section>
  <div class="page-heading">
    <h2>Production labour · <?= e(date('d M Y', strtotime($attendance['day']))) ?></h2>
    <a href="?page=attendance&amp;day=<?= e($attendance['day']) ?>">Attendance register →</a>
  </div>
  <?php if ($cost === null): ?>
    <p>Attendance has not been recorded. Cost and profit estimates exclude labour.</p>
  <?php else: ?>
    <strong>R<?= number_format($cost,2) ?><?= $attendance['unmarked'] ? ' so far' : '' ?></strong>
    · <?= $attendance['present'] ?> present · <?= $attendance['absent'] ?> absent · <?= $attendance['unmarked'] ?> unmarked
    <?php if ($attendance['unmarked']): ?><p>Finish marking attendance to include labour in costs and profit.</p><?php endif ?>
    <?php if (!$attendance['unmarked'] && isset($daily['profit'])): ?>
      <p>Estimated profit after materials and labour <strong>R<?= number_format($daily['profit'],2) ?></strong> before overheads.</p>
    <?php endif ?>
  <?php endif ?>
</section>
