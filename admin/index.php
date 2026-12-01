<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Dashboard', 'dashboard');

$jumlahPeserta = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE role = 'peserta' AND status_aktif = 1")->fetchColumn();

$jadwalHariIni = $pdo->query("SELECT * FROM jadwal_latihan WHERE tanggal = CURDATE() ORDER BY jam_mulai ASC")->fetchAll();
$jumlahJadwalHariIni = count($jadwalHariIni);

$bulanStat = $pdo->query("
    SELECT
        COUNT(*) AS total_catatan,
        SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
        SUM(CASE WHEN k.status = 'Izin' THEN 1 ELSE 0 END) AS total_izin
    FROM kehadiran k
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    WHERE YEAR(j.tanggal) = YEAR(CURDATE()) AND MONTH(j.tanggal) = MONTH(CURDATE())
")->fetch();

$totalCatatan = (int) ($bulanStat['total_catatan'] ?? 0);
$totalHadir   = (int) ($bulanStat['total_hadir'] ?? 0);
$totalIzin    = (int) ($bulanStat['total_izin'] ?? 0);
$persenHadir  = $totalCatatan > 0 ? (int) round(($totalHadir / $totalCatatan) * 100) : 0;

$absensiTerbaru = $pdo->query("
    SELECT k.status, p.nama, j.nama_latihan
    FROM kehadiran k
    JOIN pengguna p ON p.id_pengguna = k.id_pengguna
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    ORDER BY k.waktu_absen DESC, k.id_kehadiran DESC
    LIMIT 5
")->fetchAll();
?>
<section class="section-head">
  <div>
    <h2>Halo, <?= e($admin['nama']) ?></h2>
    <p>Ringkasan kegiatan latihan karate, jadwal hari ini, dan catatan absensi terbaru.</p>
  </div>
</section>

<section class="stats-grid">
  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Jumlah Peserta</span>
      <span class="stat-icon blue"><img src="../assets/admin/stat-users.svg" alt=""></span>
    </div>
    <div>
      <div class="stat-value"><?= $jumlahPeserta ?></div>
      <div class="stat-sub">Peserta aktif terdaftar</div>
    </div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Jadwal Hari Ini</span>
      <span class="stat-icon blue"><img src="../assets/admin/stat-calendar.svg" alt=""></span>
    </div>
    <div>
      <div class="stat-value"><?= $jumlahJadwalHariIni ?></div>
      <div class="stat-sub">Sesi latihan terjadwal</div>
    </div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Kehadiran Bulan Ini</span>
      <span class="stat-icon green"><img src="../assets/admin/stat-check.svg" alt=""></span>
    </div>
    <div>
      <div class="stat-value"><?= $persenHadir ?>%</div>
      <div class="stat-sub">Rata-rata hadir bulan ini</div>
    </div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Izin Bulan Ini</span>
      <span class="stat-icon amber"><img src="../assets/admin/stat-izin.svg" alt=""></span>
    </div>
    <div>
      <div class="stat-value"><?= $totalIzin ?></div>
      <div class="stat-sub">Pengajuan izin tercatat</div>
    </div>
  </article>
</section>

<section class="dashboard-grid">
  <article class="card">
    <div class="card-head">
      <div>
        <h3>Jadwal Hari Ini</h3>
        <p>Daftar sesi latihan aktif</p>
      </div>
    </div>
    <?php if ($jadwalHariIni): ?>
      <div class="session-list">
        <?php foreach ($jadwalHariIni as $j): ?>
          <div class="session-item">
            <div class="session-item-title"><?= e($j['nama_latihan']) ?></div>
            <div class="session-meta">
              <span>
                <img src="../assets/admin/icon-clock.svg" alt="">
                <?= e(substr($j['jam_mulai'], 0, 5) . ' – ' . substr($j['jam_selesai'], 0, 5) . ' WIB') ?>
              </span>
              <span>
                <img src="../assets/admin/icon-pin.svg" alt="">
                <?= e($j['lokasi']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <span class="material-symbols-outlined">event_busy</span>
        <p>Belum ada jadwal latihan hari ini.</p>
      </div>
    <?php endif; ?>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h3>Absensi Terbaru</h3>
        <p>Pembaruan kehadiran peserta terbaru</p>
      </div>
    </div>
    <?php if ($absensiTerbaru): ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama</th>
              <th>Latihan</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($absensiTerbaru as $row): ?>
              <tr>
                <td><?= e($row['nama']) ?></td>
                <td style="color:var(--teks-sekunder)"><?= e($row['nama_latihan']) ?></td>
                <td><?= admin_badge($row['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <span class="material-symbols-outlined">fact_check</span>
        <p>Belum ada catatan absensi.</p>
      </div>
    <?php endif; ?>
  </article>
</section>
<?php admin_selesai();
