<?php
// Bat output buffering truoc khi nap cac file phu de tranh loi headers already sent.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/common.php';

// Xoa toan bo du lieu dang nhap trong session.
$_SESSION = [];

// Xoa cookie session tren trinh duyet.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        [
            'expires'  => time() - 3600,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool)($params['secure'] ?? false),
            'httponly' => (bool)($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// Huy session hien tai.
session_destroy();

// Chuyen ve trang chu; tai khoan da duoc dang xuat.
header('Location: index.php', true, 303);
exit;
