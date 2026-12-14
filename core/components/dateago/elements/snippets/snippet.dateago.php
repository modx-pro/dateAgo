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
if (!empty($options) && is_string($options)) {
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
    if (isset($scriptProperties[$alias]) && !isset($scriptProperties[$canonical])) {
        $scriptProperties[$canonical] = $scriptProperties[$alias];
    }
}
$scriptProperties = array_merge($defaults, $scriptProperties);

if ($input === null || $input === '' || !is_scalar($input)) {
    return '';
}
$rawInput = $input;
$input = trim((string)$input);
if ($input === '') {
    return '';
}

$date = preg_match('/^\d+$/', $input)
    ? (int)$input
    : strtotime($input);
if ($date === false) {
    return ((string)$scriptProperties['onInvalid'] === 'input') ? (string)$rawInput : '';
}

$corePath = $modx->getOption('core_path', null, MODX_CORE_PATH);
require_once($corePath . 'components/dateago/include/declension.php');
$modx->lexicon->load('dateago:default');

$currentRaw = $scriptProperties['current'];
if (!empty($currentRaw) && is_numeric($currentRaw)) {
    $current = (int)$currentRaw;
} elseif (is_string($currentRaw) && trim($currentRaw) !== '') {
    $parsedCurrent = strtotime($currentRaw);
    $current = ($parsedCurrent !== false) ? $parsedCurrent : time();
} else {
    $current = time();
}
$dateFormat = (string)$scriptProperties['dateFormat'];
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
$dateMinutes = (int)$scriptProperties['dateMinutes'];
$dateHours = (int)$scriptProperties['dateHours'];
$dateDays = (int)$scriptProperties['dateDays'];
$dateWeeks = (int)$scriptProperties['dateWeeks'];

if ($delta > 0) {
    if ($dateNow > 0 && $delta < $dateNow) {
        return $wrap($modx->lexicon('da_now'));
    }

    if ($dateMinutes > 0) {
        $minutes = (int)round($delta / 60);
        if ($minutes < $dateMinutes) {
            return $wrap($minutes > 0
                ? declension($minutes, $modx->lexicon('da_minutes', array('minutes' => $minutes)))
                : $modx->lexicon('da_minutes_less'));
        }
    }

    if ($dateHours > 0) {
        $hours = (int)round($delta / 3600);
        if ($hours < $dateHours) {
            return $wrap($hours > 0
                ? declension($hours, $modx->lexicon('da_hours', array('hours' => $hours)))
                : $modx->lexicon('da_hours_less'));
        }
    }

    if ($dateDays > 0) {
        $days = (int)round($delta / 86400);
        if ($days < $dateDays) {
            return $wrap($days > 0
                ? declension($days, $modx->lexicon('da_days', array('days' => $days)))
                : $modx->lexicon('da_days_less'));
        }
    }

    if ($dateWeeks > 0) {
        $weeks = (int)round($delta / 604800);
        if ($weeks < $dateWeeks) {
            return $wrap($weeks > 0
                ? declension($weeks, $modx->lexicon('da_weeks', array('weeks' => $weeks)))
                : $modx->lexicon('da_weeks_less'));
        }
    }
} elseif ($delta < 0 && !empty($scriptProperties['future'])) {
    $futureDelta = -$delta;
    if ($dateNow > 0 && $futureDelta < $dateNow) {
        return $wrap($modx->lexicon('da_now'));
    }

    if ($dateMinutes > 0) {
        $minutes = (int)round($futureDelta / 60);
        if ($minutes < $dateMinutes) {
            return $wrap($minutes > 0
                ? declension($minutes, $modx->lexicon('da_minutes_future', array('minutes' => $minutes)))
                : $modx->lexicon('da_now'));
        }
    }

    if ($dateHours > 0) {
        $hours = (int)round($futureDelta / 3600);
        if ($hours < $dateHours) {
            return $wrap($hours > 0
                ? declension($hours, $modx->lexicon('da_hours_future', array('hours' => $hours)))
                : $modx->lexicon('da_now'));
        }
    }

    if ($dateDays > 0) {
        $days = (int)round($futureDelta / 86400);
        if ($days > 0 && $days < $dateDays) {
            return $wrap(declension($days, $modx->lexicon('da_days_future', array('days' => $days))));
        }
    }

    if ($dateWeeks > 0) {
        $weeks = (int)round($futureDelta / 604800);
        if ($weeks > 0 && $weeks < $dateWeeks) {
            return $wrap(declension($weeks, $modx->lexicon('da_weeks_future', array('weeks' => $weeks))));
        }
    }
}

/* Escape ASCII letters so words survive date() format processing */
$escapeFormatWord = static function ($word) {
    return preg_replace_callback('/[A-Za-z]/', static function ($m) {
        return '\\' . $m[0];
    }, (string)$word);
};

if (!empty($scriptProperties['dateDay'])) {
    $dayName = null;
    $dateDayString = $dtDate->format('Y-m-d');
    if ($dateDayString === $dtCurrent->format('Y-m-d')) {
        $dayName = $modx->lexicon('da_today');
    } elseif ($dateDayString === $dtCurrent->modify('-1 day')->format('Y-m-d')) {
        $dayName = $modx->lexicon('da_yesterday');
    } elseif ($dateDayString === $dtCurrent->modify('+1 day')->format('Y-m-d')) {
        $dayName = $modx->lexicon('da_tomorrow');
    }
    if ($dayName !== null && $dayName !== '') {
        $format = str_replace('day', $escapeFormatWord($dayName), (string)$scriptProperties['dateDay']);

        return $wrap($dtDate->format($format));
    }
}

$month = '';
if (!empty($scriptProperties['intl']) && class_exists('IntlDateFormatter')) {
    $culture = $modx->getOption('cultureKey', null, 'en');
    $formatter = new IntlDateFormatter($culture, IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, null, 'MMMM');
    $intlMonth = $formatter->format($dtDate->getTimestamp());
    if (is_string($intlMonth) && $intlMonth !== '') {
        $month = $intlMonth;
    }
}
if ($month === '') {
    $monthArr = $modx->fromJSON($modx->lexicon('da_months'));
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
