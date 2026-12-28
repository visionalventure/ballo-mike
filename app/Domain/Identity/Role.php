<?php

namespace App\Domain\Identity;

/** A visitor is an unauthenticated request and therefore has no role. */
enum Role: string
{
    case RegisteredUser = 'registered_user';
    case ListingOwner = 'listing_owner';
    case AgencyOwner = 'agency_owner';
    case AgencyManager = 'agency_manager';
    case Moderator = 'moderator';
    case VerificationSpecialist = 'verification_specialist';
    case FinanceAdmin = 'finance_admin';
    case SuperAdmin = 'super_admin';

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::Moderator => [Permission::AdminAccess, Permission::ModerateListings],
            self::VerificationSpecialist => [Permission::AdminAccess, Permission::ReviewVerifications],
            self::FinanceAdmin => [Permission::AdminAccess],
            default => [],
        };
    }
}
