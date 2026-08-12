<?php
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/CSRF.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/Wallet.php';
require_once __DIR__ . '/Referral.php';
$__dbConfig = __DIR__ . '/../config/database.php';
if (file_exists($__dbConfig)) {
    require_once $__dbConfig;
}

spl_autoload_register(function ($class) {
    $prefix = 'IncomePilo\\';
    $base_dir = BASE_PATH . '/core/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

function site_url($path = '') {
    $base = defined('SITE_URL') ? SITE_URL : 'http://localhost';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function is_post() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function flash($key = null, $message = null) {
    if ($key === null && $message === null) {
        // Display all flash messages
        if (!empty($_SESSION['flash'])) {
            foreach ($_SESSION['flash'] as $type => $msg) {
                $class = match ($type) {
                    'success' => 'alert-success',
                    'error', 'danger' => 'alert-danger',
                    'warning' => 'alert-warning',
                    default => 'alert-info',
                };
                echo "<div class='alert {$class}'><span>" . e($msg) . "</span></div>";
            }
            unset($_SESSION['flash']);
        }
        return;
    }
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
    } else {
        $msg = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
}

function time_ago($datetime) {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

function format_amount($amount) {
    $symbol = '₦';
    return $symbol . number_format($amount, 2);
}

function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text);
}
