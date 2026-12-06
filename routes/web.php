<?php

use App\Http\Controllers\LoprecordVerificationController;
use App\Http\Controllers\ManualFundingController;
use App\Http\Controllers\ManualServiceRequestController;
use App\Http\Controllers\NinModificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\EnrollmentSyncController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\IpeController;
use App\Http\Controllers\InstantIpeController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\SiteSettingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WalletAdjustmentController;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\CheckAuthAvailability;
use App\Http\Middleware\RequireSiteEmailVerification;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;

Route::get('/site-logo', [SiteSettingController::class, 'logo'])->name('site.logo');

Route::get('/', function () {
    if (! SiteSetting::first()?->home_enabled) {
        return redirect()->away('https://');
    }
    return view('welcome');
});


Route::post('/billstack/webhook', [PaymentWebhookController::class, 'handleWebhook']);

Route::post('/update-bvn-enrollment-status', [EnrollmentSyncController::class, 'updateStatus']);

Route::group(['as' => 'auth.', 'prefix' => 'auth', 'middleware' => 'guest'], function () {

    Route::middleware(CheckAuthAvailability::class.':login')->group(function () {
        Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware(CheckAuthAvailability::class.':register')->group(function () {
        Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register');
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    });

    Route::get('forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    Route::get('reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// User Routes
Route::middleware(['auth', 'user.active'])->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::middleware(RequireSiteEmailVerification::class)->prefix('user')->name('user.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/manual-funding', [ManualFundingController::class, 'store'])
            ->middleware('throttle:5,1')->name('manual-funding.store');
        Route::post('/verify-user', [VerificationController::class, 'createAccounts'])->name('verify-user');

        Route::middleware(['user.active', 'user.is_kyced'])->group(function () {
            Route::get('/services/{group}', [ManualServiceRequestController::class, 'index'])->name('manual-services.index');
            Route::post('/services/{group}', [ManualServiceRequestController::class, 'store'])->middleware('throttle:10,1')->name('manual-services.store');

            Route::get('/nin-modification', [NinModificationController::class, 'index'])->name('nin-modification');
            Route::post('/nin-modification', [NinModificationController::class, 'store'])->middleware('throttle:10,1')->name('nin-modification.store');

            Route::get('/verify-nin', [VerificationController::class, 'ninVerify'])->name('verify-nin');
            Route::get('/verify-nin-2', [VerificationController::class, 'ninVerify2'])->name('verify-nin-2');
            Route::get('/verify-nin-phone-2', [VerificationController::class, 'phoneVerify2'])->name('verify-nin-phone-2');
            Route::get('/verify-nin-phone', [VerificationController::class, 'phoneVerify'])->name('verify-nin-phone');

            Route::get('/verify-bvn', [VerificationController::class, 'bvnVerify'])->name('verify-bvn');
            Route::get('/verify-bvn-2', [VerificationController::class, 'bvnVerify2'])->name('verify-bvn-2');
            Route::get('/verify-bvn-by-phone', [LoprecordVerificationController::class, 'bvnByPhone'])->name('verify-bvn-by-phone');
            Route::post('/bvn-by-phone-retrieve', [LoprecordVerificationController::class, 'lookup'])
                ->middleware('throttle:10,1')->name('bvnPhoneRetrieve');
            Route::post('/personalizations/{id}/check', [LoprecordVerificationController::class, 'checkPersonalization'])
                ->whereNumber('id')->middleware('throttle:15,1')->name('personalization.check');


            Route::get('/nin-personalize', [LoprecordVerificationController::class, 'personalizations'])->name('personalize-nin');
            Route::get('/nin-personalize-auto/{id}', [LoprecordVerificationController::class, 'personalizations'])->name('personalize-nin-auto');
            Route::get('/ipe', [VerificationController::class, 'showIpe'])->name('ipe');
            Route::get('/instant-ipe', [InstantIpeController::class, 'index'])->name('instant-ipe.index');
            Route::post('/instant-ipe', [InstantIpeController::class, 'store'])
                ->middleware('throttle:60,1,instant-ipe-submit')->name('instant-ipe.store');
            Route::post('/instant-ipe/{id}/status', [InstantIpeController::class, 'check'])
                ->whereNumber('id')->middleware('throttle:30,1,instant-ipe-status')->name('instant-ipe.check');
            Route::get('/bvn-enrollment', [EnrollmentController::class, 'bvnEnrollment'])->name('bvn-enrollment');
            Route::get('/verify-demo', [VerificationController::class, 'demoVerify'])->name('verify-demo');

            //Ipe request
            Route::post('/ipe-request', [VerificationController::class, 'ipeRequest'])->name('ipe-request');


            //NIN Validation
            Route::get('/nin-validation', [VerificationController::class, 'showNinValidation'])->name('nin-validation');
            Route::post('nin-validation-request', [VerificationController::class, 'ninValidation'])->name('nin-validation-request');

            // //NIN Validation
            // Route::get('/bvn-phone-search', [VerificationController::class, 'bvnPhoneSearch'])->name('bvn-phone-search');
            // Route::post('bvn-phone-search', [VerificationController::class, 'bvnPhoneRequest'])->name('bvn-phone-request');

            // Route::get('/nin-delink', [ServicesController::class, 'ninDelink'])->name('nin.delink');
            // Route::post('/nin-services/delink/request', [ServicesController::class, 'requestNinServiceDelink'])->name('nin.services.delink.request');

            // //Enrollment-----------------------------------------------------------------------------------------------------
            // Route::post('/bvn-enrollment', [EnrollmentController::class, 'enrollBVN'])->name('enroll-bvn');
            // //Wallet
            Route::get('/wallet', [WalletController::class, 'index'])->name('wallet');

            //Transactions -----------------------------------------------------------------------------------------------------
            Route::get('/receipt/{referenceId}', [TransactionController::class, 'reciept'])->name('reciept');

            //Verification-----------------------------------------------------------------------------------------------------
            //NIN
            Route::post('/nin-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('ninRetrieve');
            Route::post('/nin-demo-retrieve', [VerificationController::class, 'ninDemoRetrieve'])->name('nin-demo-Retrieve');
            Route::post('/nin-2-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('nin2Retrieve');
            Route::post('/nin-phone-2-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('ninPhone2Retrieve');
            Route::post('/nin-phone-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('ninPhoneRetrieve');
            Route::post('/nin-track-retrieve', [LoprecordVerificationController::class, 'submitPersonalization'])->middleware('throttle:10,1')->name('ninTrackRetrieve');
            //BVN
            Route::post('/bvn-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('bvnRetrieve');
            Route::post('/bvn-2-retrieve', [LoprecordVerificationController::class, 'lookup'])->middleware('throttle:10,1')->name('bvn2Retrieve');

            //PDF Downloads -----------------------------------------------------------------------------------------------------
            Route::get('/standardBVN/{id}', [VerificationController::class, 'standardBVN'])->name("standardBVN");
            Route::get('/premiumBVN/{id}', [VerificationController::class, 'premiumBVN'])->name("premiumBVN");
            Route::get('/plasticBVN/{id}', [VerificationController::class, 'plasticBVN'])->name("plasticBVN");

            Route::get('/regularSlip/{id}', [VerificationController::class, 'regularSlip'])->name("regularSlip");
            Route::get('/standardSlip/{id}', [VerificationController::class, 'standardSlip'])->name("standardSlip");
            Route::get('/premiumSlip/{id}', [VerificationController::class, 'premiumSlip'])->name("premiumSlip");
            Route::get('/basicSlip/{id}', [VerificationController::class, 'basicSlip'])->name("basicSlip");
            //Whatsapp API Support--------------------------------------------------------------------------
            Route::get('/support', function () {
                // // $phoneNumber = env('phoneNumber');
                // // $message = urlencode(env('message'));
                // $url = env('API_URL') . "{$phoneNumber}&text={$message}";
                // return redirect($url);
                //New Implementation
                return redirect()->away( config('services.credentials.api_url'));
            })->name('support');
        });
    });
    // Logout Route
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
});

// Admin Routes
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth', 'user.active', 'user.admin']], function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/receipt/{referenceId}', [TransactionController::class, 'recieptAdmin'])->name('reciept');

    Route::get('/manual-funding', [ManualFundingController::class, 'index'])->name('manual-funding.index');
    Route::get('/manual-funding/{submission}/image', [ManualFundingController::class, 'image'])->name('manual-funding.image');

    Route::get('/wallet-adjustments/credit', [WalletAdjustmentController::class, 'create'])
        ->defaults('direction', 'credit')->name('wallet-adjustments.credit');
    Route::get('/wallet-adjustments/debit', [WalletAdjustmentController::class, 'create'])
        ->defaults('direction', 'debit')->name('wallet-adjustments.debit');
    Route::post('/wallet-adjustments/{direction}', [WalletAdjustmentController::class, 'store'])
        ->whereIn('direction', ['credit', 'debit'])->name('wallet-adjustments.store');

    Route::get('/transactions', [TransactionController::class, 'transactions'])->name('transactions');

    Route::get('/service-requests', [ManualServiceRequestController::class, 'adminIndex'])->name('manual-services.index');
    Route::patch('/service-requests/{serviceRequest}', [ManualServiceRequestController::class, 'update'])->name('manual-services.update');
    Route::get('/service-requests/{serviceRequest}/picture', [ManualServiceRequestController::class, 'picture'])->name('manual-services.picture');

    Route::get('/nin-modifications', [NinModificationController::class, 'adminIndex'])->name('nin-modifications.index');
    Route::get('/nin-modifications/{modification}/picture', [NinModificationController::class, 'picture'])->name('nin-modifications.picture');
    Route::patch('/nin-modifications/{modification}', [NinModificationController::class, 'update'])->name('nin-modifications.update');

    // Services
    Route::get('/services', [ServicesController::class, 'index'])->name('services.index');
    Route::get('/services/edit/{id}', [ServicesController::class, 'edit'])->name('services.edit');
    Route::put('/services/update/{id}', [ServicesController::class, 'update'])->name('services.update');

    Route::get('/receipt/{referenceId}', [TransactionController::class, 'recieptAdmin'])->name('reciept');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('user.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('user.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('user.update');
    Route::patch('/users/{user}/verify-email', [UserController::class, 'verifyEmail'])->name('user.verify-email');
    Route::patch('/users/{user}/activate', [UserController::class, 'activate'])->name('user.activate');


    Route::get('/nin-services', [ServicesController::class, 'ninServicesList'])->name('nin.services.list');
    Route::get('/view-ipe-request/{id}/edit', [IpeController::class, 'showIpeRequest'])->name('ipe.view-request');
    Route::post('/requests/ipe/{id}/update-status', [IpeController::class, 'updateIpeStatus'])->name('ipe.update-request-status');

    Route::post('/requests/{id}/{type}/update-status', [ServicesController::class, 'updateRequestStatus'])->name('update-request-status');
    Route::get('/view-request/{id}/{type}/edit', [ServicesController::class, 'showRequests'])->name('view-request');

    Route::get('/bvn-services', [ServicesController::class, 'bvnServicesList'])->name('bvn.services.list');
    Route::post('/requests/{id}/{type}/update-bvn-status', [ServicesController::class, 'updateBvnRequestStatus'])->name('bvn-update-request-status');
    Route::get('/view-bvn-request/{id}/{type}/edit', [ServicesController::class, 'showBvnRequests'])->name('bvn-view-request');


    Route::get('site-settings/edit', [SiteSettingController::class, 'edit'])->name('site-settings.edit');
    Route::patch('site-settings/email-verification', [SiteSettingController::class, 'updateEmailVerification'])
        ->name('site-settings.email-verification');
    Route::put('site-settings', [SiteSettingController::class, 'update'])->name('site-settings.update');


    Route::get('ipe-index', [IpeController::class, 'ipeIndex'])->name('ipe.index');
    Route::get('ipe/download-template', [IpeController::class, 'downloadTemplateIPE'])->name('ipe.download-template');
    Route::post('ipe/upload-excel', [IpeController::class, 'uploadExcelIPE'])->name('ipe.upload-excel');
    Route::get('/ipe/refund-failed', [IpeController::class, 'refundFailedTransactions'])->name('ipe.refund');

     // NIN Services
    // Route::get('/delink-services', [ServicesController::class, 'delinkServicesList'])->name('delink.services.list');


});
