<?php
require '../config.php';
require '_layout.php';

$tab = ($_GET['tab'] ?? '') === 'lokasi' ? 'lokasi' : 'jadwal';
$aksi = $_GET['aksi'] ?? '';
$id = (int) ($_GET['id'] ?? 0);

$judul = $tab === 'lokasi' ? 'Pilih Lokasi Latihan' : ($aksi === 'tambah' ? 'Tambah Jadwal Latihan' : ($aksi === 'ubah' ? 'Ubah Jadwal Latihan' : 'Jadwal Latihan'));
$admin = admin_mulai($judul, $tab === 'lokasi' ? 'lokasi' : 'jadwal');

$flashOk = '';
$flashErr = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $flashOk = 'Jadwal latihan berhasil ditambahkan.';
    elseif ($_GET['msg'] === 'ubah') $flashOk = 'Jadwal latihan berhasil diperbarui.';
    elseif ($_GET['msg'] === 'hapus') $flashOk = 'Jadwal latihan berhasil dihapus.';
    elseif ($_GET['msg'] === 'lokasi') $flashOk = 'Lokasi dan radius absensi berhasil disimpan.';
}

$form = [
    'nama_latihan' => '',
    'tanggal'      => date('Y-m-d'),
    'jam_mulai'    => '16:00',
    'jam_selesai'  => '18:00',
    'lokasi'       => '',
];

