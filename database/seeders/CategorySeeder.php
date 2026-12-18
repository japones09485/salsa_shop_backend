<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Vinilos', 'type' => 'musica'],
            ['name' => 'CDs y casetes', 'type' => 'musica'],
            ['name' => 'Merch y ropa', 'type' => 'merch'],
            ['name' => 'Instrumentos', 'type' => 'merch'],
            ['name' => 'Accesorios', 'type' => 'merch'],
            ['name' => 'Boletas de eventos', 'type' => 'boleta'],
        ];

        foreach ($categories as $category) {
            $slug = Str::slug($category['name']);

            Category::firstOrCreate(
                ['slug' => $slug],
                [...$category, 'slug' => $slug],
            );
        }
    }
}
