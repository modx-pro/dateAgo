<?php
/**
 * Formats date to "10 minutes ago" or "Yesterday in 22:10"
 * This algorithm taken from https://github.com/livestreet/livestreet/blob/7a6039b21c32649803c5d76a2ff1809e4b1aaea6/engine/modules/viewer/plugs/function.date_format.php
 *
 * @var array $scriptProperties
 * @var string $input Date to format
 */
$defaults = array(
    'dateFormat' => 'd F Y, H:i',
    'dateNow' => 10,
    'dateDay' => 'day H:i',
    'dateMinutes' => 59,
    'dateHours' => 10,
    'dateDays' => 0,
    'dateWeeks' => 0,
    'future' => 0,
    'timezone' => '',
    'wrapTime' => 0,
    'intl' => 0,
    'onInvalid' => '',
    'current' => null,
);
if (!isset($scriptProperties) || !is_array($scriptProperties)) {
    $scriptProperties = array();
}
if (isset($options) && is_array($options)) {
    /* Fenom/pdoTools calls may pass options as a PHP array, not JSON. */
    $scriptProperties = array_merge($scriptProperties, $options);
} elseif (!empty($options) && is_string($options)) {
    $decodedOptions = $modx->fromJSON($options);
    if (is_array($decodedOptions)) {
        $scriptProperties = array_merge($scriptProperties, $decodedOptions);
    }
}
/* snake_case aliases for the camelCase properties */
$aliases = array(
    'date_format' => 'dateFormat',
    'date_now' => 'dateNow',
    'date_day' => 'dateDay',
    'date_minutes' => 'dateMinutes',
    'date_hours' => 'dateHours',
    'date_days' => 'dateDays',
    'date_weeks' => 'dateWeeks',
);
foreach ($aliases as $alias => $canonical) {
    /* MODX always injects DB default properties, so the canonical key is
     * always set — an explicitly passed alias must win over it (#48). */
    if (isset($scriptProperties[$alias])) {
        $scriptProperties[$canonical] = $scriptProperties[$alias];
    }
}
$scriptProperties = array_merge($defaults, $scriptProperties);

if (!isset($input) || $input === null || $input === '' || !is_scalar($input)) {
    return '';
}
$rawInput = $input;
$input = trim((string)$input);
if ($input === '') {
    return '';
}

$date = is_numeric($input)
    ? (int)floatval($input)
    : strtotime($input);
if ($date === false) {
    $onInvalid = is_string($scriptProperties['onInvalid']) ? $scriptProperties['onInvalid'] : '';

    return ($onInvalid === 'input') ? (string)$rawInput : '';
}

$corePath = $modx->getOption('core_path', null, MODX_CORE_PATH);
require_once($corePath . 'components/dateago/include/declension.php');

/* Culture: context first (spec #28), then the global cultureKey. In a web
 * request the global option already reflects the context; the explicit
 * resolution matters for API/CLI embedding with a different context. */
$culture = null;
if (!empty($modx->context) && is_object($modx->context) && method_exists($modx->context, 'getOption')) {
    $contextCulture = $modx->context->getOption('cultureKey', null, null);
    if (is_string($contextCulture) && $contextCulture !== '') {
        $culture = $contextCulture;
    }
}
$globalCulture = $modx->getOption('cultureKey', null, 'en');
if ($culture === null) {
    $culture = (is_string($globalCulture) && $globalCulture !== '') ? $globalCulture : 'en';
}
/* Regional cultureKeys (ru-RU, uk_UA) have no lexicon files of their own
 * and MODX would silently fall back to English entries for them: phrase
 * lookup uses the base language (#49). intl keeps the full locale and
 * declension() normalizes on its own. */
$lexCulture = strtolower(explode('-', str_replace('_', '-', (string)$culture))[0]);
$modx->lexicon->load('dateago:default');
if ($lexCulture !== (string)$globalCulture) {
    $modx->lexicon->load($lexCulture . ':dateago:default');
}
/* Lexicon lookup in the resolved base culture (process() exists on MODX 2 and 3). */
$lex = static function ($key, $params = array()) use ($modx, $lexCulture) {
    if (is_object($modx->lexicon) && method_exists($modx->lexicon, 'process')) {
        return $modx->lexicon->process($key, (array)$params, $lexCulture);
    }

    return $modx->lexicon($key, $params);
};

$currentRaw = $scriptProperties['current'];
if ($currentRaw !== null && $currentRaw !== '' && is_numeric($currentRaw)) {
    /* 0 is a valid reference timestamp (Unix epoch), not "empty". */
    $current = (int)floatval($currentRaw);
} elseif (is_string($currentRaw) && trim($currentRaw) !== '') {
    $parsedCurrent = strtotime($currentRaw);
    if ($parsedCurrent !== false) {
        $current = $parsedCurrent;
    } else {
        if (method_exists($modx, 'log')) {
            /* ERROR level on purpose: the default log_level=1 hides WARN (#50). */
            $modx->log(modX::LOG_LEVEL_ERROR, '[dateAgo] Invalid current value "' . $currentRaw . '", falling back to current time');
        }
        $current = time();
    }
} else {
    $current = time();
}
$dateFormat = is_string($scriptProperties['dateFormat']) ? $scriptProperties['dateFormat'] : $defaults['dateFormat'];
$dateDayFormat = is_string($scriptProperties['dateDay']) ? $scriptProperties['dateDay'] : $defaults['dateDay'];
$delta = $current - $date;