if ($aksi === 'ubah' && $id > 0) {
    $jEdit = ambil_jadwal($pdo, $id);
    if (!$jEdit) {
        $flashErr = 'Jadwal tidak ditemukan.';
        $aksi = '';
    } else {
        $form = [
            'nama_latihan' => $jEdit['nama_latihan'],
            'tanggal'      => $jEdit['tanggal'],
            'jam_mulai'    => substr($jEdit['jam_mulai'], 0, 5),
            'jam_selesai'  => substr($jEdit['jam_selesai'], 0, 5),
            'lokasi'       => $jEdit['lokasi'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $postAksi = $_POST['post_aksi'] ?? '';

    if ($postAksi === 'hapus') {
        $delId = (int) ($_POST['id_jadwal'] ?? 0);
        $cek = $pdo->prepare('SELECT COUNT(*) FROM kehadiran WHERE id_jadwal = ?');
        $cek->execute([$delId]);
        if ((int) $cek->fetchColumn() > 0) {
            $flashErr = 'Jadwal tidak dapat dihapus karena sudah memiliki catatan absensi peserta.';
        } else {
            $pdo->prepare('DELETE FROM jadwal_latihan WHERE id_jadwal = ?')->execute([$delId]);
            header('Location: jadwal.php?msg=hapus');
            exit;
        }
    } elseif ($postAksi === 'simpan_jadwal') {
        $editId = (int) ($_POST['id_jadwal'] ?? 0);
        $aksi = $editId > 0 ? 'ubah' : 'tambah';
        $id = $editId;

        $nama = trim($_POST['nama_latihan'] ?? '');
        $tanggal = $_POST['tanggal'] ?? '';
        $mulai = $_POST['jam_mulai'] ?? '';
        $selesai = $_POST['jam_selesai'] ?? '';
        $lokasi = trim($_POST['lokasi'] ?? '');
        $form = [
            'nama_latihan' => $nama,
            'tanggal'      => $tanggal,
            'jam_mulai'    => $mulai,
            'jam_selesai'  => $selesai,
            'lokasi'       => $lokasi,
        ];

        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        if ($nama === '' || $lokasi === '' || $mulai === '' || $selesai === '' || !$d || $d->format('Y-m-d') !== $tanggal) {
            $flashErr = 'Nama latihan, tanggal, jam, dan lokasi wajib diisi dengan benar.';
        } elseif ($selesai <= $mulai) {
            $flashErr = 'Jam selesai harus setelah jam mulai.';
        } else {
            if ($editId > 0) {
                $pdo->prepare('UPDATE jadwal_latihan SET nama_latihan = ?, tanggal = ?, jam_mulai = ?, jam_selesai = ?, lokasi = ? WHERE id_jadwal = ?')
                    ->execute([$nama, $tanggal, $mulai, $selesai, $lokasi, $editId]);
                header('Location: jadwal.php?msg=ubah');
                exit;
            } else {
                $pdo->prepare('INSERT INTO jadwal_latihan (nama_latihan, tanggal, jam_mulai, jam_selesai, lokasi) VALUES (?,?,?,?,?)')
                    ->execute([$nama, $tanggal, $mulai, $selesai, $lokasi]);
                $newId = (int) $pdo->lastInsertId();
                header('Location: jadwal.php?tab=lokasi&id=' . $newId . '&msg=tambah');
                exit;
            }
        }
    } elseif ($postAksi === 'simpan_lokasi') {
        $tab = 'lokasi';
        $id = (int) ($_POST['id_jadwal'] ?? 0);
        $lokasi = trim($_POST['lokasi'] ?? '');
        $lat = trim($_POST['lat'] ?? '');
        $lng = trim($_POST['lng'] ?? '');
        $rad = trim($_POST['rad'] ?? '');

        $jTarget = ambil_jadwal($pdo, $id);
        $adaKoord = ($lat !== '' || $lng !== '' || $rad !== '');

        if (!$jTarget) {
            $flashErr = 'Pilih jadwal latihan terlebih dahulu.';
        } elseif ($lokasi === '') {
            $flashErr = 'Nama lokasi wajib diisi.';
        } elseif ($adaKoord && (!is_numeric($lat) || !is_numeric($lng) || !ctype_digit($rad) || (float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180 || (int) $rad < 10)) {
            $flashErr = 'Latitude, longitude, dan radius (minimal 10 m) harus diisi dengan benar, atau kosongkan ketiganya.';
        } else {
            $pdo->prepare('UPDATE jadwal_latihan SET lokasi = ?, latitude = ?, longitude = ?, radius_m = ? WHERE id_jadwal = ?')
                ->execute([$lokasi, $adaKoord ? $lat : null, $adaKoord ? $lng : null, $adaKoord ? (int) $rad : null, $id]);
            header('Location: jadwal.php?tab=lokasi&id=' . $id . '&msg=lokasi');
            exit;
        }
    }
}

$daftar = $pdo->query('SELECT * FROM jadwal_latihan ORDER BY tanggal DESC, jam_mulai DESC')->fetchAll();

if ($tab === 'lokasi'):
    $selected = $id ? ambil_jadwal($pdo, $id) : null;
    if (!$selected) {
        $selected = $pdo->query('SELECT * FROM jadwal_latihan WHERE tanggal >= CURDATE() ORDER BY tanggal ASC, jam_mulai ASC LIMIT 1')->fetch() ?: ($daftar[0] ?? null);
    }
    $selId = $selected ? (int) $selected['id_jadwal'] : 0;
    $curLok = $_POST['lokasi'] ?? ($selected['lokasi'] ?? '');
    $curLat = $_POST['lat'] ?? ($selected['latitude'] ?? '');
    $curLng = $_POST['lng'] ?? ($selected['longitude'] ?? '');
    $curRad = $_POST['rad'] ?? ($selected['radius_m'] ?? '');
    $radDisplay = ($curRad !== '' && $curRad !== null) ? (int) $curRad : 100;
    ?>
    <?php if ($flashOk): ?><div class="alert alert-success"><?= e($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-error"><?= e($flashErr) ?></div><?php endif; ?>

    <?php if (!$daftar): ?>
      <article class="card">
        <div class="empty-state">
          <span class="material-symbols-outlined">location_off</span>
          <p>Belum ada jadwal latihan. Tambahkan jadwal terlebih dahulu di menu Jadwal Latihan.</p>
          <a href="jadwal.php?aksi=tambah" class="btn btn-primary" style="margin-top:14px">+ Tambah Jadwal</a>
        </div>
      </article>
    <?php else: ?>
      <div class="card" style="padding:18px 24px">
        <form method="get" class="filter-inline" style="justify-content:space-between">
          <input type="hidden" name="tab" value="lokasi">
          <div class="filter-inline" style="flex:1">
            <label class="form-label" for="selJadwal" style="margin:0;white-space:nowrap">Jadwal Latihan:</label>
            <select id="selJadwal" name="id" class="select-ctrl" style="min-width:320px" onchange="this.form.submit()">
              <?php foreach ($daftar as $d): ?>
                <option value="<?= (int) $d['id_jadwal'] ?>" <?= (int) $d['id_jadwal'] === $selId ? 'selected' : '' ?>>
                  <?= e($d['nama_latihan'] . ' — ' . tgl_pendek($d['tanggal']) . ' ' . date('Y', strtotime($d['tanggal'])) . ' (' . substr($d['jam_mulai'], 0, 5) . ' – ' . substr($d['jam_selesai'], 0, 5) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <a href="jadwal.php" class="btn btn-outline">Kembali ke Daftar Jadwal</a>
        </form>
      </div>

      <section class="lokasi-grid">
        <article class="card" style="padding:18px">
          <div class="map-canvas-box">
            <svg viewBox="0 0 600 460" style="width:100%;height:100%;display:block">
              <rect width="600" height="460" fill="#F1F5F9"/>
              <g fill="#E2E8F0" opacity="0.65">
                <rect x="28" y="26" width="145" height="95" rx="8"/>
                <rect x="200" y="26" width="180" height="95" rx="8"/>
                <rect x="410" y="26" width="160" height="110" rx="8"/>
                <rect x="28" y="150" width="145" height="145" rx="8"/>
                <rect x="200" y="150" width="180" height="145" rx="8"/>
                <rect x="410" y="165" width="160" height="130" rx="8"/>
                <rect x="28" y="325" width="220" height="105" rx="8"/>
                <rect x="278" y="325" width="292" height="105" rx="8"/>
              </g>
              <g stroke="#FFFFFF" stroke-width="10">
                <line x1="0" y1="136" x2="600" y2="136"/>
                <line x1="0" y1="310" x2="600" y2="310"/>
                <line x1="186" y1="0" x2="186" y2="460"/>
                <line x1="395" y1="0" x2="395" y2="460"/>
              </g>
              <circle id="previewCircle" cx="290" cy="222" r="<?= min(170, max(45, (int) round($radDisplay * 0.75))) ?>"
                      fill="#1D4ED8" fill-opacity="0.16" stroke="#1D4ED8" stroke-width="2" stroke-dasharray="6 4"/>
              <circle cx="290" cy="222" r="7" fill="#FFFFFF" stroke="#1D4ED8" stroke-width="3"/>
              <g transform="translate(274, 184)">
                <path d="M16 0C8.8 0 3 5.8 3 13c0 9.8 13 23 13 23s13-13.2 13-23c0-7.2-5.8-13-13-13z" fill="#1D4ED8"/>
                <circle cx="16" cy="13" r="4.5" fill="#FFFFFF"/>
              </g>
            </svg>
            <div class="map-overlay-chip">
              <span style="width:10px;height:10px;border-radius:9999px;border:2px solid var(--biru);display:inline-block"></span>
              <span id="chipRadius">Area Absensi (<?= (int) $radDisplay ?> meter)</span>
            </div>
          </div>
        </article>

        <article class="card">
          <div class="card-head" style="margin-bottom:16px">
            <div>
              <h3>Detail Lokasi Dojo</h3>
              <p>Isi koordinat dan radius area absensi untuk sesi ini.</p>
            </div>
          </div>

          <form method="post" class="login-form" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="post_aksi" value="simpan_lokasi">
            <input type="hidden" name="id_jadwal" value="<?= $selId ?>">

            <div class="form-group">
              <label class="form-label" for="lokNama">Nama Lokasi</label>
              <input type="text" id="lokNama" name="lokasi" class="input-ctrl" value="<?= e($curLok) ?>" placeholder="Contoh: Dojo Utama (Aula A)" required>
            </div>

            <div class="form-grid-2" style="gap:12px">
              <div class="form-group">
                <label class="form-label" for="lat">Latitude</label>
                <input type="text" id="lat" name="lat" class="input-ctrl" value="<?= e($curLat) ?>" placeholder="-6.200000">
              </div>
              <div class="form-group">
                <label class="form-label" for="lng">Longitude</label>
                <input type="text" id="lng" name="lng" class="input-ctrl" value="<?= e($curLng) ?>" placeholder="106.816666">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="rad">Radius Area (meter)</label>
              <input type="number" min="10" id="rad" name="rad" class="input-ctrl" value="<?= e($curRad) ?>" placeholder="100"
                     oninput="updateRadiusPreview(this.value)">
              <span class="field-hint">Minimal 10 meter. Kosongkan Latitude, Longitude, dan Radius jika belum diatur.</span>
            </div>

            <button type="button" class="btn btn-outline btn-block" onclick="pakaiLokasi()" style="border-radius:10px">
              <span class="material-symbols-outlined">my_location</span>
              <span>Gunakan lokasi saya saat ini</span>
            </button>

            <button type="submit" class="btn btn-primary btn-block" style="border-radius:10px">Simpan Lokasi</button>
          </form>
        </article>
      </section>

      <script>
        function updateRadiusPreview(val) {
          var n = parseInt(val, 10);
          if (isNaN(n) || n < 10) n = 100;
          document.getElementById('chipRadius').textContent = 'Area Absensi (' + n + ' meter)';
          var r = Math.min(170, Math.max(45, Math.round(n * 0.75)));
          document.getElementById('previewCircle').setAttribute('r', r);
        }
        function pakaiLokasi() {
          if (!navigator.geolocation) return alert('Browser tidak mendukung geolokasi.');
          navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('lat').value = p.coords.latitude.toFixed(6);
            document.getElementById('lng').value = p.coords.longitude.toFixed(6);
            if (!document.getElementById('rad').value) {
              document.getElementById('rad').value = '100';
              updateRadiusPreview(100);
            }
          }, function () {
            alert('Lokasi gagal diambil. Pastikan izin lokasi aktif dan halaman dibuka lewat localhost atau HTTPS.');
          }, { enableHighAccuracy: true, timeout: 10000 });
        }
      </script>
    <?php endif; ?>

<?php elseif ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <div class="section-head">
      <div>
        <div class="breadcrumb">
          <a href="jadwal.php">Jadwal Latihan</a>
          <span>&gt;</span>
          <strong><?= $aksi === 'ubah' ? 'Ubah Jadwal' : 'Tambah Jadwal' ?></strong>
        </div>
        <h2><?= $aksi === 'ubah' ? 'Ubah Jadwal Latihan' : 'Tambah Jadwal Latihan' ?></h2>
        <p>Isi detail sesi latihan. Koordinat dan radius dapat diatur di halaman Pilih Lokasi Latihan.</p>
      </div>
    </div>

    <?php if ($flashErr): ?><div class="alert alert-error"><?= e($flashErr) ?></div><?php endif; ?>

    <article class="card">
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="post_aksi" value="simpan_jadwal">
        <input type="hidden" name="id_jadwal" value="<?= (int) $id ?>">

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="nama_latihan">Nama Latihan*</label>
            <input type="text" id="nama_latihan" name="nama_latihan" class="input-ctrl"
                   placeholder="Contoh: Latihan teknik dasar" value="<?= e($form['nama_latihan']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="tanggal">Tanggal*</label>
            <input type="date" id="tanggal" name="tanggal" class="input-ctrl" value="<?= e($form['tanggal']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="jam_mulai">Jam Mulai*</label>
            <input type="time" id="jam_mulai" name="jam_mulai" class="input-ctrl" value="<?= e($form['jam_mulai']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="jam_selesai">Jam Selesai*</label>
            <input type="time" id="jam_selesai" name="jam_selesai" class="input-ctrl" value="<?= e($form['jam_selesai']) ?>" required>
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label" for="lokasi">Nama Lokasi*</label>
            <input type="text" id="lokasi" name="lokasi" class="input-ctrl"
                   placeholder="Contoh: Dojo Utama (Aula A)" value="<?= e($form['lokasi']) ?>" required>
          </div>
        </div>

        <div class="form-actions-end">
          <a href="jadwal.php" class="btn btn-outline">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $aksi === 'ubah' ? 'Simpan Perubahan' : 'Simpan Jadwal' ?></button>
        </div>
      </form>
    </article>

<?php else: ?>
    <?php if ($flashOk): ?><div class="alert alert-success"><?= e($flashOk) ?></div><?php endif; ?>
    <?php if ($flashErr): ?><div class="alert alert-error"><?= e($flashErr) ?></div><?php endif; ?>

    <div class="toolbar">
      <p style="margin:0;color:var(--teks-sekunder)">Kelola jadwal sesi latihan rutin, lokasi dojo, dan batas radius absensi.</p>
      <a href="jadwal.php?aksi=tambah" class="btn btn-primary">+ Tambah Jadwal</a>
    </div>

    <article class="card">
      <?php if (!$daftar): ?>
        <div class="empty-state">
          <span class="material-symbols-outlined">calendar_month</span>
          <p>Belum ada jadwal latihan tersimpan.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:52px">No</th>
                <th>Nama Latihan</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Lokasi</th>
                <th>Radius</th>
                <th style="text-align:right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftar as $i => $j): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td style="font-weight:600"><?= e($j['nama_latihan']) ?></td>
                  <td style="color:var(--teks-sekunder)"><?= e(tgl_pendek($j['tanggal']) . ' ' . date('Y', strtotime($j['tanggal']))) ?></td>
                  <td style="color:var(--teks-sekunder)"><?= e(substr($j['jam_mulai'], 0, 5) . ' – ' . substr($j['jam_selesai'], 0, 5)) ?></td>
                  <td style="color:var(--teks-sekunder)"><?= e($j['lokasi']) ?></td>
                  <td style="color:var(--teks-sekunder)">
                    <?= $j['radius_m'] !== null ? (int) $j['radius_m'] . ' m' : '<span class="status-pill netral">Belum diatur</span>' ?>
                  </td>
                  <td style="text-align:right">
                    <div class="aksi-group">
                      <button type="button" class="btn-soft-neutral"
                              onclick='bukaQr(<?= json_encode($j["nama_latihan"]) ?>, <?= json_encode(tgl($j["tanggal"]) . " · " . substr($j["jam_mulai"], 0, 5) . " – " . substr($j["jam_selesai"], 0, 5)) ?>, <?= json_encode($j["lokasi"]) ?>, <?= json_encode(kode_qr($j["id_jadwal"])) ?>)'>
                        Tampilkan QR
                      </button>
                      <a href="jadwal.php?tab=lokasi&id=<?= (int) $j['id_jadwal'] ?>" class="btn-soft-neutral">Lokasi</a>
                      <a href="jadwal.php?aksi=ubah&id=<?= (int) $j['id_jadwal'] ?>" class="btn-soft-blue">Ubah</a>
                      <form method="post" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus jadwal <?= e(addslashes($j['nama_latihan'])) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_aksi" value="hapus">
                        <input type="hidden" name="id_jadwal" value="<?= (int) $j['id_jadwal'] ?>">
                        <button type="submit" class="btn-soft-red">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </article>

    <div class="modal-backdrop" id="qrModal" hidden onclick="if(event.target===this)tutupQr()">
      <div class="modal-box" style="max-width:420px;text-align:center">
        <div class="modal-head">
          <h3>QR Code Absensi</h3>
          <button type="button" class="modal-close" onclick="tutupQr()" aria-label="Tutup">
            <span class="material-symbols-outlined">close</span>
          </button>
        </div>
        <div style="background:var(--permukaan-lembut);border:1px solid var(--garis);border-radius:10px;padding:12px;margin-bottom:18px;text-align:left">
          <strong id="qrNama" style="display:block;font-size:15px"></strong>
          <small id="qrWaktu" style="display:block;color:var(--teks-sekunder);margin-top:2px"></small>
          <small id="qrLokasi" style="display:block;color:var(--teks-sekunder)"></small>
        </div>
        <div style="display:flex;justify-content:center;padding:12px;background:#fff;border:1px solid var(--garis);border-radius:12px">
          <canvas id="qrCanvas"></canvas>
        </div>
        <p style="font-size:12px;color:var(--abu);margin:12px 0 0">Peserta memindai kode QR ini dari halaman Scan QR Code.</p>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" onclick="tutupQr()">Tutup</button>
          <button type="button" class="btn btn-primary" onclick="window.print()">Cetak QR</button>
        </div>
      </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <script>
      function bukaQr(nama, waktu, lokasi, kode) {
        document.getElementById('qrNama').textContent = nama;
        document.getElementById('qrWaktu').textContent = waktu;
        document.getElementById('qrLokasi').textContent = lokasi;
        new QRious({
          element: document.getElementById('qrCanvas'),
          value: kode,
          size: 240,
          level: 'M'
        });
        document.getElementById('qrModal').hidden = false;
      }
      function tutupQr() {
        document.getElementById('qrModal').hidden = true;
      }
    </script>
<?php
endif;
admin_selesai();
