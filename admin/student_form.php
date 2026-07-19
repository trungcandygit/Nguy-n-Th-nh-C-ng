<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();

$editingMasv = trim($_GET['masv'] ?? $_POST['original_masv'] ?? '');
$isEdit = $editingMasv !== '';

$form = ['masv' => '', 'hoten' => '', 'ngaysinh' => '', 'malop' => '', 'matkhau' => ''];
$error = '';

if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT masv, hoten, ngaysinh, malop FROM tbl_sinhvien WHERE masv = ?');
    $stmt->execute([$editingMasv]);
    $existing = $stmt->fetch();

    if (!$existing) {
        redirect('students.php');
    }
    $form = array_merge($form, $existing);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $form['masv'] = trim($_POST['masv'] ?? '');
        $form['hoten'] = trim($_POST['hoten'] ?? '');
        $form['ngaysinh'] = trim($_POST['ngaysinh'] ?? '');
        $form['malop'] = trim($_POST['malop'] ?? '');
        $form['matkhau'] = (string) ($_POST['matkhau'] ?? '');

        $ngaysinhHopLe = true;
        if ($form['ngaysinh'] !== '') {
            $ngaysinhTime = DateTime::createFromFormat('Y-m-d', $form['ngaysinh']);
            if (!$ngaysinhTime) {
                $ngaysinhHopLe = false;
            } else {
                $tuoi = $ngaysinhTime->diff(new DateTime())->y;
                if ($ngaysinhTime > new DateTime() || $tuoi < 10 || $tuoi > 100) {
                    $ngaysinhHopLe = false;
                }
            }
        }

        if ($form['masv'] === '' || $form['hoten'] === '' || $form['malop'] === '') {
            $error = 'Vui lòng nhập đầy đủ Mã sinh viên, Họ tên và Lớp.';
        } elseif (!$isEdit && $form['matkhau'] === '') {
            $error = 'Vui lòng nhập mật khẩu cho sinh viên mới.';
        } elseif (!$ngaysinhHopLe) {
            $error = 'Ngày sinh không hợp lệ (phải là ngày trong quá khứ, tuổi từ 10 đến 100).';
        } else {
            $ngaysinh = $form['ngaysinh'] !== '' ? $form['ngaysinh'] : null;

            try {
                if ($isEdit) {
                    if ($form['matkhau'] !== '') {
                        $stmt = $pdo->prepare(
                            'UPDATE tbl_sinhvien SET hoten = ?, ngaysinh = ?, malop = ?, matkhau = ? WHERE masv = ?'
                        );
                        $stmt->execute([
                            $form['hoten'],
                            $ngaysinh,
                            $form['malop'],
                            password_hash($form['matkhau'], PASSWORD_BCRYPT),
                            $editingMasv,
                        ]);
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE tbl_sinhvien SET hoten = ?, ngaysinh = ?, malop = ? WHERE masv = ?'
                        );
                        $stmt->execute([$form['hoten'], $ngaysinh, $form['malop'], $editingMasv]);
                    }
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO tbl_sinhvien (masv, hoten, ngaysinh, malop, matkhau) VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $form['masv'],
                        $form['hoten'],
                        $ngaysinh,
                        $form['malop'],
                        password_hash($form['matkhau'], PASSWORD_BCRYPT),
                    ]);
                }

                flashSet('success', $isEdit
                    ? 'Đã cập nhật thông tin sinh viên ' . $editingMasv . '.'
                    : 'Đã thêm sinh viên ' . $form['masv'] . ' thành công.');
                redirect('students.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $error = 'Mã sinh viên "' . $form['masv'] . '" đã tồn tại. Vui lòng chọn mã khác.';
                } else {
                    $error = 'Đã xảy ra lỗi khi lưu dữ liệu. Vui lòng thử lại.';
                }
            }
        }
    }
}

$activeNav = 'students';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title><?= $isEdit ? 'Sửa thông tin sinh viên' : 'Thêm sinh viên' ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1><?= $isEdit ? '✏️ Sửa thông tin sinh viên' : '➕ Thêm sinh viên mới' ?></h1>
          <p><?= $isEdit ? 'Cập nhật hồ sơ cho mã sinh viên ' . e($editingMasv) : 'Điền đầy đủ thông tin để tạo hồ sơ mới' ?></p>
        </div>
      </div>

      <?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>

      <div class="card" style="max-width:480px;">
        <form method="post" action="student_form.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="original_masv" value="<?= e($editingMasv) ?>">

          <div class="form-group">
            <label for="masv">Mã sinh viên</label>
            <input type="text" id="masv" name="masv" maxlength="20" value="<?= e($form['masv']) ?>"
                   <?= $isEdit ? 'readonly' : 'required autofocus placeholder="VD: K23DTCN500"' ?>>
          </div>
          <div class="form-group">
            <label for="hoten">Họ và tên</label>
            <input type="text" id="hoten" name="hoten" maxlength="100" value="<?= e($form['hoten']) ?>" required>
          </div>
          <div class="form-group">
            <label for="ngaysinh">Ngày sinh</label>
            <input type="date" id="ngaysinh" name="ngaysinh" value="<?= e($form['ngaysinh']) ?>">
          </div>
          <div class="form-group">
            <label for="malop">Lớp</label>
            <input type="text" id="malop" name="malop" maxlength="50" value="<?= e($form['malop']) ?>" required>
          </div>
          <div class="form-group">
            <label for="matkhau">Mật khẩu <?= $isEdit ? '(để trống nếu không đổi)' : '' ?></label>
            <input type="password" id="matkhau" name="matkhau" <?= $isEdit ? '' : 'required' ?>>
          </div>

          <div style="display:flex; gap:10px;">
            <button type="submit" class="btn">💾 Lưu</button>
            <a class="btn btn-secondary" href="students.php">Hủy</a>
          </div>
        </form>
      </div>
    </main>
  </div>
</body>
</html>
