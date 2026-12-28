<?php

namespace App\Domain\Identity;

/** What someone said they came to do. It shapes sign-up only; it grants nothing. */
enum AccountType: string
{
    case Profile = 'profile';
    case Agency = 'agency';
    case Browse = 'browse';
}
