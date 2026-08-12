<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'incomepilo');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'IncomePilo.one');
define('SITE_URL', 'http://localhost/IncomePilo');
if (!defined('BASE_PATH')) { define('BASE_PATH', dirname(__DIR__)); }

define('SESSION_LIFETIME', 86400);
define('CSRF_TOKEN_NAME', '_csrf_token');

date_default_timezone_set('Africa/Lagos');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/logs/error.log');
