<?php

namespace App\Helpers;

class PrivacyHelper
{
    /**
     * Samarkan NIK (mis. 3302123456780004 -> 3302********0004).
     */
    public static function maskNik(?string $nik): ?string
    {
        if ($nik === null) {
            return null;
        }

        $clean = trim($nik);
        if ($clean === '') {
            return null;
        }

        $len = mb_strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        if ($len <= 8) {
            return mb_substr($clean, 0, 2) . str_repeat('*', $len - 4) . mb_substr($clean, -2);
        }

        return mb_substr($clean, 0, 4) . str_repeat('*', $len - 8) . mb_substr($clean, -4);
    }

    /**
     * Samarkan nomor HP/WhatsApp (mis. 081234567890 -> 0812****7890).
     */
    public static function maskPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $clean = trim($phone);
        if ($clean === '') {
            return null;
        }

        $len = mb_strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        if ($len <= 8) {
            return mb_substr($clean, 0, 2) . str_repeat('*', $len - 4) . mb_substr($clean, -2);
        }

        return mb_substr($clean, 0, 4) . str_repeat('*', $len - 8) . mb_substr($clean, -4);
    }
}
