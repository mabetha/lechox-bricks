  <section class="wrap block" id="products">
    <div class="label">Our range</div>
    <h2>Bricks &amp; paving<span>.</span></h2>
    <div class="grid">
      <?php foreach ($products as $slug => $product): ?>
        <article id="<?= e($slug) ?>">
          <img loading="lazy" decoding="async" src="<?= e($product['image']) ?>" alt="<?= e($product['alt']) ?>">
          <h3><?= e($product['name']) ?></h3>
          <p><?= e($product['description']) ?></p>
          <a href="mailto:info@lechoxbricks.co.za?subject=<?= e($product['subject']) ?>"><?= e($product['cta']) ?> <svg class="up"><use href="#arrow"/></svg></a>
        </article>
      <?php endforeach ?>
    </div>
  </section>
