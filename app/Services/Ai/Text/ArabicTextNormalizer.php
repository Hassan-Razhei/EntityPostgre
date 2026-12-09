<?php

namespace App\Services\Ai\Text;

class ArabicTextNormalizer
{
    /**
     * Clean invisible characters and excessive whitespace while preserving diacritics and original orthography.
     */
    public function cleanForDisplayOrEmbedding(string $text): string
    {
        // Remove zero-width & directional control characters
        $text = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $text) ?? $text;

        // Normalize line endings
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Collapse excessive spaces/tabs on each line without destroying paragraph breaks
        $text = preg_replace('/[^\S\n]+/u', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Deep Arabic normalization strictly for full-text search indexing & matching.
     */
    public function normalizeForSearch(string $text): string
    {
        $text = $this->cleanForDisplayOrEmbedding($text);

        // Remove Arabic diacritics, Quranic annotation marks, and tatweel (kashida)
        $text = preg_replace('/[\x{0610}-\x{061A}\x{0640}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text) ?? $text;

        // Normalize Alef variants, Ya/Alef Maksura, Ta Marbuta, and Hamza carriers
        $replacements = [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ى' => 'ي',
            'ة' => 'ه',
            'ؤ' => 'و',
            'ئ' => 'ي',
        ];
        $text = strtr($text, $replacements);

        // Normalize Eastern Arabic & Persian digits to Western digits
        $digits = [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ];
        $text = strtr($text, $digits);

        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
