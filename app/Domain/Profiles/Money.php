<?php

namespace App\Domain\Profiles;

use NumberFormatter;

/** Money is stored as integer minor units; no floating point is involved. */
class Money
{
    public static function exponent(string $currency): int
    {
        $formatter = new NumberFormatter('en', NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $currency);

        return (int) $formatter->getAttribute(NumberFormatter::MAX_FRACTION_DIGITS);
    }

    /** Null when the text is not a positive amount this currency can express. */
    public static function toMinor(string $amount, string $currency): ?int
    {
        $exponent = self::exponent($currency);
        $pattern = $exponent === 0 ? '/^(\d{1,12})$/' : '/^(\d{1,12})(?:\.(\d{1,'.$exponent.'}))?$/';

        if (! preg_match($pattern, trim($amount), $parts)) {
            return null;
        }

        $minor = (int) ($parts[1].str_pad($parts[2] ?? '', $exponent, '0'));

        return $minor > 0 ? $minor : null;
    }

    public static function toDecimal(int $minor, string $currency): string
    {
        $exponent = self::exponent($currency);

        if ($exponent === 0) {
            return number_format($minor);
        }

        $digits = str_pad((string) $minor, $exponent + 1, '0', STR_PAD_LEFT);

        return number_format((int) substr($digits, 0, -$exponent)).'.'.substr($digits, -$exponent);
    }
}
