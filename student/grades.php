<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireStudentLogin();

$pdo = getDbConnection();
$masv = $_SESSION['sv_masv'];
$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT m.mamh, m.tenmh, m.sotinchi, d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky
         FROM tbl_diem d
         JOIN tbl_monhoc m ON m.mamh = d.mamh
         WHERE d.masv = ? AND m.tenmh LIKE ?
         ORDER BY m.tenmh'
    );
    $stmt->execute([$masv, '%' . $search . '%']);
} else {
    $stmt = $pdo->prepare(
        'SELECT m.mamh, m.tenmh, m.sotinchi, d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky
         FROM tbl_diem d
         JOIN tbl_monhoc m ON m.mamh = d.mamh
         WHERE d.masv = ?
         ORDER BY m.tenmh'
    );
    $stmt->execute([$masv]);
}

$rows = $stmt->fetchAll();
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
  <?php include __DIR__ . '/../includes/student_nav.php'; ?>
  <div class="container">
    <div class="toolbar">
      <h1 style="margin:0;">Bảng điểm của tôi</h1>
      <form class="search-box" method="get" action="grades.php">
        <input type="text" name="q" placeholder="Tìm theo tên môn học..." value="<?= e($search) ?>">
      </form>
    </div>

    <?php if (empty($rows)): ?>
      <div class="card">Không tìm thấy môn học nào có điểm phù hợp.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Mã môn</th>
            <th>Tên môn học</th>
            <th>Số tín chỉ</th>
            <th>Chuyên cần (10%)</th>
            <th>Giữa kỳ (20%)</th>
            <th>Cuối kỳ (70%)</th>
            <th>Tổng kết</th>
            <th>Xếp loại</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $tongKet = tinhDiemTongKet(
                  (float) $r['diem_chuyencan'],
                  (float) $r['diem_giuaky'],
                  (float) $r['diem_cuoiky']
              );
              $dat = $tongKet >= 5;
            ?>
            <tr>
              <td><?= e($r['mamh']) ?></td>
              <td><?= e($r['tenmh']) ?></td>
              <td><?= (int) $r['sotinchi'] ?></td>
              <td><?= e(number_format((float) $r['diem_chuyencan'], 1)) ?></td>
              <td><?= e(number_format((float) $r['diem_giuaky'], 1)) ?></td>
              <td><?= e(number_format((float) $r['diem_cuoiky'], 1)) ?></td>
              <td><strong><?= e(number_format($tongKet, 1)) ?></strong></td>
              <td>
                <?php if ($dat): ?>
                  <span class="badge badge-pass">Đạt</span>
                <?php else: ?>
                  <span class="badge badge-fail">Chưa đạt</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</body>
</html>
