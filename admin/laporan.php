<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Laporan Absensi', 'laporan');

$jenis = $_GET['jenis'] ?? 'peserta';
if (!in_array($jenis, ['peserta', 'sesi'], true)) $jenis = 'peserta';

$bulanListRaw = $pdo->query("SELECT DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS ym FROM jadwal_latihan ORDER BY ym DESC")->fetchAll(PDO::FETCH_COLUMN);
$bulanNow = date('Y-m');
if (!in_array($bulanNow, $bulanListRaw, true)) {
    array_unshift($bulanListRaw, $bulanNow);
}
$periode = $_GET['periode'] ?? $bulanNow;
if ($periode !== 'semua' && !preg_match('/^\d{4}-\d{2}$/', $periode)) {
    $periode = $bulanNow;
}

$idLatihan = (int) ($_GET['latihan'] ?? 0);
$daftarLatihan = $pdo->query('SELECT id_jadwal, nama_latihan, tanggal FROM jadwal_latihan ORDER BY tanggal DESC, jam_mulai DESC')->fetchAll();

$namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$formatYm = function ($ym) use ($namaBulan) {
    if ($ym === 'semua') return 'Semua Periode';
    [$y, $m] = explode('-', $ym);
    return ($namaBulan[(int) $m] ?? $m) . ' ' . $y;
};

$periodeLabel = $formatYm($periode);
$latihanLabel = 'Semua Latihan';
if ($idLatihan > 0) {
    $jSel = ambil_jadwal($pdo, $idLatihan);
    if ($jSel) {
        $latihanLabel = $jSel['nama_latihan'] . ' (' . tgl_pendek($jSel['tanggal']) . ')';
    } else {
        $idLatihan = 0;
    }
}

$where = [];
$params = [];
if ($periode !== 'semua') {
    $where[] = "DATE_FORMAT(j.tanggal, '%Y-%m') = ?";
    $params[] = $periode;
}
if ($idLatihan > 0) {
    $where[] = 'j.id_jadwal = ?';
    $params[] = $idLatihan;
}
$whereJoin = $where ? ' AND ' . implode(' AND ', $where) : '';

$rows = [];
$sumHadir = $sumIzin = $sumTidak = 0;

