<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SERVICES = [
        'NIN_VERIFY_2' => 'Verify NIN 2',
        'NIN_VERIFY_PHONE_2' => 'Verify NIN Phone 2',
    ];

    public function up(): void
    {
        foreach (self::SERVICES as $code => $name) {
            if (DB::table('services')->where('service_code', $code)->exists()) {
                continue;
            }

            DB::table('services')->insert([
                'service_code' => $code,
                'name' => $name,
                'category' => 'Verifications',
                'amount' => 0,
                'status' => 'disabled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('services')->whereIn('service_code', array_keys(self::SERVICES))->delete();
    }
};
