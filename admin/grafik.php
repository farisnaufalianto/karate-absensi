<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Grafik Kehadiran', 'grafik');

$periode = $_GET['periode'] ?? 'bulan_ini';
if (!in_array($periode, ['bulan_ini', '3_bulan', 'semua'], true)) $periode = 'bulan_ini';
$latihanNama = trim($_GET['latihan'] ?? '');

$daftarNamaLatihan = $pdo->query('SELECT DISTINCT nama_latihan FROM jadwal_latihan ORDER BY nama_latihan ASC')->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];
if ($periode === 'bulan_ini') {
    $where[] = 'YEAR(j.tanggal) = YEAR(CURDATE()) AND MONTH(j.tanggal) = MONTH(CURDATE())';
} elseif ($periode === '3_bulan') {
    $where[] = 'j.tanggal >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)';
}
if ($latihanNama !== '') {
    $where[] = 'j.nama_latihan = ?';
    $params[] = $latihanNama;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// 1. Kehadiran per Latihan
$stLat = $pdo->prepare("
    SELECT j.nama_latihan,
           COUNT(k.id_kehadiran) AS tot,
           SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS hdr
    FROM kehadiran k
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    $whereSql
    GROUP BY j.nama_latihan
    ORDER BY j.nama_latihan ASC
");
$stLat->execute($params);
$latLabels = [];
$latData = [];
foreach ($stLat->fetchAll() as $r) {
    $latLabels[] = $r['nama_latihan'];
    $latData[] = $r['tot'] > 0 ? (int) round(($r['hdr'] / $r['tot']) * 100) : 0;
}

// 2. Tren Kehadiran per Minggu (4 minggu terakhir / sesuai filter)
$stWeek = $pdo->prepare("
    SELECT YEARWEEK(j.tanggal, 1) AS yw,
           MIN(j.tanggal) AS tgl_awal,
           COUNT(k.id_kehadiran) AS tot,
           SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS hdr
    FROM kehadiran k
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    $whereSql
    GROUP BY yw
    ORDER BY yw ASC
    LIMIT 8
");
$stWeek->execute($params);
$weekLabels = [];
$weekData = [];
$idxW = 1;
foreach ($stWeek->fetchAll() as $r) {
    $weekLabels[] = 'Minggu ' . $idxW++ . ' (' . tgl_pendek($r['tgl_awal']) . ')';
    $weekData[] = $r['tot'] > 0 ? (int) round(($r['hdr'] / $r['tot']) * 100) : 0;
}

// 3. Komposisi Status
$stKom = $pdo->prepare("
    SELECT
        SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS hdr,
        SUM(CASE WHEN k.status = 'Izin' THEN 1 ELSE 0 END) AS izn,
        SUM(CASE WHEN k.status = 'Tidak Hadir' THEN 1 ELSE 0 END) AS tdk,
        COUNT(k.id_kehadiran) AS tot
    FROM kehadiran k
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    $whereSql
");
$stKom->execute($params);
$kom = $stKom->fetch();
$totK = (int) ($kom['tot'] ?? 0);
$cntH = (int) ($kom['hdr'] ?? 0);
$cntI = (int) ($kom['izn'] ?? 0);
$cntT = (int) ($kom['tdk'] ?? 0);
$pctH = $totK > 0 ? (int) round(($cntH / $totK) * 100) : 0;
$pctI = $totK > 0 ? (int) round(($cntI / $totK) * 100) : 0;
$pctT = $totK > 0 ? max(0, 100 - $pctH - $pctI) : 0;

// 4. Peserta dengan Kehadiran Terendah (5 peserta aktif)
$whereJoin = $where ? ' AND ' . implode(' AND ', $where) : '';
$stLow = $pdo->prepare("
    SELECT p.nama,
           COUNT(k.id_kehadiran) AS tot,
           SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS hdr,
           (SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) / COUNT(k.id_kehadiran)) AS rasio
    FROM pengguna p
    JOIN kehadiran k ON k.id_pengguna = p.id_pengguna
    JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal
    $whereSql
    " . ($whereSql ? " AND p.role = 'peserta'" : "WHERE p.role = 'peserta'") . "
    GROUP BY p.id_pengguna, p.nama
    HAVING tot > 0
    ORDER BY rasio ASC, tot DESC
    LIMIT 5
");
$stLow->execute($params);
$pesertaTerendah = $stLow->fetchAll();

$periodeChip = ['bulan_ini' => 'Bulan ini', '3_bulan' => '3 bulan terakhir', 'semua' => 'Semua waktu'][$periode];
?>
<form method="get" class="toolbar">
  <div class="filter-inline">
    <span class="filter-label">Periode</span>
    <select name="periode" class="select-ctrl" onchange="this.form.submit()">
      <option value="bulan_ini" <?= $periode === 'bulan_ini' ? 'selected' : '' ?>>Bulan ini</option>
      <option value="3_bulan" <?= $periode === '3_bulan' ? 'selected' : '' ?>>3 bulan terakhir</option>
      <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Semua waktu</option>
    </select>

    <span class="filter-label" style="margin-left:8px">Latihan</span>
    <select name="latihan" class="select-ctrl" onchange="this.form.submit()">
      <option value="">Semua Latihan</option>
      <?php foreach ($daftarNamaLatihan as $nl): ?>
        <option value="<?= e($nl) ?>" <?= $latihanNama === $nl ? 'selected' : '' ?>><?= e($nl) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<section class="charts-grid">
  <article class="card">
    <div class="card-head">
      <div>
        <h3>Kehadiran per Latihan</h3>
        <p>Persentase rata-rata hadir tiap kelas</p>
      </div>
      <span class="status-pill biru"><?= e($periodeChip) ?></span>
    </div>
    <?php if ($latLabels): ?>
      <div class="chart-box"><canvas id="chartLatihan"></canvas></div>
    <?php else: ?>
      <div class="empty-state"><span class="material-symbols-outlined">bar_chart</span><p>Belum ada data kehadiran pada periode ini.</p></div>
    <?php endif; ?>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h3>Tren Kehadiran per Minggu</h3>
        <p>Perkembangan tingkat kehadiran mingguan</p>
      </div>
      <?php if ($totK > 0): ?>
        <span class="status-pill hadir">Rata-rata <?= $pctH ?>%</span>
      <?php endif; ?>
    </div>
    <?php if ($weekLabels): ?>
      <div class="chart-box"><canvas id="chartMinggu"></canvas></div>
    <?php else: ?>
      <div class="empty-state"><span class="material-symbols-outlined">show_chart</span><p>Belum ada data mingguan pada periode ini.</p></div>
    <?php endif; ?>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h3>Komposisi Status</h3>
        <p>Proporsi Hadir, Izin, dan Tidak Hadir</p>
      </div>
    </div>
    <?php if ($totK > 0): ?>
      <div style="display:flex;align-items:center;gap:28px;flex-wrap:wrap">
        <div style="position:relative;width:180px;height:180px;flex-shrink:0">
          <canvas id="chartKomposisi"></canvas>
          <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none">
            <strong style="font-size:24px;line-height:28px"><?= $pctH ?>%</strong>
            <span style="font-size:12px;color:var(--teks-sekunder)">Hadir</span>
          </div>
        </div>
        <div style="flex:1;min-width:180px;display:flex;flex-direction:column;gap:10px">
          <div class="status-pill hadir" style="justify-content:space-between;padding:10px 14px;border-radius:10px">
            <span style="display:inline-flex;align-items:center;gap:8px"><span class="dot"></span>Hadir</span>
            <strong><?= $pctH ?>% (<?= $cntH ?>)</strong>
          </div>
          <div class="status-pill izin" style="justify-content:space-between;padding:10px 14px;border-radius:10px">
            <span style="display:inline-flex;align-items:center;gap:8px"><span class="dot"></span>Izin</span>
            <strong><?= $pctI ?>% (<?= $cntI ?>)</strong>
          </div>
          <div class="status-pill tidak" style="justify-content:space-between;padding:10px 14px;border-radius:10px">
            <span style="display:inline-flex;align-items:center;gap:8px"><span class="dot"></span>Tidak Hadir</span>
            <strong><?= $pctT ?>% (<?= $cntT ?>)</strong>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="empty-state"><span class="material-symbols-outlined">pie_chart</span><p>Belum ada data status kehadiran.</p></div>
    <?php endif; ?>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h3>Peserta dengan Kehadiran Terendah</h3>
        <p>5 peserta yang perlu perhatian pembina</p>
      </div>
    </div>
    <?php if ($pesertaTerendah): ?>
      <div class="table-wrap">
        <table class="data-table">
          <tbody>
            <?php foreach ($pesertaTerendah as $pt):
                $pVal = $pt['tot'] > 0 ? (int) round(($pt['hdr'] / $pt['tot']) * 100) : 0;
                $pillCls = $pVal < 65 ? 'tidak' : ($pVal < 80 ? 'izin' : 'hadir');
                ?>
              <tr>
                <td style="font-weight:600"><?= e($pt['nama']) ?></td>
                <td style="text-align:right">
                  <span class="status-pill <?= $pillCls ?>"><?= $pVal ?>%</span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state"><span class="material-symbols-outlined">groups</span><p>Belum ada data kehadiran peserta.</p></div>
    <?php endif; ?>
  </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
<?php if ($latLabels): ?>
  new Chart(document.getElementById('chartLatihan'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($latLabels) ?>,
      datasets: [{
        data: <?= json_encode($latData) ?>,
        backgroundColor: '#1D4ED8',
        borderRadius: 6,
        maxBarThickness: 44
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + '%'; } } },
        x: { grid: { display: false } }
      }
    }
  });
<?php endif; ?>
<?php if ($weekLabels): ?>
  new Chart(document.getElementById('chartMinggu'), {
    type: 'line',
    data: {
      labels: <?= json_encode($weekLabels) ?>,
      datasets: [{
        data: <?= json_encode($weekData) ?>,
        borderColor: '#1D4ED8',
        backgroundColor: 'rgba(29, 78, 216, 0.1)',
        fill: true,
        tension: 0.25,
        pointRadius: 4,
        pointBackgroundColor: '#1D4ED8'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + '%'; } } },
        x: { grid: { display: false } }
      }
    }
  });
<?php endif; ?>
<?php if ($totK > 0): ?>
  new Chart(document.getElementById('chartKomposisi'), {
    type: 'doughnut',
    data: {
      labels: ['Hadir', 'Izin', 'Tidak Hadir'],
      datasets: [{
        data: [<?= $cntH ?>, <?= $cntI ?>, <?= $cntT ?>],
        backgroundColor: ['#15803D', '#B45309', '#DC2626'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '70%',
      plugins: { legend: { display: false } }
    }
  });
<?php endif; ?>
</script>
<?php admin_selesai();
