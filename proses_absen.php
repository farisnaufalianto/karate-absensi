<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

function balas($d, $kode = 200)
{
    http_response_code($kode);
    echo json_encode($d);
    exit;
}

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'peserta')
    balas(['ok' => false, 'msg' => 'Silakan login sebagai peserta.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    balas(['ok' => false, 'msg' => 'Permintaan tidak valid.'], 405);

$uid = (int) $_SESSION['user']['id'];
$idj = (int) ($_POST['id_jadwal'] ?? 0);
$j = ambil_jadwal($pdo, $idj);
if (!$j)
    balas(['ok' => false, 'msg' => 'Jadwal tidak ditemukan.'], 404);

$lat = (isset($_POST['lat']) && is_numeric($_POST['lat'])) ? (float) $_POST['lat'] : null;
$lng = (isset($_POST['lng']) && is_numeric($_POST['lng'])) ? (float) $_POST['lng'] : null;
if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    $lat = $lng = null;
}

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'cek') {
    $r = cek_lokasi_server($j, $lat, $lng);
    balas(['status' => $r['status'], 'jarak' => $r['jarak']]);
}

if ($aksi !== 'simpan')
    balas(['ok' => false, 'msg' => 'Aksi tidak dikenal.'], 400);

$metode = $_POST['metode'] ?? '';
$status = $_POST['status'] ?? '';
$alasan = trim($_POST['alasan'] ?? '');
$kode = trim($_POST['kode'] ?? '');

if (!in_array($metode, ['QR', 'Manual'], true) || !in_array($status, ['Hadir', 'Izin'], true))
    balas(['ok' => false, 'msg' => 'Data absensi tidak valid.']);
if ($metode === 'QR' && $status !== 'Hadir')
    balas(['ok' => false, 'msg' => 'Absensi QR hanya untuk status Hadir.']);
if ($status === 'Izin' && $alasan === '')
    balas(['ok' => false, 'msg' => 'Tuliskan alasan izin sebelum mengirim absensi.']);
$alasan = mb_substr($alasan, 0, 500);

$ada = $pdo->prepare('SELECT 1 FROM kehadiran WHERE id_jadwal = ? AND id_pengguna = ?');
$ada->execute([$idj, $uid]);
if ($ada->fetchColumn())
    balas(['ok' => false, 'msg' => 'Anda sudah mengisi absensi untuk latihan ini.']);

// Validasi QR (dilewati hanya pada MODE_KAMERA = simulasi)
if ($metode === 'QR' && MODE_KAMERA !== 'simulasi' && !hash_equals(kode_qr($idj), $kode)) {
    balas(['ok' => false, 'msg' => 'QR Code tidak valid untuk latihan ini.']);
}

$lokStatus = null;
$jarak = null;
$simpanLat = null;
$simpanLng = null;
if ($status === 'Hadir') {
    $r = cek_lokasi_server($j, $lat, $lng);
    if ($r['status'] !== 'sesuai') {
        $pesan = [
            'luar' => 'Anda berada di luar area latihan. Absensi tidak dapat dikirim.',
            'mati' => 'Lokasi tidak aktif. Izinkan akses lokasi untuk melakukan absensi.',
            'belum' => 'Titik lokasi latihan belum diatur oleh admin.',
        ];
        balas(['ok' => false, 'msg' => $pesan[$r['status']] ?? 'Lokasi belum sesuai.']);
    }
    $lokStatus = 'Sesuai';
    $jarak = $r['jarak'];
    $simpanLat = $lat;
    $simpanLng = $lng;
}

try {
    $pdo->prepare('INSERT INTO kehadiran (id_jadwal, id_pengguna, waktu_absen, metode, status, alasan_izin, lat_peserta, lng_peserta, jarak_m, status_lokasi)
                   VALUES (?,?,NOW(),?,?,?,?,?,?,?)')
        ->execute([$idj, $uid, $metode, $status, $status === 'Izin' ? $alasan : null, $simpanLat, $simpanLng, $jarak, $lokStatus]);
} catch (PDOException $e) {
    balas(['ok' => false, 'msg' => 'Anda sudah mengisi absensi untuk latihan ini.']);
}

balas(['ok' => true, 'redirect' => 'berhasil.php?id=' . $idj]);