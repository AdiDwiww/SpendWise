<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Makanan & Minuman', 'slug' => 'food', 'type' => 'expense', 'icon' => 'utensils', 'color' => '#D4F542'],
            ['name' => 'Belanja & Perlengkapan', 'slug' => 'shopping', 'type' => 'expense', 'icon' => 'shopping-bag', 'color' => '#F59E0B'],
            ['name' => 'Transportasi', 'slug' => 'transport', 'type' => 'expense', 'icon' => 'car', 'color' => '#111214'],
            ['name' => 'Konsumsi Acara', 'slug' => 'dining', 'type' => 'expense', 'icon' => 'coffee', 'color' => '#FB923C'],
            ['name' => 'Akomodasi & Penginapan', 'slug' => 'accommodation', 'type' => 'expense', 'icon' => 'bed', 'color' => '#6366F1'],
            ['name' => 'Operasional & Publikasi', 'slug' => 'operations', 'type' => 'expense', 'icon' => 'megaphone', 'color' => '#0EA5E9'],
            ['name' => 'Hiburan & Tiket', 'slug' => 'entertainment', 'type' => 'expense', 'icon' => 'ticket', 'color' => '#EC4899'],
            ['name' => 'Tagihan & Utilitas', 'slug' => 'utilities', 'type' => 'expense', 'icon' => 'bolt', 'color' => '#14B8A6'],
            ['name' => 'Dana Awal / Kas Masuk', 'slug' => 'cash-inflow', 'type' => 'income', 'icon' => 'wallet', 'color' => '#16A34A'],
            ['name' => 'Iuran & Kontribusi', 'slug' => 'contribution', 'type' => 'income', 'icon' => 'users', 'color' => '#84CC16'],
            ['name' => 'Sponsor & Donasi', 'slug' => 'sponsor', 'type' => 'income', 'icon' => 'sparkles', 'color' => '#22C55E'],
            ['name' => 'Lainnya', 'slug' => 'other', 'type' => 'both', 'icon' => 'layers', 'color' => '#6B7280'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['group_id' => null, 'slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'type' => $category['type'],
                    'icon' => $category['icon'],
                    'color' => $category['color'],
                    'is_system' => true,
                ],
            );
        }
    }
}
