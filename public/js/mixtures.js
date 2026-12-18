const search = document.querySelector('#recipe-search');
if (search) {
  search.hidden = false;
  const recipes = [...document.querySelectorAll('.recipe')];
  search.addEventListener('input', () => {
    const term = search.value.trim().toLowerCase();
    for (const recipe of recipes) {
      recipe.hidden = !recipe.querySelector('.recipe-name').textContent.toLowerCase().includes(term);
    }
    document.querySelector('#empty-search').hidden = recipes.some(recipe => !recipe.hidden);
  });
}

function describeMix(recipe, bags) {
  const mix = scaleMixture(recipe, recipe, bags);
  const sand = mix.barrows && !recipe.barrow_litres ? '' : ' · ' + rounded(mix.sand) + ' m³';
  const crusher = mix.buckets && !recipe.bucket_kg ? '' : ' · ' + rounded(mix.crusher) + ' t';
  return [
    rounded(mix.mixes) + (mix.mixes === 1 ? ' mix' : ' mixes') + ' · ' + rounded(mix.kg) + ' kg cement',
    'Sand · ' + rounded(mix.barrows) + ' wheelbarrows' + sand,
    'Crusher · ' + rounded(mix.buckets) + ' buckets · ' + rounded(mix.litres) + ' L' + crusher
  ].join('\n');
}

for (const planner of document.querySelectorAll('.batch-planner')) {
  const input = planner.elements.bags;
  if (!input) continue;
  const recipe = JSON.parse(planner.dataset.recipe);
  const output = planner.querySelector('output');
  input.disabled = input.parentElement.hidden = output.hidden = false;
  function preview() {
    output.value = input.validity.valid ? describeMix(recipe, input.valueAsNumber) : 'Enter a positive bag quantity.';
  }
  input.addEventListener('input', preview);
  preview();
}

const editor = document.querySelector('#recipe-form');
if (editor) {
  const output = editor.querySelector('output');
  output.hidden = false;
  function previewRecipe() {
    const fields = [...editor.querySelectorAll('input[type=number]')];
    if (fields.some(field => !field.validity.valid)) {
      output.value = 'Check the quantities to preview this mixture.';
      return;
    }
    const recipe = Object.fromEntries(fields.map(field => [field.name, Number(field.value)]));
    const perBag = Boolean(recipe.bag_kg);
    if (!perBag) recipe.bag_kg = recipe.cement_kg;
    output.value = (perBag ? 'Per cement bag' : 'Per mix') + '\n' + describeMix(recipe, 1);
  }
  editor.addEventListener('input', previewRecipe);
  previewRecipe();
}
