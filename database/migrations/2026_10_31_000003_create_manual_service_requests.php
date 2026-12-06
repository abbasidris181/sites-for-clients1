<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('manual_service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tnx_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('group'); $table->string('option'); $table->string('service_name');
            $table->text('details'); $table->string('picture_path')->nullable();
            $table->string('status')->default('Pending'); $table->text('comment')->nullable();
            $table->timestamps();
        });
        foreach (config('manual_services') as $group => $definition) {
            foreach ($definition['options'] as $option) {
                if (!DB::table('services')->where('service_code', $option['code'])->exists()) {
                    DB::table('services')->insert([
                        'service_code' => $option['code'], 'name' => $definition['title'].' - '.$option['label'],
                        'type' => $group, 'category' => 'Verifications', 'amount' => 0, 'status' => 'disabled',
                        'description' => $option['label'].' request', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }
    public function down(): void { Schema::dropIfExists('manual_service_requests'); }
};
