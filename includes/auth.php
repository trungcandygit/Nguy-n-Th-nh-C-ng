<?php
/**
 * Kiểm soát phiên đăng nhập (session) cho hai phân hệ Sinh viên và Quản trị.
 * Áp dụng cho mọi trang cần bảo vệ: nếu chưa đăng nhập, người dùng bị
 * chuyển hướng thẳng về trang Login tương ứng (chống truy cập trực tiếp URL).
 */

function requireStudentLogin(): void
{
    if (empty($_SESSION['sv_masv'])) {
        redirect('/student/login.php');
    }
}

function requireAdminLogin(): void
{
    if (empty($_SESSION['admin_id'])) {
        redirect('/admin/login.php');
    }
}
