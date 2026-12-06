<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Services\WalletAdjustmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class UserController extends Controller
{
    public function userCheck($superAdminOnly = false)
    {
        $role = Auth::user()->role;
        if ($superAdminOnly) {
            if ($role != 'super_admin') {
                abort(403, 'Unauthorized');
            }
        } else {
            if (!in_array($role, ['super_admin', 'admin'])) {
                abort(403, 'Unauthorized');
            }
        }
    }
    public function index(Request $request)
    {

        $this->userCheck();

        $query = User::query();

        if (Auth::user()->role == 'admin') {
            $query->where('role', '!=', 'super_admin');
        }

        $allUsers = User::count();
        $active = User::where('is_active', true)->count();
        $notActive = User::where('is_active', false)->count();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%")
                    ->orWhere('role', 'like', "%$search%")
                    ->orWhere('phone_number', 'like', "%$search%");
            });
        }

        $perPage = $request->input('per_page', 10);
        $users = $query->paginate($perPage)->withQueryString();

        return view('admin.users.index', compact('users', 'allUsers', 'active', 'notActive'));
    }

    public function show(User $user)
    {
        $this->userCheck();

        if (Auth::user()->role == 'admin' && $user->role == 'super_admin') {
            abort(403, 'Unauthorized');
        }

        $transactions = Transaction::where('user_id', $user->id)->latest()->limit(10)->get();

        return view('admin.users.show', compact('user', 'transactions'));
    }

    public function edit(User $user)
    {
        $this->userCheck(true);
        return view('admin.users.edit', compact('user'));
    }

    public function activate(User $user)
    {
        $this->userCheck();

        if (Auth::user()->role == 'admin' && $user->role == 'super_admin') {
            abort(403, 'Unauthorized');
        }

        // Prevent self-deactivation
        if (Auth::id() == $user->id && $user->is_active) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        return back()->with('success', 'User activation status updated.');
    }

    public function verifyEmail(User $user)
    {
        $this->userCheck();
        abort_if(Auth::user()->role === 'admin' && $user->role !== 'user', 403);

        $updated = User::whereKey($user->id)->where('email', $user->email)
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        if ($updated) {
            Log::info('Email verification overridden by administrator.', [
                'admin_id' => Auth::id(),
                'user_id' => $user->id,
            ]);
        }

        return back()->with('success', 'Email address marked as verified.');
    }

    public function update(Request $request, User $user, WalletAdjustmentService $adjustments)
    {
        $this->userCheck(true);

        $request->validate([
            'name' => 'nullable|string',
            'phone_number' => 'nullable|string',
            'email' => 'nullable|email',
            'role' => 'nullable|in:user,admin,super_admin',
            'wallet_balance' => ['nullable', ...WalletAdjustmentService::AMOUNT_RULES],
            // 'profile_pic' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if (!is_null($request->wallet_balance)) {
            $request->validate([
                'topup_type' => 'required|numeric|in:1,2',
            ]);
        }

        $updateData = $request->only([
            'name',
            'phone_number',
            'email',
        ]);

        if (Auth::user()->role == 'super_admin') {
            $updateData['role'] = $request->role;
        }

        $user->fill($updateData);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Convert image to base64 if uploaded
        if ($request->hasFile('profile_pic')) {
            $image = $request->file('profile_pic');
            $base64Image = base64_encode(file_get_contents($image->getRealPath()));
            $user->profile_pic = $base64Image;
        }

        DB::transaction(function () use ($request, $user, $adjustments) {
            $user->save();

            if ($request->filled('wallet_balance')) {
                $direction = (int) $request->topup_type === 1 ? 'credit' : 'debit';
                $adjustments->adjust($user, $request->user(), $direction, (string) $request->wallet_balance);
            }
        });

        return redirect()->route('admin.user.edit', compact('user'))->with('success', 'User updated successfully.');
    }
}
