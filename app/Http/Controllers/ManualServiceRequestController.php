<?php
namespace App\Http\Controllers;
use App\Models\ManualServiceRequest;
use App\Models\Service;
use App\Models\Wallet;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class ManualServiceRequestController extends Controller
{
    private function definition(string $group): array {
        $definition = config('manual_services.'.$group);
        abort_unless(is_array($definition), 404);
        return $definition;
    }
    public function index(string $group) {
        $definition = $this->definition($group);
        $legacyBvnPhone = $group === 'bvn-verification-phone';
        return view('user.manual-service', [
            'definition' => $definition, 'group' => $group,
            'legacyBvnPhone' => $legacyBvnPhone,
            'services' => $legacyBvnPhone ? collect() : Service::where('type', $group)->where('status', 'enabled')->where('is_hidden', false)->whereIn('service_code', array_column($definition['options'], 'code'))->get()->keyBy('service_code'),
            'requests' => ManualServiceRequest::with('transaction')->where('user_id', auth()->id())->where('group', $group)->latest('id')->limit(20)->get(),
        ]);
    }
    public function store(Request $request, string $group) {
        abort_if($group === 'bvn-verification-phone', 410, 'Use the Verify BVN by Phone page for new requests.');
        $definition = $this->definition($group);
        $data = $request->validate(['option' => ['required', 'string', Rule::in(array_keys($definition['options']))]]);
        $option = $definition['options'][$data['option']];
        $rules = [];
        foreach ($option['sections'] as $fields) foreach ($fields as $name => $field) {
            $rules[$name] = match ($field['kind']) {
                'digits' => ['required', 'string', 'regex:/^[0-9]{11}$/'],
                'optional-email' => ['nullable', 'string', 'email', 'max:254'],
                'tracking' => ['required', 'string', 'regex:/^[A-Za-z0-9]{15}$/'],
                'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'gender' => ['required', Rule::in(['Male', 'Female'])],
                'file' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
                default => ['required', 'string', 'max:'.($name === 'address' ? '1000' : '150')],
            };
        }
        $details = array_filter($request->validate($rules), static fn ($value) => $value !== null);
        $path = null;
        if (isset($rules['applicant_picture'])) {
            $path = $request->file('applicant_picture')->store('service-applicants', 'local');
            abort_unless($path, 500, 'Unable to save applicant picture.');
            unset($details['applicant_picture']);
        }
        try {
            DB::transaction(function () use ($group, $data, $option, $details, $path) {
                $service = Service::where('type', $group)->where('service_code', $option['code'])->lockForUpdate()->first();
                if (!$service || $service->status !== 'enabled' || !is_numeric($service->amount) || $service->amount < 0) {
                    throw ValidationException::withMessages(['option' => 'This service is currently unavailable.']);
                }
                $wallet = Wallet::where('user_id', auth()->id())->lockForUpdate()->first();
                if (!$wallet || $wallet->balance < $service->amount) {
                    throw ValidationException::withMessages(['option' => 'Your wallet balance is insufficient. Please fund your wallet.']);
                }
                $wallet->decrement('balance', $service->amount);
                $transaction = app(TransactionService::class)->createTransaction(auth()->id(), (float) $service->amount, $service->name, 'Service request fee: ₦'.number_format($service->amount, 2), 'Wallet', 'Approved');
                ManualServiceRequest::create(['user_id' => auth()->id(), 'tnx_id' => $transaction->id, 'group' => $group, 'option' => $data['option'], 'service_name' => $service->name, 'details' => $details, 'picture_path' => $path]);
            });
        } catch (\Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }
        return redirect()->route('user.manual-services.index', $group)->with('success', 'Request submitted successfully.');
    }
    public function adminIndex() {
        return view('admin.manual-services', ['requests' => ManualServiceRequest::with(['user', 'transaction'])->latest()->paginate(20)]);
    }
    public function update(Request $request, ManualServiceRequest $serviceRequest) {
        $serviceRequest->update($request->validate(['status' => ['required', Rule::in(['Pending', 'Processing', 'Successful', 'Rejected'])], 'comment' => 'nullable|string|max:5000']));
        return back()->with('success', 'Request updated.');
    }
    public function picture(ManualServiceRequest $serviceRequest) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin'], true), 403);
        abort_unless($serviceRequest->picture_path && Storage::disk('local')->exists($serviceRequest->picture_path), 404);
        return response()->file(Storage::disk('local')->path($serviceRequest->picture_path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
