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
    'current' => null,
);
if (!isset($scriptProperties) || !is_array($scriptProperties)) {
    $scriptProperties = array();
}
$scriptProperties = array_merge($defaults, $scriptProperties);

if (!empty($options) && is_string($options)) {
    $decodedOptions = $modx->fromJSON($options);
    if (is_array($decodedOptions)) {
        $scriptProperties = array_merge($scriptProperties, $decodedOptions);
    }
}

if ($input === null || $input === '' || !is_scalar($input)) {
    return '';
}
$input = trim((string)$input);
if ($input === '') {
    return '';
}

$date = preg_match('/^\d+$/', $input)
    ? (int)$input
    : strtotime($input);
if ($date === false) {
    return '';
}

$corePath = $modx->getOption('core_path', null, MODX_CORE_PATH);
require_once($corePath . 'components/dateago/include/declension.php');
$modx->lexicon->load('dateago:default');

$current = (!empty($scriptProperties['current']) && is_numeric($scriptProperties['current']))
    ? (int)$scriptProperties['current']
    : time();
$dateFormat = (string)$scriptProperties['dateFormat'];
$delta = $current - $date;

$dateNow = (int)$scriptProperties['dateNow'];
if ($dateNow > 0 && $delta > 0 && $delta < $dateNow) {
    return $modx->lexicon('da_now');
}

$dateMinutes = (int)$scriptProperties['dateMinutes'];
if ($dateMinutes > 0 && $delta > 0) {
    $minutes = (int)round($delta / 60);
    if ($minutes < $dateMinutes) {
        if ($minutes > 0) {
            return declension($minutes, $modx->lexicon('da_minutes', array('minutes' => $minutes)));
        } else {
            return $modx->lexicon('da_minutes_less');
        }
    }
}

$dateHours = (int)$scriptProperties['dateHours'];
if ($dateHours > 0 && $delta > 0) {
    $hours = (int)round($delta / 3600);
    if ($hours < $dateHours) {
        if ($hours > 0) {
            return declension($hours, $modx->lexicon('da_hours', array('hours' => $hours)));
        } else {
            return $modx->lexicon('da_hours_less');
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
    $dateDayString = date('Y-m-d', $date);
    if ($dateDayString === date('Y-m-d', $current)) {
        $dayName = $modx->lexicon('da_today');
    } elseif (strtotime('-1 day', $current) !== false
        && $dateDayString === date('Y-m-d', strtotime('-1 day', $current))) {
        $dayName = $modx->lexicon('da_yesterday');
    } elseif (strtotime('+1 day', $current) !== false
        && $dateDayString === date('Y-m-d', strtotime('+1 day', $current))) {
        $dayName = $modx->lexicon('da_tomorrow');
    }
    if ($dayName !== null && $dayName !== '') {
        $format = str_replace('day', $escapeFormatWord($dayName), (string)$scriptProperties['dateDay']);

        return date($format, $date);
    }
}

$monthArr = $modx->fromJSON($modx->lexicon('da_months'));
if (!is_array($monthArr) || count($monthArr) < 12) {
    $monthArr = array('january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december');
}
$monthIndex = (int)date('n', $date) - 1;
$month = isset($monthArr[$monthIndex]) ? (string)$monthArr[$monthIndex] : '';
$escapedMonth = $escapeFormatWord($month);

$format = preg_replace_callback('~(?<!\\\\)F~', static function () use ($escapedMonth) {
    return $escapedMonth;
}, $dateFormat);
if ($format === null) {
    $format = $dateFormat;
}

return date($format, $date);
