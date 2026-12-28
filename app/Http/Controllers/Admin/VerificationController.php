<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use App\Domain\Verification\Actions\DecideIdentityCheck;
use App\Domain\Verification\DocumentStore;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class VerificationController
{
    public function index(): View
    {
        return view('admin.verifications.index', [
            'requests' => VerificationRequest::with('user')->where('status', 'pending')->oldest()->paginate(30),
        ]);
    }

    public function show(VerificationRequest $verification): View
    {
        $verification->load('user');

        return view('admin.verifications.show', [
            'check' => $verification,
            'country' => Country::find($verification->user->country_id),
        ]);
    }

    public function document(VerificationRequest $verification, string $kind, DocumentStore $store, RecordAudit $audit): Response
    {
        abort_if($verification->user_id === auth()->id(), 403);
        $path = $verification->documents[$kind] ?? null;
        $image = $path ? $store->get($path) : null;
        abort_if($image === null, 404);
        $audit('verification.document_viewed', $verification, ['kind' => $kind]);

        return response($image, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'no-store, private', 'Content-Disposition' => 'inline']);
    }

    public function decide(Request $request, VerificationRequest $verification, DecideIdentityCheck $decide): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,under_age'],
            'born_on' => ['required_if:decision,approve', 'nullable', 'date', 'before:today'],
            'expires_on' => ['nullable', 'date'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
        ]);

        match ($data['decision']) {
            'approve' => $decide->approve($verification, $request->user(), Carbon::parse($data['born_on']),
                isset($data['expires_on']) ? Carbon::parse($data['expires_on']) : null),
            'reject' => $decide->reject($verification, $request->user(), $data['reason']),
            'under_age' => $decide->rejectAsUnderAge($verification, $request->user()),
            default => abort(422),
        };

        return redirect()->route('admin.verifications.index')->with('status', 'Decision recorded and the images deleted.');
    }
}
