<?php

namespace App\Services;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Http;

class LoprecordClient
{
    public function verify(string $endpoint, string $type, string $number): array
    {
        return $this->post($endpoint, [
            'type' => $type,
            'idNumber' => $number,
            'consent' => true,
        ], true);
    }

    public function submitPersonalization(string $trackingId): array
    {
        return $this->post('/api/personalization', ['tracking_id' => $trackingId, 'type' => 'info']);
    }

    public function checkPersonalization(int $id): array
    {
        return $this->post('/api/personalization/check', ['id' => $id]);
    }

    public function submitClearance(string $trackingId): void
    {
        $this->post('/api/clearance', ['tracking_id' => $trackingId], accepts: fn (array $data) =>
            ($data['success'] ?? null) === 'Clearance request submitted successfully.'
        );
    }

    public function checkClearance(string $trackingId): array
    {
        return $this->post('/api/clearance/status', ['tracking_id' => $trackingId], accepts: fn (array $data) =>
            in_array($data['status'] ?? null, ['New', 'Successful', 'Failed'], true)
        );
    }

    private function post(string $path, array $payload, bool $bearer = false, ?Closure $accepts = null): array
    {
        $baseUrl = rtrim(trim((string) config('services.credentials.base_url')), '/');
        $token = trim((string) config('services.credentials.token'));

        abort_unless(
            filter_var($baseUrl, FILTER_VALIDATE_URL) && str_starts_with($baseUrl, 'https://') && $token !== '',
            503,
            'Identity verification is currently unavailable.',
        );

        $request = Http::acceptJson()->asJson()->withoutRedirecting()->connectTimeout(20)->timeout(50);

        if ($bearer) {
            $request->withToken($token);
        } else {
            $payload['token'] = $token;
        }

        try {
            $response = $request->post($baseUrl.$path, $payload);
        } catch (ConnectionException) {
            abort(503, 'The verification provider did not respond. Please try again later.');
        }

        $data = $response->json();
        $successful = is_array($data) && ($accepts ? $accepts($data) : ($data[$bearer ? 'status' : 'success'] ?? null) === true);

        if (! $response->successful() || ! $successful) {
            $providerMessage = is_array($data) ? ($data['message'] ?? $data['error'] ?? null) : null;
            $message = is_string($providerMessage)
                ? mb_substr(trim(str_replace($token, '[redacted]', $providerMessage)), 0, 300)
                : '';

            $status = match ($response->status()) {
                401 => 502,
                402, 422, 429, 502, 503 => $response->status(),
                400, 404 => $accepts ? $response->status() : 502,
                default => 502,
            };
            if (! $bearer && $response->status() !== 401 && stripos($message, 'insufficient balance') !== false) {
                $status = 402;
            }

            $error = [
                'message' => $response->status() === 401
                    ? 'The verification provider rejected its credentials.'
                    : ($message ?: 'The verification provider could not complete the request.'),
            ];
            if ($bearer && is_string($data['transID'] ?? null)) {
                $error['transID'] = mb_substr(str_replace($token, '[redacted]', $data['transID']), 0, 255);
            }

            throw new HttpResponseException(response()->json($error, $status));
        }

        return $data;
    }
}
