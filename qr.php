<?php
require 'config.php';
$u = wajib_login();
if ($u['role'] !== 'peserta') {
    header('Location: admin_peserta.php');
    exit;
}
$id = (int) ($_GET['id'] ?? 0);
$j = ambil_jadwal($pdo, $id);
if (!$j) {
    header('Location: jadwal.php');
    exit;
}

$s = $pdo->prepare('SELECT status FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?');
$s->execute([$id, $u['id']]);
$sudah = $s->fetchColumn();
$asli = MODE_KAMERA !== 'simulasi';

mulai('Scan QR Code', 'metode.php?id=' . $id, 'Pilih metode');
?>
<h1>Scan QR Code</h1>
<p class="kecil" style="margin-bottom:12px">Arahkan kamera ke kode QR latihan.</p>
<?= kartu_jadwal($j) ?>
<?php if ($sudah): ?>
    <div class="alert ok">Anda sudah mengisi absensi untuk latihan ini (
        <?= e($sudah) ?>).
    </div>
<?php endif; ?>

<div class="kartu" id="lokcard"></div>

<div class="kamera redup" id="kamera" <?= $asli ? '' : 'onclick="pindaiSimulasi()" style="cursor:pointer"' ?>>
    <div class="bingkai">
        <?php if ($asli): ?><video id="video" muted playsinline></video>
        <?php endif; ?>
        <i></i><i></i><i></i><i></i>
        <div class="scan-teks" id="scanTeks">
            <?= ikon('camera') ?><span>
                <?= $asli ? 'Menyalakan kamera...' : 'Pratinjau kamera' ?>
            </span>
        </div>
    </div>
</div>
<p class="kecil center">Posisikan kode QR di dalam bingkai.<br>Pastikan kode terlihat jelas.
    <?= $asli ? '' : ' (Mode demo: ketuk area kamera untuk simulasi pindai.)' ?>
</p>
<button class="btn garis" id="btnManual" disabled onclick="location.href='manual.php?id=<?= $id ?>'">Gunakan Absensi
    Manual</button>

<div id="toast" class="toast" hidden></div>
<script src="assets/lokasi.js"></script>
<?php if ($asli): ?>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script src="assets/scan.js"></script>
<?php endif; ?>
<script>
    LOK.id = <?= $id ?>;
    LOK.mode = <?= json_encode(MODE_LOKASI === 'gps' ? 'gps' : 'sim') ?>;
    LOK.nama = <?= json_encode($j['lokasi']) ?>;
    LOK.peta = 'lokasi.php?id=<?= $id ?>';
    var SUDAH = <?= $sudah ? 'true' : 'false' ?>;

    LOK.hook = function () {
        document.getElementById('kamera').classList.toggle('redup', !(LOK.status === 'sesuai' && !SUDAH));
        document.getElementById('btnManual').disabled = LOK.status !== 'sesuai';
    };

    function proses(kode) {
        if (SUDAH) { lokPesan('Anda sudah mengisi absensi untuk latihan ini.'); return; }
        if (LOK.status !== 'sesuai') { lokPesan('Absensi tidak dapat dikirim: lokasi Anda belum sesuai.'); return; }
        kirimAbsen('QR', 'Hadir', '', kode);
    }
<?php if ($asli): ?>
            SCAN.onKode = proses;
        scanMulai();
<?php else: ?>
            function pindaiSimulasi() { proses(''); }
        <?php endif; ?>
            lokCek();
</script>
<?php selesai('absensi');