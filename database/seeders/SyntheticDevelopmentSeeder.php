<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class SyntheticDevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TihaniDataSeeder::class);
    }
}
