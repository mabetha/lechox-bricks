<?php
declare(strict_types=1);

// Always calculate from the stored recipe. Only missing measurements come from the form.
function mixtureUsage(array $recipe, string $bags, array $data): array
{
    $bagWeight = $recipe['bag_kg'] ?? decimalInput($data, 'bag_kg');
    $mixes = $bags * $bagWeight / $recipe['cement_kg'];
    $quantities = [];
    foreach (['crusher_buckets'=>'bucket_kg', 'sand_barrows'=>'barrow_litres'] as $count=>$measure) {
        $quantity = 0;
        if ($recipe[$count] > 0) {
            $size = $recipe[$measure] ?? decimalInput($data, $measure);
            $quantity = round($mixes * $recipe[$count] * $size / 1000, 6);
            if ($quantity <= 0 || $quantity > 999999.99) {
                throw new DomainException('Calculated usage is outside the supported range. Check the cement and recipe measurements.');
            }
        }
        $quantities[] = number_format($quantity, 6, '.', '');
    }
    if (round($mixes, 6) <= 0 || $mixes >= 1e12) {
        throw new DomainException('Check the bag weight and cement per mix.');
    }
    return [number_format($mixes, 6, '.', ''), ...$quantities];
}
