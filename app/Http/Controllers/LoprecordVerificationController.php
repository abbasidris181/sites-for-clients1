<?php

namespace App\Http\Controllers;

use App\Models\NinPersonalization;
use App\Models\Service;
use App\Models\Verification;
use App\Models\Wallet;
use App\Services\LoprecordClient;
use App\Services\TransactionService;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoprecordVerificationController extends Controller
{
    private const LOOKUPS = [
        'user.ninRetrieve' => ['104', '/api/v1/nin', 'nin', 'nin', 'NIN'],
        'user.ninPhoneRetrieve' => ['111', '/api/v1/phone', 'phone', 'nin', 'NIN'],
        'user.nin2Retrieve' => ['NIN_VERIFY_2', '/api/v2/nin', 'nin', 'nin', 'NIN'],
        'user.ninPhone2Retrieve' => ['NIN_VERIFY_PHONE_2', '/api/v2/phone', 'phone', 'nin', 'NIN'],
        'user.bvnRetrieve' => ['101', '/api/v1/bvn', 'bvn', 'bvn', 'BVN'],
        'user.bvn2Retrieve' => ['BVN_VERIFY_2', '/api/v2/bvn', 'bvn', 'bvn', 'BVN'],
        'user.bvnPhoneRetrieve' => ['BVN_VERIFY_PHONE', '/api/v1/bvn-by-phone', 'bvn_with_phone', 'phone_number', 'BVN'],
    ];

    public function __construct(private LoprecordClient $loprecord, private TransactionService $transactions)
    {
    }

    public function lookup(Request $request): JsonResponse
    {
        [$code, $endpoint, $type, $field, $identityType] = self::LOOKUPS[$request->route()->getName()];
        $byPhone = in_array($type, ['phone', 'bvn_with_phone'], true);
        $data = $request->validate([
            $field => ['required', 'string', $byPhone ? 'regex:/\A0[0-9]{10}\z/' : 'regex:/\A[0-9]{11}\z/'],
            'consent' => ['accepted'],
        ]);
        $number = $data[$field];
        $userId = $request->user()->id;
        $service = $this->enabledService($code);

        $verification = DB::transaction(function () use ($userId, $service, $code, $endpoint, $type, $number, $identityType, $byPhone) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            $this->requireFunds($wallet, $service);

            $response = $this->loprecord->verify($endpoint, $type, $number);
            $identity = $response['message'] ?? null;
            abort_unless(is_array($identity), 502, 'The provider returned an invalid verification result.');
            if (in_array($identity['status'] ?? null, ['not_found', 'not found'], true)) {
                abort(422, 'No matching identity record was found.');
            }

            $reference = $this->field($response['transID'] ?? null);
            $attributes = $this->identityAttributes($identity, $identityType);
            abort_unless($byPhone || $attributes['idno'] === $number, 502, 'The provider returned a mismatched identity.');
            $verification = Verification::create($attributes + [
                'user_id' => $userId,
                'service_code' => $code,
                'provider_reference' => $reference,
            ]);

            $this->charge($wallet, $service, $reference);

            return $verification;
        });

        $slips = $this->slips($identityType);

        return response()->json([
            'status' => 'success',
            'data' => [
                'idNumber' => $verification->idno,
                'firstName' => $verification->first_name,
                'middleName' => $verification->middle_name,
                'lastName' => $verification->last_name,
                'mobile' => $verification->phoneno,
                'dateOfBirth' => $verification->dob,
                'gender' => $verification->gender,
                'nin' => $verification->nin,
                'trackingId' => $verification->trackingId,
            ],
            'transID' => $verification->provider_reference,
            'view' => view('verification.partials.loprecord-result', compact('verification', 'slips'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function bvnByPhone()
    {
        $service = Service::where('service_code', 'BVN_VERIFY_PHONE')->where('status', 'enabled')->first();

        $latestVerifications = auth()->user()->verifications()->latestForService('BVN_VERIFY_PHONE')->get();

        return response()->view('verification.bvn-by-phone', compact('service', 'latestVerifications'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function personalizations(Request $request, ?string $id = null)
    {
        $service = Service::where('service_code', '108')->where('status', 'enabled')->where('amount', '>', 0)->first();
        $requests = NinPersonalization::where('user_id', $request->user()->id)
            ->with('verification')->latest('id')->limit(20)->get();

        return response()->view('verification.personalizations', [
            'service' => $service,
            'slips' => $this->slips('NIN'),
            'requests' => $requests,
            'trackingId' => $id,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function submitPersonalization(Request $request): JsonResponse
    {
        $data = $request->validate(['trackingId' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{15}\z/']]);
        $trackingId = $data['trackingId'];
        $userId = $request->user()->id;

        $personalization = DB::transaction(function () use ($userId, $trackingId) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            $existing = NinPersonalization::where('user_id', $userId)->where('tracking_id', $trackingId)->first();

            if ($existing) {
                return $existing;
            }

            $service = $this->enabledService('108', true);
            $this->requireFunds($wallet, $service);
            $response = $this->loprecord->submitPersonalization($trackingId);

            $providerId = filter_var($response['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_unless(
                $providerId && ($response['tracking_id'] ?? null) === $trackingId,
                502,
                'The provider returned an invalid personalization reference.',
            );

            $existing = NinPersonalization::where('provider_id', $providerId)->first();

            if ($existing) {
                abort_unless((int) $existing->user_id === (int) $userId, 409, 'This personalization is already registered.');

                return $existing;
            }

            $personalization = NinPersonalization::create([
                'user_id' => $userId,
                'provider_id' => $providerId,
                'tracking_id' => $trackingId,
                'status' => $this->personalizationStatus($response),
                'express' => is_bool($response['express'] ?? null) ? $response['express'] : null,
            ]);
            $this->charge($wallet, $service, (string) $providerId);

            return $personalization;
        });

        return response()->json([
            'status' => $personalization->status,
            'message' => 'Personalization request saved.',
            'reload' => true,
        ]);
    }

    public function checkPersonalization(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;

        $personalization = DB::transaction(function () use ($userId, $id) {
            $record = NinPersonalization::where('user_id', $userId)->lockForUpdate()->findOrFail($id);

            if ($record->status === 'Failed' || $record->verification_id) {
                return $record;
            }

            $response = $this->loprecord->checkPersonalization((int) $record->provider_id);
            abort_unless(
                (string) ($response['id'] ?? '') === (string) $record->provider_id
                    && ($response['tracking_id'] ?? null) === $record->tracking_id,
                502,
                'The provider returned a mismatched personalization reference.',
            );

            $record->status = $this->personalizationStatus($response);

            if ($record->status === 'Successful') {
                abort_unless(is_array($response['data'] ?? null), 502, 'The provider returned an invalid personalization result.');
                $attributes = $this->identityAttributes($response['data'], 'NIN');
                $attributes['trackingId'] = $record->tracking_id;
                $verification = Verification::create($attributes + [
                    'user_id' => $userId,
                    'provider_reference' => (string) $record->provider_id,
                    'service_code' => '108',
                ]);
                $record->verification_id = $verification->id;
            }

            $record->save();

            return $record;
        });

        return response()->json(['status' => $personalization->status, 'reload' => true]);
    }

    private function slips(string $type): array
    {
        $templates = $type === 'BVN' ? [
            '102' => ['standardBVN', 'bvn-standard-preview.png', 'Standard BVN Slip'],
            '103' => ['premiumBVN', 'bvn-premium-preview.png', 'Premium BVN Slip'],
            '109' => ['plasticBVN', 'bvn.jpg', 'Plastic BVN Card'],
        ] : [
            '106' => ['standardSlip', 'standard.jpg', 'Standard NIN Slip'],
            '107' => ['premiumSlip', 'premium.jpg', 'Premium NIN Slip'],
            '105' => ['regularSlip', 'regular.png', 'Regular NIN Slip'],
            '116' => ['basicSlip', 'basic.jpg', 'Basic NIN Slip'],
        ];

        $prices = Service::whereIn('service_code', array_keys($templates))
            ->where('status', 'enabled')->where('is_hidden', false)->pluck('amount', 'service_code');

        $slips = [];
        foreach ($templates as $code => [$route, $image, $label]) {
            if ($prices->has($code)) {
                $slips[] = ['route' => 'user.'.$route, 'image' => $image, 'label' => $label, 'price' => $prices[$code]];
            }
        }

        return $slips;
    }

    private function enabledService(string $code, bool $requiresPrice = false): Service
    {
        $service = Service::where('service_code', $code)->where('status', 'enabled')->first();
        abort_unless($service && is_numeric($service->amount) && $service->amount >= 0
            && (! $requiresPrice || $service->amount > 0), 503, 'This service is currently unavailable.');

        return $service;
    }

    private function requireFunds(?Wallet $wallet, Service $service): void
    {
        abort_unless(
            $wallet && bccomp((string) $wallet->balance, (string) $service->amount, 2) >= 0,
            402,
            'Your wallet balance is insufficient.',
        );
    }

    private function charge(Wallet $wallet, Service $service, ?string $reference): void
    {
        $amount = bcadd((string) $service->amount, '0', 2);
        $wallet->balance = bcsub((string) $wallet->balance, $amount, 2);
        $wallet->save();

        $description = 'Service fee: ₦'.$amount.($reference ? ' (Loprecord reference '.mb_substr($reference, 0, 160).')' : '');
        $this->transactions->createTransaction($wallet->user_id, $amount, $service->name, $description, 'Wallet', 'Approved');
    }

    private function personalizationStatus(array $response): string
    {
        $status = $response['status'] ?? null;
        abort_unless(in_array($status, ['In-Progress', 'Successful', 'Failed'], true), 502, 'Unexpected personalization status.');

        return $status;
    }

    private function identityAttributes(array $data, string $type): array
    {
        $number = $this->field($data['idNumber'] ?? null);
        if ($type === 'BVN') {
            $number = $this->field($data['bvn'] ?? null) ?? $number;
        }
        abort_unless($number && preg_match('/\A[0-9]{11}\z/', $number), 502, 'The provider returned an invalid identity number.');

        $address = is_array($data['address'] ?? null) ? $data['address'] : [];
        $gender = strtolower($this->field($data['gender'] ?? null) ?? '');

        return [
            'idno' => $number,
            'nin' => $type === 'NIN' ? $number : null,
            'type' => $type,
            'first_name' => $this->field($data['firstName'] ?? null) ?? '',
            'middle_name' => $this->field($data['middleName'] ?? null),
            'last_name' => $this->field($data['lastName'] ?? null) ?? '',
            'phoneno' => $this->field($data['phoneNumber1'] ?? null) ?? $this->field($data['mobile'] ?? null),
            'email' => $this->field($data['email'] ?? null),
            'dob' => $this->dateOfBirth($data['dateOfBirth'] ?? null),
            'gender' => match ($gender) {
                'm', 'male' => 'Male',
                'f', 'female' => 'Female',
                default => '',
            },
            'address' => $this->field($address['addressLine'] ?? null),
            'state' => $this->field($data['birthState'] ?? null),
            'lga' => $this->field($data['birthLGA'] ?? null),
            'residence_state' => $this->field($address['state'] ?? null) ?? $this->field($data['stateOfResidence'] ?? null),
            'residence_lga' => $this->field($address['lga'] ?? null),
            'residence_town' => $this->field($address['town'] ?? null) ?? $this->field($address['city'] ?? null),
            'trackingId' => $this->field($data['trackingId'] ?? null) ?? $this->field($data['tracking_id'] ?? null),
            'enrollment_bank' => $this->field($data['enrollmentBank'] ?? null),
            'photo' => $this->image($data['photo'] ?? null) ?? $this->image($data['base64Image'] ?? null) ?? '',
            'signature' => $this->image($data['signature'] ?? null, true),
            'title' => $this->field($data['title'] ?? null),
            'provider_details' => $this->providerDetails($data, $address, $type),
        ];
    }

    private function providerDetails(array $data, array $address, string $type): array
    {
        $keys = [
            'mobile', 'dateOfBirth', 'gender', 'birthCountry', 'centralID', 'educationallevel',
            'employmentstatus', 'height', 'maritalstatus', 'idNumber',
        ];
        $keys = array_merge($keys, $type === 'NIN'
            ? ['nok_address1', 'nok_firstname', 'nokState', 'religion']
            : ['bvn', 'phoneNumber1', 'stateOfResidence', 'watchListed']);

        $details = [];
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            $details[$key] = is_bool($value) ? ($value ? 'Yes' : 'No') : $this->field(is_int($value) || is_float($value) ? (string) $value : $value);
        }

        foreach (['state', 'town', 'city'] as $key) {
            $details['address'][$key] = $this->field($address[$key] ?? null);
        }

        return $details;
    }

    private function field(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 255) : null;
    }

    private function dateOfBirth(mixed $value): ?string
    {
        $value = $this->field($value);

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y'] as $format) {
            $date = $value ? DateTimeImmutable::createFromFormat('!'.$format, $value) : false;

            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function image(mixed $value, bool $dataUrl = false): ?string
    {
        if (! is_string($value) || strlen($value) > 5_000_000) {
            return null;
        }

        $base64 = preg_replace('~^data:image/[^;]+;base64,~i', '', trim($value));
        $binary = base64_decode($base64, true);
        $mime = $binary === false ? null : (@getimagesizefromstring($binary)['mime'] ?? null);

        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return ($dataUrl ? 'data:'.$mime.';base64,' : '').base64_encode($binary);
    }
}
