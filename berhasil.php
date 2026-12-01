<?php
require 'config.php';
$u = wajib_login();
if ($u['role'] !== 'peserta') {
  header('Location: admin_peserta.php');
  exit;
}
$id = (int) ($_GET['id'] ?? 0);
$j = ambil_jadwal($pdo, $id);
$s = $pdo->prepare('SELECT status, status_lokasi FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?');
$s->execute([$id, $u['id']]);
$a = $s->fetch();
if (!$j || !$a) {
  header('Location: jadwal.php');
  exit;
}

mulai('Absensi Berhasil');
?>
<div class="sukses">
  <div class="lingkaran">
    <?= ikon('check') ?>
  </div>
  <h1>Absensi Berhasil</h1>
  <p class="kecil">Terima kasih,
    <?= e(nama_depan($u['nama'])) ?>.<br>Tetap semangat dan disiplin berlatih!
  </p>
</div>
<div style="margin-top:20px">
  <?= kartu_jadwal($j) ?>
  <?php if ($a['status_lokasi'] === 'Sesuai'): ?>
    <div class="kartu">
      <div class="lok sesuai"><span class="pin">
          <?= ikon('pin') ?>
        </span>
        <div><strong>Lokasi terverifikasi</strong><small>
            <?= e($j['lokasi']) ?>
          </small></div>
      </div>
    </div>
  <?php endif; ?>
</div>
<a class="btn" href="beranda.php">Kembali ke Beranda</a>
<?php selesai('absensi');