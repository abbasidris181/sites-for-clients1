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
            $table->string('service_code')->nullable();
            $table->index(['user_id', 'service_code', 'id']);
        });

        DB::table('verifications')
            ->whereIn('id', DB::table('nin_personalizations')->select('verification_id')->whereNotNull('verification_id'))
            ->update(['service_code' => '108']);

        $codesByName = DB::table('services')
            ->whereIn('service_code', ['104', '111', 'NIN_VERIFY_2', 'NIN_VERIFY_PHONE_2', '101', 'BVN_VERIFY_PHONE', 'BVN_VERIFY_2'])
            ->get(['name', 'service_code'])->groupBy('name');

        DB::table('verifications')
            ->whereNull('service_code')->whereNotNull('user_id')->whereNotNull('provider_reference')
            ->select('id', 'user_id', 'provider_reference')
            ->chunkById(200, function ($verifications) use ($codesByName) {
                foreach ($verifications as $verification) {
                    $suffix = ' (Loprecord reference '.mb_substr($verification->provider_reference, 0, 160).')';
                    $names = DB::table('transactions')->where('user_id', $verification->user_id)
                        ->where('gateway', 'Wallet')->where('status', 'Approved')
                        ->where('service_description', 'like', 'Service fee:%'.$suffix)
                        ->get(['service_description', 'service_type'])
                        ->filter(fn ($transaction) => str_ends_with($transaction->service_description, $suffix))
                        ->pluck('service_type')->unique();

                    if ($names->count() !== 1) {
                        continue;
                    }

                    $services = $codesByName->get($names->first());
                    if ($services?->count() === 1) {
                        DB::table('verifications')->where('id', $verification->id)
                            ->update(['service_code' => $services->first()->service_code]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'service_code', 'id']);
            $table->dropColumn('service_code');
        });
    }
};
