<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $kycPending = $user->role !== 'super_admin'
            && ($user->kyc_status === 'Pending' || $request->session()->get('kyc_pending', false));

        return view('user.dashboard', compact('kycPending'));
    }
}
