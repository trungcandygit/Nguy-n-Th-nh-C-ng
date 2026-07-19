<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$soSinhVien = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_sinhvien')->fetch()['c'];
$soMonHoc = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_monhoc')->fetch()['c'];
$soDiem = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_diem')->fetch()['c'];
$soLop = (int) $pdo->query('SELECT COUNT(DISTINCT malop) AS c FROM tbl_sinhvien')->fetch()['c'];

$activeNav = 'dashboard';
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
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1>Xin chào, <?= e($_SESSION['admin_fullname']) ?> 👋</h1>
          <p>Tổng quan hệ thống quản lý sinh viên.</p>
        </div>
      </div>

      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-label">👥 Tổng số sinh viên</div>
          <div class="stat-value accent"><?= $soSinhVien ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">🏫 Số lớp</div>
          <div class="stat-value"><?= $soLop ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">📖 Tổng số môn học</div>
          <div class="stat-value"><?= $soMonHoc ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">📝 Số bản ghi điểm</div>
          <div class="stat-value"><?= $soDiem ?></div>
        </div>
      </div>

      <div style="display:flex; gap:12px;">
        <a class="btn" href="students.php">👥 Quản lý sinh viên</a>
        <a class="btn btn-secondary" href="grades.php">📝 Cập nhật điểm</a>
      </div>
    </main>
  </div>
</body>
</html>
