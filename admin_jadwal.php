<?php
require 'config.php';
wajib_admin();

$err = $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $mulai = $_POST['mulai'] ?? '';
    $selesai = $_POST['selesai'] ?? '';
    $lokasi = trim($_POST['lokasi'] ?? '');
    $lat = trim($_POST['lat'] ?? '');
    $lng = trim($_POST['lng'] ?? '');
    $rad = trim($_POST['rad'] ?? '');

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    $adaKoord = ($lat !== '' || $lng !== '' || $rad !== '');
    if ($nama === '' || $lokasi === '' || $mulai === '' || $selesai === '' || !$d || $d->format('Y-m-d') !== $tanggal) {
        $err = 'Nama latihan, tanggal, jam, dan lokasi wajib diisi.';
    } elseif ($selesai <= $mulai) {
        $err = 'Jam selesai harus setelah jam mulai.';
    } elseif ($adaKoord && (!is_numeric($lat) || !is_numeric($lng) || !ctype_digit($rad) || (float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180 || (int) $rad < 10)) {
        $err = 'Latitude, longitude, dan radius (minimal 10 m) harus diisi dengan benar, atau kosongkan ketiganya.';
    } else {
        $pdo->prepare('INSERT INTO jadwal_latihan (nama_latihan, tanggal, jam_mulai, jam_selesai, lokasi, latitude, longitude, radius_m) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$nama, $tanggal, $mulai, $selesai, $lokasi, $adaKoord ? $lat : null, $adaKoord ? $lng : null, $adaKoord ? (int) $rad : null]);
        $ok = 'Jadwal berhasil ditambahkan.';
        $_POST = [];
    }
}

$daftar = $pdo->query('SELECT * FROM jadwal_latihan ORDER BY tanggal DESC, jam_mulai DESC')->fetchAll();

mulai('Jadwal & Lokasi');
admin_menu('jadwal');
?>
<h1>Jadwal &amp; Lokasi Latihan</h1>
<p class="kecil">Atur jadwal latihan dan area tempat peserta boleh absen.</p>

<?php if ($err): ?>
    <div class="alert">
        <?= e($err) ?>
    </div>
<?php endif; ?>
<?php if ($ok): ?>
    <div class="alert ok">
        <?= e($ok) ?>
    </div>
<?php endif; ?>

<form method="post" autocomplete="off">
    <label>Nama latihan<span class="field"><input name="nama" placeholder="Contoh: Latihan kata"
                value="<?= e($_POST['nama'] ?? '') ?>" required></span></label>
    <label>Tanggal<span class="field"><input type="date" name="tanggal" value="<?= e($_POST['tanggal'] ?? '') ?>"
                required></span></label>
    <div class="dua-kolom">
        <label>Jam mulai<span class="field"><input type="time" name="mulai" value="<?= e($_POST['mulai'] ?? '') ?>"
                    required></span></label>
        <label>Jam selesai<span class="field"><input type="time" name="selesai"
                    value="<?= e($_POST['selesai'] ?? '') ?>" required></span></label>
    </div>
    <label>Nama lokasi<span class="field">
            <?= ikon('pin') ?><input name="lokasi" placeholder="Contoh: Dojo Utama"
                value="<?= e($_POST['lokasi'] ?? '') ?>" required>
        </span></label>

    <h2>Lokasi absensi (opsional)</h2>
    <small style="margin-bottom:10px">Peserta hanya dapat absen Hadir di dalam area ini. Kosongkan ketiganya jika belum
        diatur.</small>
    <label>Latitude<span class="field"><input id="lat" name="lat" placeholder="[latitude]"
                value="<?= e($_POST['lat'] ?? '') ?>"></span></label>
    <label>Longitude<span class="field"><input id="lng" name="lng" placeholder="[longitude]"
                value="<?= e($_POST['lng'] ?? '') ?>"></span></label>
    <label>Radius area (meter)<span class="field"><input id="rad" name="rad" placeholder="[radius]"
                value="<?= e($_POST['rad'] ?? '') ?>"></span></label>
    <button type="button" class="btn garis" onclick="pakaiLokasi()">Gunakan lokasi saya saat ini</button>
    <button class="btn">Simpan Jadwal</button>
</form>

<div class="baris-judul">
    <h2>Jadwal tersimpan</h2><small>
        <?= count($daftar) ?> jadwal
    </small>
</div>
<?php foreach ($daftar as $j): ?>
    <div class="kartu">
        <div class="jadwal-info">
            <?= isi_jadwal($j) ?>
        </div>
        <small style="margin-top:8px">
            <?= $j['latitude'] !== null
                ? 'Lokasi absensi: ' . e($j['latitude']) . ', ' . e($j['longitude']) . ' (radius ' . (int) $j['radius_m'] . ' m)'
                : 'Titik lokasi belum diatur' ?>
        </small>
    </div>
<?php endforeach; ?>
<?php if (!$daftar): ?>
    <div class="kartu">
        <p class="kecil">Belum ada jadwal.</p>
    </div>
<?php endif; ?>

<script>
    function pakaiLokasi() {
        if (!navigator.geolocation) return alert('Browser tidak mendukung lokasi.');
        navigator.geolocation.getCurrentPosition(function (p) {
            document.getElementById('lat').value = p.coords.latitude.toFixed(6);
            document.getElementById('lng').value = p.coords.longitude.toFixed(6);
        }, function () {
            alert('Lokasi gagal diambil. Pastikan izin lokasi aktif dan halaman dibuka lewat localhost atau HTTPS.');
        }, { enableHighAccuracy: true, timeout: 10000 });
    }
</script>
<?php selesai_admin();