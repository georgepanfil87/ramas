<?php

namespace App\Support;

/**
 * Icons (lucide names) and colors a category can use. Colors follow the dots of the S4 mockup;
 * all are readable as decoration on `card` and `background` (they never carry text).
 * The same lists are mirrored in resources/js/features/categories/appearance.ts.
 */
final class CategoryAppearance
{
    public const ICONS = [
        'briefcase', 'sparkles', 'laptop', 'key-round', 'percent', 'gift', 'circle-plus', 'house', 'zap',
        'shopping-cart', 'utensils', 'fuel', 'car', 'heart-pulse', 'repeat', 'smartphone', 'shirt',
        'graduation-cap', 'clapperboard', 'plane', 'paw-print', 'landmark', 'circle-ellipsis', 'tag',
        'wallet', 'piggy-bank', 'coffee', 'baby', 'dumbbell', 'book-open', 'music', 'wrench', 'receipt',
        'banknote', 'trending-up', 'hand-coins', 'building-2', 'bus', 'train-front', 'pill', 'tv',
        'gamepad-2', 'scissors', 'sofa', 'umbrella',
    ];

    /** Mockup S4 palette (green, brown, blue, purple, orange, mustard, teal, slate, rose, olive, …). */
    public const COLORS = [
        '#5B8F63', '#8A6A48', '#4F7FAF', '#8E6BAF', '#C47A3E', '#B89A2E',
        '#3F8F86', '#6B7A90', '#A85A6A', '#7E8F3A', '#2F5D8A', '#9A8F80',
    ];
}
