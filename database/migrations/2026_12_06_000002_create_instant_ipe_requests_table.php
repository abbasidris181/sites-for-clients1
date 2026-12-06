<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instant_ipe_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tracking_id', 15)->unique();
            $table->string('status')->default('New');
            $table->text('result')->nullable();
            $table->timestamps();
        });

        if (! DB::table('services')->where('service_code', 'INSTANT_IPE')->exists()) {
            DB::table('services')->insert([
                'service_code' => 'INSTANT_IPE',
                'name' => 'Instant IPE',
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
        Schema::dropIfExists('instant_ipe_requests');
    }
};
