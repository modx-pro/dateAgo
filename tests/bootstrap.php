<?php
date_default_timezone_set('UTC');
/* Integration runs set MODX_TEST_BASE: the live MODX config.core.php must be
 * free to define MODX_CORE_PATH itself (to the test tree, not this repo). */
if (!defined('MODX_CORE_PATH') && !getenv('MODX_TEST_BASE')) {
    define('MODX_CORE_PATH', dirname(__DIR__) . '/core/');
}
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
}
