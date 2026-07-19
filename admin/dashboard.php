<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$soSinhVien = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_sinhvien')->fetch()['c'];
$soMonHoc = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_monhoc')->fetch()['c'];
$soDiem = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_diem')->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Trang chủ Quản trị</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <div class="container">
    <h1>Xin chào, <?= e($_SESSION['admin_fullname']) ?> 👋</h1>
    <p style="color:#64748b;">Tổng quan hệ thống quản lý sinh viên.</p>

    <div class="profile-box">
      <div class="item">
        <div class="label">Tổng số sinh viên</div>
        <div class="value"><?= $soSinhVien ?></div>
      </div>
      <div class="item">
        <div class="label">Tổng số môn học</div>
        <div class="value"><?= $soMonHoc ?></div>
      </div>
      <div class="item">
        <div class="label">Số bản ghi điểm</div>
        <div class="value"><?= $soDiem ?></div>
      </div>
    </div>

    <div style="display:flex; gap:12px;">
      <a class="btn" href="students.php">Quản lý sinh viên</a>
      <a class="btn btn-secondary" href="grades.php">Cập nhật điểm</a>
    </div>
  </div>
</body>
</html>
