<?php

namespace App\Http\Controllers\Account;

use App\Domain\Verification\Actions\SubmitIdentityCheck;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController
{
    public function show(Request $request): View
    {
        return view('account.verification', [
            'latest' => VerificationRequest::where('user_id', $request->user()->id)->latest()->first(),
            'approved' => $request->user()->isApproved(),
        ]);
    }

    public function store(Request $request, SubmitIdentityCheck $submit): RedirectResponse
    {
        // Size limits also bound the memory needed to redraw the picture.
        $picture = ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('verification.max_kilobytes'), 'dimensions:max_width=6000,max_height=6000'];
        $data = $request->validate([
            'id_front' => ['required', ...$picture],
            'id_back' => ['nullable', ...$picture],
            'photo_with_id' => [config('verification.require_photo_with_id') ? 'required' : 'nullable', ...$picture],
            'consent' => ['accepted'],
        ]);
        unset($data['consent']);

        $submit($request->user(), array_filter($data));

        return redirect()->route('account.verification')->with('status', 'Sent. We will email you once it has been checked.');
    }
}
