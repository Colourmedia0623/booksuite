<?php

namespace App\Translation;

use App\Support\Langs;
use Illuminate\Translation\Translator;

/** Laravel's translator, with changed wording (venue, then everyone) checked before the language files. */
class PhraseTranslator extends Translator
{
    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $locale = $locale ?: $this->locale;
        if (is_string($key) && $key !== '' && ($o = Langs::override($key, $locale)) !== null) {
            return $this->makeReplacements($o, $replace);
        }
        return parent::get($key, $replace, $locale, $fallback);
    }
}
