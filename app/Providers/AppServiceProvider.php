<?php

namespace App\Providers;

use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const SERVICE_LINK_CODES = [
        'verify-nin' => ['104'],
        'verify-nin-phone' => ['111'],
        'personalize-nin' => ['108'],
        'verify-bvn' => ['101'],
        'verify-bvn-by-phone' => ['BVN_VERIFY_PHONE'],
        'verify-nin-2' => ['NIN_VERIFY_2'],
        'verify-nin-phone-2' => ['NIN_VERIFY_PHONE_2'],
        'verify-bvn-2' => ['BVN_VERIFY_2'],
        'instant-ipe.index' => ['INSTANT_IPE'],
        'special-ipe' => ['SIPE_ABIS', 'SIPE_BLOCK', 'SIPE_HIT'],
        'bvn-retrieval-phone' => ['BVN_RETRIEVAL_PHONE'],
        'npc-registration' => ['NPC_REGISTRATION'],
        'nin-enrollment' => ['NENROLL_ADULT', 'NENROLL_CHILD'],
        'delinking-email-retrieval' => ['NIN_DELINK_MANUAL', 'NIN_EMAIL_RETRIEVAL', 'NIN_DELINK_EMAIL_RETRIEVAL'],
        'nin-modification' => ['NMOD_NAME', 'NMOD_ADDRESS', 'NMOD_PHONE', 'NMOD_DOB'],
        'verify-demo' => ['113'],
        'ipe' => ['112'],
        'nin-validation' => ['114'],
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            $settings = Cache::remember('site-settings', 3600, function () {
                return SiteSetting::first();
            });

            $view->with('settings', $settings);
        });

        View::composer(['user.dashboard', 'partials.sidebar'], function ($view) {
            $attributes = request()->attributes;
            if (! $attributes->has('hiddenServiceLinks')) {
                $hiddenCodes = Service::where('is_hidden', true)->pluck('service_code')->all();
                $hiddenLinks = array_filter(
                    self::SERVICE_LINK_CODES,
                    fn (array $codes) => array_diff($codes, $hiddenCodes) === [],
                );
                $attributes->set('hiddenServiceLinks', $hiddenLinks);
            }

            $view->with('hiddenServiceLinks', $attributes->get('hiddenServiceLinks'));
        });
    }
}
