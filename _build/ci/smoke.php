<?php
/**
 * Create (or update) a fixed-content smoke resource that renders the
 * dateAgo snippet with a fixed `current`, so the HTTP check in smoke.sh
 * is deterministic on any MODX 2 / MODX 3 install.
 *
 * Usage: MODX_CORE_PATH=/path/to/core/ php _build/ci/smoke.php
 * Prints the resource id on stdout.
 */

/** @var modX $modx */
$modx = require __DIR__ . '/bootstrap.inc.php';

$class = modx_class('modResource');
$resource = $modx->getObject($class, array('alias' => 'dateago-smoke'));
if (!$resource) {
    $resource = $modx->newObject($class);
}
$resource->fromArray(array(
    'pagetitle' => 'dateAgo smoke',
    'alias' => 'dateago-smoke',
    'content' => '[[!dateAgo? &input=`1700000000` &current=`1700000300`]]',
    'published' => true,
    'deleted' => false,
    'hidemenu' => true,
    'template' => 0,
    'context_key' => 'web',
), '', true, true);

if (!$resource->save()) {
    fwrite(STDERR, "Could not save the smoke resource\n");
    exit(1);
}
$modx->cacheManager->refresh();

echo $resource->get('id') . "\n";
