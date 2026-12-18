<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $genres = [
            'Salsa',
            'Son Cubano',
            'Boogaloo',
            'Guaracha',
            'Descarga',
            'Charanga',
            'Timba',
            'Cumbia',
            'Vallenato',
            'Merengue',
            'Bachata',
            'Bolero',
            'Latin Jazz',
            'Reggaetón',
        ];

        foreach ($genres as $name) {
            $slug = Str::slug($name);

            Genre::firstOrCreate(['slug' => $slug], ['name' => $name, 'slug' => $slug]);
        }
    }
}
