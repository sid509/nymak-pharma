<?php

namespace Database\Seeders;

use App\Support\ClientProductCatalog;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        ClientProductCatalog::sync();
    }
}
