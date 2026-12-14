<?php
/*
 * Declension of words
 * This algorithm taken from https://github.com/livestreet/livestreet/blob/eca10c0186c8174b774a2125d8af3760e1c34825/engine/modules/viewer/plugs/modifier.declension.php
 *
 * @param int $count
 * @param string $forms
 * @param string $lang
 *
 * @return string
 * */
if (!function_exists('declension')) {
    function declension($count, $forms, $lang = null) {
        global $modx;
        $count = (int)$count;
        if (empty($lang)) {
            $lang = 'en';
            if (isset($modx) && is_object($modx)) {
                /* Global cultureKey first: in a web request it already reflects
                 * the current context; the context config is only a fallback
                 * (e.g. CLI runs initialized without a culture). */
                if (method_exists($modx, 'getOption')) {
                    $globalLang = $modx->getOption('cultureKey', null, null);
                    if (!empty($globalLang)) {
                        $lang = $globalLang;
                    }
                }
                if ($lang === 'en' && !empty($modx->context) && is_object($modx->context) && method_exists($modx->context, 'getOption')) {
                    $contextLang = $modx->context->getOption('cultureKey', null, null);
                    if (!empty($contextLang)) {
                        $lang = $contextLang;
                    }
                }
            }
        }
        $forms = (isset($modx) && is_object($modx) && method_exists($modx, 'fromJSON'))
            ? $modx->fromJSON($forms)
            : json_decode((string)$forms, true);
        if (!is_array($forms) || $forms === array()) {
            return isset($forms) && is_string($forms) ? $forms : '';
        }

        if ($lang == 'ru' || $lang == 'uk') {
            $mod100 = $count % 100;
            switch ($count % 10) {
                case 1:
                    if ($mod100 == 11) {$text = isset($forms[2]) ? $forms[2] : $forms[0];}
                    else {$text = $forms[0];}
                    break;
                case 2:
                case 3:
                case 4:
                    if (($mod100 > 10) && ($mod100 < 20)) {$text = isset($forms[2]) ? $forms[2] : $forms[1];}
                    else {$text = isset($forms[1]) ? $forms[1] : $forms[0];}
                    break;
                case 5:
                case 6:
                case 7:
                case 8:
                case 9:
                case 0:
                default: $text = isset($forms[2]) ? $forms[2] : $forms[0];
            }
        }
        else {
            if ($count == 1) {
                $text = $forms[0];
            }
            else {
                $text = isset($forms[1]) ? $forms[1] : $forms[0];
            }
        }
        return $text;
    }
}
