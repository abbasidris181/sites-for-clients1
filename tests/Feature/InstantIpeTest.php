<?php

namespace Tests\Feature;

use App\Models\InstantIpeRequest;
use App\Models\Service;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstantIpeTest extends TestCase
{
    private const TRACKING_ID = '0SLT9LJS17C5G5D';

    private Wallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'instant_ipe_test',
            'database.connections.instant_ipe_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.credentials.base_url' => 'https://provider.example.test/',
            'services.credentials.token' => 'test-api-key',
        ]);

        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_02_15_023636_create_site_settings_table.php',
            'database/migrations/2025_02_18_111024_create_wallets_table.php',
            'database/migrations/2025_04_10_122840_create_transactions_table.php',
            'database/migrations/2025_04_10_133514_create_services_table.php',
            'database/migrations/2026_12_06_000002_create_instant_ipe_requests_table.php',
            'database/migrations/2026_12_06_000006_add_is_hidden_to_services_table.php',
            'database/migrations/2026_12_06_000008_add_refunded_at_to_instant_ipe_requests.php',
        ]])->assertSuccessful();

        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $this->actingAs($user);
        $this->wallet = Wallet::create(['user_id' => $user->id, 'balance' => 25]);

        Http::preventStrayRequests();
    }

    public function test_only_an_accepted_submission_is_charged_and_its_owner_can_check_status_for_free(): void
    {
        $service = Service::where('service_code', 'INSTANT_IPE')->firstOrFail();
        $service->update(['status' => 'enabled', 'amount' => '12.50']);
        $reply = 'ABC123DEF456GHI';

        Http::fake([
            'provider.example.test/api/clearance' => Http::response(['success' => 'Clearance request submitted successfully.']),
            'provider.example.test/api/clearance/status' => Http::sequence()
                ->push(['status' => 'New', 'reply' => null, 'nin' => null])
                ->push(['status' => 'Successful', 'reply' => $reply, 'nin' => '12345678901'])
                ->push(['status' => 'Failed', 'reply' => 'Blocked', 'nin' => null])
                ->push(['status' => 'Failed', 'reply' => 'Ready for Abis', 'nin' => null, 'name' => null, 'dob' => null])
                ->push(['status' => 'Failed', 'reply' => 'Ready for Abis', 'nin' => null])
                ->push(['error' => 'Clearance record not found.'], 404),
        ]);

        $this->get(route('user.instant-ipe.index'))
            ->assertOk()->assertSee('name="tracking_ids"', false)->assertSee('up to 50 IDs');

        $submit = route('user.instant-ipe.store');
        $payload = ['tracking_id' => self::TRACKING_ID];
        $this->postJson($submit, $payload)->assertCreated();
        $this->postJson($submit, $payload)->assertOk();
        $record = InstantIpeRequest::sole();
        $this->assertNotNull($record->transaction_id);
        $this->assertEquals(12.50, $this->wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 1);
        Http::assertSentCount(1);

        $check = route('user.instant-ipe.check', $record->id);
        $service->update(['status' => 'disabled', 'amount' => 20]);
        $this->postJson($check)->assertOk()->assertJsonPath('status', 'New');
        $this->postJson($check)->assertOk()->assertExactJson([
            'status' => 'Successful', 'reply' => $reply, 'nin' => '12345678901', 'refunded' => false,
        ]);
        $this->get(route('user.instant-ipe.index'))->assertOk()->assertSee($reply)->assertSee('12345678901');
        $this->assertStringNotContainsString('12345678901', $record->refresh()->getRawOriginal('result'));
        $this->postJson($check)->assertOk()->assertJsonPath('refunded', false);
        $this->assertEquals(12.50, $this->wallet->refresh()->balance);

        $this->postJson($check)->assertOk()->assertJsonPath('reply', 'Ready for Abis')->assertJsonPath('refunded', true);
        $this->assertNotNull($record->refresh()->refunded_at);
        $this->assertEquals(25, $this->wallet->refresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $record->user_id,
            'service_type' => 'Instant IPE Refund',
            'amount' => '12.50',
        ]);
        $this->get(route('user.instant-ipe.index'))->assertOk()->assertSee('data-ipe-refunded >Refunded', false);
        $this->postJson($check)->assertOk()->assertJsonPath('refunded', true);
        $this->postJson($check)->assertNotFound()->assertJsonPath('message', 'Clearance record not found.');

        $otherUser = User::factory()->create(['kyc_status' => 'Verified']);
        $this->actingAs($otherUser);
        $this->postJson($check)->assertNotFound();
        $this->postJson($submit, $payload)->assertConflict();
        $this->get(route('user.instant-ipe.index'))->assertOk()->assertDontSee('Ready for Abis');
        $this->assertEquals(25, $this->wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 2);
        Http::assertSentCount(7);

        foreach (['clearance', 'clearance/status'] as $endpoint) {
            Http::assertSent(fn (Request $request) =>
                $request->method() === 'POST'
                && $request->url() === 'https://provider.example.test/api/'.$endpoint
                && $request->hasHeader('Accept', 'application/json')
                && $request->hasHeader('Content-Type', 'application/json')
                && ! $request->hasHeader('Authorization')
                && $request->data() === ['tracking_id' => self::TRACKING_ID, 'token' => 'test-api-key']
            );
        }
    }

    public function test_invalid_unavailable_and_rejected_submissions_do_not_charge(): void
    {
        Http::fake([
            'provider.example.test/api/clearance' => Http::sequence()
                ->push(['error' => 'Duplicate Entry detected. Attempt saved as Failed.'], 400)
                ->push(['error' => 'Insufficient Balance.'], 400),
        ]);

        $submit = route('user.instant-ipe.store');
        $payload = ['tracking_id' => self::TRACKING_ID];
        $service = Service::where('service_code', 'INSTANT_IPE')->firstOrFail();
        $this->postJson($submit, ['tracking_id' => 'wrong'])->assertUnprocessable();
        $this->postJson($submit, $payload)->assertServiceUnavailable();
        $service->update(['status' => 'enabled']);
        $this->postJson($submit, $payload)->assertServiceUnavailable();
        $service->update(['amount' => 30]);
        $this->postJson($submit, $payload)->assertPaymentRequired();
        Http::assertNothingSent();

        $service->update(['amount' => 10]);
        $this->postJson($submit, $payload)->assertBadRequest()
            ->assertJsonPath('message', 'Duplicate Entry detected. Attempt saved as Failed.');
        $this->postJson($submit, $payload)->assertPaymentRequired()
            ->assertJsonPath('message', 'Insufficient Balance.');
        $this->assertEquals(25, $this->wallet->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('instant_ipe_requests', 0);
    }
}
