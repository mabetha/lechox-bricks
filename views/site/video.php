<?php
$groups = ['Videos' => [], 'Shorts' => []];
foreach ($videos as $video) {
    $groups[$video['is_short'] ? 'Shorts' : 'Videos'][] = $video;
}
?>
  <section id="video" class="wrap block" aria-labelledby="video-title">
    <h2 id="video-title">Lechox Bricks in action<span>.</span></h2>
    <?php foreach ($groups as $heading => $clips): ?>
      <?php if (!$clips) continue ?>
      <section class="video-group" aria-labelledby="<?= strtolower($heading) ?>">
        <h3 class="label" id="<?= strtolower($heading) ?>"><?= $heading === 'Shorts' ? 'Happy Customers' : $heading ?></h3>
        <div class="video-grid">
          <?php foreach ($clips as $video): ?>
            <div class="video-card">
              <iframe src="https://www.youtube-nocookie.com/embed/<?= e($video['youtube_id']) ?>"
                      title="<?= e($video['title']) ?>" loading="lazy"
                      referrerpolicy="strict-origin-when-cross-origin"
                      allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
              <h4><?= e($video['title']) ?></h4>
              <a class="btn" href="<?= e(videoLink($video)) ?>" target="_blank" rel="noopener">
                <?= $video['is_short'] ? 'Watch Short' : 'Watch on YouTube' ?> <svg class="up" aria-hidden="true"><use href="#arrow"/></svg>
              </a>
            </div>
          <?php endforeach ?>
        </div>
      </section>
    <?php endforeach ?>
  </section>
