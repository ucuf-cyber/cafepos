<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Ikon Lucide (lisensi ISC) dari resources/icons, dirender inline supaya bisa dianimasikan. */
class Icon
{
    private static array $cache = [];

    /** Ikon kategori yang bisa dipilih admin. Kolom categories.icon maksimal 10 karakter. */
    public const CATEGORY = [
        'coffee', 'cup-soda', 'milk', 'leaf', 'cake-slice', 'croissant', 'cookie', 'donut', 'popsicle',
        'hamburger', 'sandwich', 'pizza', 'soup', 'salad', 'beef', 'fish', 'utensils',
    ];

    /** Kategori lama menyimpan emoji; tampilkan sebagai ikon yang setara. */
    private const EMOJI = [
        '☕' => 'coffee', '🥤' => 'cup-soda', '🧋' => 'cup-soda', '🥛' => 'milk', '🍵' => 'leaf', '🍰' => 'cake-slice', '🎂' => 'cake-slice',
        '🧁' => 'cake-slice', '🥐' => 'croissant', '🍪' => 'cookie', '🍩' => 'donut', '🍦' => 'popsicle', '🍨' => 'popsicle',
        '🍔' => 'hamburger', '🥪' => 'sandwich', '🍕' => 'pizza', '🍜' => 'soup', '🍲' => 'soup', '🍝' => 'soup', '🍛' => 'soup',
        '🥗' => 'salad', '🥩' => 'beef', '🐟' => 'fish', '🍽' => 'utensils', '🍴' => 'utensils',
    ];

    public static function svg(string $name, string $attributes = ''): HtmlString
    {
        $body = self::$cache[$name] ??= trim((string) @file_get_contents(resource_path("icons/{$name}.svg")));

        return new HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true" ' . $attributes . '>' . $body . '</svg>');
    }

    public static function forCategory(?string $icon): string
    {
        $icon = trim(str_replace("\u{FE0F}", '', (string) $icon));
        if (in_array($icon, self::CATEGORY, true)) {
            return $icon;
        }

        return self::EMOJI[$icon] ?? 'utensils';
    }
}
