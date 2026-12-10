<?php

namespace App\Services;

use App\Models\Setting;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class PhoneNormalizer
{
    /**
     * Returns the number in international format (+212612345678), or null when it is not a valid mobile/fixed number.
     */
    public static function normalize(?string $raw, ?string $country = null): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $country = strtoupper($country ?: (string) Setting::get('default_country', 'MA'));
        // Keep digits and a leading plus; turn a leading 00 into +.
        $clean = preg_replace('/[^\d+]/', '', $raw);
        if (str_starts_with($clean, '00')) {
            $clean = '+'.substr($clean, 2);
        }
        $util = PhoneNumberUtil::getInstance();
        try {
            $number = $util->parse($clean, $country);
        } catch (NumberParseException) {
            return null;
        }
        if (! $util->isValidNumber($number)) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    }
}
