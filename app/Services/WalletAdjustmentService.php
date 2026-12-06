<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletAdjustmentService
{
    public const AMOUNT_RULES = ['numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'];

    public function __construct(private TransactionService $transactions)
    {
    }

    public function adjust(User $owner, User $admin, string $direction, string $amount, ?string $requestId = null): Transaction
    {
        $amount = bcadd($amount, '0', 2);
        $credit = $direction === 'credit';
        $type = $credit ? 'Admin Top Up' : 'Admin Debit';

        return DB::transaction(function () use ($owner, $admin, $credit, $type, $amount, $requestId) {
            $user = User::whereKey($owner->id)->where('email', $owner->email)->lockForUpdate()->first();

            if (! $user) {
                throw ValidationException::withMessages(['email' => 'The user email changed. Please check it and try again.']);
            }

            abort_unless($admin->role === 'super_admin' || ($admin->role === 'admin' && $user->role === 'user'), 403);

            $reference = $requestId ? 'ADJ-'.hash('sha256', $admin->id.':'.$user->id.':'.$requestId) : null;

            if ($reference && ($previous = Transaction::where('referenceId', $reference)->first())) {
                if ($previous->service_type !== $type || bccomp((string) $previous->amount, $amount, 2) !== 0) {
                    throw ValidationException::withMessages(['amount' => 'This adjustment was already submitted. Open a new form to make another adjustment.']);
                }

                return $previous;
            }

            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();

            if (! $credit && (! $wallet || bccomp((string) $wallet->balance, $amount, 2) < 0)) {
                throw ValidationException::withMessages(['amount' => 'The user has insufficient wallet balance for this debit.']);
            }

            $wallet ??= new Wallet(['user_id' => $user->id, 'balance' => '0.00', 'deposit' => '0.00']);
            $change = $credit ? $amount : '-'.$amount;
            $balance = bcadd((string) $wallet->balance, $change, 2);
            $deposit = bcadd((string) $wallet->deposit, $change, 2);

            if (bccomp($balance, '9999999999999.99', 2) > 0
                || bccomp($deposit, '9999999999999.99', 2) > 0
                || bccomp($deposit, '-9999999999999.99', 2) < 0) {
                throw ValidationException::withMessages(['amount' => 'The adjustment exceeds the wallet limit.']);
            }

            $wallet->fill(['balance' => $balance, 'deposit' => $deposit])->save();

            if (! $user->wallet_is_created) {
                $user->update(['wallet_is_created' => true]);
            }

            $action = $credit ? 'credited' : 'debited';

            return $this->transactions->createTransaction(
                $user->id,
                $amount,
                $type,
                "Wallet {$action} by administrator #{$admin->id}.",
                'Wallet',
                'Approved',
                $reference,
            );
        }, 3);
    }
}
