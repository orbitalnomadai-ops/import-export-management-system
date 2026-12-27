<?php
$httpsEnabled = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $httpsEnabled, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function iems_login_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $root = preg_replace('~/(?:controller|includes)/[^/]*$~i', '', $script);
    return rtrim((string)$root, '/') . '/login.php';
}
function iems_require_login(): void
{
    if (empty($_SESSION['email']) || empty($_SESSION['user_id']) || empty($_SESSION['user_type'])) {
        header('Location: ' . iems_login_url());
        exit;
    }

    if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
        header('Location: ' . iems_login_url());
        exit;
    }
    $_SESSION['last_activity'] = time();
}
function iems_require_admin(): void
{
    iems_require_login();
    if (strtolower((string)$_SESSION['user_type']) !== 'admin') {
        http_response_code(403);
        exit('Forbidden: administrator permission required.');
    }
}
function iems_csrf_token(): string
{
    if (!isset($_SESSION['iems_csrf_token']) || !is_string($_SESSION['iems_csrf_token']) || strlen($_SESSION['iems_csrf_token']) !== 64) {
        $_SESSION['iems_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['iems_csrf_token'];
}

function iems_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(iems_csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}

function iems_verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($submitted) || !hash_equals(iems_csrf_token(), $submitted)) {
        http_response_code(403);
        exit('Invalid or expired security token. Refresh the page and try again.');
    }
}

function iems_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    iems_verify_csrf();
}

function iems_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
