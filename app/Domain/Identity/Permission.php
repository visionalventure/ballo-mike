<?php

namespace App\Domain\Identity;

/** Only permissions that guard something that exists. Later phases add their own. */
enum Permission: string
{
    case AdminAccess = 'admin.access';
    case ManageCountries = 'countries.manage';
    case ManageCategories = 'categories.manage';
    case ViewAudit = 'audit.view';
    case ViewHorizon = 'horizon.view';
}
