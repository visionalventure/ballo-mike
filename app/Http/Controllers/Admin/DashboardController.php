<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\User;
use App\Domain\Locations\Models\Country;
use App\Domain\Media\Models\Media;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Profiles\ProfileStatus;
use App\Domain\Safety\Models\Report;
use App\Domain\Verification\Models\VerificationRequest;
use Illuminate\Contracts\View\View;

class DashboardController
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Users' => User::count(),
                'New in 7 days' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'Countries entered' => Country::count(),
                'Countries open' => Country::query()->available()->count(),
                'Identity checks waiting' => VerificationRequest::where('status', 'pending')->count(),
                'Listings with open reports' => Report::whereNull('resolved_at')->distinct()->count('profile_id'),
                'Photos awaiting review' => Media::where('status', 'pending')->count(),
                'Listings awaiting review' => Profile::where('status', ProfileStatus::PendingReview)->count(),
                'Listings published' => Profile::query()->visibleToPublic()->count(),
                'Listings suspended' => Profile::where('status', ProfileStatus::Suspended)->count(),
            ],
        ]);
    }

    public function audit(): View
    {
        return view('admin.audit', ['entries' => AuditLog::query()->latest('created_at')->latest('id')->paginate(50)]);
    }
}