/* Display timezone (empty/invalid = server timezone) */
$timezone = null;
if (is_string($scriptProperties['timezone']) && trim($scriptProperties['timezone']) !== '') {
    try {
        $timezone = new DateTimeZone(trim($scriptProperties['timezone']));
    } catch (Exception $e) {
        $timezone = null;
    }
}
if ($timezone === null) {
    $timezone = new DateTimeZone(date_default_timezone_get());
}
$dtDate = (new DateTimeImmutable('@' . $date))->setTimezone($timezone);
$dtCurrent = (new DateTimeImmutable('@' . $current))->setTimezone($timezone);

/* Optional <time datetime="..."> wrapper around the human-readable text */
$wrap = static function ($text) use ($scriptProperties, $dtDate) {
    if (empty($scriptProperties['wrapTime'])) {
        return $text;
    }

    return '<time datetime="' . $dtDate->format('c') . '">' . $text . '</time>';
};

$dateNow = (int)$scriptProperties['dateNow'];
/* One table drives both directions: divisor, window property, lexicon keys. */
$units = array(
    array('div' => 60, 'win' => 'dateMinutes', 'key' => 'da_minutes', 'less' => 'da_minutes_less',
        'futureKey' => 'da_minutes_future', 'futureLess' => 'da_minutes_less_future', 'ph' => 'minutes'),
    array('div' => 3600, 'win' => 'dateHours', 'key' => 'da_hours', 'less' => 'da_hours_less',
        'futureKey' => 'da_hours_future', 'futureLess' => 'da_hours_less_future', 'ph' => 'hours'),
    array('div' => 86400, 'win' => 'dateDays', 'key' => 'da_days', 'less' => 'da_days_less',
        'futureKey' => 'da_days_future', 'futureLess' => 'da_days_less_future', 'ph' => 'days'),
    array('div' => 604800, 'win' => 'dateWeeks', 'key' => 'da_weeks', 'less' => 'da_weeks_less',
        'futureKey' => 'da_weeks_future', 'futureLess' => 'da_weeks_less_future', 'ph' => 'weeks'),
);

if ($delta >= 0) {
    if ($dateNow > 0 && $delta < $dateNow) {
        return $wrap($lex('da_now'));
    }
    foreach ($units as $unit) {
        $window = (int)$scriptProperties[$unit['win']];
        if ($window <= 0) {
            continue;
        }
        $value = (int)round($delta / $unit['div']);
        if ($value < $window) {
            return $wrap($value > 0
                ? declension($value, $lex($unit['key'], array($unit['ph'] => $value)), $culture)
                : $lex($unit['less']));
        }
    }
} elseif ($delta < 0 && !empty($scriptProperties['future'])) {
    $futureDelta = -$delta;
    if ($dateNow > 0 && $futureDelta < $dateNow) {
        return $wrap($lex('da_now'));
    }
    foreach ($units as $unit) {
        $window = (int)$scriptProperties[$unit['win']];
        if ($window <= 0) {
            continue;
        }
        $value = (int)round($futureDelta / $unit['div']);
        if ($value < $window) {
            return $wrap($value > 0
                ? declension($value, $lex($unit['futureKey'], array($unit['ph'] => $value)), $culture)
                : $lex($unit['futureLess']));
        }
    }
}

/* Escape ASCII letters so words survive date() format processing */
$escapeFormatWord = static function ($word) {
    return preg_replace_callback('/[A-Za-z]/', static function ($m) {
        return '\\' . $m[0];
    }, (string)$word);
};

if (!empty($dateDayFormat)) {
    $dayName = null;
    $dateDayString = $dtDate->format('Y-m-d');
    $todayString = $dtCurrent->format('Y-m-d');
    $yesterdayString = $dtCurrent->modify('-1 day')->format('Y-m-d');
    $tomorrowString = $dtCurrent->modify('+1 day')->format('Y-m-d');
    if ($dateDayString === $todayString) {
        $dayName = $lex('da_today');
    } elseif ($dateDayString === $yesterdayString) {
        $dayName = $lex('da_yesterday');
    } elseif ($dateDayString === $tomorrowString) {
        $dayName = $lex('da_tomorrow');
    }
    if ($dayName !== null && $dayName !== '') {
        $format = str_replace('day', $escapeFormatWord($dayName), $dateDayFormat);

        return $wrap($dtDate->format($format));
    }
}

$month = '';
if (!empty($scriptProperties['intl']) && class_exists('IntlDateFormatter')) {
    /* MODX cultureKeys are not always ICU locales (kz -> kk, ua -> uk);
     * without the mapping older PHP/ICU silently formats the root locale. */
    $icuLocale = $culture;
    if ($culture === 'kz') {
        $icuLocale = 'kk';
    } elseif ($culture === 'ua') {
        $icuLocale = 'uk';
    }
    try {
        $formatter = new IntlDateFormatter($icuLocale, IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, null, 'MMMM');
        $intlMonth = $formatter->format($dtDate->getTimestamp());
        if (is_string($intlMonth) && $intlMonth !== '') {
            $month = $intlMonth;
        }
    } catch (Throwable $e) {
        $month = '';
    }
}
if ($month === '') {
    $monthArr = $modx->fromJSON($lex('da_months'));
    if (!is_array($monthArr) || count($monthArr) < 12) {
        $monthArr = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
    }
    $monthIndex = (int)$dtDate->format('n') - 1;
    $month = isset($monthArr[$monthIndex]) ? (string)$monthArr[$monthIndex] : '';
}
$escapedMonth = $escapeFormatWord($month);

$format = preg_replace_callback('~(?<!\\\\)F~', static function () use ($escapedMonth) {
    return $escapedMonth;
}, $dateFormat);
if ($format === null) {
    $format = $dateFormat;
}

return $wrap($dtDate->format($format));
