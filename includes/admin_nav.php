<?php
/** @var string $activeNav Tên trang hiện tại: 'dashboard' | 'students' | 'grades' */
$activeNav = $activeNav ?? '';
?>
<aside class="sidebar">
  <div class="brand">🛠️ Trang Quản trị</div>
  <div class="brand-sub">Hệ thống quản lý sinh viên</div>
  <nav>
    <a href="dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><span class="icon">🏠</span> Trang chủ</a>
    <a href="students.php" class="<?= $activeNav === 'students' ? 'active' : '' ?>"><span class="icon">👥</span> Quản lý sinh viên</a>
    <a href="grades.php" class="<?= $activeNav === 'grades' ? 'active' : '' ?>"><span class="icon">📝</span> Cập nhật điểm</a>
    <a href="logout.php" class="logout"><span class="icon">🚪</span> Đăng xuất</a>
  </nav>
  <div class="user-box">
    <strong><?= e($_SESSION['admin_fullname'] ?? '') ?></strong>
    Quản trị viên
  </div>
</aside>
