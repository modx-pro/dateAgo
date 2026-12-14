<?php
/**
 * Properties English Lexicon Entries for dateAgo
 *
 * @package dateago
 * @subpackage lexicon
 */
$_lang['da_input'] = 'Date for processing';
$_lang['da_dateFormat'] = 'Default date format.';
$_lang['da_dateDay'] = 'Points to the need to replace "Today", "Yesterday", "Tomorrow". In this format, "day" will be replaced by the corresponding value.';
$_lang['da_dateNow'] = 'Number of seconds, during which event has status "Just now"';
$_lang['da_dateMinutes'] = 'Number of minutes, during which event has status "... minutes ago"';
$_lang['da_dateHours'] = 'Number of hours, during which event has status "... hours ago"';
$_lang['da_current'] = 'Reference timestamp ("now") for relative calculations. Empty = current time; 0 is a valid value (Unix epoch); unparseable values fall back to current time (logged).';
$_lang['da_dateDays'] = 'Number of days, during which event has status "... days ago". 0 = disabled.';
$_lang['da_dateWeeks'] = 'Number of weeks, during which event has status "... weeks ago". 0 = disabled.';
$_lang['da_future'] = 'Render future dates symmetrically ("in 5 minutes") instead of only Today/Tomorrow. 1 = enabled.';
$_lang['da_timezone'] = 'IANA timezone for day boundaries and absolute formats (e.g. Europe/Moscow). Empty = server timezone.';
$_lang['da_wrapTime'] = 'Wrap the result in <time datetime="...">. 1 = enabled.';
$_lang['da_intl'] = 'Take month names from IntlDateFormatter by cultureKey (ext-intl), falling back to da_months. 1 = enabled.';
$_lang['da_onInvalid'] = 'Behaviour for unparseable input: empty (default) or input (return the input unchanged).';