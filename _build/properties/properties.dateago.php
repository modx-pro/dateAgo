<?php
/**
 * Properties for the dateAgo snippet.
 *
 * @package dateago
 * @subpackage build
 */
$properties = array(
    array(
        'name' => 'input',
        'desc' => 'da_input',
        'type' => 'textfield',
        'value' => '',
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateFormat',
        'desc' => 'da_dateFormat',
        'type' => 'textfield',
        'value' => 'd F Y, H:i',
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateNow',
        'desc' => 'da_dateNow',
        'type' => 'numberfield',
        'value' => 10,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateDay',
        'desc' => 'da_dateDay',
        'type' => 'textfield',
        'value' => 'day H:i',
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateMinutes',
        'desc' => 'da_dateMinutes',
        'type' => 'numberfield',
        'value' => 59,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateHours',
        'desc' => 'da_dateHours',
        'type' => 'numberfield',
        'value' => 10,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'current',
        'desc' => 'da_current',
        'type' => 'textfield',
        'value' => '',
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateDays',
        'desc' => 'da_dateDays',
        'type' => 'numberfield',
        'value' => 0,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'dateWeeks',
        'desc' => 'da_dateWeeks',
        'type' => 'numberfield',
        'value' => 0,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'future',
        'desc' => 'da_future',
        'type' => 'numberfield',
        'value' => 0,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'timezone',
        'desc' => 'da_timezone',
        'type' => 'textfield',
        'value' => '',
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'wrapTime',
        'desc' => 'da_wrapTime',
        'type' => 'numberfield',
        'value' => 0,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'intl',
        'desc' => 'da_intl',
        'type' => 'numberfield',
        'value' => 0,
        'lexicon' => 'dateago:properties',
    ),
    array(
        'name' => 'onInvalid',
        'desc' => 'da_onInvalid',
        'type' => 'textfield',
        'value' => '',
        'lexicon' => 'dateago:properties',
    ),

);

return $properties;