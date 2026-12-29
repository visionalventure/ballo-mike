<?php

namespace App\Domain\Identity;

/** Only permissions that guard something that exists. Later phases add their own. */
enum Permission: string
{
    case AdminAccess = 'admin.access';
    case ManageCountries = 'countries.manage';
    case ManageCategories = 'categories.manage';
    case ViewAudit = 'audit.view';
    case ModerateListings = 'listings.moderate';
    case ManagePlaces = 'places.manage';
    case ManagePages = 'pages.manage';
    case ReviewVerifications = 'verifications.review';
    case ViewHorizon = 'horizon.view';
    case ManageTiers = 'tiers.manage';
    case ManageTeam = 'team.manage';
}
