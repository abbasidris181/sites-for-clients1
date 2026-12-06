<?php

namespace App\Http\Controllers;

use App\Models\ManualFundingSubmission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ManualFundingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validateWithBag('manualFunding', [
            'funding_image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $path = $request->file('funding_image')->store('manual-funding', 'local');

        if (! $path) {
            return back()->withErrors(['funding_image' => 'The image could not be saved. Please try again.'], 'manualFunding');
        }

        try {
            ManualFundingSubmission::create([
                'user_id' => $request->user()->id,
                'email' => $request->user()->email,
                'image_path' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return back()->with('success', 'Funding image sent to the admin team.');
    }

    public function index(): View
    {
        return view('admin.manual-funding', [
            'submissions' => ManualFundingSubmission::query()->latest('id')->paginate(20),
        ]);
    }

    public function image(ManualFundingSubmission $submission): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($submission->image_path), 404);

        return $disk->response($submission->image_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
