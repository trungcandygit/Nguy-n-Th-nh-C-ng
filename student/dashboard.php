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
  <?php include __DIR__ . '/../includes/student_nav.php'; ?>
  <div class="container">
    <h1>Xin chào, <?= e($sv['hoten']) ?> 👋</h1>
    <p style="color:#64748b;">Đây là thông tin hồ sơ cá nhân của bạn.</p>

    <div class="profile-box">
      <div class="item">
        <div class="label">Mã sinh viên</div>
        <div class="value"><?= e($sv['masv']) ?></div>
      </div>
      <div class="item">
        <div class="label">Họ và tên</div>
        <div class="value"><?= e($sv['hoten']) ?></div>
      </div>
      <div class="item">
        <div class="label">Ngày sinh</div>
        <div class="value"><?= $sv['ngaysinh'] ? e(date('d/m/Y', strtotime($sv['ngaysinh']))) : '—' ?></div>
      </div>
      <div class="item">
        <div class="label">Lớp</div>
        <div class="value"><?= e($sv['malop']) ?></div>
      </div>
    </div>

    <a class="btn" href="grades.php">Xem bảng điểm &rarr;</a>
  </div>
</body>
</html>
