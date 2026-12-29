<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Notifications\DecisionNotice;
use App\Domain\Profiles\Actions\TransitionProfile;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController
{
    public function index(Request $request): View
    {
        $status = ProfileStatus::tryFrom($request->string('status')->toString()) ?? ProfileStatus::PendingReview;

        return view('admin.reviews.index', [
            'status' => $status,
            'listings' => Profile::with(['country', 'owner'])->where('status', $status)->oldest('updated_at')->paginate(30)->withQueryString(),
            'agencies' => Agency::with('country')->whereIn('status', ['pending_review', 'suspended'])->oldest('updated_at')->get(),
        ]);
    }

    public function show(Profile $profile): View
    {
        return view('admin.reviews.show', [
            'profile' => $profile->load(['country', 'owner', 'agency', 'gender', 'cities', 'services', 'rates', 'history']),
            'missing' => $profile->missingVerifications(),
        ]);
    }

    public function decide(Request $request, Profile $profile, TransitionProfile $transition): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', Rule::in(['approved', 'rejected', 'suspended', 'pending_review'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:to,rejected,suspended'],
            'version' => ['required', 'integer'],
        ]);
        $to = ProfileStatus::from($data['to']);
        abort_if($to === ProfileStatus::PendingReview && $profile->status !== ProfileStatus::Suspended, 403);
        abort_if($profile->owner_id === $request->user()->id, 403, 'You cannot moderate your own listing.');

        $transition($profile, $to, $request->user(), $data['reason'] ?? null, (int) $data['version']);

        return redirect()->route('admin.reviews.index')->with('status', 'Decision recorded.');
    }

    public function decideAgency(Request $request, Agency $agency, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', Rule::in(['approved', 'rejected', 'suspended'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:to,rejected,suspended'],
            'version' => ['required', 'integer'],
        ]);
        abort_if($agency->members()->where('users.id', $request->user()->id)->exists(), 403, 'You cannot moderate your own agency.');

        DB::transaction(function () use ($agency, $data, $audit) {
            $locked = Agency::query()->lockForUpdate()->findOrFail($agency->id);

            if ($locked->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['status' => 'This agency changed after you opened the queue. Look again.']);
            }

            $locked->forceFill(['status' => $data['to'], 'status_reason' => $data['to'] === 'approved' ? null : $data['reason']])->save();
            $audit('agency.'.$data['to'], $locked);
            Notification::send($locked->members, new DecisionNotice(match ($data['to']) {
                'approved' => 'Your agency was approved',
                'rejected' => 'Your agency was not approved',
                default => 'Your agency was suspended',
            }, route('account.agency')));
        });

        return back()->with('status', 'Decision recorded.');
    }
}
