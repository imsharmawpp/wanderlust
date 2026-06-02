<?php
define('DB_HOST',        getenv('DB_HOST') ?: 'localhost');
define('DB_NAME',        getenv('DB_NAME') ?: 'u770423744_travel');
define('DB_USER',        getenv('DB_USER') ?: 'u770423744_travel');
define('DB_PASS',        getenv('DB_PASS') ?: 'Travel@9871');
define('DB_CHARSET',     getenv('DB_CHARSET') ?: 'utf8mb4');
define('SITE_URL',       getenv('SITE_URL') ?: 'https://darkslategrey-termite-658154.hostingersite.com');
define('SITE_NAME',      getenv('SITE_NAME') ?: 'Wanderlust Travel');
define('ADMIN_EMAIL',    getenv('ADMIN_EMAIL') ?: 'sharma.manish53@gmail.com');
define('ENQUIRY_EMAIL',  getenv('ENQUIRY_EMAIL') ?: 'sharma.manish53@gmail.com');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}
function redirect(string $url): void { header('Location: '.$url); exit; }
function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function isAjax(): bool { return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'; }
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function slugify(string $text): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($text))), '-');
}

function settings(array $defaults = []): array {
    static $settings = null;
    if ($settings === null) {
        try {
            $settings = db()->query("SELECT setting_key, setting_val FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable $e) {
            $settings = [];
        }
    }
    return array_merge($defaults, $settings);
}

function setting(string $key, ?string $default = ''): string {
    $settings = settings();
    return (string)($settings[$key] ?? $default ?? '');
}

if (session_status() === PHP_SESSION_NONE) session_start();

function flash(string $key, ?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'][$key] = $msg; return null; }
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}
