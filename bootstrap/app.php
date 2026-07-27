<?php
date_default_timezone_set('UTC');
// enable error reporting for debugging
// error_reporting(E_ALL);
// ini_set('display_errors', 1);


session_start();

require dirname(__DIR__, 1) . '/vendor/autoload.php';

use App\Settings;

$localeSettings = Settings::loadLocale();

$locale = str_replace('_', '-', $localeSettings['locale']); //used in html lang attribute
$langData = $localeSettings['langData'];
