<?php
require 'config.php';
wajib_admin();

$daftar = $pdo->query('SELECT * FROM jadwal_latihan ORDER BY tanggal DESC, jam_mulai DESC')->fetchAll();
$id = (int) ($_GET['id'] ?? 0);
$j = $id ? ambil_jadwal($pdo, $id) : null;
if (!$j) {
    $j = $pdo->query('SELECT * FROM jadwal_latihan WHERE tanggal >= CURDATE() ORDER BY tanggal, jam_mulai LIMIT 1')->fetch() ?: ($daftar[0] ?? null);
}

mulai('QR Code Absensi');
admin_menu('qr');
?>
<h1>QR Code Absensi</h1>
<p class="kecil">Tampilkan atau cetak QR ini di tempat latihan. Peserta memindainya dari halaman Scan QR Code.</p>

<?php if (!$daftar): ?>
    <div class="kartu">
        <p class="kecil">Belum ada jadwal. Tambahkan jadwal dulu di menu Jadwal &amp; Lokasi.</p>
    </div>
<?php else: ?>
    <form method="get" class="noprint">
        <label>Pilih jadwal
            <span class="field"><select name="id" onchange="this.form.submit()">
                    <?php foreach ($daftar as $d): ?>
                        <option value="<?= (int) $d['id_jadwal'] ?>" <?= $j && $d['id_jadwal'] == $j['id_jadwal'] ? 'selected' : '' ?>>
                            <?= e($d['nama_latihan']) ?> ·
                            <?= tgl_pendek($d['tanggal']) ?>
                        </option>
                    <?php endforeach; ?>
                </select></span></label>
    </form>

    <div class="kartu jadwal-info">
        <?= isi_jadwal($j) ?>
    </div>
    <div class="qrbox"><canvas id="qr"></canvas></div>
    <small class="center">QR ini berlaku untuk jadwal di atas.</small>
    <button class="btn garis noprint" onclick="window.print()">Cetak QR</button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <script>
        new QRious({ element: document.getElementById('qr'), value: <?= json_encode(kode_qr($j['id_jadwal'])) ?>, size: 280, level: 'M' });
    </script>
<?php endif; ?>
<?php selesai_admin();