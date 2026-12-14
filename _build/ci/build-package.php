<?php

/**
 * Builds the transport package against the MODX tree in MODX_ROOT
 * (see package.yml: built on MODX 2.8.6, installs on MODX 2 and 3).
 * Used so workflows have no inline php -r.
 */
$root = getenv('MODX_ROOT');
if ($root === false || $root === '') {
    fwrite(STDERR, "MODX_ROOT is not set\n");
    exit(1);
}

$_SERVER['MODX_BASE_PATH'] = rtrim($root, '/') . '/';
chdir(dirname(__DIR__));
require dirname(__DIR__) . '/build.transport.php';
