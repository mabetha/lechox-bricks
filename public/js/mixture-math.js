// Scale the original proportions before rounding inventory quantities.
function scaleMixture(recipe, measurements, bags) {
  const kg = bags * measurements.bag_kg;
  const mixes = kg / recipe.cement_kg;
  const barrows = mixes * recipe.sand_barrows;
  const buckets = mixes * recipe.crusher_buckets;
  return {
    kg, mixes, barrows, buckets,
    litres: buckets * recipe.bucket_litres,
    sand: barrows ? barrows * measurements.barrow_litres / 1000 : 0,
    crusher: buckets ? buckets * measurements.bucket_kg / 1000 : 0
  };
}

function rounded(value) {
  return Math.round(value * 1e6) / 1e6;
}
