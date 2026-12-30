    <fieldset class="receipt-photo">
      <legend><?= e($receiptLabel) ?> (optional) · Photo or PDF up to 2 MB</legend>
      <input type="file" name="<?= e($receiptField) ?>" accept="image/*,application/pdf,.pdf" aria-label="Choose photo or PDF">
      <input type="file" accept="image/*" capture="environment" hidden>
      <button type="button" data-camera hidden>Take photo</button>
      <button type="button" data-gallery hidden>Choose photo or PDF</button>
      <button type="button" data-remove hidden>Remove file</button>
      <div role="status"></div>
      <canvas hidden aria-label="Receipt preview"></canvas>
    </fieldset>
