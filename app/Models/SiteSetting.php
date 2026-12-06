<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_name',
        'short_name',
        'logo',
        'mini_logo',
        'favicon',
        'login_background_image',
        'registration_background_image',
        'home_enabled',
        'login_enabled',
        'register_enabled',
        'delink_notice',
        'wallet_funding_notice',
        'email_verification_required',
    ];

    protected $casts = [
        'email_verification_required' => 'boolean',
    ];

    public static function requiresEmailVerification(): bool
    {
        return (bool) static::first()?->email_verification_required;
    }

    public function uploadedLogoPath(): ?string
    {
        $path = $this->logo;

        return is_string($path) && preg_match('~^site-logos/[A-Za-z0-9]{40}\.(?:png|jpe?g|webp)$~D', $path) ? $path : null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->uploadedLogoPath();

        return $path ? route('site.logo', ['v' => basename($path)]) : null;
    }

}
