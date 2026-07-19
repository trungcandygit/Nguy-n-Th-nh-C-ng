<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireAdminLogin();

$pdo = getDbConnection();
$monHocList = $pdo->query('SELECT mamh, tenmh, sotinchi FROM tbl_monhoc ORDER BY tenmh')->fetchAll();
$lopList = $pdo->query('SELECT DISTINCT malop FROM tbl_sinhvien ORDER BY malop')->fetchAll(PDO::FETCH_COLUMN);

$mamh = trim($_GET['mamh'] ?? $_POST['mamh'] ?? '');
$lopFilter = trim($_GET['lop'] ?? $_POST['lop'] ?? '');
$search = trim($_GET['q'] ?? $_POST['q'] ?? '');
$sort = in_array($_GET['sort'] ?? '', ['masv', 'hoten', 'tk'], true) ? $_GET['sort'] : 'masv';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flashSet('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
    } elseif ($mamh === '') {
        flashSet('error', 'Vui lòng chọn môn học.');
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
            flashSet('error', 'Điểm không hợp lệ (phải là số từ 0 đến 10) cho sinh viên: ' . implode(', ', $invalidStudents)
                . '. Các điểm hợp lệ khác đã được lưu.');
        } elseif ($soDaLuu > 0) {
            flashSet('success', 'Đã lưu điểm thành công cho ' . $soDaLuu . ' sinh viên.');
        } else {
            flashSet('success', 'Không có thay đổi nào để lưu.');
        }
    }

    redirect('grades.php?' . http_build_query(array_filter(['mamh' => $mamh, 'lop' => $lopFilter, 'q' => $search, 'sort' => $sort, 'dir' => $dir])));
}

$students = [];
$daNhap = 0;
$tongDiemLop = 0;
$soMonCoDiemLop = 0;

if ($mamh !== '') {
    $conditions = ['1 = 1'];
    $params = [$mamh];

    if ($lopFilter !== '') {
        $conditions[] = 'sv.malop = ?';
        $params[] = $lopFilter;
    }

    if ($search !== '') {
        $conditions[] = '(sv.masv LIKE ? OR sv.hoten LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like);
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

    foreach ($students as &$sv) {
        $coDiem = $sv['diem_chuyencan'] !== null && $sv['diem_giuaky'] !== null && $sv['diem_cuoiky'] !== null;
        $sv['tongket'] = $coDiem ? tinhDiemTongKet((float) $sv['diem_chuyencan'], (float) $sv['diem_giuaky'], (float) $sv['diem_cuoiky']) : null;

        if ($coDiem) {
            $daNhap++;
            $tongDiemLop += $sv['tongket'];
            $soMonCoDiemLop++;
        }
    }
    unset($sv);

    usort($students, static function ($a, $b) use ($sort, $dir) {
        $mul = $dir === 'asc' ? 1 : -1;
        if ($sort === 'tk') {
            return (($a['tongket'] ?? -1) <=> ($b['tongket'] ?? -1)) * $mul;
        }
        if ($sort === 'hoten') {
            return strcmp($a['hoten'], $b['hoten']) * $mul;
        }
        return strcmp($a['masv'], $b['masv']) * $mul;
    });
}

$diemTBLop = $soMonCoDiemLop > 0 ? round($tongDiemLop / $soMonCoDiemLop, 2) : null;

// Xuất bảng điểm hiện tại ra CSV
if (($_GET['export'] ?? '') === 'csv' && $mamh !== '') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bang_diem_' . $mamh . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Mã SV', 'Họ và tên', 'Lớp', 'Chuyên cần', 'Giữa kỳ', 'Cuối kỳ', 'Tổng kết']);
    foreach ($students as $sv) {
        fputcsv($out, [
            $sv['masv'],
            $sv['hoten'],
            $sv['malop'],
            $sv['diem_chuyencan'] !== null ? number_format((float) $sv['diem_chuyencan'], 1) : '',
            $sv['diem_giuaky'] !== null ? number_format((float) $sv['diem_giuaky'], 1) : '',
            $sv['diem_cuoiky'] !== null ? number_format((float) $sv['diem_cuoiky'], 1) : '',
            $sv['tongket'] !== null ? number_format($sv['tongket'], 1) : '',
        ]);
    }
    fclose($out);
    exit;
}

function buildGradesLink(array $overrides, string $mamh, string $lopFilter, string $search, string $sort, string $dir): string
{
    $query = array_merge(['mamh' => $mamh, 'lop' => $lopFilter, 'q' => $search, 'sort' => $sort, 'dir' => $dir], $overrides);
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return 'grades.php?' . http_build_query($query);
}

