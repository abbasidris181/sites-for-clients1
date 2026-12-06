<?php

namespace App\Http\Repositories;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class WalletRepository
{
    public function createWalletAccount($loginUserId): void
    {
        DB::transaction(function () use ($loginUserId) {
            $user = User::whereKey($loginUserId)->lockForUpdate()->first();

            if ($user && ! $user->wallet_is_created) {
                Wallet::firstOrCreate(['user_id' => $user->id]);
                $user->update(['wallet_is_created' => true]);
            }
        }, 3);
    }
}
