<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireStudentLogin();

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT masv, hoten, ngaysinh, malop FROM tbl_sinhvien WHERE masv = ?');
$stmt->execute([$_SESSION['sv_masv']]);
$sv = $stmt->fetch();

if (!$sv) {
    redirect('logout.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM tbl_diem WHERE masv = ?');
$stmt->execute([$sv['masv']]);
$soMonDaCoDiem = (int) $stmt->fetch()['c'];

$activeNav = 'dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Trang chủ Sinh viên</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/student_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1>Xin chào, <?= e($sv['hoten']) ?> 👋</h1>
          <p>Đây là thông tin hồ sơ cá nhân của bạn.</p>
        </div>
        <a class="btn" href="grades.php">📊 Xem bảng điểm</a>
      </div>

      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-label">🆔 Mã sinh viên</div>
          <div class="stat-value"><?= e($sv['masv']) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">🎂 Ngày sinh</div>
          <div class="stat-value"><?= $sv['ngaysinh'] ? e(date('d/m/Y', strtotime($sv['ngaysinh']))) : '—' ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">🏫 Lớp</div>
          <div class="stat-value"><?= e($sv['malop']) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">📚 Số môn đã có điểm</div>
          <div class="stat-value accent"><?= $soMonDaCoDiem ?></div>
        </div>
      </div>

      <div class="card">
        <strong>Họ và tên đầy đủ:</strong> <?= e($sv['hoten']) ?><br>
        <span style="color:var(--muted); font-size:14px;">Sử dụng menu bên trái để tra cứu bảng điểm chi tiết theo từng môn học.</span>
      </div>
    </main>
  </div>
</body>
</html>
