<?php

// define package
const PKG_NAME = 'dateAgo';
const PKG_NAME_LOWER = 'dateago';

const PKG_VERSION = '1.2.1';
const PKG_RELEASE = 'pl';
const PKG_AUTO_INSTALL = false;

// define paths
if (isset($_SERVER['MODX_BASE_PATH'])) {
    define('MODX_BASE_PATH', $_SERVER['MODX_BASE_PATH']);
} elseif (file_exists(dirname(dirname(dirname(__FILE__))) . '/core')) {
    define('MODX_BASE_PATH', dirname(dirname(dirname(__FILE__))) . '/');
} else {
    define('MODX_BASE_PATH', dirname(dirname(dirname(dirname(__FILE__)))) . '/');
}
const MODX_CORE_PATH = MODX_BASE_PATH . 'core/';
const MODX_MANAGER_PATH = MODX_BASE_PATH . 'manager/';
const MODX_CONNECTORS_PATH = MODX_BASE_PATH . 'connectors/';
const MODX_ASSETS_PATH = MODX_BASE_PATH . 'assets/';

// define urls
const MODX_BASE_URL = '/';
const MODX_CORE_URL = MODX_BASE_URL . 'core/';
const MODX_MANAGER_URL = MODX_BASE_URL . 'manager/';
const MODX_CONNECTORS_URL = MODX_BASE_URL . 'connectors/';
const MODX_ASSETS_URL = MODX_BASE_URL . 'assets/';

// define build options
//define('BUILD_MENU_UPDATE', false);
//define('BUILD_ACTION_UPDATE', false);
//define('BUILD_SETTING_UPDATE', false);
//define('BUILD_CHUNK_UPDATE', false);

const BUILD_SNIPPET_UPDATE = true;
//define('BUILD_PLUGIN_UPDATE', true);
//define('BUILD_EVENT_UPDATE', true);
//define('BUILD_POLICY_UPDATE', true);
//define('BUILD_POLICY_TEMPLATE_UPDATE', true);
//define('BUILD_PERMISSION_UPDATE', true);

//define('BUILD_CHUNK_STATIC', false);
const BUILD_SNIPPET_STATIC = false;
//define('BUILD_PLUGIN_STATIC', false);
