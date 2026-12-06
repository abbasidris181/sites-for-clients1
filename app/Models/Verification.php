<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Verification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'idno',
        'type',
        'nin',
        'first_name',
        'middle_name',
        'last_name',
        'phoneno',
        'email',
        'dob',
        'gender',
        'address',
        'enrollment_branch',
        'enrollment_bank',
        'photo',
        'registration_date',
        'title',
        'state',
        'lga',
        'town',
        'residence_state',
        'residence_lga',
        'residence_town',
        'trackingId',
        'provider_reference',
        'service_code',
        'signature',
        'provider_details',
    ];

    protected $hidden = ['provider_details'];

    protected function casts(): array
    {
        return ['provider_details' => 'encrypted:array'];
    }

    public function scopeOwnedIdentity($query, int $userId, string $type, string $number)
    {
        return $query->where('user_id', $userId)->where('type', $type)->where('idno', $number);
    }

    public function scopeLatestForService($query, string $serviceCode)
    {
        return $query->where('service_code', $serviceCode)->latest('id')->limit(20);
    }

    public function photoUrl(): ?string
    {
        return $this->imageUrl($this->photo);
    }

    public function signatureUrl(): ?string
    {
        return $this->imageUrl($this->signature);
    }

    private function imageUrl(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $photo = preg_replace('~^data:image/[^;]+;base64,~i', '', $value);
        $binary = base64_decode($photo, true);
        $image = $binary === false ? false : @getimagesizefromstring($binary);
        $mime = $image['mime'] ?? null;

        return in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($binary)
            : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
