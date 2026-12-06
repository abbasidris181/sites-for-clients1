<?php

namespace App\Http\Controllers;

use App\Models\InstantIpeRequest;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\LoprecordClient;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstantIpeController extends Controller
{
    public function __construct(private LoprecordClient $loprecord, private TransactionService $transactions)
    {
    }

    public function index(Request $request)
    {
        $service = Service::where('service_code', 'INSTANT_IPE')->where('status', 'enabled')->where('amount', '>', 0)->first();
        $requests = InstantIpeRequest::where('user_id', $request->user()->id)->latest('id')->limit(20)->get();

        return response()->view('verification.instant-ipe', compact('service', 'requests'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['tracking_id' => ['required', 'string', 'regex:/\A[A-Za-z0-9]{15}\z/']]);
        $trackingId = $data['tracking_id'];
        $userId = $request->user()->id;

        $created = DB::transaction(function () use ($trackingId, $userId) {
            $record = InstantIpeRequest::createOrFirst(['tracking_id' => $trackingId], [
                'user_id' => $userId,
                'status' => 'New',
            ]);

            if (! $record->wasRecentlyCreated) {
                abort_unless((int) $record->user_id === (int) $userId, 409, 'This tracking ID is already registered.');

                return false;
            }

            $service = Service::where('service_code', 'INSTANT_IPE')->where('status', 'enabled')->where('amount', '>', 0)->first();
            abort_unless($service, 503, 'Instant IPE is currently unavailable.');
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            abort_unless(
                $wallet && bccomp((string) $wallet->balance, (string) $service->amount, 2) >= 0,
                402,
                'Your wallet balance is insufficient.',
            );

            $this->loprecord->submitClearance($trackingId);

            $amount = bcadd((string) $service->amount, '0', 2);
            $wallet->balance = bcsub((string) $wallet->balance, $amount, 2);
            $wallet->save();

            $transaction = $this->transactions->createTransaction(
                $userId,
                $amount,
                $service->name,
                'Instant IPE service fee: ₦'.$amount,
                'Wallet',
                'Approved',
            );
            $record->update(['transaction_id' => $transaction->id]);

            return true;
        });

        return response()->json([
            'message' => $created ? 'Clearance submitted.' : 'This tracking ID is already in your request history.',
        ], $created ? 201 : 200);
    }

    public function check(Request $request, int $id): JsonResponse
    {
        $record = DB::transaction(function () use ($request, $id) {
            $record = InstantIpeRequest::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($id);
            $response = $this->loprecord->checkClearance($record->tracking_id);

            $reply = $response['reply'] ?? null;
            $nin = $response['nin'] ?? null;
            abort_unless(
                ($reply === null || is_string($reply))
                    && ($nin === null || (is_string($nin) && preg_match('/\A[0-9]{11}\z/', $nin))),
                502,
                'The provider returned an invalid clearance result.',
            );

            if ($response['status'] === 'Failed' && $reply === 'Ready for Abis') {
                $this->refundCharge($record);
            }

            $record->status = $response['status'];
            $record->result = ['reply' => $reply, 'nin' => $nin];
            $record->save();

            return $record;
        });

        return response()->json([
            'status' => $record->status,
            'reply' => $record->result['reply'],
            'nin' => $record->result['nin'],
            'refunded' => $record->refunded_at !== null,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function refundCharge(InstantIpeRequest $record): void
    {
        if ($record->refunded_at || ! $record->transaction_id) {
            return;
        }

        $charge = Transaction::where('user_id', $record->user_id)->find($record->transaction_id);
        if (! $charge) {
            return;
        }

        $wallet = Wallet::where('user_id', $record->user_id)->lockForUpdate()->first();
        abort_unless($wallet, 503, 'Your wallet is unavailable. Check the status again to retry the refund.');

        $amount = bcadd((string) $charge->amount, '0', 2);
        $wallet->balance = bcadd((string) $wallet->balance, $amount, 2);
        $wallet->save();

        $this->transactions->createTransaction(
            $record->user_id,
            $amount,
            'Instant IPE Refund',
            'Instant IPE service fee refunded for '.$record->tracking_id.' (charge '.$charge->referenceId.')',
            'Wallet',
            'Approved',
        );

        $record->refunded_at = now();
    }
}
