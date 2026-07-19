<?php
/**
 * Khởi tạo chung: session an toàn + kết nối CSDL + các hàm dùng chung.
 * Mọi file .php trong student/ và admin/ đều include file này đầu tiên.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
