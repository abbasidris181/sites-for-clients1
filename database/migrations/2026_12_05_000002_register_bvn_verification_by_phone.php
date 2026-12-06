<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('services')->where('service_code', 'BVN_VERIFY_PHONE')->exists()) {
            return;
        }

        DB::table('services')->insert([
            'service_code' => 'BVN_VERIFY_PHONE',
            'name' => 'Verify BVN by Phone',
            'category' => 'Verifications',
            'type' => 'bvn-verification-phone',
            'amount' => 0,
            'description' => 'Admin-reviewed BVN verification by linked phone number',
            'status' => 'disabled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('services')->where('service_code', 'BVN_VERIFY_PHONE')
            ->where('type', 'bvn-verification-phone')
            ->delete();
    }
};
