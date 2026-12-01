<?php
function admin_mulai($judul, $aktif = '')
{
    $admin = wajib_admin();
    $inisial = strtoupper(mb_substr(trim($admin['nama']), 0, 1) ?: 'A');
    $menu = [
        'dashboard' => ['Dashboard', 'index.php', 'dashboard'],
        'peserta'   => ['Data Peserta', 'peserta.php', 'groups'],
        'jadwal'    => ['Jadwal Latihan', 'jadwal.php', 'calendar_month'],
        'absensi'   => ['Data Absensi', 'absensi.php', 'fact_check'],
        'grafik'    => ['Grafik Kehadiran', 'grafik.php', 'bar_chart'],
        'laporan'   => ['Laporan', 'laporan.php', 'description'],
        'reset'     => ['Reset Password', 'reset.php', 'lock_reset'],
        'lokasi'    => ['Lokasi Latihan', 'jadwal.php?tab=lokasi', 'location_on'],
    ];
    ?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | Admin Karate</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20,500,0,0&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/admin.css">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <div class="sidebar-top">
      <a href="index.php" class="sidebar-brand">
        <span class="sidebar-logo">
          <img src="../assets/admin/logo-karate-side.svg" alt="Karate Dojo">
        </span>
        <span>
          <span class="sidebar-brand-title" style="display:block">Karate Dojo</span>
          <span class="sidebar-brand-sub" style="display:block">Manajemen Latihan</span>
        </span>
      </a>
      <nav class="sidebar-nav" aria-label="Menu Utama Admin">
        <?php foreach ($menu as $k => [$label, $href, $ikon]): ?>
          <a href="<?= e($href) ?>" class="nav-item <?= $aktif === $k ? 'active' : '' ?>">
            <span class="material-symbols-outlined"><?= e($ikon) ?></span>
            <span><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="sidebar-bottom">
      <a href="logout.php" class="nav-item">
        <span class="material-symbols-outlined">logout</span>
        <span>Keluar</span>
      </a>
    </div>
  </aside>
  <div class="admin-main">
    <header class="topbar">
      <h1 class="topbar-title"><?= e($judul) ?></h1>
      <div class="topbar-user">
        <div class="avatar-circle"><?= e($inisial) ?></div>
        <span class="topbar-username"><?= e($admin['nama']) ?></span>
      </div>
    </header>
    <main class="page-content">
<?php
    return $admin;
}

function admin_selesai()
{
    ?>
    </main>
  </div>
</div>
</body>
</html>
<?php
}

function admin_badge($status)
{
    $map = [
        'Hadir'       => ['hadir', 'Hadir'],
        'Izin'        => ['izin', 'Izin'],
        'Tidak Hadir' => ['tidak', 'Tidak Hadir'],
    ];
    [$cls, $lbl] = $map[$status] ?? ['netral', $status];
    return '<span class="status-pill ' . e($cls) . '"><span class="dot"></span>' . e($lbl) . '</span>';
}
