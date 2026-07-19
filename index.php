<?php
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Website Quản lý Sinh viên</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="landing-shell">
    <div>
      <h1 class="landing-title">🎓 Website Quản lý Sinh viên</h1>
      <p class="landing-subtitle">Vui lòng chọn khu vực đăng nhập phù hợp với vai trò của bạn</p>
      <div class="home-links">
        <a class="role-card" href="student/login.php">
          <span class="role-icon">🎓</span>
          Sinh viên
          <small>Tra cứu &amp; xem điểm</small>
        </a>
        <a class="role-card" href="admin/login.php">
          <span class="role-icon">🛠️</span>
          Quản trị viên
          <small>Quản lý sinh viên &amp; điểm</small>
        </a>
      </div>
    </div>
  </div>
</body>
</html>
