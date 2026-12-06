<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_name' => config('app.name'),
            'short_name' => config('app.name'),
            'login_background_image' => 'login-bg.jpg',
            'registration_background_image' => 'register-bg.jpg',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
