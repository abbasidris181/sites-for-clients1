<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class WalletController extends Controller
{
    public function index(): View
    {
        return view('user.wallet');
    }
}
