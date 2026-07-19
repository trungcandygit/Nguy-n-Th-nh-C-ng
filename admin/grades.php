<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$monHocList = $pdo->query('SELECT mamh, tenmh, sotinchi FROM tbl_monhoc ORDER BY tenmh')->fetchAll();

$message = '';
$error = '';
$mamh = trim($_GET['mamh'] ?? $_POST['mamh'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } elseif ($mamh === '') {
        $error = 'Vui lòng chọn môn học.';
    } else {
        $chuyenCanArr = $_POST['diem_chuyencan'] ?? [];
        $giuaKyArr = $_POST['diem_giuaky'] ?? [];
        $cuoiKyArr = $_POST['diem_cuoiky'] ?? [];
        $invalidStudents = [];

        $upsert = $pdo->prepare(
            'INSERT INTO tbl_diem (masv, mamh, diem_chuyencan, diem_giuaky, diem_cuoiky)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                diem_chuyencan = VALUES(diem_chuyencan),
                diem_giuaky = VALUES(diem_giuaky),
                diem_cuoiky = VALUES(diem_cuoiky)'
        );

        foreach ($chuyenCanArr as $masv => $cc) {
            $gk = $giuaKyArr[$masv] ?? '';
            $ck = $cuoiKyArr[$masv] ?? '';

            // Bỏ qua sinh viên chưa nhập điểm nào cho môn học này
            if ($cc === '' && $gk === '' && $ck === '') {
                continue;
            }

            if (!isDiemHopLe($cc) || !isDiemHopLe($gk) || !isDiemHopLe($ck)) {
                $invalidStudents[] = $masv;
                continue;
            }

            $upsert->execute([$masv, $mamh, (float) $cc, (float) $gk, (float) $ck]);
        }

        if (!empty($invalidStudents)) {
            $error = 'Điểm không hợp lệ (phải là số từ 0 đến 10) cho sinh viên: ' . implode(', ', $invalidStudents)
                . '. Các điểm hợp lệ khác đã được lưu.';
        } else {
            $message = 'Đã lưu điểm thành công.';
        }
    }
}

$students = [];
if ($mamh !== '') {
    $stmt = $pdo->prepare(
        'SELECT sv.masv, sv.hoten, sv.malop,
                d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky
         FROM tbl_sinhvien sv
         LEFT JOIN tbl_diem d ON d.masv = sv.masv AND d.mamh = ?
         ORDER BY sv.masv'
    );
    $stmt->execute([$mamh]);
    $students = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Cập nhật điểm</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
  <div class="container">
    <h1>Cập nhật điểm số</h1>

    <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <div class="card" style="margin-bottom:20px;">
      <form method="get" action="grades.php" class="form-group" style="margin-bottom:0;">
        <label for="mamh">Chọn môn học</label>
        <select id="mamh" name="mamh" onchange="this.form.submit()">
          <option value="">-- Chọn môn học --</option>
          <?php foreach ($monHocList as $mh): ?>
            <option value="<?= e($mh['mamh']) ?>" <?= $mamh === $mh['mamh'] ? 'selected' : '' ?>>
              <?= e($mh['tenmh']) ?> (<?= (int) $mh['sotinchi'] ?> tín chỉ)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if ($mamh !== ''): ?>
      <form method="post" action="grades.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="mamh" value="<?= e($mamh) ?>">

        <table>
          <thead>
            <tr>
              <th>Mã SV</th>
              <th>Họ và tên</th>
              <th>Lớp</th>
              <th>Chuyên cần (10%)</th>
              <th>Giữa kỳ (20%)</th>
              <th>Cuối kỳ (70%)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $sv): ?>
              <tr>
                <td><?= e($sv['masv']) ?></td>
                <td><?= e($sv['hoten']) ?></td>
                <td><?= e($sv['malop']) ?></td>
                <td>
                  <input class="score-input" type="number" step="0.1" min="0" max="10"
                         name="diem_chuyencan[<?= e($sv['masv']) ?>]"
                         value="<?= $sv['diem_chuyencan'] !== null ? e(number_format((float) $sv['diem_chuyencan'], 1)) : '' ?>">
                </td>
                <td>
                  <input class="score-input" type="number" step="0.1" min="0" max="10"
                         name="diem_giuaky[<?= e($sv['masv']) ?>]"
                         value="<?= $sv['diem_giuaky'] !== null ? e(number_format((float) $sv['diem_giuaky'], 1)) : '' ?>">
                </td>
                <td>
                  <input class="score-input" type="number" step="0.1" min="0" max="10"
                         name="diem_cuoiky[<?= e($sv['masv']) ?>]"
                         value="<?= $sv['diem_cuoiky'] !== null ? e(number_format((float) $sv['diem_cuoiky'], 1)) : '' ?>">
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <button type="submit" class="btn" style="margin-top:16px;">Cập nhật điểm</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
