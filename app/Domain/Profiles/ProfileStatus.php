<?php

namespace App\Domain\Profiles;

enum ProfileStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Published = 'published';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Archived = 'archived';
    case Expired = 'expired';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /**
     * Every permitted move and who may make it. Anything not listed is refused.
     * "owner" is the listed person, "agency" a manager of the affiliated agency.
     *
     * @return array<string, list<string>> target status => actors
     */
    public function transitions(): array
    {
        $both = ['owner', 'agency'];

        return match ($this) {
            self::Draft => ['pending_review' => $both, 'archived' => ['owner'], 'suspended' => ['moderator']],
            self::PendingReview => ['approved' => ['moderator'], 'rejected' => ['moderator'], 'draft' => $both, 'suspended' => ['moderator']],
            self::Rejected => ['pending_review' => $both, 'archived' => ['owner'], 'suspended' => ['moderator']],
            // Only the listed person can put their own listing in front of the public.
            self::Approved => ['published' => ['owner'], 'pending_review' => $both, 'archived' => ['owner'], 'suspended' => ['moderator']],
            self::Published => ['approved' => $both, 'pending_review' => $both, 'archived' => ['owner'], 'suspended' => ['moderator'], 'expired' => ['system']],
            self::Expired => ['pending_review' => $both, 'archived' => ['owner'], 'suspended' => ['moderator']],
            // A restored listing is reviewed again; the owner cannot archive their way out.
            self::Suspended => ['pending_review' => ['moderator']],
            self::Archived => ['draft' => ['owner']],
        };
    }

    /** Content may not change while suspended or archived. */
    public function isEditable(): bool
    {
        return ! in_array($this, [self::Suspended, self::Archived], true);
    }

    /** These have been reviewed, so any content change must be reviewed again. */
    public function editNeedsReview(): bool
    {
        return in_array($this, [self::Approved, self::Published, self::Expired], true);
    }
}
