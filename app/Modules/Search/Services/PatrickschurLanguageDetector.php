<?php

namespace App\Modules\Search\Services;

use LanguageDetection\Language;

class PatrickschurLanguageDetector implements LanguageDetectorInterface
{
    private const MIN_WORD_COUNT = 1;

    private const MIN_CONFIDENCE = 0.45;

    private Language $detector;

    public function __construct()
    {
        $this->detector = new Language;
    }

    /**
     * Returns ISO 639-1 code only when confident the text is English.
     * Returns null for short queries, non-ASCII text, or low-confidence results —
     * those fall through to the LLM for reliable combined detect+translate.
     *
     * Note: the n-gram library is unreliable for short search queries (< 4 words)
     * and for ASCII text that contains foreign proper nouns or tech terms.
     * We only use it as a cheap short-circuit for clearly English queries.
     */
    public function detect(string $text): ?string
    {
        if (str_word_count($text) < self::MIN_WORD_COUNT) {
            return null;
        }

        // Non-ASCII text is definitely not English — skip library, let LLM handle it.
        if (! mb_check_encoding($text, 'ASCII')) {
            return null;
        }

        $results = $this->detector->detect($text)->bestResults()->close();

        if (empty($results)) {
            return null;
        }

        $topLang = array_key_first($results);
        $confidence = $results[$topLang];

        if ($topLang === 'en' && $confidence >= self::MIN_CONFIDENCE) {
            return 'en';
        }

        return null;
    }
}
