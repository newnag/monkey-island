<?php

namespace App\Support;

/**
 * Neutralizes CSV / Excel formula injection payloads (DDE / macro formulas).
 *
 * Spreadsheet applications interpret cells starting with =, +, -, @, tab, or CR
 * as formulas. Prefixing with a single quote on export and stripping dangerous
 * leading formula triggers on import prevents spreadsheet execution.
 */
class SpreadsheetSanitizer
{
    private const DANGEROUS_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Sanitize a string before exporting it into Excel / CSV.
     */
    public static function sanitizeForExport(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $trimmed = ltrim($text, " \n");
        if ($trimmed !== '' && in_array($trimmed[0], self::DANGEROUS_PREFIXES, true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Sanitize an imported cell value so stored question text never begins with
     * an active spreadsheet formula prefix.
     */
    public static function sanitizeForImport(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = trim((string) $value);
        while ($text !== '' && in_array($text[0], self::DANGEROUS_PREFIXES, true)) {
            $text = ltrim(substr($text, 1));
        }

        return $text;
    }
}
