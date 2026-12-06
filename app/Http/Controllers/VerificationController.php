<?php

namespace App\Http\Controllers;

use App\Http\Repositories\NIN_PDF_Repository;
use App\Http\Repositories\BVN_PDF_Repository;
use App\Http\Repositories\VirtualAccountRepository;
use App\Http\Repositories\WalletRepository;
use App\Models\BvnPhoneSearch;
use App\Models\IpeRequest;
use App\Models\NinValidation;
use App\Models\Service;
use App\Models\Verification;
use App\Models\Wallet;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerificationController extends Controller
{

    protected $transactionService;
    protected $loginId;

    const RESP_STATUS_SUCCESS = true;
    const RESP_MESSAGE = null;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
        $this->loginId = auth()->user()->id;
    }

    public function showIpe(Request $request)
    {
        $serviceCodes = ['112'];
        $services = Service::where('status', 'enabled')->whereIn('service_code', $serviceCodes)
            ->get()
            ->keyBy('service_code');

        // Extract specific service fees
        $ServiceFee = $services->get('112');

        $ipes = IpeRequest::where('user_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->limit(20)->get();


        return response()->view('verification.ipe', compact('ServiceFee', 'ipes'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function showNinValidation()
    {
        $ServiceFee = Service::where('service_code', '114')
            ->where('status', 'enabled')
            ->first();

        $validations = NinValidation::where('user_id',  $this->loginId)
            ->orderBy('id', 'desc')
            ->limit(20)->get();


        return view('verification.nin-validation', compact('ServiceFee',  'validations'));
    }

    public function bvnPhoneSearch()
    {
        $serviceCodes = ['115'];
        $services = Service::where('status', 'enabled')->whereIn('service_code', $serviceCodes)
            ->get()
            ->keyBy('service_code');

        $ServiceFee = $services->get('115');

        $bvns = BvnPhoneSearch::where('user_id',  $this->loginId)
            ->orderBy('id', 'desc')
            ->limit(20)->get();

        return view('verification.phone-search', compact('ServiceFee',  'bvns'));
    }
    public function ninVerify()
    {
        return $this->ninVerificationPage('104', 'Verify NIN', 'user.ninRetrieve', 'verification.nin-verify');
    }

    public function ninVerify2()
    {
        return $this->ninVerificationPage('NIN_VERIFY_2', 'Verify NIN 2', 'user.nin2Retrieve', 'verification.nin-verify');
    }

    public function demoVerify()
    {

        $serviceCodes = ['113', '106', '107', '105','116'];
        $services = Service::where('status', 'enabled')->whereIn('service_code', $serviceCodes)
            ->get()
            ->keyBy('service_code');

        // Extract specific service fees
        $ServiceFee = $services->get('113');
        $standard_nin_fee = $services->get('106');
        $premium_nin_fee = $services->get('107');
        $regular_nin_fee = $services->get('105');
        $basic_nin_fee = $services->get('116');

        $user = auth()->user();

        $latestVerifications = $user->verifications()->latestForService('113')->get();

        return view('verification.demo-verify', compact('ServiceFee', 'standard_nin_fee', 'premium_nin_fee', 'regular_nin_fee','basic_nin_fee','latestVerifications'));
    }
    public function bvnVerify()
    {
        return $this->bvnVerificationPage('101', 'Verify BVN', 'user.bvnRetrieve');
    }

    public function bvnVerify2()
    {
        return $this->bvnVerificationPage('BVN_VERIFY_2', 'Verify BVN 2', 'user.bvn2Retrieve');
    }

    private function bvnVerificationPage(string $serviceCode, string $title, string $submitRoute)
    {
        $BVNFee = Service::where('status', 'enabled')->where('service_code', $serviceCode)->first();
        $latestVerifications = auth()->user()->verifications()->latestForService($serviceCode)->get();

        return response()->view('verification.bvn-verify', compact('title', 'submitRoute', 'BVNFee', 'latestVerifications'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function phoneVerify()
    {
        return $this->ninVerificationPage('111', 'Verify NIN Phone', 'user.ninPhoneRetrieve', 'verification.nin-phone-verify');
    }

    public function phoneVerify2()
    {
        return $this->ninVerificationPage('NIN_VERIFY_PHONE_2', 'Verify NIN Phone 2', 'user.ninPhone2Retrieve', 'verification.nin-phone-verify');
    }

    private function ninVerificationPage(string $serviceCode, string $title, string $submitRoute, string $view)
    {
        $services = Service::where('status', 'enabled')
            ->whereIn('service_code', [$serviceCode, '105', '106', '107', '116'])
            ->get()->keyBy('service_code');

        $ServiceFee = $services->get($serviceCode);
        $standard_nin_fee = $services->get('106');
        $regular_nin_fee = $services->get('105');
        $premium_nin_fee = $services->get('107');
        $basic_nin_fee = $services->get('116');
        $latestVerifications = auth()->user()->verifications()->latestForService($serviceCode)->get();

        return view($view, compact(
            'title', 'submitRoute', 'ServiceFee', 'standard_nin_fee', 'premium_nin_fee',
            'regular_nin_fee', 'basic_nin_fee', 'latestVerifications',
        ));
    }

    public function createAccounts(Request $request, WalletRepository $wallets, VirtualAccountRepository $accounts)
    {
        $user = $request->user();

        try {
            $wallets->createWalletAccount($user->id);

            if ($user->vwallet_is_created || $accounts->createVirtualAccount($user->id)) {
                return back()->with('success', 'Your virtual accounts are available. Open Add Fund to view them.');
            }
        } catch (\Exception $exception) {
            report($exception);
        }

        return back()->with('error', 'Account generation failed. Please try again or contact support for assistance.');
    }

 public function ninDemoRetrieve(Request $request)
    {

        $request->validate([
            'gender' => ['required', 'in:MALE,FEMALE'],
            'dob' => ['required', 'date'],
            'lastName' => ['required', 'string', 'max:255'],
            'firstName' => ['required', 'string', 'max:255'],
        ]);

        //NIN Services Fee
        $ServiceFee = 0;

        $ServiceFee = Service::where('service_code', '113')
            ->where('status', 'enabled')
            ->first();

        if (!$ServiceFee)
            return response()->json([
                'message' => 'Error',
                'errors' => ['Service Error' => 'Sorry Action not Allowed !'],
            ], 422);

        $ServiceFee = $ServiceFee->amount;

        $loginUserId = auth()->user()->id;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $loginUserId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance < $ServiceFee) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Wallet Error' => 'Sorry Wallet Not Sufficient for Transaction !'],
            ], 422);
        } else {

            try {

                 $data = [
                    'idType' => 'doc',
                    'firstName' => $request->input('firstName'),
                    'lastName' => $request->input('lastName'),
                    'dob' => $request->input('dob'),
                    'gender' => $request->input('gender'),
                    'consent' => true,
                ];

                 $url =  config('services.credentials.base_url') . '/api/doc/index.php';
                 $token =  config('services.credentials.token');

                $headers = [
                    'Accept: application/json, text/plain, */*',
                    'Content-Type: application/json',
                    "Authorization: Bearer $token",
                ];

                // Initialize cURL
                $ch = curl_init();

                // Set cURL options
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
                curl_setopt($ch, CURLOPT_TIMEOUT, 50);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

                // Execute request
                $response = curl_exec($ch);

                // Check for cURL errors
                if (curl_errno($ch)) {
                    throw new \Exception('cURL Error: ' . curl_error($ch));
                }

                // Close cURL session
                curl_close($ch);

                $response = json_decode($response, true);

                //Log response
                Log::info('NIN DEMO Vericiation', $response);

                if (isset($response['status']) && $response['status'] === self::RESP_STATUS_SUCCESS && $response['message'] !== "norecord") {

                    $data = $response['message'];

                    $this->processResponseDataForNINDEMO($data);

                    $balance = $wallet->balance - $ServiceFee;

                    Wallet::where('user_id', $loginUserId)
                        ->update(['balance' => $balance]);

                    $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

                    $this->transactionService->createTransaction($loginUserId, $ServiceFee, 'NIN Demo Verification', $serviceDesc,  'Wallet', 'Approved');

                    return json_encode(['status' => 'success', 'data' => $data]);
                } else if (isset($response['status']) && $response['status'] === self::RESP_STATUS_SUCCESS && $response['message'] === 'norecord') {

                    return response()->json([
                        'status' => 'Not Found',
                        'errors' => ['No record found'],
                    ], 422);
                }else if(isset($response['status']) && $response['status'] === 'caption'){

                    return response()->json([
                        'status' => 'Verification Failed',
                        'errors' => ['Caption: '.$response['message']],
                    ], 422);

                }else {
                    return response()->json([
                        'status' => 'Verification Failed',
                        'errors' => ['Verification Failed: No need to worry, your wallet remains secure and intact. Please try again or contact support for assistance.'],
                    ], 422);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'Request failed',
                    'errors' => ['An error occurred while making the API request'],
                ], 422);
            }
        }
    }

    public function ninValidation(Request $request)
    {
        $request->validate([
            'nin_number' => 'required|digits:11',
            'description' => 'nullable|string',
        ]);

        //NIN Services Fee
        $ServiceFee = 0;

        $ServiceFee = Service::where('service_code', '114')
            ->where('status', 'enabled')
            ->first();

        if (!$ServiceFee)
            return redirect()->route('user.nin-validation')
                ->with('error', 'Sorry Action not Allowed !');

        $ServiceFee = $ServiceFee->amount;

        $loginUserId = auth()->user()->id;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $loginUserId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance < $ServiceFee) {

            return redirect()->route('user.nin-validation')
                ->with('error', 'Sorry Wallet Not Sufficient for Transaction !');
        } else {

            $balance = $wallet_balance - $ServiceFee;

            Wallet::where('user_id', $loginUserId)
            ->update(['balance' => $balance]);

           $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

           $trx_id = $this->transactionService->createTransaction($loginUserId, $ServiceFee, 'NIN Validation Request', $serviceDesc,  'Wallet', 'Approved');
           $refno = $this->transactionService->generateReferenceNumber();

           // Save NIN validation
            NinValidation::create([
                'user_id' => $loginUserId,
                'tnx_id' => $trx_id->id,
                'refno' => $refno,
                'nin_number'  => $request->nin_number,
                'description' => $request->description,
            ]);

            return redirect()->route('user.nin-validation')
            ->with('success', 'Validation submitted successfully !');

        }
    }

    public function bvnPhoneRequest(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|digits:11',
            'name' => 'required|string',
        ]);

        //NIN Services Fee
        $ServiceFee = 0;

        $ServiceFee = Service::where('service_code', '115')
            ->where('status', 'enabled')
            ->first();

        if (!$ServiceFee)
            return redirect()->route('user.bvn-phone-search')
                ->with('error', 'Sorry Action not Allowed !');

        $ServiceFee = $ServiceFee->amount;

        $loginUserId = auth()->user()->id;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $loginUserId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance < $ServiceFee) {

            return redirect()->route('user.bvn-phone-search')
                ->with('error', 'Sorry Wallet Not Sufficient for Transaction !');
        } else {

            $balance = $wallet_balance - $ServiceFee;

            Wallet::where('user_id', $loginUserId)
            ->update(['balance' => $balance]);

           $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

           $trx_id = $this->transactionService->createTransaction($loginUserId, $ServiceFee, 'BVN Phone Search', $serviceDesc,  'Wallet', 'Approved');
           $refno = $this->transactionService->generateReferenceNumber();

           // Save NIN validation
            BvnPhoneSearch::create([
                'user_id' => $loginUserId,
                'tnx_id' => $trx_id->id,
                'refno' => $refno,
                'phone_number'  => $request->phone_number,
                'name' => $request->name,
            ]);

            return redirect()->route('user.bvn-phone-search')
            ->with('success', 'BVN Search submitted successfully !');

        }
    }

    public function ipeRequest(Request $request)
    {
        $data = $request->validate([
            'trackingId' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{15}\z/'],
        ]);
        $userId = $request->user()->id;

        DB::transaction(function () use ($data, $userId) {
            $service = Service::where('service_code', '112')->where('status', 'enabled')->first();
            if (! $service) {
                throw ValidationException::withMessages(['trackingId' => 'IPE Clearance is currently unavailable.']);
            }

            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            $amount = bcadd((string) $service->amount, '0', 2);

            if (! $wallet || bccomp((string) $wallet->balance, $amount, 2) < 0) {
                throw ValidationException::withMessages(['trackingId' => 'Your wallet balance is insufficient.']);
            }

            $alreadyQueued = IpeRequest::where('user_id', $userId)
                ->where('trackingId', $data['trackingId'])->whereIn('resp_code', ['100', '101'])->exists();
            if ($alreadyQueued) {
                throw ValidationException::withMessages(['trackingId' => 'This tracking ID is already awaiting admin review.']);
            }

            $wallet->balance = bcsub((string) $wallet->balance, $amount, 2);
            $wallet->save();

            $transaction = $this->transactionService->createTransaction(
                $userId, $amount, 'IPE Request', 'IPE Clearance service fee: ₦'.$amount, 'Wallet', 'Approved',
            );

            IpeRequest::create([
                'user_id' => $userId,
                'trackingId' => $data['trackingId'],
                'tnx_id' => $transaction->id,
                'refno' => $transaction->referenceId,
                'status' => 'pending',
                'resp_code' => '100',
            ]);
        });

        return redirect()->route('user.ipe')->with('success', 'IPE Clearance request submitted for admin review.');
    }

    private function normalizeVerificationDate($value)
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'd-M-Y', 'd M Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, trim($value));
                if ($date && strcasecmp($date->format($format), trim($value)) === 0) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $e) {
                // Try the next supported provider format.
            }
        }

        throw new \InvalidArgumentException('Unsupported verification date format.');
    }

    public function processResponseDataForNINDEMO($data)
    {

        try {
            Verification::create([
                'user_id' => auth()->user()->id,
                'idno' => $data['idNumber'],
                'type' => 'NIN',
                'service_code' => '113',
                'nin' => $data['idNumber'],
                'trackingId' => $data['trackingId'],
                'first_name' => $data['firstName'],
                'middle_name' => $data['middleName'],
                'last_name' => $data['lastName'],
                'phoneno' => $data['mobile'],
                'dob' => $this->normalizeVerificationDate($data['dateOfBirth']),
                'gender' => $data['gender'] == 'm' || $data['gender'] == 'Male' ? 'Male' : 'Female',
                'state' => $data['self_origin_state'],
                'lga' => $data['self_origin_lga'],
                'town' => $data['self_origin_place'],
                'address' => $data['addressLine'],
                'photo' => $data['photo'],
                'signature' => $data['signature'],
                'residence_state' => $data['residence_state'],
                'residence_lga' => $data['residence_lga'],

            ]);
        } catch (\Exception $e) {

            Log::error('Verification creation failed: ' . $e->getMessage());

            throw $e;
        }
    }

    public function regularSlip($nin_no)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'NIN', $nin_no)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }


        //NIN Services Fee
        $service = Service::where('service_code', '105')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Regular NIN Slip', $serviceDesc,  'Wallet', 'Approved');

            //Generate PDF
            $repObj = new NIN_PDF_Repository();
            $response = $repObj->regularPDF($nin_no);
            return  $response;
        }
    }

    public function standardSlip($nin_no)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'NIN', $nin_no)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }


        //NIN Services Fee
        $service = Service::where('service_code', '106')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Standard NIN Slip', $serviceDesc,  'Wallet', 'Approved');

            //Generate PDF
            $repObj = new NIN_PDF_Repository();
            $response = $repObj->standardPDF($nin_no);
            return  $response;
        }
    }

    public function premiumSlip($nin_no)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'NIN', $nin_no)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }

        //NIN Services Fee
        $service = Service::where('service_code', '107')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Premium NIN Slip', $serviceDesc,  'Wallet', 'Approved');

            //Generate PDF
            $repObj = new NIN_PDF_Repository();
            $response = $repObj->premiumPDF($nin_no);
            return  $response;
        }
    }

    public function premiumBVN($bvnno)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }


        //BVN Services Fee
        $service = Service::where('service_code', '103')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;



            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);


            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Premium BVN Slip', $serviceDesc,  'Wallet', 'Approved');

            if (Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)->exists()) {

                $veridiedRecord = Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)
                    ->latest()
                    ->first();

                $data = $veridiedRecord;
                $view = view('verification.PremiumBVN', compact('veridiedRecord'))->render();

                return response()->json(['view' => $view]);
            } else {

                return response()->json([
                    "message" => "Error",
                    "errors" => array("Not Found" => "Verification record not found !")
                ], 422);
            }
        }
    }

    public function standardBVN($bvnno)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }


        $service = Service::where('service_code', '102')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Standard BVN Slip', $serviceDesc,  'Wallet', 'Approved');

            if (Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)->exists()) {

                $veridiedRecord = Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)
                    ->latest()
                    ->first();

                $data = $veridiedRecord;
                $view = view('verification.freeBVN', compact('veridiedRecord'))->render();

                return response()->json(['view' => $view]);
            } else {

                return response()->json([
                    "message" => "Error",
                    "errors" => array("Not Found" => "Verification record not found !")
                ], 422);
            }
        }
    }

    public function plasticBVN($bvnno)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'BVN', $bvnno)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }

        //Services Fee
        $service = Service::where('service_code', '109')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Plastic ID Card', $serviceDesc,  'Wallet', 'Approved');

            //Generate PDF
            $repObj = new BVN_PDF_Repository();
            $response = $repObj->plasticPDF($bvnno);
            return  $response;
        }
    }

    public function basicSlip($nin_no)
    {
        if (!Verification::ownedIdentity(auth()->id(), 'NIN', $nin_no)->exists()) {
            return response()->json([
                'message' => 'Error',
                'errors' => ['Verification' => 'Please verify this identity again before downloading a slip.'],
            ], 422);
        }

        //NIN Services Fee
        $service = Service::where('service_code', '116')->where('status', 'enabled')->first();

        if (! $service) {
            return response()->json([
                'message' => 'This service is currently unavailable.',
            ], 422);
        }

        $ServiceFee = $service->amount;

        //Check if wallet is funded
        $wallet = Wallet::where('user_id', $this->loginId)->first();
        $wallet_balance = $wallet->balance;
        $balance = 0;

        if ($wallet_balance  < $ServiceFee) {
            return response()->json([
                "message" => "Error",
                "errors" => array("Wallet Error" => "Sorry Wallet Not Sufficient for Transaction !")
            ], 422);
        } else {
            $balance = $wallet->balance - $ServiceFee;

            $affected = Wallet::where('user_id', $this->loginId)
                ->update(['balance' => $balance]);

            $serviceDesc = 'Wallet debitted with a service fee of ₦' . number_format($ServiceFee, 2);

            $this->transactionService->createTransaction($this->loginId, $ServiceFee, 'Basic NIN Slip', $serviceDesc,  'Wallet', 'Approved');

            //Generate PDF
            $repObj = new NIN_PDF_Repository();
            $response = $repObj->basicPDF($nin_no);
            return  $response;
        }
    }

}
