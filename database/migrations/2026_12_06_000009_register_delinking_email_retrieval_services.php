<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $services = [
            'NIN_DELINK_MANUAL' => 'Delinking',
            'NIN_EMAIL_RETRIEVAL' => 'Email Retrieval',
            'NIN_DELINK_EMAIL_RETRIEVAL' => 'Delinking and Email Retrieval',
        ];

        foreach ($services as $code => $name) {
            if (DB::table('services')->where('service_code', $code)->exists()) {
                continue;
            }

            DB::table('services')->insert([
                'service_code' => $code,
                'name' => $name,
                'type' => 'delinking-email-retrieval',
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
        // Preserve the service settings and pricing for existing requests.
    }
};
