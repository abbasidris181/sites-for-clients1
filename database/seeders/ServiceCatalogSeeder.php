<?php

namespace Database\Seeders;

use App\Http\Controllers\NinModificationController;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Service::factory()->withCustomData() as $attributes) {
            Service::firstOrCreate(['service_code' => $attributes['service_code']], $attributes);
        }

        foreach ([
            '111' => 'NIN Verification by Phone',
            '112' => 'IPE Clearance',
            '113' => 'NIN Demographic Verification',
            '114' => 'NIN Validation',
            '116' => 'Basic NIN Slip',
            'NIN_VERIFY_2' => 'Verify NIN 2',
            'NIN_VERIFY_PHONE_2' => 'Verify NIN Phone 2',
            'BVN_VERIFY_2' => 'Verify BVN 2',
            'INSTANT_IPE' => 'Instant IPE',
        ] as $code => $name) {
            $this->register((string) $code, $name);
        }

        foreach (NinModificationController::CODES as $type => $code) {
            $this->register($code, 'NIN '.ucfirst(NinModificationController::TYPES[$type]), 'nin_modification');
        }

        foreach (config('manual_services') as $group => $definition) {
            foreach ($definition['options'] as $option) {
                $name = $option['name'] ?? ($option['label'] === $definition['title']
                    ? $option['label']
                    : $definition['title'].' - '.$option['label']);

                $this->register($option['code'], $name, $group);
            }
        }
    }

    private function register(string $code, string $name, ?string $type = null): void
    {
        Service::firstOrCreate(['service_code' => $code], [
            'name' => $name,
            'type' => $type,
            'category' => 'Verifications',
            'amount' => 0,
            'status' => 'disabled',
        ]);
    }
}
