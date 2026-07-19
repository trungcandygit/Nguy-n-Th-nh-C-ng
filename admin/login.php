<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu.';
    } else {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT id, username, password, fullname FROM tbl_admin WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_fullname'] = $admin['fullname'];
            redirect('dashboard.php');
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập Quản trị viên</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-card">
      <div class="auth-visual">
        <span class="glyph">🛠️</span>
        <h2>Trang Quản trị hệ thống</h2>
        <p>Khu vực dành riêng cho Quản trị viên: quản lý hồ sơ sinh viên và cập nhật điểm số theo từng môn học. Mọi thao tác đều được kiểm soát phiên đăng nhập chặt chẽ.</p>
      </div>
      <div class="auth-form-panel">
        <h1>Đăng nhập Quản trị viên</h1>
        <p class="subtitle">Vui lòng đăng nhập để vào trang quản trị.</p>

        <?php if ($error): ?>
          <div class="alert alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
          <div class="form-group">
            <label for="username">Tên đăng nhập</label>
            <input type="text" id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus placeholder="admin">
          </div>
          <div class="form-group">
            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password" required placeholder="••••••••">
          </div>
          <button type="submit" class="btn btn-full">Đăng nhập</button>
        </form>
        <p style="text-align:center; margin-top:18px; font-size:14px;"><a href="../index.php">&larr; Về trang chủ</a></p>
      </div>
    </div>
  </div>
</body>
</html>
