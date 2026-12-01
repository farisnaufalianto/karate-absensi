<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Kelola Absensi per Sesi', 'absensi');

$daftarJadwal = $pdo->query('SELECT * FROM jadwal_latihan ORDER BY tanggal DESC, jam_mulai DESC')->fetchAll();
$idJadwal = (int) ($_GET['id'] ?? ($_POST['id_jadwal'] ?? 0));

$jadwalAktif = $idJadwal ? ambil_jadwal($pdo, $idJadwal) : null;
if (!$jadwalAktif && $daftarJadwal) {
    $jadwalAktif = $pdo->query('SELECT * FROM jadwal_latihan WHERE tanggal >= CURDATE() ORDER BY tanggal ASC, jam_mulai ASC LIMIT 1')->fetch() ?: $daftarJadwal[0];
    $idJadwal = (int) $jadwalAktif['id_jadwal'];
}

$flashOk = '';
$flashErr = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'simpan') $flashOk = 'Absensi sesi berhasil disimpan.';
    elseif ($_GET['msg'] === 'tambah') $flashOk = 'Peserta berhasil ditambahkan ke sesi ini.';
    elseif ($_GET['msg'] === 'hapus') $flashOk = 'Catatan kehadiran berhasil dihapus.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $jadwalAktif) {
    cek_csrf();
    $postAksi = $_POST['post_aksi'] ?? '';

    if ($postAksi === 'hapus_baris') {
        $uid = (int) ($_POST['id_pengguna'] ?? 0);
        $pdo->prepare('DELETE FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?')->execute([$idJadwal, $uid]);
        header('Location: absensi.php?id=' . $idJadwal . '&msg=hapus');
        exit;
    } elseif ($postAksi === 'tambah_satu') {
        $uid = (int) ($_POST['id_pengguna'] ?? 0);
        $status = $_POST['status'] ?? 'Hadir';
        $ket = mb_substr(trim($_POST['keterangan'] ?? ''), 0, 500);
        if (!in_array($status, ['Hadir', 'Izin', 'Tidak Hadir'], true)) {
            $flashErr = 'Status kehadiran tidak valid.';
        } else {
            $cekU = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? AND role = 'peserta'");
            $cekU->execute([$uid]);
            if (!$cekU->fetchColumn()) {
                $flashErr = 'Pilih peserta yang valid.';
            } else {
                $alasan = $ket !== '' ? $ket : null;
                $cekK = $pdo->prepare('SELECT id_kehadiran FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?');
                $cekK->execute([$idJadwal, $uid]);
                if ($cekK->fetchColumn()) {
                    $pdo->prepare('UPDATE kehadiran SET status = ?, alasan_izin = ? WHERE id_jadwal = ? AND id_pengguna = ?')
                        ->execute([$status, $alasan, $idJadwal, $uid]);
                } else {
                    $pdo->prepare("INSERT INTO kehadiran (id_jadwal, id_pengguna, waktu_absen, metode, status, alasan_izin) VALUES (?,?,NOW(),'Manual',?,?)")
                        ->execute([$idJadwal, $uid, $status, $alasan]);
                }
                header('Location: absensi.php?id=' . $idJadwal . '&msg=tambah');
                exit;
            }
        }
    } elseif ($postAksi === 'simpan_semua') {
        $statuses = $_POST['status'] ?? [];
        $kets = $_POST['keterangan'] ?? [];
        if (is_array($statuses)) {
            $stCek = $pdo->prepare('SELECT id_kehadiran FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?');
            $stUpd = $pdo->prepare('UPDATE kehadiran SET status = ?, alasan_izin = ? WHERE id_jadwal = ? AND id_pengguna = ?');
            $stIns = $pdo->prepare("INSERT INTO kehadiran (id_jadwal, id_pengguna, waktu_absen, metode, status, alasan_izin) VALUES (?,?,NOW(),'Manual',?,?)");

            foreach ($statuses as $uidRaw => $stVal) {
                $uid = (int) $uidRaw;
                if ($uid <= 0 || !in_array($stVal, ['Hadir', 'Izin', 'Tidak Hadir'], true)) {
                    continue;
                }
                $ket = mb_substr(trim((string) ($kets[$uidRaw] ?? '')), 0, 500);
                $alasan = $ket !== '' ? $ket : null;

                $stCek->execute([$idJadwal, $uid]);
                if ($stCek->fetchColumn()) {
                    $stUpd->execute([$stVal, $alasan, $idJadwal, $uid]);
                } else {
                    $stIns->execute([$idJadwal, $uid, $stVal, $alasan]);
                }
            }
            header('Location: absensi.php?id=' . $idJadwal . '&msg=simpan');
            exit;
        }
    }
}

