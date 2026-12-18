const photos = [...document.querySelectorAll('.gallery a')];
const gallery = document.querySelector('.gallery');
const track = document.querySelector('.track');
const range = document.querySelector('.controls span');
const [previous, next] = document.querySelectorAll('.controls button');

function galleryPosition() {
  const stride = photos.length > 1 ? photos[1].offsetLeft - photos[0].offsetLeft : 1;
  const visible = Math.min(photos.length, Math.max(1, Math.round(gallery.clientWidth / photos[0].offsetWidth)));
  const last = photos.length - visible;
  const first = Math.max(0, Math.min(last, Math.round(gallery.scrollLeft / stride)));
  return { first, last, visible };
}

function updateRange() {
  const { first, visible } = galleryPosition();
  previous.disabled = next.disabled = visible === photos.length;
  const label = visible === 1 ? first + 1 : (first + 1) + '–' + (first + visible);
  const text = label + ' of ' + photos.length;
  if (range.textContent === text) return;
  range.textContent = text;
  track.style.setProperty('--portion', visible / photos.length * 100 + '%');
  track.style.setProperty('--position', first / visible * 100 + '%');
}

function changePhoto(step) {
  const { first, last } = galleryPosition();
  const target = (first + step + last + 1) % (last + 1);
  gallery.scrollTo({ left: photos[target].offsetLeft });
}

previous.onclick = () => changePhoto(-1);
next.onclick = () => changePhoto(1);
gallery.addEventListener('scroll', updateRange, { passive: true });
window.addEventListener('resize', updateRange);
updateRange();

const viewer = document.querySelector('dialog');
const [dismiss, back, forward] = viewer.querySelectorAll('button');
let current = 0;

function displayPhoto(index) {
  current = (index + photos.length) % photos.length;
  const image = viewer.querySelector('img');
  image.src = photos[current].href;
  image.alt = photos[current].querySelector('img').alt;
  viewer.querySelector('span').textContent = image.alt;
}

photos.forEach((photo, index) => {
  const preview = photo.querySelector('img');
  function useOriginal() {
    if (preview.src !== photo.href) preview.src = photo.href;
  }
  if (preview.complete && !preview.naturalWidth) useOriginal();
  else preview.addEventListener('error', useOriginal, { once: true });

  photo.onclick = event => {
    if (event.metaKey || event.ctrlKey || event.shiftKey) return;
    event.preventDefault();
    displayPhoto(index);
    viewer.showModal();
  };
});

dismiss.onclick = () => viewer.close();
back.onclick = () => displayPhoto(current - 1);
forward.onclick = () => displayPhoto(current + 1);
viewer.onkeydown = event => {
  if (event.key === 'ArrowLeft') displayPhoto(current - 1);
  if (event.key === 'ArrowRight') displayPhoto(current + 1);
};
