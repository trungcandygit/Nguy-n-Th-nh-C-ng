<?php
/**
 * Kết nối cơ sở dữ liệu dùng PDO (MySQL).
 * Chỉnh các hằng số bên dưới cho khớp với môi trường của bạn.
 */

define('DB_HOST', getenv('QLSV_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('QLSV_DB_NAME') ?: 'qlsv_db');
define('DB_USER', getenv('QLSV_DB_USER') ?: 'root');
define('DB_PASS', getenv('QLSV_DB_PASS') ?: '');

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình config/database.php');
        }
    }

    return $pdo;
}
