<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['sv_masv'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masv = trim($_POST['masv'] ?? '');
    $matkhau = (string) ($_POST['matkhau'] ?? '');

    if ($masv === '' || $matkhau === '') {
        $error = 'Vui lòng nhập đầy đủ Mã sinh viên và Mật khẩu.';
    } else {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT masv, hoten, matkhau FROM tbl_sinhvien WHERE masv = ?');
        $stmt->execute([$masv]);
        $sv = $stmt->fetch();

        if ($sv && password_verify($matkhau, $sv['matkhau'])) {
            session_regenerate_id(true);
            $_SESSION['sv_masv'] = $sv['masv'];
            $_SESSION['sv_hoten'] = $sv['hoten'];
            redirect('dashboard.php');
        } else {
            $error = 'Mã sinh viên hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập Sinh viên</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-card">
      <div class="auth-visual">
        <span class="glyph">🎓</span>
        <h2>Cổng tra cứu điểm Sinh viên</h2>
        <p>Đăng nhập bằng Mã sinh viên để xem hồ sơ cá nhân và bảng điểm các môn học theo thời gian thực. Mọi truy cập đều chỉ ở chế độ xem, dữ liệu điểm của bạn luôn được bảo mật.</p>
      </div>
      <div class="auth-form-panel">
        <h1>Đăng nhập Sinh viên</h1>
        <p class="subtitle">Nhập Mã sinh viên và Mật khẩu để tiếp tục.</p>

        <?php if ($error): ?>
          <div class="alert alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
          <div class="form-group">
            <label for="masv">Mã sinh viên</label>
            <input type="text" id="masv" name="masv" value="<?= e($_POST['masv'] ?? '') ?>" required autofocus placeholder="VD: K23DTCN494">
          </div>
          <div class="form-group">
            <label for="matkhau">Mật khẩu</label>
            <input type="password" id="matkhau" name="matkhau" required placeholder="••••••••">
          </div>
          <button type="submit" class="btn btn-full">Đăng nhập</button>
        </form>
        <p style="text-align:center; margin-top:18px; font-size:14px;"><a href="../index.php">&larr; Về trang chủ</a></p>
      </div>
    </div>
  </div>
</body>
</html>
