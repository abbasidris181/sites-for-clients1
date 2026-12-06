<?php

namespace Tests\Feature;

use App\Http\Repositories\VirtualAccountRepository;
use App\Http\Repositories\WalletRepository;
use App\Models\IpeRequest;
use App\Models\ManualFundingSubmission;
use App\Models\ManualServiceRequest;
use App\Models\PasswordReset;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'site_settings_test',
            'database.connections.site_settings_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);

        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/2025_02_15_023636_create_site_settings_table.php',
                'database/migrations/2025_09_21_071142_add_column_to_site_settings_table.php',
                'database/migrations/2025_04_10_133514_create_services_table.php',
                'database/migrations/2026_12_06_000006_add_is_hidden_to_services_table.php',
            ],
        ])->assertSuccessful();
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        config(['app.name' => 'Configured Brand']);
        SiteSetting::factory()->create([
            'site_name' => 'Old Brand',
            'short_name' => 'Old Brand',
        ]);

        $this->get('/')->assertOk()->assertSee('Configured Brand')->assertDontSee('Old Brand');
        $this->get('/auth/login')->assertOk()->assertSee('Configured Brand')->assertDontSee('Old Brand');
    }

    public function test_auth_routes_read_site_settings_on_each_request(): void
    {
        $settings = SiteSetting::factory()->create();

        $this->get('/auth/login')->assertOk();
        $this->get('/auth/register')->assertOk();

        $settings->update(['login_enabled' => false, 'register_enabled' => false]);

        $this->get('/auth/login')->assertRedirect('https://');
        $this->get('/auth/register')->assertRedirect('https://');
        $this->get('/auth/login?admin=1')->assertOk();
    }

    public function test_super_admin_controls_are_on_the_admin_dashboard(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_02_18_130554_create_bonus_histories_table.php',
                'database/migrations/2025_04_10_103707_create_virtual_accounts_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
                'database/migrations/2025_05_07_113547_create_ipe_requests_table.php',
                'database/migrations/2025_06_01_121851_create_nin_validations_table.php',
                'database/migrations/2025_08_23_232859_add_resp_code_to_ipe_requests_table.php',
                'database/migrations/2025_09_17_050953_add_colmuns_to_nin_validations_table.php',
            ],
        ])->assertSuccessful();

        $superAdmin = User::factory()->make([
            'id' => 1,
            'is_active' => true,
            'kyc_status' => 'Pending',
            'role' => 'super_admin',
        ]);

        config(['services.credentials.api_url' => 'https://example.test/support']);

        $this->actingAs($superAdmin)->withSession(['kyc_pending' => true])->get(route('user.dashboard'))
            ->assertOk()
            ->assertSeeText('Open Admin Dashboard')
            ->assertDontSeeText('Total Revenue')
            ->assertDontSeeText('Site Settings')
            ->assertDontSee('id="kycModal"', false);

        $this->get(route('user.support'))->assertRedirect('https://example.test/support');

        $this->get(route('user.wallet'))
            ->assertOk()
            ->assertSeeText('Main wallet')
            ->assertSeeText('Payments Channel')
            ->assertDontSeeText('Bonus Wallet');
        $this->get('/user/claim-bonus/1')->assertNotFound();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Total Revenue')
            ->assertSeeText('Site Settings')
            ->assertSeeText('Service Settings')
            ->assertDontSeeText('Fund Wallet');

        $superAdmin->role = 'user';

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Open Admin Dashboard')
            ->assertSee('id="kycModal"', false);

        $this->get(route('user.support'))->assertRedirect(route('user.dashboard'))
            ->assertSessionHas('kyc_pending', true);

        $this->get(route('admin.dashboard'))->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_retains_operational_access_without_super_admin_metrics(): void
    {
        $admin = User::factory()->make([
            'id' => 1,
            'is_active' => true,
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Service Requests')
            ->assertDontSeeText('Total Revenue')
            ->assertDontSeeText('Service Settings');

        $this->get(route('admin.services.index'))->assertForbidden();
    }

    public function test_short_passwords_work_for_registration_reset_and_login(): void
    {
        $this->artisan('migrate', [
            '--path' => ['database/migrations/0001_01_01_000000_create_users_table.php'],
        ])->assertSuccessful();

        SiteSetting::factory()->create();
        $email = 'short-password@example.test';

        $this->get(route('auth.register'))->assertOk()->assertDontSee('name="referral_code"', false);

        $this->post(route('auth.register'), [
            'name' => 'Test User',
            'email' => $email,
            'phone_number' => '08000000001',
            'password' => 'x',
            'referral_code' => 'LEGACY',
            'terms' => '1',
        ])->assertRedirect(route('auth.login'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => $email, 'referral_code' => null, 'referred_by' => null]);

        PasswordReset::create(['email' => $email, 'token' => 'test-token', 'created_at' => now()]);

        $this->post(route('auth.password.update'), [
            'password' => '7',
            'token' => 'test-token',
        ])->assertRedirect(route('auth.login'))->assertSessionHasNoErrors();

        $this->post(route('auth.login'), [
            'email' => $email,
            'password' => '7',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_virtual_account_generation_accepts_post_and_reports_provider_failure(): void
    {
        $user = User::factory()->make([
            'id' => 1,
            'is_active' => true,
            'kyc_status' => 'Pending',
            'vwallet_is_created' => false,
        ]);

        $this->mock(WalletRepository::class)->shouldReceive('createWalletAccount')->once()->with(1);
        $this->mock(VirtualAccountRepository::class)->shouldReceive('createVirtualAccount')->once()->with(1)->andReturn(false);

        $this->actingAs($user)->get(route('user.verify-user'))->assertMethodNotAllowed();

        $this->from(route('user.dashboard'))->post(route('user.verify-user'))
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');
    }


    public function test_nin_validation_handles_unavailable_and_enabled_pricing(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
                'database/migrations/2025_06_01_121851_create_nin_validations_table.php',
            ],
        ])->assertSuccessful();

        $user = User::factory()->create([
            'is_active' => true,
            'kyc_status' => 'Verified',
        ]);
        $this->actingAs($user);

        $this->get(route('user.nin-validation'))->assertOk()
            ->assertSeeText('NIN validation is currently unavailable.')
            ->assertDontSee('id="validation-form"', false);

        $service = Service::create([
            'service_code' => '114',
            'name' => 'NIN Validation',
            'status' => 'disabled',
            'amount' => '125.50',
        ]);

        $this->get(route('user.nin-validation'))->assertOk()
            ->assertSeeText('NIN validation is currently unavailable.');

        $service->update(['status' => 'enabled']);

        $this->get(route('user.nin-validation'))->assertOk()
            ->assertSee('id="validation-form"', false)
            ->assertSeeText('125.50')
            ->assertSeeText('Reason (optional)');

        Wallet::create(['user_id' => $user->id, 'balance' => 150]);
        $this->post(route('user.nin-validation-request'), ['nin_number' => '01234567890'])
            ->assertRedirect(route('user.nin-validation'))->assertSessionHas('success');
        $this->assertDatabaseHas('nin_validations', [
            'user_id' => $user->id, 'nin_number' => '01234567890', 'description' => null,
        ]);
    }


    public function test_admin_can_upload_and_replace_the_public_site_logo(): void
    {
        $disk = Storage::fake('public');
        $settings = SiteSetting::factory()->create(['logo' => 'logo.png']);
        $settingsForm = ['_method' => 'PUT', 'home_enabled' => 1, 'login_enabled' => 1, 'register_enabled' => 1];
        $admin = User::factory()->make(['id' => 1, 'role' => 'super_admin', 'is_active' => true]);

        $this->get(route('site.logo'))->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('site-brand-image');

        $this->actingAs($admin)->post(route('admin.site-settings.update'), $settingsForm + [
            'logo' => UploadedFile::fake()->image('first.png', 100, 40),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $firstPath = $settings->refresh()->uploadedLogoPath();
        $disk->assertExists($firstPath);
        $this->get($settings->logoUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/')->assertOk()->assertSee($settings->logoUrl());
        $this->get(route('admin.site-settings.edit'))->assertOk()->assertSee('Current site logo');

        $this->post(route('admin.site-settings.update'), $settingsForm + [
            'logo' => UploadedFile::fake()->create('unsafe.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors('logo');
        $disk->assertExists($firstPath);

        $this->post(route('admin.site-settings.update'), $settingsForm + [
            'logo' => UploadedFile::fake()->image('second.jpg', 90, 30),
        ])->assertSessionHasNoErrors();
        $disk->assertMissing($firstPath);
        $disk->assertExists($settings->refresh()->uploadedLogoPath());
    }


    public function test_ipe_clearance_queues_for_admin_and_displays_the_reply_only_to_its_owner(): void
    {
        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_02_18_111024_create_wallets_table.php',
            'database/migrations/2025_04_10_122840_create_transactions_table.php',
            'database/migrations/2025_05_07_113547_create_ipe_requests_table.php',
            'database/migrations/2025_05_19_154533_add_column_refunded_at_to_ipe_requests_table.php',
            'database/migrations/2025_08_23_232859_add_resp_code_to_ipe_requests_table.php',
            'database/migrations/2026_03_06_130000_add_columns_to_ipe_requests_table.php',
            'database/migrations/2026_03_11_170300_update_status_enum_in_ipe_requests_table.php',
        ]])->assertSuccessful();

        $customer = User::factory()->create(['kyc_status' => 'Verified']);
        $otherCustomer = User::factory()->create(['kyc_status' => 'Verified']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $wallet = Wallet::create(['user_id' => $customer->id, 'balance' => 50]);
        Service::create(['service_code' => '112', 'name' => 'IPE Clearance', 'amount' => '12.50', 'status' => 'enabled']);
        $trackingId = 'ABC123DEF456GHI';

        $this->actingAs($customer)->post(route('user.ipe-request'), ['trackingId' => $trackingId])
            ->assertRedirect(route('user.ipe'))->assertSessionHas('success');
        $record = IpeRequest::sole();
        $this->assertSame('100', $record->resp_code);
        $this->assertSame('pending', $record->status);
        $this->assertSame($record->transaction->referenceId, $record->refno);
        $this->assertEquals(37.50, $wallet->refresh()->balance);

        $this->from(route('user.ipe'))->post(route('user.ipe-request'), ['trackingId' => $trackingId])
            ->assertRedirect(route('user.ipe'))->assertSessionHasErrors('trackingId');
        $this->assertDatabaseCount('transactions', 1);

        $this->actingAs($admin)->get(route('admin.ipe.index', ['search' => $trackingId]))
            ->assertOk()->assertSeeText($trackingId);
        $this->post(route('admin.ipe.update-request-status', $record), [
            'status' => '200',
            'comment' => 'Clearance complete. Your request was approved.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)->get(route('user.ipe'))->assertOk()
            ->assertSeeText('Clearance complete. Your request was approved.')
            ->assertSeeText('Successful');
        $this->get('/user/ipeStatus/'.$trackingId)->assertNotFound();
        $this->actingAs($otherCustomer)->get(route('user.ipe'))->assertOk()
            ->assertDontSeeText($trackingId)->assertDontSeeText('Clearance complete.');
    }

    public function test_delinking_and_email_retrieval_requests_support_optional_email_and_admin_replies(): void
    {
        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_02_18_111024_create_wallets_table.php',
            'database/migrations/2025_04_10_122840_create_transactions_table.php',
            'database/migrations/2026_10_31_000003_create_manual_service_requests.php',
            'database/migrations/2026_12_06_000009_register_delinking_email_retrieval_services.php',
        ]])->assertSuccessful();

        $user = User::factory()->create(['kyc_status' => 'Verified']);
        $otherUser = User::factory()->create(['kyc_status' => 'Verified']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 50]);
        $group = 'delinking-email-retrieval';
        $page = route('user.manual-services.index', $group);
        $submit = route('user.manual-services.store', $group);
        $nin = '01234567890';
        $options = ['delinking', 'email-retrieval', 'delinking-and-email-retrieval'];

        $this->assertSame(3, Service::where('type', $group)->where('status', 'disabled')->count());
        Service::where('type', $group)->update(['status' => 'enabled', 'amount' => 10]);
        $this->actingAs($user)->get($page)->assertOk()->assertSeeText('Email (optional)');

        $this->from($page)->post($submit, ['option' => 'email-retrieval', 'nin' => $nin, 'email' => 'invalid'])
            ->assertSessionHasErrors('email');

        foreach ($options as $option) {
            $details = $option === 'email-retrieval' ? ['email' => 'applicant@example.test'] : [];
            $this->post($submit, ['option' => $option, 'nin' => $nin] + $details)
                ->assertRedirect($page)->assertSessionHas('success');
            $record = ManualServiceRequest::where('option', $option)->sole();
            $this->assertSame('Pending', $record->status);
            $this->assertSame(['nin' => $nin] + $details, $record->details);
        }

        $this->assertEquals(20, $wallet->refresh()->balance);
        $record = ManualServiceRequest::where('option', 'delinking')->sole();
        $reply = 'Your delinking request was approved.';
        $this->actingAs($admin)->get(route('admin.manual-services.index'))->assertOk()->assertSeeText($nin);
        $this->patch(route('admin.manual-services.update', $record), ['status' => 'Successful', 'comment' => $reply])
            ->assertSessionHasNoErrors();
        $this->actingAs($user)->get($page)->assertOk()->assertSeeText($reply);
        $this->actingAs($otherUser)->get($page)->assertOk()->assertDontSeeText($reply);
    }

    public function test_legacy_bvn_phone_requests_remain_reviewable(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
                'database/migrations/2025_04_10_133514_create_services_table.php',
                'database/migrations/2026_10_31_000003_create_manual_service_requests.php',
                'database/migrations/2026_12_05_000002_register_bvn_verification_by_phone.php',
            ],
        ])->assertSuccessful();

        $user = User::factory()->create([
            'is_active' => true,
            'kyc_status' => 'Verified',
        ]);
        $group = 'bvn-verification-phone';
        $page = route('user.manual-services.index', $group);
        $submit = route('user.manual-services.store', $group);
        $details = ['phone_number' => '08000000001', 'full_name' => 'Test Applicant'];
        $request = ManualServiceRequest::create([
            'user_id' => $user->id, 'group' => $group, 'option' => 'phone',
            'service_name' => 'Verify BVN by Phone', 'details' => $details,
        ]);

        $this->actingAs($user)->get($page)->assertOk()
            ->assertSee(route('user.verify-bvn-by-phone'))
            ->assertSee('Request history')
            ->assertDontSee('id="service-form"', false);
        $this->post($submit, ['option' => 'phone'] + $details)->assertGone();

        $admin = User::factory()->make(['id' => 2, 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.manual-services.index'))->assertOk()
            ->assertSeeText('Verify BVN by Phone');
        $this->patch(route('admin.manual-services.update', $request), ['status' => 'Successful'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Successful', $request->refresh()->status);
    }


    public function test_service_catalog_backfills_missing_entries_and_preserves_configured_prices(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_04_10_103707_create_virtual_accounts_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
            ],
        ])->assertSuccessful();

        Service::create([
            'service_code' => '114',
            'name' => 'NIN Validation',
            'status' => 'enabled',
            'amount' => 125,
        ]);
        $this->seed(ServiceCatalogSeeder::class);

        foreach (['101', '111', '112', '113', '114', '116', 'NMOD_DOB', 'BVN_VERIFY_PHONE', 'SIPE_ABIS', 'NENROLL_CHILD'] as $code) {
            $this->assertDatabaseHas('services', ['service_code' => $code]);
        }

        $admin = User::factory()->make(['id' => 1, 'role' => 'super_admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.services.index', ['search' => '114', 'status' => 'enabled']))
            ->assertOk()->assertSeeText('NIN Validation')->assertSeeText('₦125.00')
            ->assertDontSeeText('Verify BVN by Phone');

        $service = Service::where('service_code', '114')->sole();
        $update = route('admin.services.update', $service->id);
        $this->get(route('admin.services.edit', $service->id))->assertOk()->assertSeeText('Hide service');
        $this->put($update, ['amount' => '-1', 'status' => 'disabled'])->assertSessionHasErrors('amount');
        $this->put($update, ['amount' => '225.50', 'status' => 'disabled', 'service_code' => 'bad-code'])
            ->assertRedirect(route('admin.services.index'))->assertSessionHasNoErrors();

        $this->seed(ServiceCatalogSeeder::class);
        $this->assertSame('114', $service->refresh()->service_code);
        $this->assertSame('disabled', $service->status);
        $this->assertEquals(225.50, $service->amount);

        $customer = User::factory()->make(['id' => 2, 'is_active' => true, 'kyc_status' => 'Verified']);
        $dashboard = route('user.dashboard');
        $link = 'href="'.route('user.nin-validation').'"';
        $this->actingAs($customer)->get($dashboard)->assertOk()->assertSee($link, false);

        $settings = ['amount' => '225.50', 'status' => 'enabled'];
        $this->actingAs($admin)->put($update, $settings + ['is_hidden' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($service->refresh()->is_hidden);
        $this->assertSame('enabled', $service->status);
        $this->actingAs($customer)->get($dashboard)->assertOk()->assertDontSee($link, false);

        $this->actingAs($admin)->put($update, $settings + ['is_hidden' => '0'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get($dashboard)->assertOk()->assertSee($link, false);
    }


    public function test_wallet_funding_message_is_saved_and_displayed_in_both_popups(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_04_10_103707_create_virtual_accounts_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
                'database/migrations/2026_12_05_000004_add_wallet_funding_notice_to_site_settings.php',
            ],
        ])->assertSuccessful();

        $settings = SiteSetting::factory()->create();
        $admin = User::factory()->make(['id' => 1, 'role' => 'super_admin', 'is_active' => true]);
        $flags = ['home_enabled' => 1, 'login_enabled' => 1, 'register_enabled' => 1];
        $message = "Use the listed bank account.\nKeep your <reference>.";

        $this->actingAs($admin)->get(route('admin.site-settings.edit'))->assertOk()->assertSee('Fund Wallet message');
        $this->put(route('admin.site-settings.update'), $flags + ['wallet_funding_notice' => $message])
            ->assertSessionHasNoErrors();
        $this->assertSame($message, $settings->refresh()->wallet_funding_notice);

        foreach (['user.dashboard', 'user.wallet'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee($message)
                ->assertDontSee('<reference>', false);
        }

        $this->put(route('admin.site-settings.update'), $flags + ['wallet_funding_notice' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($settings->refresh()->wallet_funding_notice);
        $this->get(route('user.wallet'))->assertOk()->assertDontSee('wallet-funding-notice');
    }


    public function test_manual_funding_upload_is_visible_only_to_admins(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2026_12_05_000005_create_manual_funding_submissions_table.php',
            ],
        ])->assertSuccessful();

        $disk = Storage::fake('local');
        $user = User::factory()->create(['is_active' => true]);
        $submit = route('user.manual-funding.store');

        $this->post($submit)->assertRedirect(route('auth.login'));
        $this->actingAs($user)->post($submit, [
            'funding_image' => UploadedFile::fake()->create('receipt.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrorsIn('manualFunding', 'funding_image');
        $this->assertDatabaseCount('manual_funding_submissions', 0);

        $this->from(route('user.dashboard'))->post($submit, [
            'funding_image' => UploadedFile::fake()->image('receipt.png'),
            'email' => 'forged@example.test',
        ])->assertRedirect(route('user.dashboard'))->assertSessionHas('success');

        $submission = ManualFundingSubmission::sole();
        $image = route('admin.manual-funding.image', $submission);
        $this->assertSame($user->email, $submission->email);
        $disk->assertExists($submission->image_path);
        $this->get($image)->assertRedirect(route('user.dashboard'));

        $admin = User::factory()->make(['id' => 2, 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.manual-funding.index'))
            ->assertOk()->assertSee($user->email)->assertSee($image);
        $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/png');
    }


    public function test_admin_can_toggle_email_verification_and_override_an_unverified_user(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2026_12_05_000006_add_email_verification_required_to_site_settings.php',
            ],
        ])->assertSuccessful();

        Notification::fake();
        config(['services.credentials.api_url' => 'https://example.test/support']);
        $settings = SiteSetting::factory()->create();
        $admin = User::factory()->make(['id' => 999, 'role' => 'admin', 'is_active' => true]);
        $user = User::factory()->unverified()->create(['is_active' => true, 'kyc_status' => 'Verified']);
        $support = route('user.support');
        $toggle = route('admin.site-settings.email-verification');

        $this->actingAs($user)->get($support)->assertRedirect('https://example.test/support');
        $this->patch($toggle, ['email_verification_required' => 1])->assertRedirect(route('user.dashboard'));
        $this->assertFalse($settings->refresh()->email_verification_required);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSeeText('Require email verification');
        $this->patch($toggle, ['email_verification_required' => 1])->assertSessionHasNoErrors();

        $this->actingAs($user)->get($support)->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSeeText('Verify your email');
        $this->post(route('verification.send'))->assertSessionHas('success');
        Notification::assertSentTo($user, VerifyEmail::class);

        $validLink = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($validLink.'&changed=1')->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($validLink)->assertRedirect($support);
        $this->assertTrue($user->refresh()->hasVerifiedEmail());

        $unverified = User::factory()->unverified()->create(['is_active' => true, 'kyc_status' => 'Verified']);
        $override = route('admin.user.verify-email', $unverified);
        $this->patch($override)->assertRedirect(route('user.dashboard'));
        $this->actingAs($admin)->patch($override)->assertSessionHas('success');
        $this->assertTrue($unverified->refresh()->hasVerifiedEmail());

        $this->post(route('logout'))->assertRedirect();
        $signupEmail = 'needs-verification@example.test';
        $this->post(route('auth.register'), [
            'name' => 'New User',
            'email' => $signupEmail,
            'phone_number' => '08000000002',
            'password' => 'password',
            'terms' => '1',
        ])->assertRedirect(route('auth.login'))->assertSessionHasNoErrors();

        $newUser = User::where('email', $signupEmail)->sole();
        Notification::assertSentTo($newUser, VerifyEmail::class);
        $signupLink = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
            'id' => $newUser->id,
            'hash' => sha1($newUser->email),
        ]);
        $this->get($signupLink)->assertRedirect(route('auth.login'));
        $this->post(route('auth.login'), ['email' => $signupEmail, 'password' => 'password'])
            ->assertRedirect($signupLink);
        $this->get($signupLink)->assertRedirect(route('user.dashboard'));
        $this->assertTrue($newUser->refresh()->hasVerifiedEmail());

        $this->actingAs($admin);
        $this->patch($toggle, ['email_verification_required' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($settings->refresh()->email_verification_required);
    }


    public function test_admin_can_credit_and_debit_a_user_by_email_without_duplicate_charges(): void
    {
        $this->artisan('migrate', [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/2025_02_18_111024_create_wallets_table.php',
                'database/migrations/2025_04_10_122840_create_transactions_table.php',
            ],
        ])->assertSuccessful();

        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->make(['id' => 999, 'role' => 'admin', 'is_active' => true]);
        $credit = route('admin.wallet-adjustments.store', 'credit');
        $debit = route('admin.wallet-adjustments.store', 'debit');
        $data = ['email' => $user->email, 'amount' => '25.50', 'request_id' => (string) Str::uuid()];

        $this->actingAs($user)->post($credit, $data)->assertRedirect(route('user.dashboard'));
        $this->assertDatabaseCount('wallets', 0);

        $this->actingAs($admin)->get(route('admin.wallet-adjustments.credit'))->assertOk()
            ->assertSeeText('Credit User')->assertSeeText('Debit User');
        $this->get(route('admin.wallet-adjustments.debit'))->assertOk()->assertSeeText('Debit Wallet');
        $this->post($credit, array_replace($data, ['email' => 'missing@example.test']))->assertSessionHasErrors('email');
        $this->post($credit, array_replace($data, ['amount' => '-1']))->assertSessionHasErrors('amount');
        $this->post($credit, array_replace($data, ['amount' => '1.001']))->assertSessionHasErrors('amount');

        $this->post($credit, $data)->assertRedirect(route('admin.wallet-adjustments.credit'))->assertSessionHas('success');
        $this->post($credit, $data)->assertRedirect(route('admin.wallet-adjustments.credit'));
        $this->assertTrue($user->refresh()->wallet_is_created);
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'balance' => 25.50]);
        $this->assertDatabaseCount('transactions', 1);

        $this->post($debit, array_replace($data, ['amount' => '100', 'request_id' => (string) Str::uuid()]))
            ->assertSessionHasErrors('amount');
        $this->post($debit, array_replace($data, ['amount' => '5.20', 'request_id' => (string) Str::uuid()]))
            ->assertRedirect(route('admin.wallet-adjustments.debit'))->assertSessionHas('success');
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'balance' => 20.30]);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id, 'service_type' => 'Admin Debit', 'amount' => '5.20']);
        $this->assertDatabaseCount('transactions', 2);

        $staff = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->post($credit, array_replace($data, ['email' => $staff->email, 'request_id' => (string) Str::uuid()]))
            ->assertForbidden();
    }

}
