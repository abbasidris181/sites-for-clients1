<?php

namespace App\Http\Controllers;

use App\Models\NinModification;
use App\Models\Service;
use App\Models\Wallet;
use App\Services\TransactionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NinModificationController extends Controller
{
    public const TYPES = [
        'name' => 'Name modification',
        'address' => 'Address modification',
        'phone' => 'Phone modification',
        'dob' => 'DOB modification',
    ];

    public const CODES = [
        'name' => 'NMOD_NAME', 'address' => 'NMOD_ADDRESS',
        'phone' => 'NMOD_PHONE', 'dob' => 'NMOD_DOB',
    ];

    public function index()
    {
        return view('user.nin-modification', [
            'types' => self::TYPES,
            'services' => Service::where('type', 'nin_modification')->where('status', 'enabled')->where('is_hidden', false)->whereIn('service_code', self::CODES)->get()->keyBy('service_code'),
            'codes' => self::CODES,
            'requests' => NinModification::with('transaction')->where('user_id', auth()->id())->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'nin' => ['required', 'regex:/^[0-9]{11}$/'],
            'applicant_picture' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
        $fields = [
            'name' => ['firstname' => 'required|string|max:100', 'middlename' => 'required|string|max:100', 'surname' => 'required|string|max:100'],
            'address' => ['address' => 'required|string|max:1000'],
            'phone' => ['phone_number' => ['required', 'regex:/^[0-9]{11}$/']],
            'dob' => ['new_dob' => 'required|date_format:Y-m-d|before_or_equal:today'],
        ];
        $type = $request->input('type');
        $data = $request->validate(array_merge($rules, is_string($type) ? ($fields[$type] ?? []) : []));
        $path = $request->file('applicant_picture')->store('nin-modifications', 'local');
        abort_unless($path, 500, 'Unable to save applicant picture. Please try again.');

        try {
            DB::transaction(function () use ($data, $fields, $path) {
                $service = Service::where('service_code', self::CODES[$data['type']])
                    ->where('type', 'nin_modification')->lockForUpdate()->first();
                if (!$service || $service->status !== 'enabled') {
                    throw ValidationException::withMessages(['type' => 'This modification service is currently unavailable.']);
                }
                if (!is_numeric($service->amount) || $service->amount < 0) {
                    throw ValidationException::withMessages(['type' => 'Service pricing is unavailable. Please contact support.']);
                }
                $wallet = Wallet::where('user_id', auth()->id())->lockForUpdate()->first();
                if (!$wallet || $wallet->balance < $service->amount) {
                    throw ValidationException::withMessages(['type' => 'Your wallet balance is insufficient for this service. Please fund your wallet.']);
                }
                $wallet->decrement('balance', $service->amount);
                $transaction = app(TransactionService::class)->createTransaction(
                    auth()->id(), (float) $service->amount, $service->name,
                    'NIN modification request fee: ₦'.number_format($service->amount, 2), 'Wallet', 'Approved'
                );
                NinModification::create([
                    'user_id' => auth()->id(),
                    'tnx_id' => $transaction->id,
                    'type' => $data['type'],
                    'nin' => $data['nin'],
                    'details' => array_intersect_key($data, $fields[$data['type']]),
                    'picture_path' => $path,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('user.nin-modification')->with('success', 'NIN modification request submitted for review.');
    }

    public function adminIndex()
    {
        return view('admin.nin-modifications', [
            'types' => self::TYPES,
            'requests' => NinModification::with('user')->latest()->paginate(20),
        ]);
    }

    public function picture(NinModification $modification)
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin'], true), 403);
        abort_unless(Storage::disk('local')->exists($modification->picture_path), 404);
        return response()->file(Storage::disk('local')->path($modification->picture_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, NinModification $modification)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Pending', 'Processing', 'Successful', 'Rejected'])],
            'comment' => 'nullable|string|max:2000',
        ]);
        $modification->update($data);
        return back()->with('success', 'Request status updated.');
    }
}
