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
  <div class="center-page">
    <div class="card login-card">
      <h1>Đăng nhập Sinh viên</h1>
      <p class="subtitle">Nhập Mã sinh viên và Mật khẩu để tra cứu điểm.</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" novalidate>
        <div class="form-group">
          <label for="masv">Mã sinh viên</label>
          <input type="text" id="masv" name="masv" value="<?= e($_POST['masv'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
          <label for="matkhau">Mật khẩu</label>
          <input type="password" id="matkhau" name="matkhau" required>
        </div>
        <button type="submit" class="btn btn-full">Đăng nhập</button>
      </form>
      <p style="text-align:center; margin-top:16px;"><a href="../index.php">&larr; Về trang chủ</a></p>
    </div>
  </div>
</body>
</html>
