<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Throwable;

class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail() || ! SiteSetting::requiresEmailVerification()) {
            return redirect()->route('user.dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->intended(route('user.dashboard'))->with('success', 'Email address verified.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail() || ! SiteSetting::requiresEmailVerification()) {
            return redirect()->route('user.dashboard');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'The verification link could not be sent. Please try again.');
        }

        return back()->with('success', 'A new verification link was sent.');
    }
}
