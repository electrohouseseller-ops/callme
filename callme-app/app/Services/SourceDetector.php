<?php

namespace App\Services;

class SourceDetector
{
    /** Works out TikTok / Facebook / Instagram / Other from UTM parameters and click IDs. */
    public static function detect(array $data): string
    {
        $utm = strtolower(trim(($data['utm_source'] ?? '').' '.($data['utm_medium'] ?? '').' '.($data['utm_campaign'] ?? '')));

        if (! empty($data['ttclid']) || str_contains($utm, 'tiktok') || preg_match('/\btt\b/', $utm)) {
            return 'tiktok';
        }
        if (str_contains($utm, 'instagram') || preg_match('/\big\b/', $utm)) {
            return 'instagram';
        }
        if (! empty($data['fbclid']) || preg_match('/facebook|\bfb\b|\bmeta\b/', $utm)) {
            return 'facebook';
        }

        return 'other';
    }

    public static function hasTracking(array $data): bool
    {
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'ttclid'] as $k) {
            if (! empty($data[$k])) {
                return true;
            }
        }

        return false;
    }
}
