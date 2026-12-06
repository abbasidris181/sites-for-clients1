<?php

namespace Tests\Feature;

use App\Models\NinPersonalization;
use App\Models\Service;
use App\Models\User;
use App\Models\Verification;
use App\Models\Wallet;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoprecordVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'loprecord_test',
            'database.connections.loprecord_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.credentials.base_url' => 'https://provider.example.test/',
            'services.credentials.token' => 'test-api-key',
        ]);

        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_02_15_023636_create_site_settings_table.php',
            'database/migrations/2025_02_18_111024_create_wallets_table.php',
            'database/migrations/2025_04_10_122840_create_transactions_table.php',
            'database/migrations/2025_04_10_130736_create_verifications_table.php',
            'database/migrations/2025_04_10_133514_create_services_table.php',
            'database/migrations/2025_06_09_054354_add_signature_column_to_verifications_table.php',
            'database/migrations/2025_06_09_100934_add_resident_state_and_lga_column_to_verifications_table.php',
            'database/migrations/2025_06_10_203027_add_user_id_column_to_verifications_table.php',
            'database/migrations/2026_12_06_000001_add_loprecord_verification_and_personalization_tracking.php',
            'database/migrations/2026_12_06_000004_register_nin_verification_v2_services.php',
            'database/migrations/2026_12_06_000005_add_provider_details_to_verifications.php',
            'database/migrations/2026_12_06_000006_add_is_hidden_to_services_table.php',
            'database/migrations/2026_12_06_000007_add_service_code_to_verifications.php',
        ]])->assertSuccessful();

        Http::preventStrayRequests();
    }

    public function test_all_lookups_send_the_documented_json_and_charge_successes(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 100]);
        $this->actingAs($user);

        Service::create(['service_code' => '106', 'name' => 'Standard NIN Slip', 'amount' => 5]);
        Service::create(['service_code' => '102', 'name' => 'Standard BVN Slip', 'amount' => 6]);
        $signature = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';

        $cases = [
            ['user.ninRetrieve', '104', 'v1/nin', 'nin', 'nin', '12345678901', 'NIN'],
            ['user.ninPhoneRetrieve', '111', 'v1/phone', 'phone', 'nin', '08012345678', 'NIN'],
            ['user.nin2Retrieve', 'NIN_VERIFY_2', 'v2/nin', 'nin', 'nin', '12345678901', 'NIN'],
            ['user.ninPhone2Retrieve', 'NIN_VERIFY_PHONE_2', 'v2/phone', 'phone', 'nin', '08012345678', 'NIN'],
            ['user.bvnRetrieve', '101', 'v1/bvn', 'bvn', 'bvn', '12345678901', 'BVN'],
            ['user.bvn2Retrieve', 'BVN_VERIFY_2', 'v2/bvn', 'bvn', 'bvn', '02345678901', 'BVN'],
            ['user.bvnPhoneRetrieve', 'BVN_VERIFY_PHONE', 'v1/bvn-by-phone', 'bvn_with_phone', 'phone_number', '08012345678', 'BVN'],
        ];
        $responses = [];

        foreach ($cases as [$route, $code, $endpoint, $type, $field, $value, $identityType]) {
            Service::updateOrCreate(['service_code' => $code], ['name' => $endpoint, 'amount' => '12.50', 'status' => 'enabled']);
            $responses['https://provider.example.test/api/'.$endpoint] = Http::response([
                'status' => true,
                'transID' => 'ref-'.$endpoint,
                'message' => [
                    'idNumber' => $endpoint === 'v2/bvn' ? '02345678901' : '12345678901',
                    'firstName' => 'Example <script>',
                    'lastName' => 'Test',
                    'dateOfBirth' => '23-11-1995',
                    'gender' => 'M',
                    'mobile' => '08000000001',
                    'phoneNumber1' => '08000000002',
                    'address' => ['state' => 'Example State', 'town' => 'Example Town', 'city' => 'Distinct City'],
                    'nok_firstname' => 'Example Kin',
                    'birthCountry' => 'Nigeria',
                    'enrollmentBank' => 'Example Bank',
                    'watchListed' => false,
                    'signature' => $signature,
                ],
            ]);
        }

        Http::fake($responses);

        foreach ($cases as [$route, $code, $endpoint, $type, $field, $value, $identityType]) {
            $result = $this->postJson(route($route), [$field => $value, 'consent' => true])
                ->assertOk()
                ->assertJsonPath('transID', 'ref-'.$endpoint)
                ->assertJsonPath('data.idNumber', $endpoint === 'v2/bvn' ? '02345678901' : '12345678901');

            $html = $result->json('view');
            $this->assertStringContainsString('Example &lt;script&gt;', $html);
            $this->assertStringContainsString('Distinct City', $html);
            $this->assertStringContainsString('data:image/png;base64,'.$signature, $html);
            $this->assertStringContainsString('width="40" height="40"', $html);
            if ($identityType === 'NIN') {
                $this->assertStringContainsString('Example Kin', $html);
                $this->assertStringContainsString('standard.jpg', $html);
                $this->assertStringNotContainsString('Example Bank', $html);
            } else {
                $this->assertStringContainsString('Example Bank', $html);
                $this->assertStringContainsString('08000000001', $html);
                $this->assertStringContainsString('08000000002', $html);
                $this->assertStringContainsString('bvn-standard-preview.png', $html);
                $this->assertStringNotContainsString('Example Kin', $html);
            }

            Http::assertSent(fn (Request $request) => $request->url() === 'https://provider.example.test/api/'.$endpoint
                && $request->hasHeader('Authorization', 'Bearer test-api-key')
                && $request->hasHeader('Accept', 'application/json')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request->data() === ['type' => $type, 'idNumber' => $value, 'consent' => true]);

            $this->assertDatabaseHas('verifications', [
                'user_id' => $user->id, 'provider_reference' => 'ref-'.$endpoint, 'type' => $identityType, 'service_code' => $code,
                'dob' => '1995-11-23', 'residence_state' => 'Example State',
            ]);
        }

        $record = Verification::where('provider_reference', 'ref-v2/nin')->firstOrFail();
        $this->assertStringNotContainsString('Distinct City', $record->getRawOriginal('provider_details'));
        $this->assertSame('Distinct City', $record->refresh()->provider_details['address']['city']);
        $this->assertEquals(12.50, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 7);
    }

    public function test_service_pages_show_only_the_latest_twenty_owned_verifications(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $anotherUser = User::factory()->create(['kyc_status' => 'Verified']);
        $this->actingAs($user);

        $base = [
            'user_id' => $user->id, 'idno' => '12345678901', 'first_name' => 'Sample',
            'last_name' => 'Customer', 'gender' => 'Male', 'photo' => '',
        ];
        $ninIds = [];
        for ($i = 0; $i < 21; $i++) {
            $ninIds[] = Verification::create($base + ['type' => 'NIN', 'service_code' => '104'])->id;
        }

        $pages = [
            'user.verify-nin-phone' => ['111', 'NIN'],
            'user.verify-nin-2' => ['NIN_VERIFY_2', 'NIN'],
            'user.verify-nin-phone-2' => ['NIN_VERIFY_PHONE_2', 'NIN'],
            'user.verify-demo' => ['113', 'NIN'],
            'user.verify-bvn' => ['101', 'BVN'],
            'user.verify-bvn-2' => ['BVN_VERIFY_2', 'BVN'],
            'user.verify-bvn-by-phone' => ['BVN_VERIFY_PHONE', 'BVN'],
        ];
        foreach ($pages as $route => [$code, $type]) {
            $record = Verification::create($base + ['type' => $type, 'service_code' => $code]);
            $this->get(route($route))->assertOk()->assertViewHas(
                'latestVerifications', fn ($history) => $history->modelKeys() === [$record->id],
            );
        }

        Verification::create($base + ['type' => 'NIN']);
        Verification::create(['user_id' => $anotherUser->id, 'type' => 'NIN', 'service_code' => '104'] + $base);
        $this->get(route('user.verify-nin', ['page' => 2]))->assertOk()->assertViewHas(
            'latestVerifications', fn ($history) => $history->modelKeys() === array_reverse(array_slice($ninIds, 1)),
        );
    }

    public function test_nin_v2_pages_use_independent_settings_and_phone_requires_a_leading_zero(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 20]);
        $this->actingAs($user);
        $phoneSubmit = route('user.ninPhone2Retrieve');

        Http::fake([
            'provider.example.test/api/v2/phone' => Http::response(['status' => false, 'message' => 'No record found.'], 422),
        ]);

        $this->get(route('user.verify-nin-2'))->assertOk()->assertSee('currently unavailable');
        $this->get(route('user.verify-nin-phone-2'))->assertOk()->assertSee('currently unavailable');
        Service::where('service_code', 'NIN_VERIFY_2')->update(['status' => 'enabled', 'amount' => 12]);
        $this->get(route('user.verify-nin-2'))->assertOk()->assertSee(route('user.nin2Retrieve'));
        $this->postJson($phoneSubmit, ['nin' => '08012345678', 'consent' => true])->assertServiceUnavailable();

        Service::where('service_code', 'NIN_VERIFY_PHONE_2')->update(['status' => 'enabled', 'amount' => 7]);
        $this->get(route('user.verify-nin-phone-2'))->assertOk()->assertSee($phoneSubmit);
        $this->postJson($phoneSubmit, ['nin' => '18012345678', 'consent' => true])->assertUnprocessable();
        Http::assertNothingSent();
        $this->postJson($phoneSubmit, ['nin' => '08012345678', 'consent' => true])
            ->assertUnprocessable()->assertJsonPath('message', 'No record found.');
        $this->assertEquals(20, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_bvn_v2_uses_its_own_settings_and_does_not_charge_for_provider_errors(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 20]);
        Service::create(['service_code' => '101', 'name' => 'Verify BVN', 'amount' => 1]);
        $service = Service::create(['service_code' => 'BVN_VERIFY_2', 'name' => 'Verify BVN 2', 'amount' => 25, 'status' => 'disabled']);
        $this->actingAs($user);
        $submit = route('user.bvn2Retrieve');
        $payload = ['bvn' => '02345678901', 'consent' => true];

        Http::fake([
            'provider.example.test/api/v2/bvn' => Http::response(['status' => false, 'message' => 'No match found.'], 422),
        ]);

        $this->get(route('user.verify-bvn-2'))->assertOk()->assertSee('currently unavailable');
        $this->postJson($submit, $payload)->assertServiceUnavailable();
        $service->update(['status' => 'enabled']);
        $this->get(route('user.verify-bvn-2'))->assertOk()->assertSee($submit)->assertSee('Verify BVN 2');
        $this->postJson($submit, ['bvn' => '123', 'consent' => true])->assertUnprocessable();
        $this->postJson($submit, ['bvn' => $payload['bvn']])->assertUnprocessable();
        $this->postJson($submit, $payload)->assertPaymentRequired();
        Http::assertNothingSent();

        $service->update(['amount' => 10]);
        $this->postJson($submit, $payload)->assertUnprocessable()->assertJsonPath('message', 'No match found.');
        $this->assertEquals(20, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('verifications', 0);
    }

    public function test_unavailable_insufficient_and_failed_lookups_do_not_charge(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 20]);
        $service = Service::create(['service_code' => '111', 'name' => 'Phone', 'amount' => 25, 'status' => 'disabled']);
        $this->actingAs($user);
        $payload = ['nin' => '08012345678', 'consent' => true];
        $route = route('user.ninPhoneRetrieve');

        Http::fake(['https://provider.example.test/api/v1/phone' => Http::sequence()
            ->push(['status' => false, 'message' => 'No matching record.', 'transID' => 'ref-no-match'], 422)
            ->pushFailedConnection()]);

        $this->postJson($route, $payload)->assertStatus(503);
        $service->update(['status' => 'enabled']);
        $this->postJson($route, $payload)->assertStatus(402);
        $this->postJson($route, ['nin' => '18012345678'])->assertUnprocessable();
        Http::assertNothingSent();

        $service->update(['amount' => 15]);
        $this->postJson($route, $payload)->assertUnprocessable()->assertJsonPath('message', 'No matching record.')
            ->assertJsonPath('transID', 'ref-no-match');
        $this->postJson($route, $payload)->assertStatus(503);
        Http::assertSentCount(2);
        $this->assertEquals(20, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('verifications', 0);
    }

    public function test_personalization_charges_once_and_checks_owned_statuses_for_free(): void
    {
        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 50]);
        $service = Service::create(['service_code' => '108', 'name' => 'Personalization', 'amount' => 20]);
        Service::create(['service_code' => '116', 'name' => 'Basic NIN Slip', 'amount' => 5]);
        $trackingId = 'ABC123DEF456GHI';

        Http::fake([
            'https://provider.example.test/api/personalization' => Http::response([
                'success' => true, 'id' => 12345, 'tracking_id' => $trackingId, 'status' => 'In-Progress', 'express' => false,
            ]),
            'https://provider.example.test/api/personalization/check' => Http::sequence()
                ->push(['success' => true, 'id' => 12345, 'tracking_id' => $trackingId, 'status' => 'In-Progress',
                    'data' => ['idNumber' => $trackingId, 'photo' => null]])
                ->push(['success' => true, 'id' => 12345, 'tracking_id' => $trackingId, 'status' => 'Successful',
                    'data' => ['firstName' => 'Example', 'lastName' => 'Test', 'idNumber' => '12345678901', 'photo' => null,
                        'birthCountry' => 'Example Birth Country']])
                ->push(['success' => true, 'id' => 12346, 'tracking_id' => 'XYZ987UVW654RST', 'status' => 'Failed',
                    'data' => ['idNumber' => 'XYZ987UVW654RST', 'photo' => null]]),
        ]);

        $this->actingAs($user)->postJson(route('user.ninTrackRetrieve'), ['trackingId' => $trackingId])
            ->assertOk()->assertJsonPath('status', 'In-Progress');
        $this->postJson(route('user.ninTrackRetrieve'), ['trackingId' => $trackingId])->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->data() === [
            'tracking_id' => $trackingId, 'type' => 'info', 'token' => 'test-api-key',
        ] && ! $request->hasHeader('Authorization'));

        $record = NinPersonalization::sole();
        $check = route('user.personalization.check', $record);
        $anotherUser = User::factory()->create(['kyc_status' => 'Verified']);
        $this->actingAs($anotherUser)->postJson($check)->assertNotFound();
        Http::assertSentCount(1);

        $service->update(['status' => 'disabled']);
        $this->actingAs($user)->postJson($check)->assertOk()->assertJsonPath('status', 'In-Progress');
        $this->assertDatabaseCount('verifications', 0);
        $this->postJson($check)->assertOk()->assertJsonPath('status', 'Successful');
        $this->postJson($check)->assertOk()->assertJsonPath('status', 'Successful');

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->data() === ['id' => 12345, 'token' => 'test-api-key']);
        $this->assertEquals(30, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame('12345678901', Verification::sole()->idno);
        $this->assertSame('108', Verification::sole()->service_code);
        $this->get(route('user.personalize-nin'))->assertOk()->assertSee($trackingId)->assertSee('Successful')
            ->assertSee('Example Birth Country')->assertSee('basic.jpg')
            ->assertSee(route('user.basicSlip', '12345678901'));

        $failed = NinPersonalization::create([
            'user_id' => $user->id, 'provider_id' => 12346, 'tracking_id' => 'XYZ987UVW654RST', 'status' => 'In-Progress',
        ]);
        $this->postJson(route('user.personalization.check', $failed))
            ->assertOk()->assertJsonPath('status', 'Failed');
        $this->assertNull($failed->refresh()->verification_id);
        $this->assertEquals(30, $wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('verifications', 1);
    }
}
