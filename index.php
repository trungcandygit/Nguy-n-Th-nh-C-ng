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
  <div class="center-page">
    <div>
      <h1 style="text-align:center; margin-bottom: 8px;">Website Quản lý Sinh viên</h1>
      <p style="text-align:center; color:#64748b; margin-bottom: 28px;">Vui lòng chọn khu vực đăng nhập</p>
      <div class="home-links">
        <a class="role-card" href="student/login.php">
          🎓<br>Sinh viên<br><small style="font-weight:400;">Tra cứu &amp; xem điểm</small>
        </a>
        <a class="role-card" href="admin/login.php">
          🛠️<br>Quản trị viên<br><small style="font-weight:400;">Quản lý sinh viên &amp; điểm</small>
        </a>
      </div>
    </div>
  </div>
</body>
</html>
