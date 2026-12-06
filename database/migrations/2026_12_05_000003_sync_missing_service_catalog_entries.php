<?php

use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(ServiceCatalogSeeder::class)->run();
    }

    public function down(): void
    {
        // Keep service pricing and status configured after the catalog was populated.
    }
};
