<?php

namespace App\Support;

use Normalizer;

/**
 * Produces the comparison key stored in categories/tags.normalized_name
 * (BR-022). Two names are "the same" exactly when their keys are equal; the
 * database enforces that with a binary-collated unique index.
 *
 * Deliberately conservative: only presentation differences are folded.
 *  - Unicode compatibility forms (NFKC), letter case, surrounding/duplicate spaces
 *  - Tatweel and Arabic diacritics (harakat), which are decoration
 *  - Alef variants (أ إ آ ٱ -> ا) and Alef Maqsura (ى -> ي)
 * Letters that carry meaning (e.g. ة vs ه) are left untouched.
 */
final class TaxonomyNormalizer
{
    /**
     * The display form: trimmed, with inner whitespace collapsed.
     */
    public static function clean(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    public static function normalize(string $name): string
    {
        $name = Normalizer::normalize($name, Normalizer::FORM_KC) ?: $name;
        $name = (string) preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u', '', $name);
        $name = strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي']);

        return mb_strtolower(self::clean($name));
    }
}
