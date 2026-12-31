<?php

namespace App\Support;

/**
 * Ilustrasi untuk menu tanpa foto: potongan samping yang menunjukkan lapisan isinya.
 * Dipilih dari kata kunci nama menu. Tidak cocok = null, pemanggil memakai ikon kategori.
 */
class MenuArt
{
    private const ESPRESSO = '#4A2412';
    private const MILK = '#F6E7CF';
    private const FOAM = '#FFF9EE';

    /** [kata kunci, wadah, lapisan dari bawah ke atas: [warna, persen]] */
    private const DRINKS = [
        [['caramel', 'karamel'], 'glass', [['#C77E22', 14], [self::MILK, 38], [self::ESPRESSO, 28], [self::FOAM, 20]]],
        [['cappuccino', 'kapucino'], 'cup', [[self::ESPRESSO, 34], [self::MILK, 30], [self::FOAM, 36]]],
        [['latte', 'flat white', 'kopi susu'], 'cup', [[self::ESPRESSO, 28], [self::MILK, 56], [self::FOAM, 16]]],
        [['mocha', 'moka'], 'cup', [['#2E1409', 22], [self::ESPRESSO, 28], [self::MILK, 30], [self::FOAM, 20]]],
        [['americano', 'long black', 'kopi hitam', 'tubruk'], 'cup', [['#33170B', 88], ['#B9762F', 12]]],
        [['espresso', 'ristretto'], 'shot', [['#33170B', 74], ['#C98A3F', 26]]],
        [['matcha', 'green tea'], 'glass', [[self::MILK, 46], ['#86AE5B', 40], [self::FOAM, 14]]],
        [['lemon', 'jeruk', 'orange'], 'glass-lemon', [['#D98A1C', 42], ['#EDB24A', 58]]],
        [['coklat', 'cokelat', 'choco'], 'glass', [['#4B2413', 44], ['#7B4527', 40], [self::FOAM, 16]]],
        [['teh', 'tea'], 'glass', [['#A8541C', 50], ['#C97830', 50]]],
        [['kopi', 'coffee'], 'cup', [[self::ESPRESSO, 100]]],
    ];

    private const FOODS = [
        'burger' => ['burger'],
        'sandwich' => ['sandwich', 'roti lapis', 'toast'],
        'croissant' => ['croissant', 'kroasan'],
        'muffin' => ['muffin', 'cupcake'],
        'tiramisu' => ['tiramisu', 'cake', 'kue', 'brownie'],
        'pasta' => ['pasta', 'spaghetti', 'carbonara', 'mie', 'mi goreng', 'bolognese'],
        'rice' => ['nasi', 'rice'],
    ];

    /** @return array{type: string, layers: array}|null */
    public static function for(string $name): ?array
    {
        $name = mb_strtolower($name);
        // Makanan dulu: "Muffin Coklat" adalah muffin, bukan minuman cokelat
        foreach (self::FOODS as $type => $words) {
            foreach ($words as $w) {
                if (str_contains($name, $w)) {
                    return ['type' => $type, 'layers' => []];
                }
            }
        }
        foreach (self::DRINKS as [$words, $type, $layers]) {
            foreach ($words as $w) {
                if (preg_match('/\b' . preg_quote($w, '/') . '/u', $name)) {
                    return ['type' => $type, 'layers' => $layers];
                }
            }
        }

        return null;
    }

    /** Warna latar kartu mengikuti jenis isi, bukan urutan kategori. */
    public static function tint(string $name, ?string $categoryIcon = null): string
    {
        $type = self::for($name)['type'] ?? null;
        $icon = Icon::forCategory($categoryIcon);

        return match (true) {
            in_array($type, ['cup', 'shot'], true), $type === null && $icon === 'coffee' => 'tint-kopi',
            in_array($type, ['glass', 'glass-lemon'], true), $type === null && in_array($icon, ['cup-soda', 'milk', 'leaf'], true) => 'tint-minuman',
            in_array($type, ['croissant', 'muffin', 'tiramisu'], true), $type === null && in_array($icon, ['cake-slice', 'croissant', 'cookie', 'donut', 'popsicle'], true) => 'tint-dessert',
            default => 'tint-makanan',
        };
    }
}
