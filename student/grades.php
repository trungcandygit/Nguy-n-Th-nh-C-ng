<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireStudentLogin();

$pdo = getDbConnection();
$masv = $_SESSION['sv_masv'];
$search = trim($_GET['q'] ?? '');

$stmt = $pdo->prepare(
    'SELECT m.mamh, m.tenmh, m.sotinchi, d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky
     FROM tbl_diem d
     JOIN tbl_monhoc m ON m.mamh = d.mamh
     WHERE d.masv = ?
     ORDER BY m.tenmh'
);
$stmt->execute([$masv]);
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

// Áp bộ lọc tìm kiếm (chỉ ảnh hưởng danh sách hiển thị, không ảnh hưởng số liệu thống kê)
$displayRows = $search === ''
    ? $allRows
    : array_values(array_filter($allRows, static fn ($r) => stripos($r['tenmh'], $search) !== false));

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
          <p>Tổng hợp kết quả học tập theo từng môn học.</p>
        </div>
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
              <th>Tên môn học</th>
              <th>Tín chỉ</th>
              <th>Chuyên cần (10%)</th>
              <th>Giữa kỳ (20%)</th>
              <th>Cuối kỳ (70%)</th>
              <th>Tổng kết</th>
              <th>Xếp loại</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($displayRows as $r): ?>
              <?php $dat = $r['tongket'] >= 5; ?>
              <tr>
                <td><?= e($r['mamh']) ?></td>
                <td><?= e($r['tenmh']) ?></td>
                <td><?= (int) $r['sotinchi'] ?></td>
                <td><?= e(number_format((float) $r['diem_chuyencan'], 1)) ?></td>
                <td><?= e(number_format((float) $r['diem_giuaky'], 1)) ?></td>
                <td><?= e(number_format((float) $r['diem_cuoiky'], 1)) ?></td>
                <td class="tk-value"><?= e(number_format($r['tongket'], 1)) ?></td>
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
