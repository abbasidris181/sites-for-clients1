<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SiteSettingController extends Controller
{
    public function edit()
    {
        $settings = SiteSetting::first();

        return view('admin.settings.edit', compact('settings'));
    }

    public function logo()
    {
        $path = SiteSetting::first()?->uploadedLogoPath();
        $disk = Storage::disk('public');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateEmailVerification(Request $request)
    {
        $request->validate(['email_verification_required' => ['required', 'boolean']]);

        $settings = SiteSetting::firstOrNew();
        $settings->email_verification_required = $request->boolean('email_verification_required');
        $settings->save();

        Cache::forget('site-settings');

        return back()->with('success', 'Email verification setting saved.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'home_enabled' => 'nullable|boolean',
            'login_enabled' => 'nullable|boolean',
            'register_enabled' => 'nullable|boolean',
            'delink_notice' => 'nullable|string',
            'wallet_funding_notice' => 'nullable|string|max:3000',
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $data['home_enabled'] = $request->has('home_enabled');
        $data['login_enabled'] = $request->has('login_enabled');
        $data['register_enabled'] = $request->has('register_enabled');

        unset($data['logo']);
        $logo = $request->file('logo');
        $path = $logo?->store('site-logos', 'public');

        if ($logo && ! $path) {
            throw ValidationException::withMessages(['logo' => 'The logo could not be saved. Please try again.']);
        }

        if ($path) {
            $data['logo'] = $path;
        }

        try {
            $previousLogo = DB::transaction(function () use ($data) {
                $settings = SiteSetting::query()->lockForUpdate()->first() ?? new SiteSetting;
                $previousLogo = $settings->uploadedLogoPath();
                $settings->fill($data)->save();

                return $previousLogo;
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        Cache::forget('site-settings');

        if ($path && $previousLogo && $previousLogo !== $path) {
            Storage::disk('public')->delete($previousLogo);
        }

        return back()->with('success', 'Settings updated successfully');
    }
}
