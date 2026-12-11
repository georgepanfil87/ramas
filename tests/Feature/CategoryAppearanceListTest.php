<?php

use App\Support\CategoryAppearance;

/** The icon and color pickers (resources/js/features/categories/appearance.ts) offer what the API accepts. */
it('mirrors the allowed icons and colors in the frontend', function () {
    $source = (string) file_get_contents(base_path('resources/js/features/categories/appearance.ts'));
    preg_match_all("/^\\s+'?([a-z0-9-]+)'?: [A-Z][A-Za-z0-9]*,$/m", $source, $icons);
    preg_match_all("/^\\s+'(#[0-9A-F]{6})',$/m", $source, $colors);

    expect($icons[1])->toBe(CategoryAppearance::ICONS)
        ->and($colors[1])->toBe(CategoryAppearance::COLORS);
});
