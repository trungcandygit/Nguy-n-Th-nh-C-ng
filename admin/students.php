<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();

// Xử lý xóa sinh viên (Post/Redirect/Get để tránh gửi lại form khi tải lại trang)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flashSet('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    } else {
        $masv = trim($_POST['masv'] ?? '');
        if ($masv !== '') {
            $stmt = $pdo->prepare('DELETE FROM tbl_sinhvien WHERE masv = ?');
            $stmt->execute([$masv]);
            flashSet('success', 'Đã xóa sinh viên ' . $masv . ' khỏi hệ thống.');
        }
    }
    redirect('students.php');
}

$search = trim($_GET['q'] ?? '');
$lopFilter = trim($_GET['lop'] ?? '');

$allowedSorts = ['masv' => 'sv.masv', 'hoten' => 'sv.hoten', 'ngaysinh' => 'sv.ngaysinh', 'malop' => 'sv.malop', 'sodiem' => 'sodiem'];
$sort = $_GET['sort'] ?? 'masv';
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = 'masv';
}
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$lopList = $pdo->query(
    'SELECT malop, COUNT(*) AS soluong FROM tbl_sinhvien GROUP BY malop ORDER BY malop'
)->fetchAll();

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(sv.masv LIKE ? OR sv.hoten LIKE ? OR sv.malop LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

if ($lopFilter !== '') {
    $conditions[] = 'sv.malop = ?';
    $params[] = $lopFilter;
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$baseSql =
    'SELECT sv.masv, sv.hoten, sv.ngaysinh, sv.malop, COALESCE(dc.soluong, 0) AS sodiem
     FROM tbl_sinhvien sv
     LEFT JOIN (SELECT masv, COUNT(*) AS soluong FROM tbl_diem GROUP BY masv) dc ON dc.masv = sv.masv'
    . $whereSql
    . ' ORDER BY ' . $allowedSorts[$sort] . ' ' . strtoupper($dir);

// Xuất danh sách hiện tại ra file CSV (bỏ qua phân trang, giữ nguyên bộ lọc)
if (($_GET['export'] ?? '') === 'csv') {
    $stmt = $pdo->prepare($baseSql);
    $stmt->execute($params);
    $allMatching = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="danh_sach_sinh_vien.csv"');
    echo "\xEF\xBB\xBF"; // BOM để Excel hiển thị đúng tiếng Việt
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Mã SV', 'Họ và tên', 'Ngày sinh', 'Lớp', 'Số môn đã có điểm']);
    foreach ($allMatching as $row) {
        fputcsv($out, [
            $row['masv'],
            $row['hoten'],
            $row['ngaysinh'] ? date('d/m/Y', strtotime($row['ngaysinh'])) : '',
            $row['malop'],
            $row['sodiem'],
        ]);
    }
    fclose($out);
    exit;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare(
    'SELECT COUNT(*) AS c FROM tbl_sinhvien sv' . $whereSql
);
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetch()['c'];

$stmt = $pdo->prepare($baseSql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset);
$stmt->execute($params);
$students = $stmt->fetchAll();

$totalPages = max(1, (int) ceil($totalRows / $perPage));

function buildStudentsLink(array $overrides, string $search, string $lopFilter, string $sort, string $dir, int $page = 1): string
{
    $query = array_merge([
        'q' => $search !== '' ? $search : null,
        'lop' => $lopFilter !== '' ? $lopFilter : null,
        'sort' => $sort,
        'dir' => $dir,
        'page' => $page,
    ], $overrides);
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return 'students.php?' . http_build_query($query);
}

function sortHeader(string $label, string $field, string $sort, string $dir, string $search, string $lopFilter): string
{
    $nextDir = ($sort === $field && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $field ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $url = buildStudentsLink(['sort' => $field, 'dir' => $nextDir, 'page' => 1], $search, $lopFilter, $sort, $dir);
    return '<a href="' . e($url) . '" class="sort-link">' . e($label) . $arrow . '</a>';
}

$flash = flashGet();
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
        <div style="display:flex; gap:10px;">
          <a class="btn btn-secondary" href="<?= e(buildStudentsLink(['export' => 'csv'], $search, $lopFilter, $sort, $dir)) ?>">⬇️ Xuất CSV</a>
          <a class="btn" href="student_form.php">+ Thêm sinh viên</a>
        </div>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
          <?= $flash['type'] === 'success' ? '✓' : '⚠️' ?> <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <form class="filter-bar" method="get" action="students.php">
        <div class="search-box">
          <input type="search" name="q" placeholder="🔍 Tìm theo mã SV, họ tên..." value="<?= e($search) ?>">
        </div>
        <select name="lop" onchange="this.form.submit()">
          <option value="">Tất cả các lớp (<?= $lopList ? array_sum(array_column($lopList, 'soluong')) : 0 ?>)</option>
          <?php foreach ($lopList as $lop): ?>
            <option value="<?= e($lop['malop']) ?>" <?= $lopFilter === $lop['malop'] ? 'selected' : '' ?>>
              <?= e($lop['malop']) ?> (<?= (int) $lop['soluong'] ?>)
            </option>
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
            <th><?= sortHeader('Mã SV', 'masv', $sort, $dir, $search, $lopFilter) ?></th>
            <th><?= sortHeader('Họ và tên', 'hoten', $sort, $dir, $search, $lopFilter) ?></th>
            <th><?= sortHeader('Ngày sinh', 'ngaysinh', $sort, $dir, $search, $lopFilter) ?></th>
            <th><?= sortHeader('Lớp', 'malop', $sort, $dir, $search, $lopFilter) ?></th>
            <th><?= sortHeader('Số môn có điểm', 'sodiem', $sort, $dir, $search, $lopFilter) ?></th>
            <th style="width:170px;">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="6" class="empty-state">Không tìm thấy sinh viên nào.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $sv): ?>
              <tr>
                <td><?= e($sv['masv']) ?></td>
                <td><?= e($sv['hoten']) ?></td>
                <td><?= $sv['ngaysinh'] ? e(date('d/m/Y', strtotime($sv['ngaysinh']))) : '—' ?></td>
                <td><?= e($sv['malop']) ?></td>
                <td><span class="badge badge-neutral"><?= (int) $sv['sodiem'] ?> môn</span></td>
                <td class="actions-cell">
                  <a class="btn btn-secondary btn-sm" href="student_form.php?masv=<?= urlencode($sv['masv']) ?>">✏️ Sửa</a>
                  <form method="post" action="students.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sinh viên này không? Toàn bộ điểm liên quan cũng sẽ bị xóa.');">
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
            <a class="btn btn-sm <?= $p === $page ? '' : 'btn-secondary' ?>" href="<?= e(buildStudentsLink(['page' => $p], $search, $lopFilter, $sort, $dir)) ?>"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
