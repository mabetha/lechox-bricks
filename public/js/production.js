const preview = document.querySelector('#cement-preview');
const form = preview.form;
const rates = JSON.parse(preview.dataset.rates);
const stock = JSON.parse(preview.dataset.stock);
const promptText = preview.textContent;

function money(value, digits = 2) {
  return 'R' + value.toLocaleString('en-ZA', {
    minimumFractionDigits: digits, maximumFractionDigits: digits
  });
}

function updateCost() {
  const { units, cement_bags: bags, bag_price: price, product, crusher_tonnes, sand_volume } = form.elements;
  const inputs = [units, bags, crusher_tonnes, sand_volume];
  if (!rates) inputs.push(price);
  const shortages = [['cement', bags], ['crusher', crusher_tonnes], ['sand', sand_volume]]
    .filter(([key, input]) => input.valueAsNumber > Number(stock[key]))
    .map(([key]) => key);
  const warning = shortages.length
    ? 'Insufficient stock: ' + shortages.join(', ') + '. Check quantities or record a delivery.'
    : '';
  if (!inputs.every(input => input.validity.valid && Number.isFinite(input.valueAsNumber))) {
    preview.value = warning || promptText;
    return;
  }
  const cement = bags.valueAsNumber * (rates ? rates.bag_price : price.valueAsNumber);
  let total = cement;
  const lines = ['Cement ' + money(cement)];
  if (rates) {
    const crusher = crusher_tonnes.valueAsNumber * rates.crusher_price;
    const transport = crusher_tonnes.valueAsNumber * rates.transport_price / rates.load_tonnes;
    const sand = sand_volume.valueAsNumber * rates.sand_price / (10 - rates.sieve_loss / 10);
    total += crusher + transport + sand;
    lines.push('Crusher ' + money(crusher) + ' · Transport ' + money(transport),
      'Sand ' + money(sand), 'Total materials ' + money(total));
  }
  const unit = product.value === 'interlocking-pavers' ? 'paver' : 'brick';
  lines.push(money(total / units.valueAsNumber, 4) + ' per ' + unit + (rates ? '' : ' (cement only)'));
  if (warning) lines.push(warning);
  preview.value = lines.join('\n');
}

const { mixture_id: selector, cement_bags: bags, sand_volume: sand, crusher_tonnes: crusher } = form.elements;
const summary = document.querySelector('#recipe-summary');
if (selector && selector.value) {
  const params = new URLSearchParams(location.search);
  const planned = Number(params.get('bags'));
  if (params.get('mixture') === selector.value && planned > 0 && planned <= 999999.99) {
    bags.value = rounded(planned);
  }
}

function updateRecipe() {
  const recipe = JSON.parse(selector.selectedOptions[0].dataset.recipe || 'null');
  summary.hidden = !recipe;
  bags.min = bags.step = recipe ? '0.000001' : '0.01';
  crusher.readOnly = sand.readOnly = Boolean(recipe);
  const values = {};
  for (const key of ['bag_kg', 'barrow_litres', 'bucket_kg']) {
    const input = form.elements[key];
    const needed = recipe && (key === 'bag_kg' ||
      Number(key === 'barrow_litres' ? recipe.sand_barrows : recipe.crusher_buckets) > 0);
    const missing = Boolean(needed && !recipe[key]);
    input.parentElement.hidden = input.disabled = !missing;
    input.required = missing;
    values[key] = missing ? input.valueAsNumber : Number(recipe && recipe[key]);
  }
  if (!recipe) return;

  crusher.value = sand.value = '';
  if (!bags.validity.valid || !Number.isFinite(bags.valueAsNumber) || !values.bag_kg) {
    summary.value = 'Enter cement bags and the weight per bag to calculate usage.';
    return;
  }
  const { kg, mixes, barrows, buckets, sand: volume, crusher: tonnes } =
    scaleMixture(recipe, values, bags.valueAsNumber);
  summary.value = rounded(kg) + ' kg cement · ' + rounded(mixes) + ' mixes\n' +
    rounded(barrows) + ' wheelbarrows of sand · ' + rounded(buckets) +
    ' crusher buckets (' + rounded(buckets * recipe.bucket_litres) + ' L)';
  if (!barrows || values.barrow_litres > 0) sand.value = rounded(volume);
  if (!buckets || values.bucket_kg > 0) crusher.value = rounded(tonnes);
}

function refreshProduction(event) {
  if (selector) {
    if (event && event.target === selector) {
      crusher.value = sand.value = '';
      for (const key of ['bag_kg', 'barrow_litres', 'bucket_kg']) form.elements[key].value = '';
    }
    updateRecipe();
  }
  updateCost();
}

form.addEventListener('input', refreshProduction);
form.addEventListener('change', refreshProduction);
refreshProduction();
