<label>Mixture
  <select name="mixture_id">
    <option value="">Manual entry</option>
    <?php foreach ($data['mixtures'] as $mix): ?>
      <option value="<?= e($mix['id']) ?>" data-recipe="<?= e(json_encode($mix)) ?>"
        <?= ($_GET['mixture'] ?? '') === (string)$mix['id'] ? 'selected' : '' ?>>
        #<?= e($mix['id']) ?> · <?= e($mix['name']) ?>
      </option>
    <?php endforeach ?>
  </select>
</label>
