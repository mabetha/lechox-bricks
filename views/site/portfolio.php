  <section id="portfolio" class="wrap block">
    <div class="label">Portfolio</div>
    <h2>On site with Lechox<span>.</span></h2>
    <div class="gallery" id="photos" role="region" aria-label="Portfolio photos" aria-roledescription="carousel">
      <?php $number = 0; foreach ($photos as $file => $caption): ?>
        <a href="img/portfolio/fullsize/<?= rawurlencode($file) ?>">
          <img loading="lazy" src="img/portfolio/thumbnails/<?= rawurlencode($file) ?>"
               alt="<?= e($caption) ?> · <?= ++$number ?> of <?= count($photos) ?>">
        </a>
      <?php endforeach ?>
    </div>
    <div class="controls">
      <span aria-live="polite" aria-atomic="true"></span>
      <div class="track" aria-hidden="true"></div>
      <button aria-controls="photos" aria-label="Previous photo"><svg class="prev"><use href="#arrow"/></svg></button>
      <button aria-controls="photos" aria-label="Next photo"><svg><use href="#arrow"/></svg></button>
    </div>
  </section>
