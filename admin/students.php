<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$message = '';
$error = '';

// Xử lý xóa sinh viên
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $masv = trim($_POST['masv'] ?? '');
        if ($masv !== '') {
            $stmt = $pdo->prepare('DELETE FROM tbl_sinhvien WHERE masv = ?');
            $stmt->execute([$masv]);
            $message = 'Đã xóa sinh viên ' . $masv . ' khỏi hệ thống.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

if ($search !== '') {
    $like = '%' . $search . '%';
    $total = $pdo->prepare(
        'SELECT COUNT(*) AS c FROM tbl_sinhvien WHERE masv LIKE ? OR hoten LIKE ? OR malop LIKE ?'
    );
    $total->execute([$like, $like, $like]);
    $totalRows = (int) $total->fetch()['c'];

    $stmt = $pdo->prepare(
        'SELECT masv, hoten, ngaysinh, malop FROM tbl_sinhvien
         WHERE masv LIKE ? OR hoten LIKE ? OR malop LIKE ?
         ORDER BY masv LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute([$like, $like, $like]);
} else {
    $totalRows = (int) $pdo->query('SELECT COUNT(*) AS c FROM tbl_sinhvien')->fetch()['c'];
    $stmt = $pdo->prepare(
        'SELECT masv, hoten, ngaysinh, malop FROM tbl_sinhvien ORDER BY masv LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute();
}

$students = $stmt->fetchAll();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý sinh viên</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <div class="container">
    <div class="toolbar">
      <h1 style="margin:0;">Quản lý sinh viên</h1>
      <a class="btn" href="student_form.php">+ Thêm sinh viên</a>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form class="search-box" method="get" action="students.php" style="margin-bottom:16px;">
      <input type="text" name="q" placeholder="Tìm theo mã SV, họ tên hoặc lớp..." value="<?= e($search) ?>">
    </form>

    <table>
      <thead>
        <tr>
          <th>Mã SV</th>
          <th>Họ và tên</th>
          <th>Ngày sinh</th>
          <th>Lớp</th>
          <th style="width:160px;">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="5">Không tìm thấy sinh viên nào.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $sv): ?>
            <tr>
              <td><?= e($sv['masv']) ?></td>
              <td><?= e($sv['hoten']) ?></td>
              <td><?= $sv['ngaysinh'] ? e(date('d/m/Y', strtotime($sv['ngaysinh']))) : '—' ?></td>
              <td><?= e($sv['malop']) ?></td>
              <td class="actions-cell">
                <a class="btn" style="padding:6px 12px;" href="student_form.php?masv=<?= urlencode($sv['masv']) ?>">Sửa</a>
                <form method="post" action="students.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sinh viên này không?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="masv" value="<?= e($sv['masv']) ?>">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <button type="submit" class="btn btn-danger" style="padding:6px 12px;">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
      <div style="margin-top:16px; display:flex; gap:8px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a class="btn <?= $p === $page ? '' : 'btn-secondary' ?>" style="padding:6px 12px;"
             href="students.php?page=<?= $p ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
