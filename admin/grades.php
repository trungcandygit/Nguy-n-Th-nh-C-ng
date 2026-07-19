<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$monHocList = $pdo->query('SELECT mamh, tenmh, sotinchi FROM tbl_monhoc ORDER BY tenmh')->fetchAll();
$lopList = $pdo->query('SELECT DISTINCT malop FROM tbl_sinhvien ORDER BY malop')->fetchAll(PDO::FETCH_COLUMN);

$message = '';
$error = '';
$mamh = trim($_GET['mamh'] ?? $_POST['mamh'] ?? '');
$lopFilter = trim($_GET['lop'] ?? $_POST['lop'] ?? '');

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
        $soDaLuu = 0;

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
            $soDaLuu++;
        }

        if (!empty($invalidStudents)) {
            $error = 'Điểm không hợp lệ (phải là số từ 0 đến 10) cho sinh viên: ' . implode(', ', $invalidStudents)
                . '. Các điểm hợp lệ khác đã được lưu.';
        } elseif ($soDaLuu > 0) {
            $message = 'Đã lưu điểm thành công cho ' . $soDaLuu . ' sinh viên.';
        } else {
            $message = 'Không có thay đổi nào để lưu.';
        }
    }
}

$students = [];
if ($mamh !== '') {
    $conditions = ['1 = 1'];
    $params = [$mamh];

    if ($lopFilter !== '') {
        $conditions[] = 'sv.malop = ?';
        $params[] = $lopFilter;
    }

    $stmt = $pdo->prepare(
        'SELECT sv.masv, sv.hoten, sv.malop,
                d.diem_chuyencan, d.diem_giuaky, d.diem_cuoiky
         FROM tbl_sinhvien sv
         LEFT JOIN tbl_diem d ON d.masv = sv.masv AND d.mamh = ?
         WHERE ' . implode(' AND ', $conditions) . '
         ORDER BY sv.masv'
    );
    $stmt->execute($params);
    $students = $stmt->fetchAll();
}

$activeNav = 'grades';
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
  <div class="app-shell">
    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <h1>Cập nhật điểm số</h1>
          <p>Chọn môn học để nhập hoặc chỉnh sửa điểm cho từng sinh viên.</p>
        </div>
      </div>

      <?php if ($message): ?><div class="alert alert-success">✓ <?= e($message) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>

      <form method="get" action="grades.php" class="filter-bar">
        <select id="mamh" name="mamh" onchange="this.form.submit()">
          <option value="">-- Chọn môn học --</option>
          <?php foreach ($monHocList as $mh): ?>
            <option value="<?= e($mh['mamh']) ?>" <?= $mamh === $mh['mamh'] ? 'selected' : '' ?>>
              <?= e($mh['tenmh']) ?> (<?= (int) $mh['sotinchi'] ?> tín chỉ)
            </option>
          <?php endforeach; ?>
        </select>
        <select name="lop" onchange="this.form.submit()">
          <option value="">Tất cả các lớp</option>
          <?php foreach ($lopList as $lop): ?>
            <option value="<?= e($lop) ?>" <?= $lopFilter === $lop ? 'selected' : '' ?>><?= e($lop) ?></option>
          <?php endforeach; ?>
        </select>
      </form>

      <?php if ($mamh !== ''): ?>
        <?php if (empty($students)): ?>
          <div class="table-wrap"><div class="empty-state">Không có sinh viên nào phù hợp với bộ lọc đã chọn.</div></div>
        <?php else: ?>
          <form method="post" action="grades.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="mamh" value="<?= e($mamh) ?>">
            <input type="hidden" name="lop" value="<?= e($lopFilter) ?>">

            <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Mã SV</th>
                  <th>Họ và tên</th>
                  <th>Lớp</th>
                  <th>Chuyên cần (10%)</th>
                  <th>Giữa kỳ (20%)</th>
                  <th>Cuối kỳ (70%)</th>
                  <th>Tổng kết (dự kiến)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $sv): ?>
                  <?php $masvSafe = e($sv['masv']); ?>
                  <tr>
                    <td><?= $masvSafe ?></td>
                    <td><?= e($sv['hoten']) ?></td>
                    <td><?= e($sv['malop']) ?></td>
                    <td>
                      <input class="score-input" type="number" step="0.1" min="0" max="10"
                             name="diem_chuyencan[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>" data-field="cc"
                             oninput="capDiemTucThoi('<?= $masvSafe ?>')"
                             value="<?= $sv['diem_chuyencan'] !== null ? e(number_format((float) $sv['diem_chuyencan'], 1)) : '' ?>">
                    </td>
                    <td>
                      <input class="score-input" type="number" step="0.1" min="0" max="10"
                             name="diem_giuaky[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>" data-field="gk"
                             oninput="capDiemTucThoi('<?= $masvSafe ?>')"
                             value="<?= $sv['diem_giuaky'] !== null ? e(number_format((float) $sv['diem_giuaky'], 1)) : '' ?>">
                    </td>
                    <td>
                      <input class="score-input" type="number" step="0.1" min="0" max="10"
                             name="diem_cuoiky[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>" data-field="ck"
                             oninput="capDiemTucThoi('<?= $masvSafe ?>')"
                             value="<?= $sv['diem_cuoiky'] !== null ? e(number_format((float) $sv['diem_cuoiky'], 1)) : '' ?>">
                    </td>
                    <td>
                      <span class="tk-value" id="tk-<?= $masvSafe ?>">—</span>
                      <span class="badge" id="badge-<?= $masvSafe ?>" style="margin-left:6px;"></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            </div>

            <button type="submit" class="btn" style="margin-top:18px;">💾 Cập nhật điểm</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </main>
  </div>

  <script>
    // Tính điểm tổng kết dự kiến ngay khi Admin nhập, giúp kiểm tra nhanh trước khi lưu.
    // Trọng số: chuyên cần 10%, giữa kỳ 20%, cuối kỳ 70%. Việc lưu điểm vẫn được backend kiểm tra lại.
    function capDiemTucThoi(masv) {
      const cc = parseFloat(document.querySelector(`[name="diem_chuyencan[${masv}]"]`).value);
      const gk = parseFloat(document.querySelector(`[name="diem_giuaky[${masv}]"]`).value);
      const ck = parseFloat(document.querySelector(`[name="diem_cuoiky[${masv}]"]`).value);
      const tkEl = document.getElementById(`tk-${masv}`);
      const badgeEl = document.getElementById(`badge-${masv}`);

      if (isNaN(cc) || isNaN(gk) || isNaN(ck)) {
        tkEl.textContent = '—';
        badgeEl.textContent = '';
        badgeEl.className = 'badge';
        return;
      }

      const tongKet = Math.round((cc * 0.10 + gk * 0.20 + ck * 0.70) * 10) / 10;
      tkEl.textContent = tongKet.toFixed(1);

      if (tongKet >= 5) {
        badgeEl.textContent = '✓ Đạt';
        badgeEl.className = 'badge badge-pass';
      } else {
        badgeEl.textContent = '✕ Chưa đạt';
        badgeEl.className = 'badge badge-fail';
      }
    }

    document.querySelectorAll('[id^="tk-"]').forEach(function (el) {
      capDiemTucThoi(el.id.replace('tk-', ''));
    });
  </script>
</body>
</html>
