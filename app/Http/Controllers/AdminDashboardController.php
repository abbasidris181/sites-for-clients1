<?php

namespace App\Http\Controllers;

use App\Models\IpeRequest;
use App\Models\NinValidation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        if ($request->user()->role !== 'super_admin') {
            return view('admin.dashboard');
        }

        $totalRevenue = Transaction::where('status', 'Approved')->sum(DB::raw('CAST(amount AS DECIMAL(15,2))'));

        $totalUsers = User::count();

        $approvedToday = DB::table('transactions')
            ->where('status', 'Approved')
            ->whereIn('service_type', ['Wallet Topup', 'Admin Top Up'])
            ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->selectRaw('SUM(CAST(amount AS DECIMAL(15,2))) as total')
            ->value('total');

        $validationPending = NinValidation::whereIn('status', ['Pending', 'In-Progress'])
            ->whereNull('tag')->count();

        $totalWalletBalance = DB::table('wallets')->selectRaw('SUM(balance) as total')->value('total');
        $ipePending = IpeRequest::whereIn('resp_code', ['100', '101'])->count();

        $metrics = [
            [
                'title' => 'Total Revenue',
                'value' => '₦'.number_format($totalRevenue, 2),
                'icon' => 'bi-cash-stack',
                'bg' => 'success',
                'href' => 'admin.transactions',
            ],
            [
                'title' => 'Total Wallet Balance',
                'value' => '₦'.number_format($totalWalletBalance ?? 0, 2),
                'icon' => 'bi-wallet2',
                'bg' => 'warning',
                'href' => 'admin.transactions',
            ],
            [
                'title' => 'Funding Today',
                'value' => '₦'.number_format($approvedToday ?? 0, 2),
                'icon' => 'bi-wallet2',
                'bg' => 'primary',
                'href' => 'admin.transactions',
            ],

            [
                'title' => 'Total Users',
                'value' => number_format($totalUsers),
                'icon' => 'bi-people-fill',
                'bg' => 'danger',
                'href' => 'admin.users.index',
            ],

            [
                'title' => 'IPE Clearance',
                'value' => number_format($ipePending),
                'icon' => 'bi-check2-circle',
                'bg' => 'primary',
                'href' => 'admin.ipe.index',
            ],
            [
                'title' => 'NIN Validation',
                'value' => number_format($validationPending),
                'icon' => 'bi-check2-circle',
                'bg' => 'info',
                'href' => 'admin.nin.services.list',
            ],
        ];

        $depositChartData = [
            'Funding' => (float) $approvedToday,
            'Expenses' => (float) DB::table('transactions')
                ->where('status', 'Approved')
                ->whereNotIn('service_type', ['Wallet Topup', 'Admin Top Up'])
                ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
                ->selectRaw('SUM(CAST(amount AS DECIMAL(15,2))) as total')
                ->value('total'),
        ];

        $topFunders = DB::table('transactions as t')
            ->join('users as u', 't.user_id', '=', 'u.id')
            ->where('t.status', 'Approved')
            ->whereIn('t.service_type', ['Wallet Topup', 'Admin Top Up'])
            ->whereBetween('t.created_at', [now()->startOfDay(), now()->endOfDay()])
            ->select(
                'u.name',
                'u.email',
                DB::raw('SUM(CAST(t.amount AS DECIMAL(15,2))) as total_funding')
            )
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderByDesc('total_funding')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('metrics', 'depositChartData', 'topFunders'));
    }
}
