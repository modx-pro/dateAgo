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
                /* Global cultureKey first (already context-aware in web
                 * requests); context config is only a fallback. */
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
        /* Normalize regional locales: ru-RU -> ru, uk_UA -> uk. */
        $lang = strtolower(explode('-', str_replace('_', '-', (string)$lang))[0]);

        $forms = (isset($modx) && is_object($modx) && method_exists($modx, 'fromJSON'))
            ? $modx->fromJSON($forms)
            : json_decode((string)$forms, true);
        if (!is_array($forms) || $forms === array()) {
            return '';
        }
        /* Safe form access: missing indexes fall back to [0], then to the
         * first available form, never a warning/null. */
        $first = reset($forms);
        $form0 = isset($forms[0]) ? $forms[0] : $first;
        $form1 = isset($forms[1]) ? $forms[1] : $form0;
        $form2 = isset($forms[2]) ? $forms[2] : $form0;

        if ($lang == 'ru' || $lang == 'uk') {
            $mod100 = $count % 100;
            switch ($count % 10) {
                case 1:
                    $text = ($mod100 == 11) ? $form2 : $form0;
                    break;
                case 2:
                case 3:
                case 4:
                    $text = ($mod100 > 10 && $mod100 < 20) ? $form2 : $form1;
                    break;
                case 5:
                case 6:
                case 7:
                case 8:
                case 9:
                case 0:
                default: $text = $form2;
            }
        }
        else {
            $text = ($count == 1) ? $form0 : $form1;
        }
        return $text;
    }
}
