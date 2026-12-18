<?php
// Every page requires this first: config, session, autoloader and the small helper functions.

declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set($config['timezone'] ?? 'UTC');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('taskmanager');
session_start();

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../src/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/icons.php';
require __DIR__ . '/ui.php';

set_exception_handler(function (Throwable $e) use ($config): void {
    error_log((string) $e);
    http_response_code(500);
    $detail = $config['debug'] ? '<pre>' . e($e->getMessage()) . '</pre>' : '';
    echo '<!DOCTYPE html><html lang="en"><meta charset="utf-8"><title>Error</title>'
       . '<body style="font-family:system-ui;padding:3rem;max-width:40rem">'
       . '<h1>Something went wrong</h1><p>Please go back and try again.</p>' . $detail
       . '<p><a href="index.php">Back to the dashboard</a></p></body></html>';
});

// e() = escape, short name because I call it everywhere in the HTML
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    // var_dump($url); exit;
    header('Location: ' . $url);
    exit;
}

// where to go after a POST. I only accept my own pages here, otherwise someone
// could put http://whatever.com in the hidden "back" field
function safeBack(string $fallback = 'index.php'): string
{
    $back = (string) ($_POST['back'] ?? '');
    $page = strtok($back, '?');
    $pages = ['index.php', 'board.php', 'stats.php', 'categories.php', 'task_form.php'];
    if (!in_array($page, $pages, true)) {
        return $fallback;
    }
    return $back;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function takeFlashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function isAjax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function jsonResponse(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// refuses anything that is not a POST with a valid CSRF token
function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed');
    }
    if (!hash_equals(csrfToken(), (string) ($_POST['csrf'] ?? ''))) {
        if (isAjax()) {
            jsonResponse(['ok' => false, 'message' => 'Your session expired. Reload the page.'], 400);
        }
        flash('error', 'Your session expired. Please try again.');
        redirect('index.php');
    }
}

// same URL with some query params changed (used for the pagination and sort links)
function urlWith(array $base, array $changes, string $page = ''): string
{
    $query = array_filter(array_merge($base, $changes), fn($v) => $v !== '' && $v !== null);
    return $page . ($query ? '?' . http_build_query($query) : '?');
}

function theme(): string
{
    return ($_SESSION['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
}

function formatDate(?string $date, string $format = 'M j, Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function plural(int $n, string $word): string
{
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}
