<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->string('provider_reference')->nullable();
            $table->date('dob')->nullable()->change();
            $table->longText('signature')->nullable()->change();
        });

        Schema::create('nin_personalizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('verification_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('provider_id')->unique();
            $table->string('tracking_id', 15);
            $table->string('status');
            $table->boolean('express')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tracking_id']);
        });

        DB::table('services')->where('service_code', 'BVN_VERIFY_PHONE')
            ->where('description', 'Admin-reviewed BVN verification by linked phone number')
            ->update(['description' => 'Loprecord BVN verification by linked phone number']);
    }

    public function down(): void
    {
        Schema::dropIfExists('nin_personalizations');

        Schema::table('verifications', function (Blueprint $table) {
            // Keep widened fields so previously imported records can still be read.
            $table->dropColumn('provider_reference');
        });
    }
};
