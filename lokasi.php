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
$radius = $j['radius_m'] !== null ? (int) $j['radius_m'] : 100;
$contoh = $j['radius_m'] === null;

mulai('Lokasi Absensi', 'qr.php?id=' . $id, 'Scan QR Code');
?>
<h1>Lokasi Absensi</h1>
<p class="kecil" style="margin-bottom:12px">Pastikan Anda berada di area latihan.</p>
<div id="lokbody"></div>

<script src="assets/lokasi.js"></script>
<script>
    LOK.id = <?= $id ?>;
    LOK.mode = <?= json_encode(MODE_LOKASI === 'gps' ? 'gps' : 'sim') ?>;
    var NAMA = <?= json_encode($j['lokasi']) ?>, RADIUS = <?= $radius ?>, CONTOH = <?= $contoh ? 'true' : 'false' ?>;

    function peta() {
        var px = 60, dot = '';
        if (LOK.status === 'sesuai' || LOK.status === 'luar') {
            var d = Math.min(Math.max((LOK.jarak || 0) / RADIUS * px, 8), 120), a = 0.7;
            var x = 150 + d * Math.cos(a), y = 100 + d * Math.sin(a), w = LOK.status === 'sesuai' ? '#16A34A' : '#DC2626';
            dot = '<circle cx="' + x.toFixed(1) + '" cy="' + y.toFixed(1) + '" r="7" fill="' + w + '" stroke="#fff" stroke-width="2"/>' +
                '<text x="' + (x + 11).toFixed(1) + '" y="' + (y + 4).toFixed(1) + '" font-size="11" font-weight="600" fill="#0F172A">Anda</text>';
        }
        return '<svg class="peta" viewBox="0 0 300 200"><rect width="300" height="200" fill="#E2E8F0"/>' +
            '<path d="M0 140 L300 60 M60 0 L120 200 M200 0 L240 200 M0 30 L300 170" stroke="#fff" stroke-width="6" opacity=".8"/>' +
            '<circle cx="150" cy="100" r="' + px + '" fill="#1D4ED8" fill-opacity=".15" stroke="#1D4ED8" stroke-width="2"/>' +
            '<circle cx="150" cy="100" r="8" fill="#1D4ED8" stroke="#fff" stroke-width="2"/>' +
            '<text x="150" y="86" font-size="11" font-weight="600" text-anchor="middle" fill="#1D4ED8">' + esc(NAMA) + '</text>' + dot + '</svg>';
    }
    LOK.hook = function () {
        var st = { sesuai: ['Sesuai', 'hadir'], luar: ['Di luar area', 'tidak'], mati: ['Lokasi mati', 'izin'], belum: ['Belum diatur', 'izin'], cek: ['Mendeteksi', 'izin'] }[LOK.status];
        var jr = LOK.jarak !== null ? LOK.jarak + ' m' : '–';
        document.getElementById('lokbody').innerHTML = peta() +
            '<div class="kartu" style="margin-top:12px"><div class="baris-judul"><div><small>Jarak Anda ke ' + esc(NAMA) + '</small><strong style="font-size:18px">' + jr + '</strong></div>' +
            '<span class="badge ' + st[1] + '">' + st[0] + '</span></div></div>' +
            '<p class="kecil">Area absensi: radius ' + RADIUS + ' m' + (CONTOH ? ' (contoh untuk simulasi)' : '') + '.</p>' +
            '<button class="btn" onclick="lokCek()">Perbarui Lokasi</button>' +
            '<a class="btn garis" href="qr.php?id=<?= $id ?>">Kembali</a>';
    };
    lokCek();
</script>
<?php selesai('absensi');