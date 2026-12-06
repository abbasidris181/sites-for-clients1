<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('nin_modifications', function (Blueprint $table) {
            $table->foreignId('tnx_id')->nullable()->constrained('transactions')->nullOnDelete();
        });
        foreach (['NAME' => 'Name', 'ADDRESS' => 'Address', 'PHONE' => 'Phone', 'DOB' => 'DOB'] as $code => $name) {
            DB::table('services')->insertOrIgnore([
                'service_code' => 'NMOD_'.$code,
                'name' => 'NIN '.$name.' Modification',
                'category' => 'Verifications',
                'type' => 'nin_modification',
                'amount' => 0,
                'description' => 'NIN '.$name.' modification request',
                'status' => 'disabled',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('services')->where('type', 'nin_modification')->whereIn('service_code', ['NMOD_NAME', 'NMOD_ADDRESS', 'NMOD_PHONE', 'NMOD_DOB'])->delete();
        Schema::table('nin_modifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tnx_id');
        });
    }
};
