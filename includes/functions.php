<?php
/**
 * Các hàm tiện ích dùng chung cho toàn bộ website.
 */

/** Thoát chuỗi an toàn khi in ra HTML, chống XSS. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Chuyển hướng và dừng script ngay lập tức. */
function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

/**
 * Tính điểm tổng kết hệ 10, làm tròn 1 chữ số thập phân.
 * Trọng số: chuyên cần 10%, giữa kỳ 20%, cuối kỳ 70%.
 */
function tinhDiemTongKet(float $chuyenCan, float $giuaKy, float $cuoiKy): float
{
    $tongKet = $chuyenCan * 0.10 + $giuaKy * 0.20 + $cuoiKy * 0.70;
    return round($tongKet, 1);
}

/** Kiểm tra một giá trị điểm có hợp lệ (số thập phân trong khoảng 0-10) hay không. */
function isDiemHopLe($value): bool
{
    if ($value === '' || $value === null) {
        return false;
    }
    if (!is_numeric($value)) {
        return false;
    }
    $number = (float) $value;
    return $number >= 0 && $number <= 10;
}

/** Lấy (và khởi tạo nếu chưa có) CSRF token của phiên làm việc hiện tại. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Kiểm tra CSRF token gửi lên từ form có khớp với phiên làm việc hay không. */
function verifyCsrfToken(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Lưu một thông báo (flash message) để hiển thị 1 lần ở trang được redirect tới. */
function flashSet(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Lấy và xóa flash message hiện có, trả về null nếu không có. */
function flashGet(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
