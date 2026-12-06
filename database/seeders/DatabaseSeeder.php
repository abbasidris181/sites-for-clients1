<?php

namespace Database\Seeders;

use App\Models\SiteSetting;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        SiteSetting::truncate();


        $this->call(SuperAdminSeeder::class);

        SiteSetting::factory(1)->create();

        $this->call(ServiceCatalogSeeder::class);

    }
}
