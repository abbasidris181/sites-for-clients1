<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('services')->where('service_code', 'BVN_VERIFY_2')->exists()) {
            return;
        }

        DB::table('services')->insert([
            'service_code' => 'BVN_VERIFY_2',
            'name' => 'Verify BVN 2',
            'category' => 'Verifications',
            'amount' => 0,
            'status' => 'disabled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('services')->where('service_code', 'BVN_VERIFY_2')->delete();
    }
};
