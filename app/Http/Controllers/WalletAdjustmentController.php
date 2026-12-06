<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WalletAdjustmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletAdjustmentController extends Controller
{
    public function create(string $direction): View
    {
        return view('admin.wallet-adjustment', [
            'direction' => $direction,
            'requestId' => Str::uuid()->toString(),
        ]);
    }

    public function store(Request $request, string $direction, WalletAdjustmentService $adjustments): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'amount' => ['required', ...WalletAdjustmentService::AMOUNT_RULES],
            'request_id' => ['required', 'uuid'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'No user was found with that email address.']);
        }

        $transaction = $adjustments->adjust($user, $request->user(), $direction, (string) $data['amount'], $data['request_id']);
        $action = $direction === 'credit' ? 'credited' : 'debited';

        return redirect()->route('admin.wallet-adjustments.'.$direction)
            ->with('success', "Wallet {$action} for {$user->email}. Reference {$transaction->referenceId}.");
    }
}
