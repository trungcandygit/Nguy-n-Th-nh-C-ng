<?php
/** @var string $activeNav Tên trang hiện tại: 'dashboard' | 'grades' */
$activeNav = $activeNav ?? '';
?>
<aside class="sidebar">
  <div class="brand">🎓 Cổng Sinh viên</div>
  <div class="brand-sub">Hệ thống quản lý sinh viên</div>
  <nav>
    <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><span class="icon">🏠</span> Trang chủ</a>
    <a href="grades.php" class="<?= $activeNav === 'grades' ? 'active' : '' ?>"><span class="icon">📊</span> Tra cứu điểm</a>
    <a href="logout.php" class="logout"><span class="icon">🚪</span> Đăng xuất</a>
  </nav>
  <div class="user-box">
    <strong><?= e($_SESSION['sv_hoten'] ?? '') ?></strong>
    MSV: <?= e($_SESSION['sv_masv'] ?? '') ?>
  </div>
</aside>
