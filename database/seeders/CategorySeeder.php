<?php

namespace Database\Seeders;

use App\Services\CategoryCatalog;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        app(CategoryCatalog::class)->sync();
    }
}