function gradeSortHeader(string $label, string $field, string $sort, string $dir, string $mamh, string $lopFilter, string $search): string
{
    $nextDir = ($sort === $field && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $field ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $url = buildGradesLink(['sort' => $field, 'dir' => $nextDir], $mamh, $lopFilter, $search, $sort, $dir);
    return '<a href="' . e($url) . '" class="sort-link">' . e($label) . $arrow . '</a>';
}

$flash = flashGet();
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
        <?php if ($mamh !== '' && !empty($students)): ?>
          <a class="btn btn-secondary" href="<?= e(buildGradesLink(['export' => 'csv'], $mamh, $lopFilter, $search, $sort, $dir)) ?>">⬇️ Xuất CSV</a>
        <?php endif; ?>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
          <?= $flash['type'] === 'success' ? '✓' : '⚠️' ?> <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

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
        <div class="search-box">
          <input type="search" name="q" placeholder="🔍 Tìm sinh viên..." value="<?= e($search) ?>">
        </div>
        <button type="submit" class="btn btn-sm">Lọc</button>
      </form>

      <?php if ($mamh !== ''): ?>
        <div class="stat-grid">
          <div class="stat-card">
            <div class="stat-label">👥 Sinh viên hiển thị</div>
            <div class="stat-value"><?= count($students) ?></div>
          </div>
          <div class="stat-card">
            <div class="stat-label">📝 Đã nhập điểm</div>
            <div class="stat-value accent" id="progress-counter"><?= $daNhap ?> / <?= count($students) ?></div>
          </div>
          <div class="stat-card">
            <div class="stat-label">📊 Điểm TB cả lớp (môn này)</div>
            <div class="stat-value"><?= $diemTBLop !== null ? e(number_format($diemTBLop, 2)) : '—' ?></div>
          </div>
        </div>

        <?php if (empty($students)): ?>
          <div class="table-wrap"><div class="empty-state">Không có sinh viên nào phù hợp với bộ lọc đã chọn.</div></div>
        <?php else: ?>
          <form method="post" action="grades.php" id="grades-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="mamh" value="<?= e($mamh) ?>">
            <input type="hidden" name="lop" value="<?= e($lopFilter) ?>">
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="dir" value="<?= e($dir) ?>">

            <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th><?= gradeSortHeader('Mã SV', 'masv', $sort, $dir, $mamh, $lopFilter, $search) ?></th>
                  <th><?= gradeSortHeader('Họ và tên', 'hoten', $sort, $dir, $mamh, $lopFilter, $search) ?></th>
                  <th>Lớp</th>
                  <th>Chuyên cần (10%)</th>
                  <th>Giữa kỳ (20%)</th>
                  <th>Cuối kỳ (70%)</th>
                  <th><?= gradeSortHeader('Tổng kết (dự kiến)', 'tk', $sort, $dir, $mamh, $lopFilter, $search) ?></th>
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
                             name="diem_chuyencan[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>"
                             data-original="<?= $sv['diem_chuyencan'] !== null ? e(number_format((float) $sv['diem_chuyencan'], 1)) : '' ?>"
                             oninput="capDiemTucThoi('<?= $masvSafe ?>')"
                             value="<?= $sv['diem_chuyencan'] !== null ? e(number_format((float) $sv['diem_chuyencan'], 1)) : '' ?>">
                    </td>
                    <td>
                      <input class="score-input" type="number" step="0.1" min="0" max="10"
                             name="diem_giuaky[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>"
                             data-original="<?= $sv['diem_giuaky'] !== null ? e(number_format((float) $sv['diem_giuaky'], 1)) : '' ?>"
                             oninput="capDiemTucThoi('<?= $masvSafe ?>')"
                             value="<?= $sv['diem_giuaky'] !== null ? e(number_format((float) $sv['diem_giuaky'], 1)) : '' ?>">
                    </td>
                    <td>
                      <input class="score-input" type="number" step="0.1" min="0" max="10"
                             name="diem_cuoiky[<?= $masvSafe ?>]" data-row="<?= $masvSafe ?>"
                             data-original="<?= $sv['diem_cuoiky'] !== null ? e(number_format((float) $sv['diem_cuoiky'], 1)) : '' ?>"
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
    // Tính điểm tổng kết dự kiến ngay khi Admin nhập, và tô sáng các ô vừa chỉnh sửa.
    // Trọng số: chuyên cần 10%, giữa kỳ 20%, cuối kỳ 70%. Việc lưu điểm vẫn được backend kiểm tra lại.
    function capDiemTucThoi(masv) {
      const ccInput = document.querySelector(`[name="diem_chuyencan[${masv}]"]`);
      const gkInput = document.querySelector(`[name="diem_giuaky[${masv}]"]`);
      const ckInput = document.querySelector(`[name="diem_cuoiky[${masv}]"]`);
      const tkEl = document.getElementById(`tk-${masv}`);
      const badgeEl = document.getElementById(`badge-${masv}`);

      [ccInput, gkInput, ckInput].forEach(function (input) {
        input.classList.toggle('dirty', input.value !== input.dataset.original);
      });

      const cc = parseFloat(ccInput.value);
      const gk = parseFloat(gkInput.value);
      const ck = parseFloat(ckInput.value);

      if (isNaN(cc) || isNaN(gk) || isNaN(ck)) {
        tkEl.textContent = '—';
        badgeEl.textContent = '';
        badgeEl.className = 'badge';
        capNhatBoDem();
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
      capNhatBoDem();
    }

    // Cập nhật số đếm "Đã nhập điểm: X / Y" theo thời gian thực khi Admin gõ điểm.
    function capNhatBoDem() {
      const counter = document.getElementById('progress-counter');
      if (!counter) {
        return;
      }
      const tkSpans = document.querySelectorAll('[id^="tk-"]');
      let daNhap = 0;
      tkSpans.forEach(function (el) {
        if (el.textContent !== '—') {
          daNhap++;
        }
      });
      counter.textContent = daNhap + ' / ' + tkSpans.length;
    }

    document.querySelectorAll('[id^="tk-"]').forEach(function (el) {
      capDiemTucThoi(el.id.replace('tk-', ''));
    });
  </script>
</body>
</html>
