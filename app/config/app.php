<?php
const APP_NAME = "Ana's Beauty Shop";
const APP_ENV = 'local';

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$publicRoot = strpos($scriptName, '/sistema-salao/public/') === false;

define('APP_BASE_URL', $publicRoot ? '' : '/sistema-salao/public');
define('APP_ASSETS_URL', $publicRoot ? '/assets' : '/sistema-salao/assets');
define('APP_STORAGE_URL', $publicRoot ? '/storage' : '/sistema-salao/storage');
