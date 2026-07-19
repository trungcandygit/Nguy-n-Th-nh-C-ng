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
$lopFilter = trim($_GET['lop'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$lopList = $pdo->query('SELECT DISTINCT malop FROM tbl_sinhvien ORDER BY malop')->fetchAll(PDO::FETCH_COLUMN);

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(masv LIKE ? OR hoten LIKE ? OR malop LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

if ($lopFilter !== '') {
    $conditions[] = 'malop = ?';
    $params[] = $lopFilter;
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM tbl_sinhvien' . $whereSql);
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetch()['c'];

$stmt = $pdo->prepare(
    'SELECT masv, hoten, ngaysinh, malop FROM tbl_sinhvien' . $whereSql
    . ' ORDER BY masv LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$totalPages = max(1, (int) ceil($totalRows / $perPage));

function buildPageLink(int $p, string $search, string $lopFilter): string
{
    $query = ['page' => $p];
    if ($search !== '') {
        $query['q'] = $search;
    }
    if ($lopFilter !== '') {
        $query['lop'] = $lopFilter;
    }
    return 'students.php?' . http_build_query($query);
}

$activeNav = 'students';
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
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1>Quản lý sinh viên</h1>
          <p><?= $totalRows ?> sinh viên<?= $lopFilter !== '' ? ' trong lớp ' . e($lopFilter) : '' ?></p>
        </div>
        <a class="btn" href="student_form.php">+ Thêm sinh viên</a>
      </div>

      <?php if ($message): ?><div class="alert alert-success">✓ <?= e($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>

      <form class="filter-bar" method="get" action="students.php">
        <div class="search-box">
          <input type="search" name="q" placeholder="🔍 Tìm theo mã SV, họ tên..." value="<?= e($search) ?>">
        </div>
        <select name="lop" onchange="this.form.submit()">
          <option value="">Tất cả các lớp</option>
          <?php foreach ($lopList as $lop): ?>
            <option value="<?= e($lop) ?>" <?= $lopFilter === $lop ? 'selected' : '' ?>><?= e($lop) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm">Lọc</button>
        <?php if ($search !== '' || $lopFilter !== ''): ?>
          <a class="btn btn-secondary btn-sm" href="students.php">Xóa bộ lọc</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Mã SV</th>
            <th>Họ và tên</th>
            <th>Ngày sinh</th>
            <th>Lớp</th>
            <th style="width:170px;">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="5" class="empty-state">Không tìm thấy sinh viên nào.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $sv): ?>
              <tr>
                <td><?= e($sv['masv']) ?></td>
                <td><?= e($sv['hoten']) ?></td>
                <td><?= $sv['ngaysinh'] ? e(date('d/m/Y', strtotime($sv['ngaysinh']))) : '—' ?></td>
                <td><?= e($sv['malop']) ?></td>
                <td class="actions-cell">
                  <a class="btn btn-secondary btn-sm" href="student_form.php?masv=<?= urlencode($sv['masv']) ?>">✏️ Sửa</a>
                  <form method="post" action="students.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sinh viên này không?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="masv" value="<?= e($sv['masv']) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑️ Xóa</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination">
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a class="btn btn-sm <?= $p === $page ? '' : 'btn-secondary' ?>" href="<?= e(buildPageLink($p, $search, $lopFilter)) ?>"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