if ($jenis === 'peserta') {
    $sql = "
        SELECT p.id_pengguna, p.nama, p.status_aktif,
               SUM(CASE WHEN j.id_jadwal IS NOT NULL AND k.status = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
               SUM(CASE WHEN j.id_jadwal IS NOT NULL AND k.status = 'Izin' THEN 1 ELSE 0 END) AS jml_izin,
               SUM(CASE WHEN j.id_jadwal IS NOT NULL AND k.status = 'Tidak Hadir' THEN 1 ELSE 0 END) AS jml_tidak,
               COUNT(j.id_jadwal) AS total_catatan
        FROM pengguna p
        LEFT JOIN kehadiran k ON k.id_pengguna = p.id_pengguna
        LEFT JOIN jadwal_latihan j ON j.id_jadwal = k.id_jadwal $whereJoin
        WHERE p.role = 'peserta'
        GROUP BY p.id_pengguna, p.nama, p.status_aktif
        HAVING total_catatan > 0 OR p.status_aktif = 1
        ORDER BY p.nama ASC
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    foreach ($st->fetchAll() as $r) {
        $h = (int) $r['jml_hadir'];
        $i = (int) $r['jml_izin'];
        $t = (int) $r['jml_tidak'];
        $tot = $h + $i + $t;
        $pct = $tot > 0 ? round(($h / $tot) * 100, 1) : 0;
        $sumHadir += $h;
        $sumIzin += $i;
        $sumTidak += $t;
        $rows[] = ['label' => $r['nama'], 'hadir' => $h, 'izin' => $i, 'tidak' => $t, 'persen' => $pct];
    }
} else {
    $whereSesi = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $sql = "
        SELECT j.id_jadwal, j.nama_latihan, j.tanggal,
               SUM(CASE WHEN k.status = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
               SUM(CASE WHEN k.status = 'Izin' THEN 1 ELSE 0 END) AS jml_izin,
               SUM(CASE WHEN k.status = 'Tidak Hadir' THEN 1 ELSE 0 END) AS jml_tidak
        FROM jadwal_latihan j
        LEFT JOIN kehadiran k ON k.id_jadwal = j.id_jadwal
        $whereSesi
        GROUP BY j.id_jadwal, j.nama_latihan, j.tanggal
        ORDER BY j.tanggal DESC, j.jam_mulai DESC
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    foreach ($st->fetchAll() as $r) {
        $h = (int) $r['jml_hadir'];
        $i = (int) $r['jml_izin'];
        $t = (int) $r['jml_tidak'];
        $tot = $h + $i + $t;
        $pct = $tot > 0 ? round(($h / $tot) * 100, 1) : 0;
        $sumHadir += $h;
        $sumIzin += $i;
        $sumTidak += $t;
        $rows[] = ['label' => $r['nama_latihan'] . ' (' . tgl_pendek($r['tanggal']) . ')', 'hadir' => $h, 'izin' => $i, 'tidak' => $t, 'persen' => $pct];
    }
}

$sumTotal = $sumHadir + $sumIzin + $sumTidak;
$sumPersen = $sumTotal > 0 ? round(($sumHadir / $sumTotal) * 100, 1) : 0;
$fmtPct = function ($v) {
    return (floor($v) == $v ? (int) $v : str_replace('.', ',', (string) $v)) . '%';
};
?>
<section class="laporan-grid">
  <article class="card noprint">
    <div class="card-head" style="margin-bottom:16px">
      <div>
        <h3>Pengaturan Laporan</h3>
        <p>Pilih cakupan data sebelum mencetak.</p>
      </div>
    </div>

    <form method="get" class="login-form" style="gap:16px">
      <div class="form-group">
        <label class="form-label" for="jenis">Jenis Laporan</label>
        <select id="jenis" name="jenis" class="select-ctrl" onchange="this.form.submit()">
          <option value="peserta" <?= $jenis === 'peserta' ? 'selected' : '' ?>>Rekapitulasi Kehadiran Peserta</option>
          <option value="sesi" <?= $jenis === 'sesi' ? 'selected' : '' ?>>Rekapitulasi per Sesi Latihan</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="periode">Periode</label>
        <select id="periode" name="periode" class="select-ctrl" onchange="this.form.submit()">
          <?php foreach ($bulanListRaw as $ym): ?>
            <option value="<?= e($ym) ?>" <?= $periode === $ym ? 'selected' : '' ?>>
              <?= e($formatYm($ym) . ($ym === $bulanNow ? ' (Bulan Ini)' : '')) ?>
            </option>
          <?php endforeach; ?>
          <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Semua Periode</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="latihan">Latihan</label>
        <select id="latihan" name="latihan" class="select-ctrl" onchange="this.form.submit()">
          <option value="0">Semua Latihan</option>
          <?php foreach ($daftarLatihan as $dl): ?>
            <option value="<?= (int) $dl['id_jadwal'] ?>" <?= $idLatihan === (int) $dl['id_jadwal'] ? 'selected' : '' ?>>
              <?= e($dl['nama_latihan'] . ' (' . tgl_pendek($dl['tanggal']) . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="button" class="btn btn-primary btn-block" style="border-radius:10px" onclick="window.print()">
        <span class="material-symbols-outlined">print</span>
        <span>Cetak</span>
      </button>

      <button type="button" class="btn btn-outline btn-block" style="border-radius:10px" onclick="window.print()" title="Pilih Save as PDF pada dialog cetak browser">
        <span class="material-symbols-outlined">download</span>
        <span>Unduh PDF</span>
      </button>
    </form>
  </article>

  <div>
    <div class="a4-meta-bar noprint">
      <span>Pratinjau Dokumen (A4)</span>
      <span>Periode: <?= e($periodeLabel) ?></span>
    </div>

    <article class="a4-paper">
      <div class="a4-header">
        <span class="sidebar-logo">
          <img src="../assets/admin/logo-karate-side.svg" alt="Karate Dojo">
        </span>
        <div>
          <h2 style="margin:0;font-size:18px;font-weight:700;color:var(--teks)">
            <?= $jenis === 'peserta' ? 'Laporan Rekapitulasi Absensi Latihan Karate' : 'Laporan Kehadiran per Sesi Latihan Karate' ?>
          </h2>
          <p style="margin:2px 0 0;font-size:13px;color:var(--teks-sekunder)">
            Karate Dojo • Periode <?= e($periodeLabel) ?> • <?= e($latihanLabel) ?>
          </p>
        </div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">
          <span class="material-symbols-outlined">description</span>
          <p>Belum ada data kehadiran untuk filter yang dipilih.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:44px">No</th>
                <th><?= $jenis === 'peserta' ? 'Nama Peserta' : 'Sesi Latihan' ?></th>
                <th style="text-align:center">Hadir</th>
                <th style="text-align:center">Izin</th>
                <th style="text-align:center">Tidak Hadir</th>
                <th style="text-align:right">Persentase Kehadiran</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $i => $r): ?>
                <tr>
                  <td style="color:var(--teks-sekunder)"><?= $i + 1 ?></td>
                  <td><?= e($r['label']) ?></td>
                  <td style="text-align:center"><?= $r['hadir'] ?></td>
                  <td style="text-align:center"><?= $r['izin'] ?></td>
                  <td style="text-align:center"><?= $r['tidak'] ?></td>
                  <td style="text-align:right;font-weight:600"><?= e($fmtPct($r['persen'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr style="border-top:2px solid var(--garis);font-weight:700;background:var(--permukaan-lembut)">
                <td colspan="2" style="padding:14px 16px">Total</td>
                <td style="padding:14px 16px;text-align:center"><?= $sumHadir ?></td>
                <td style="padding:14px 16px;text-align:center"><?= $sumIzin ?></td>
                <td style="padding:14px 16px;text-align:center"><?= $sumTidak ?></td>
                <td style="padding:14px 16px;text-align:right"><?= e($fmtPct($sumPersen)) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="a4-sign">
          <div class="a4-sign-box">
            <div>Mengetahui,</div>
            <div class="a4-sign-line">
              <strong><?= e($admin['nama']) ?></strong><br>
              <span style="font-size:12px;color:var(--teks-sekunder)">Admin / Pengelola Karate Dojo</span>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </article>
  </div>
</section>
<?php admin_selesai();
