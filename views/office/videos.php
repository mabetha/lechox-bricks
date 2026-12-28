<section>
  <h2>Homepage videos</h2>
  <p>Paste a YouTube link. Use a /shorts/ link for a vertical player. Lower positions appear first.</p>
  <a href="/#video" target="_blank" rel="noopener">View homepage</a>
</section>
<?php
$videos = $data['videos'];
$next = $videos ? min(9999, end($videos)['position'] + 1) : 1;
foreach ([null, ...$videos] as $video):
    $url = $video ? videoLink($video) : '';
    $published = $video['published'] ?? true;
?>
<section>
  <h2><?= $video ? e($video['title']) : 'Add a video or Short' ?></h2>
  <?php if ($video): ?>
    <p><?= $published ? 'Published' : 'Hidden' ?> · <a href="<?= e($url) ?>" target="_blank" rel="noopener">Watch on YouTube</a></p>
  <?php endif ?>
  <form method="post" class="inline">
    <?php fields('save_video') ?>
    <?php if ($video): ?><input type="hidden" name="video_id" value="<?= e($video['id']) ?>"><?php endif ?>
    <label>Title<input name="title" maxlength="150" value="<?= e($video['title'] ?? '') ?>" required></label>
    <label>YouTube link<input name="url" type="url" maxlength="2048" value="<?= e($url) ?>" placeholder="https://youtu.be/…" required></label>
    <label>Position<input name="position" type="number" min="0" max="9999" value="<?= e($video['position'] ?? $next) ?>" required></label>
    <label>Visibility
      <select name="published">
        <option value="1" <?= $published ? 'selected' : '' ?>>Published</option>
        <option value="0" <?= !$published ? 'selected' : '' ?>>Hidden</option>
      </select>
    </label>
    <button><?= $video ? 'Save changes' : 'Add video' ?></button>
  </form>
  <?php if ($video): ?>
    <details>
      <summary>Remove video</summary>
      <form method="post" class="inline">
        <?php fields('delete_video') ?>
        <input type="hidden" name="video_id" value="<?= e($video['id']) ?>">
        <p>Remove this link from the website? The original stays on YouTube.</p>
        <button>Confirm removal</button>
      </form>
    </details>
  <?php endif ?>
</section>
<?php endforeach ?>
