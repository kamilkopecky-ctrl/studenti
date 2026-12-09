<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('APP_VERSION', trim((string) @file_get_contents(ROOT . '/VERSION')) ?: '0.0.0');

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Prague');

// Konfigurace: přednostně mimo webový adresář (o úroveň výš), jinak app/config.php
$cfgFile = null;
foreach ([dirname(ROOT) . '/studenti-config.php', APP . '/config.php'] as $f) {
    if (is_file($f)) { $cfgFile = $f; break; }
}
if (!$cfgFile) {
    if (php_sapi_name() !== 'cli' && !str_contains($_SERVER['REQUEST_URI'] ?? '', '/install')) {
        header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/install/');
        exit;
    }
    $CONFIG = [];
} else {
    $CONFIG = require $cfgFile;
}
$GLOBALS['CONFIG'] = $CONFIG;

if (!empty($CONFIG['debug'])) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

require APP . '/lib/Db.php';
require APP . '/lib/helpers.php';
require APP . '/lib/Access.php';
require APP . '/lib/Nick.php';
require APP . '/lib/Stats.php';
require APP . '/lib/Pptx.php';
require APP . '/lib/Ai.php';
require APP . '/lib/Upload.php';
require APP . '/lib/Backup.php';
require APP . '/lib/Staging.php';
require APP . '/lib/Teams.php';
require APP . '/lib/Vyuka.php';
require APP . '/lib/CourseQa.php';
require APP . '/lib/TextFx.php';
require APP . '/lib/Collab.php';

if (php_sapi_name() !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('pstsess');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_path() . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => $secure ? 'None' : 'Lax']);
    session_start();
}
