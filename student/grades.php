<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireStudentLogin();

$pdo = getDbConnection();
$masv = $_SESSION['sv_masv'];
$search = trim($_GET['q'] ?? '');
$sort = in_array($_GET['sort'] ?? '', ['tenmh', 'tongket', 'tblop'], true) ? $_GET['sort'] : 'tenmh';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

$stmtMalop = $pdo->prepare('SELECT malop FROM tbl_sinhvien WHERE masv = ?');
$stmtMalop->execute([$masv]);
$malop = $stmtMalop->fetch()['malop'] ?? '';

$stmt = $pdo->prepare(
    'SELECT m.mamh, m.tenmh, m.sotinchi, d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky,
            (SELECT AVG(d2.diem_chuyencan * 0.10 + d2.diem_giuaky * 0.20 + d2.diem_cuoiky * 0.70)
             FROM tbl_diem d2
             JOIN tbl_sinhvien sv2 ON sv2.masv = d2.masv
             WHERE d2.mamh = d.mamh AND sv2.malop = ?) AS tb_lop
     FROM tbl_diem d
     JOIN tbl_monhoc m ON m.mamh = d.mamh
     WHERE d.masv = ?
     ORDER BY m.tenmh'
);
$stmt->execute([$malop, $masv]);
$allRows = $stmt->fetchAll();

// Tính điểm tổng kết từng môn + thống kê tổng quan (GPA hệ 10 theo tín chỉ)
$tongTinChi = 0;
$tongDiemNhanTinChi = 0;
$soMonDat = 0;
$soMonChuaDat = 0;

foreach ($allRows as &$row) {
    $row['tongket'] = tinhDiemTongKet(
        (float) $row['diem_chuyencan'],
        (float) $row['diem_giuaky'],
        (float) $row['diem_cuoiky']
    );
    $row['tb_lop'] = $row['tb_lop'] !== null ? round((float) $row['tb_lop'], 1) : null;
    $tongTinChi += (int) $row['sotinchi'];
    $tongDiemNhanTinChi += $row['tongket'] * (int) $row['sotinchi'];

    if ($row['tongket'] >= 5) {
        $soMonDat++;
    } else {
        $soMonChuaDat++;
    }
}
unset($row);

$diemTrungBinhTichLuy = $tongTinChi > 0 ? round($tongDiemNhanTinChi / $tongTinChi, 2) : 0;

usort($allRows, static function ($a, $b) use ($sort, $dir) {
    $mul = $dir === 'asc' ? 1 : -1;
    if ($sort === 'tongket') {
        return ($a['tongket'] <=> $b['tongket']) * $mul;
    }
    if ($sort === 'tblop') {
        return (($a['tb_lop'] ?? -1) <=> ($b['tb_lop'] ?? -1)) * $mul;
    }
    return strcmp($a['tenmh'], $b['tenmh']) * $mul;
});

// Áp bộ lọc tìm kiếm (chỉ ảnh hưởng danh sách hiển thị, không ảnh hưởng số liệu thống kê)
$displayRows = $search === ''
    ? $allRows
    : array_values(array_filter($allRows, static fn ($r) => stripos($r['tenmh'], $search) !== false));

function buildGradesPageLink(array $overrides, string $search, string $sort, string $dir): string
{
    $query = array_merge(['q' => $search, 'sort' => $sort, 'dir' => $dir], $overrides);
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return 'grades.php?' . http_build_query($query);
}

function studentSortHeader(string $label, string $field, string $sort, string $dir, string $search): string
{
    $nextDir = ($sort === $field && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $field ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $url = buildGradesPageLink(['sort' => $field, 'dir' => $nextDir], $search, $sort, $dir);
    return '<a href="' . e($url) . '" class="sort-link">' . e($label) . $arrow . '</a>';
}

$activeNav = 'grades';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Tra cứu điểm</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/student_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1>Bảng điểm của tôi</h1>
          <p>Tổng hợp kết quả học tập theo từng môn học, đối chiếu với điểm trung bình của lớp <?= e($malop) ?>.</p>
        </div>
        <button type="button" class="btn btn-secondary" onclick="window.print()">🖨️ In bảng điểm</button>
      </div>

      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-label">🎯 Điểm TB tích lũy (hệ 10)</div>
          <div class="stat-value accent"><?= e(number_format($diemTrungBinhTichLuy, 2)) ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">📦 Tổng số tín chỉ</div>
          <div class="stat-value"><?= $tongTinChi ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">✅ Số môn đạt</div>
          <div class="stat-value"><?= $soMonDat ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">⚠️ Số môn chưa đạt</div>
          <div class="stat-value"><?= $soMonChuaDat ?></div>
        </div>
      </div>

      <div class="filter-bar">
        <form class="search-box" method="get" action="grades.php">
          <input type="search" name="q" placeholder="🔍 Tìm theo tên môn học..." value="<?= e($search) ?>">
          <input type="hidden" name="sort" value="<?= e($sort) ?>">
          <input type="hidden" name="dir" value="<?= e($dir) ?>">
        </form>
      </div>

      <?php if (empty($displayRows)): ?>
        <div class="table-wrap"><div class="empty-state">Không tìm thấy môn học nào có điểm phù hợp.</div></div>
      <?php else: ?>
        <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Mã môn</th>
              <th><?= studentSortHeader('Tên môn học', 'tenmh', $sort, $dir, $search) ?></th>
              <th>Tín chỉ</th>
              <th>Chuyên cần (10%)</th>
              <th>Giữa kỳ (20%)</th>
              <th>Cuối kỳ (70%)</th>
              <th><?= studentSortHeader('Tổng kết', 'tongket', $sort, $dir, $search) ?></th>
              <th><?= studentSortHeader('TB lớp', 'tblop', $sort, $dir, $search) ?></th>
              <th>Xếp loại</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($displayRows as $r): ?>
              <?php
                $dat = $r['tongket'] >= 5;
                $soSanh = $r['tb_lop'] !== null ? $r['tongket'] - $r['tb_lop'] : null;
              ?>
              <tr>
                <td><?= e($r['mamh']) ?></td>
                <td><?= e($r['tenmh']) ?></td>
                <td><?= (int) $r['sotinchi'] ?></td>
                <td><?= e(number_format((float) $r['diem_chuyencan'], 1)) ?></td>
                <td><?= e(number_format((float) $r['diem_giuaky'], 1)) ?></td>
                <td><?= e(number_format((float) $r['diem_cuoiky'], 1)) ?></td>
                <td class="tk-value"><?= e(number_format($r['tongket'], 1)) ?></td>
                <td>
                  <?php if ($r['tb_lop'] !== null): ?>
                    <?= e(number_format($r['tb_lop'], 1)) ?>
                    <?php if ($soSanh > 0): ?>
                      <span class="badge badge-pass">▲ +<?= e(number_format($soSanh, 1)) ?></span>
                    <?php elseif ($soSanh < 0): ?>
                      <span class="badge badge-fail">▼ <?= e(number_format($soSanh, 1)) ?></span>
                    <?php endif; ?>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($dat): ?>
                    <span class="badge badge-pass">✓ Đạt</span>
                  <?php else: ?>
                    <span class="badge badge-fail">✕ Chưa đạt</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
