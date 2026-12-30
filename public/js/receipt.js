document.querySelectorAll('.receipt-photo').forEach(box => {
  const [gallery, camera] = box.querySelectorAll('input');
  const take = box.querySelector('[data-camera]');
  const choose = box.querySelector('[data-gallery]');
  const remove = box.querySelector('[data-remove]');
  const status = box.querySelector('[role="status"]');
  const canvas = box.querySelector('canvas');
  const form = gallery.form;
  const save = form.querySelector('[type="submit"]');
  function updateState(state) {
    box.dataset.state = state;
    const blocked = form.querySelector('.receipt-photo[data-state="blocked"]');
    const ready = form.querySelector('.receipt-photo[data-state="ready"]');
    form.dataset.receipt = blocked ? 'blocked' : ready ? 'ready' : '';
    save.disabled = Boolean(blocked);
    form.dispatchEvent(new Event('receiptchange'));
  }
  if (!window.createImageBitmap || !window.FormDataEvent) {
    gallery.onchange = () => updateState(gallery.files.length ? 'ready' : '');
    form.addEventListener('reset', () => updateState(''));
    status.textContent = 'Choose a PDF, JPEG, PNG or WebP up to 2 MB.';
    return;
  }

  let attachment = null;
  gallery.hidden = true;
  take.hidden = choose.hidden = false;
  take.onclick = () => camera.click();
  choose.onclick = () => gallery.click();
  function clear() {
    attachment = null;
    canvas.hidden = remove.hidden = true;
    canvas.width = 0;
    status.textContent = '';
    updateState('');
  }
  remove.onclick = clear;
  form.addEventListener('reset', event => {
    if (form.querySelector('[data-camera]:disabled')) event.preventDefault();
    else clear();
  });
  form.addEventListener('formdata', event => {
    if (attachment) event.formData.set(gallery.name, attachment, attachment.type === 'application/pdf' ? 'receipt.pdf' : 'receipt.jpg');
  });

  async function prepare(event) {
    const file = event.target.files[0];
    if (!file) return;
    event.target.value = '';
    clear();
    take.disabled = choose.disabled = true;
    updateState('blocked');
    status.textContent = 'Preparing receipt…';
    let bitmap;
    try {
      if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
        if (file.size > 2000000 || !file.size) {
          status.textContent = 'Choose a non-empty PDF up to 2 MB or remove the file.';
          return;
        }
        if (await file.slice(0, 5).text() !== '%PDF-') {
          status.textContent = 'This file does not appear to be a PDF. Choose another file or remove it.';
          return;
        }
        attachment = file.slice(0, file.size, 'application/pdf');
        status.textContent = file.name + ' ready. Save to upload.';
        return;
      }
      bitmap = await createImageBitmap(file);
      const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      const context = canvas.getContext('2d');
      context.fillStyle = 'white';
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      for (const quality of [0.9, 0.75, 0.55, 0.35]) {
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (blob && blob.size <= 2000000) {
          attachment = blob;
          break;
        }
      }
      if (!attachment) throw new Error('Photo too large');
      canvas.hidden = false;
      status.textContent = 'Receipt ready. Save to upload.';
    } catch {
      status.textContent = 'Could not prepare this photo. Choose a smaller JPEG or remove the photo to continue.';
    } finally {
      bitmap?.close();
      take.disabled = choose.disabled = false;
      remove.hidden = false;
      if (attachment) updateState('ready');
    }
  }
  camera.onchange = gallery.onchange = prepare;
});

(() => {
  const viewer = document.querySelector('#receipt-viewer');
  if (!viewer?.showModal) return;
  const image = viewer.querySelector('img');
  const pdf = viewer.querySelector('iframe');
  const download = viewer.querySelector('[download]');
  const status = viewer.querySelector('[role="status"]');
  const title = viewer.querySelector('h2');

  for (const link of document.querySelectorAll('a[aria-controls="receipt-viewer"]')) {
    link.addEventListener('click', event => {
      event.preventDefault();
      title.textContent = 'Receipt · ' + link.dataset.record;
      status.textContent = 'Loading receipt…';
      image.hidden = true;
      viewer.showModal();
      if (link.dataset.type === 'application/pdf') {
        status.textContent = '';
        download.href = link.href + '&download=1';
        download.hidden = pdf.hidden = false;
        pdf.src = link.href;
      } else {
        image.src = link.href;
      }
    });
  }
  image.onload = () => {
    status.textContent = '';
    image.hidden = false;
  };
  image.onerror = () => {
    status.textContent = 'Could not load this receipt. Close and try again.';
  };
  viewer.addEventListener('close', () => {
    pdf.hidden = download.hidden = image.hidden = true;
    pdf.removeAttribute('src');
    download.removeAttribute('href');
    image.removeAttribute('src');
  });
  viewer.addEventListener('click', event => {
    if (event.target !== viewer) return;
    const rect = viewer.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right ||
        event.clientY < rect.top || event.clientY > rect.bottom) viewer.close();
  });
})();