$barisPeserta = [];
$semuaPeserta = [];
$cntHadir = $cntIzin = $cntTidak = 0;

if ($jadwalAktif) {
    $stRows = $pdo->prepare("
        SELECT p.id_pengguna, p.nama, p.status_aktif,
               k.id_kehadiran, k.status, k.alasan_izin, k.metode, k.status_lokasi
        FROM pengguna p
        LEFT JOIN kehadiran k ON k.id_pengguna = p.id_pengguna AND k.id_jadwal = ?
        WHERE (p.role = 'peserta' AND p.status_aktif = 1) OR k.id_kehadiran IS NOT NULL
        ORDER BY p.nama ASC
    ");
    $stRows->execute([$idJadwal]);
    $barisPeserta = $stRows->fetchAll();

    foreach ($barisPeserta as $b) {
        if ($b['status'] === 'Hadir') $cntHadir++;
        elseif ($b['status'] === 'Izin') $cntIzin++;
        elseif ($b['status'] === 'Tidak Hadir') $cntTidak++;
    }

    $semuaPeserta = $pdo->query("SELECT id_pengguna, nama, email, status_aktif FROM pengguna WHERE role = 'peserta' ORDER BY nama ASC")->fetchAll();
}
?>
<?php if ($flashOk): ?><div class="alert alert-success"><?= e($flashOk) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="alert alert-error"><?= e($flashErr) ?></div><?php endif; ?>

<?php if (!$jadwalAktif): ?>
  <article class="card">
    <div class="empty-state">
      <span class="material-symbols-outlined">event_busy</span>
      <p>Belum ada jadwal latihan. Tambahkan jadwal terlebih dahulu untuk mengelola absensi.</p>
      <a href="jadwal.php?aksi=tambah" class="btn btn-primary" style="margin-top:14px">+ Tambah Jadwal</a>
    </div>
  </article>
<?php else: ?>
  <article class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:24px;flex-wrap:wrap">
      <div style="flex:1;min-width:340px">
        <form method="get">
          <label class="form-label" for="idJadwal" style="display:block;margin-bottom:8px">Pilih Jadwal Latihan</label>
          <select id="idJadwal" name="id" class="select-ctrl" style="width:100%;max-width:460px" onchange="this.form.submit()">
            <?php foreach ($daftarJadwal as $d): ?>
              <option value="<?= (int) $d['id_jadwal'] ?>" <?= (int) $d['id_jadwal'] === $idJadwal ? 'selected' : '' ?>>
                <?= e($d['nama_latihan'] . ' — ' . tgl_pendek($d['tanggal']) . ' ' . date('Y', strtotime($d['tanggal'])) . ' (' . substr($d['jam_mulai'], 0, 5) . ' – ' . substr($d['jam_selesai'], 0, 5) . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>

        <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-top:18px;padding-top:16px;border-top:1px solid var(--garis)">
          <div>
            <small style="display:block;color:var(--abu);font-size:12px">Nama Latihan</small>
            <strong style="font-size:14px"><?= e($jadwalAktif['nama_latihan']) ?></strong>
          </div>
          <div>
            <small style="display:block;color:var(--abu);font-size:12px">Tanggal</small>
            <strong style="font-size:14px"><?= e(tgl_pendek($jadwalAktif['tanggal']) . ' ' . date('Y', strtotime($jadwalAktif['tanggal']))) ?></strong>
          </div>
          <div>
            <small style="display:block;color:var(--abu);font-size:12px">Jam</small>
            <strong style="font-size:14px"><?= e(substr($jadwalAktif['jam_mulai'], 0, 5) . ' – ' . substr($jadwalAktif['jam_selesai'], 0, 5)) ?></strong>
          </div>
          <div>
            <small style="display:block;color:var(--abu);font-size:12px">Lokasi</small>
            <strong style="font-size:14px"><?= e($jadwalAktif['lokasi']) ?></strong>
          </div>
        </div>
      </div>

      <div class="mini-stats">
        <div class="mini-stat hadir">
          <span>Hadir</span>
          <strong><?= $cntHadir ?></strong>
        </div>
        <div class="mini-stat izin">
          <span>Izin</span>
          <strong><?= $cntIzin ?></strong>
        </div>
        <div class="mini-stat tidak">
          <span>Tidak Hadir</span>
          <strong><?= $cntTidak ?></strong>
        </div>
      </div>
    </div>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h3>Daftar Peserta Sesi Ini</h3>
      </div>
      <button type="button" class="btn btn-primary" onclick="toggleTambahBaris()">+ Tambah Peserta</button>
    </div>

    <!-- Form Tambah Peserta ke Sesi (tersembunyi sampai tombol + Tambah Peserta diklik) -->
    <form method="post" id="formTambahSatu" hidden style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;padding:14px 16px;margin-bottom:16px">
      <?= csrf_field() ?>
      <input type="hidden" name="post_aksi" value="tambah_satu">
      <input type="hidden" name="id_jadwal" value="<?= $idJadwal ?>">
      <div style="display:grid;grid-template-columns:2fr 2fr 2fr auto;gap:12px;align-items:end">
        <div class="form-group">
          <label class="form-label" for="addPesertaSel" style="font-size:12px">Pilih Peserta</label>
          <select id="addPesertaSel" name="id_pengguna" class="select-ctrl" required>
            <option value="">-- Pilih nama peserta --</option>
            <?php foreach ($semuaPeserta as $sp): ?>
              <option value="<?= (int) $sp['id_pengguna'] ?>">
                <?= e($sp['nama'] . ($sp['email'] ? ' (' . $sp['email'] . ')' : '') . ((int) $sp['status_aktif'] === 0 ? ' [Nonaktif]' : '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <span class="form-label" style="font-size:12px">Status</span>
          <select name="status" class="select-ctrl">
            <option value="Hadir">Hadir</option>
            <option value="Izin">Izin</option>
            <option value="Tidak Hadir">Tidak Hadir</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="addKet" style="font-size:12px">Keterangan</label>
          <input type="text" id="addKet" name="keterangan" class="input-ctrl" placeholder="Opsional (mis. alasan izin)">
        </div>
        <div class="aksi-group">
          <button type="submit" class="btn btn-primary" title="Simpan peserta ke sesi" style="padding:10px 14px">
            <span class="material-symbols-outlined">check</span>
          </button>
          <button type="button" class="btn btn-outline" title="Batal" onclick="toggleTambahBaris()" style="padding:10px 12px">
            <span class="material-symbols-outlined">close</span>
          </button>
        </div>
      </div>
    </form>

    <form method="post" id="formAbsensiSesi">
      <?= csrf_field() ?>
      <input type="hidden" name="post_aksi" value="simpan_semua">
      <input type="hidden" name="id_jadwal" value="<?= $idJadwal ?>">

      <?php if (!$barisPeserta): ?>
        <div class="empty-state">
          <span class="material-symbols-outlined">groups</span>
          <p>Belum ada peserta aktif.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:48px">No</th>
                <th>Nama Peserta</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th>Metode</th>
                <th>Lokasi</th>
                <th style="width:64px;text-align:center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($barisPeserta as $i => $b):
                  $uid = (int) $b['id_pengguna'];
                  $st = $b['status'] ?? '';
                  $metodeLabel = $b['metode'] === 'QR' ? 'QR Code' : ($b['metode'] === 'Manual' ? 'Manual' : '-');
                  $lokBadge = $b['status_lokasi'] === 'Sesuai' ? '<span class="status-pill hadir">Sesuai</span>' : '-';
                  ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td style="font-weight:600">
                    <?= e($b['nama']) ?>
                    <?php if ((int) $b['status_aktif'] === 0): ?>
                      <span class="status-pill netral" style="margin-left:6px;font-size:11px">Nonaktif</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <input type="hidden" name="status[<?= $uid ?>]" id="stInput_<?= $uid ?>" value="<?= e($st) ?>">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                      <div class="seg-group" data-uid="<?= $uid ?>">
                        <button type="button" class="seg-btn <?= $st === 'Hadir' ? 'active-hadir' : '' ?>"
                                onclick="pilihStatus(<?= $uid ?>, 'Hadir', this)">Hadir</button>
                        <button type="button" class="seg-btn <?= $st === 'Izin' ? 'active-izin' : '' ?>"
                                onclick="pilihStatus(<?= $uid ?>, 'Izin', this)">Izin</button>
                        <button type="button" class="seg-btn <?= $st === 'Tidak Hadir' ? 'active-tidak' : '' ?>"
                                onclick="pilihStatus(<?= $uid ?>, 'Tidak Hadir', this)">Tidak Hadir</button>
                      </div>
                      <span id="belumLbl_<?= $uid ?>" class="status-pill netral" <?= $st !== '' ? 'hidden' : '' ?>>Belum absen</span>
                    </div>
                  </td>
                  <td style="min-width:190px">
                    <input type="text" name="keterangan[<?= $uid ?>]" class="input-ctrl" style="padding:8px 12px"
                           placeholder="-" value="<?= e($b['alasan_izin'] ?? '') ?>">
                  </td>
                  <td style="color:var(--teks-sekunder);white-space:nowrap"><?= e($metodeLabel) ?></td>
                  <td><?= $lokBadge ?></td>
                  <td style="text-align:center">
                    <?php if ($b['id_kehadiran']): ?>
                      <button type="button" class="btn-icon danger" title="Hapus catatan kehadiran"
                              onclick="hapusBaris(<?= $uid ?>, <?= json_encode($b['nama']) ?>)">
                        <span class="material-symbols-outlined">delete</span>
                      </button>
                    <?php else: ?>
                      <span style="color:var(--abu)">-</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination" style="margin-top:16px">
          <span><?= count($barisPeserta) ?> peserta</span>
          <div class="aksi-group" style="gap:10px">
            <a href="absensi.php?id=<?= $idJadwal ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Absensi</button>
          </div>
        </div>
      <?php endif; ?>
    </form>
  </article>

  <form method="post" id="formHapusBaris" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="post_aksi" value="hapus_baris">
    <input type="hidden" name="id_jadwal" value="<?= $idJadwal ?>">
    <input type="hidden" name="id_pengguna" id="hapusUid" value="">
  </form>

  <script>
    function toggleTambahBaris() {
      var f = document.getElementById('formTambahSatu');
      f.hidden = !f.hidden;
    }
    function pilihStatus(uid, val, btn) {
      document.getElementById('stInput_' + uid).value = val;
      var lbl = document.getElementById('belumLbl_' + uid);
      if (lbl) lbl.hidden = true;
      var grp = btn.parentElement;
      var btns = grp.querySelectorAll('.seg-btn');
      btns.forEach(function (b) {
        b.classList.remove('active-hadir', 'active-izin', 'active-tidak');
      });
      if (val === 'Hadir') btn.classList.add('active-hadir');
      else if (val === 'Izin') btn.classList.add('active-izin');
      else if (val === 'Tidak Hadir') btn.classList.add('active-tidak');
    }
    function hapusBaris(uid, nama) {
      if (!confirm('Hapus catatan kehadiran ' + nama + ' pada sesi ini?')) return;
      document.getElementById('hapusUid').value = uid;
      document.getElementById('formHapusBaris').submit();
    }
  </script>
<?php endif; ?>
<?php admin_selesai();
