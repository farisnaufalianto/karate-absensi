<?php
session_start();

$pdo = new PDO('mysql:host=localhost;dbname=karate_absensi;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

/* ===== PENGATURAN ===== */
const KONTAK_WA = '';       // isi nomor WhatsApp admin, format 62812xxxx
const KONTAK_EMAIL = '';    // isi email admin
// Mode lokasi: simulasi_sesuai | simulasi_luar | simulasi_mati | gps
const MODE_LOKASI = 'simulasi_sesuai';

/* [BARU] Mode kamera: asli = kamera + scan QR sungguhan | simulasi = klik area kamera (untuk demo) */
const MODE_KAMERA = 'asli';
/* [BARU] Ganti dengan teks acak buatan lo sendiri, lalu jangan diubah lagi (QR lama jadi tidak valid) */
const QR_RAHASIA = 'ganti-dengan-teks-rahasia';

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function wajib_login()
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    return $_SESSION['user'];
}

function wajib_admin()
{
    $u = wajib_login();
    if ($u['role'] !== 'admin') {
        $dest = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '../beranda.php' : 'beranda.php';
        header('Location: ' . $dest);
        exit;
    }
    return $u;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function cek_csrf()
{
    $tok = $_POST['csrf_token'] ?? '';
    if (!is_string($tok) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tok)) {
        http_response_code(403);
        exit('Permintaan tidak valid (token keamanan tidak cocok).');
    }
}

function nama_depan($n)
{
    return explode(' ', trim($n))[0];
}

function tgl($d, $hari = true)
{
    $h = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($d);
    return ($hari ? $h[date('w', $t)] . ', ' : '') . date('j', $t) . ' ' . $b[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function tgl_pendek($d, $hari = false)
{
    $h = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $b = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($d);
    return ($hari ? $h[date('w', $t)] . ', ' : '') . date('j', $t) . ' ' . $b[(int) date('n', $t)];
}

function jam($a, $b)
{
    return str_replace(':', '.', substr($a, 0, 5)) . '–' . str_replace(':', '.', substr($b, 0, 5));
}

function ikon($n)
{
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V21H3z"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2M9 14l2 2 4-4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'x' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v7h-3"/>',
        'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'chev' => '<path d="m9 18 6-6-6-6"/>',
        'back' => '<path d="m15 18-6-6 6-6"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2"/>',
        'book' => '<path d="M2 4h7a3 3 0 0 1 3 3v14a2 2 0 0 0-2-2H2zM22 4h-7a3 3 0 0 0-3 3v14a2 2 0 0 1 2-2h8z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($p[$n] ?? '') . '</svg>';
}

function logo()
{
    // Placeholder siluet Karate. Ganti dengan logo asli (export SVG dari Figma).
    return '<svg viewBox="0 0 32 32" fill="none" stroke="#1D4ED8" stroke-width="3" stroke-linecap="round"><circle cx="11" cy="6" r="2.5" fill="#1D4ED8"/><path d="M11 10v7M11 12l-5 3M11 12l5-2M11 17l15-4M11 17l-4 9"/></svg>';
}

function badge($status)
{
    $m = ['Hadir' => ['hadir', 'check'], 'Izin' => ['izin', 'clock'], 'Tidak Hadir' => ['tidak', 'x']];
    [$c, $i] = $m[$status];
    return '<span class="badge ' . $c . '">' . ikon($i) . e($status) . '</span>';
}

function isi_jadwal($j)
{
    return '<div class="ikon-box">' . ikon('calendar') . '</div><div>'
        . '<strong>' . e($j['nama_latihan']) . '</strong>'
        . '<small>' . tgl($j['tanggal']) . '<br>' . jam($j['jam_mulai'], $j['jam_selesai']) . '</small>'
        . '<small class="lokasi">' . ikon('pin') . e($j['lokasi']) . '</small></div>';
}

function kartu_jadwal($j)
{
    return '<div class="kartu jadwal-info">' . isi_jadwal($j) . '</div>';
}

function ambil_jadwal($pdo, $id)
{
    $s = $pdo->prepare('SELECT * FROM jadwal_latihan WHERE id_jadwal = ?');
    $s->execute([$id]);
    return $s->fetch();
}

/* ===== LOKASI ===== */
function jarak_meter($lat1, $lng1, $lat2, $lng2)
{
    $R = 6371000;
    $r = M_PI / 180;
    $dLa = ($lat2 - $lat1) * $r;
    $dLo = ($lng2 - $lng1) * $r;
    $h = sin($dLa / 2) ** 2 + cos($lat1 * $r) * cos($lat2 * $r) * sin($dLo / 2) ** 2;
    return 2 * $R * asin(sqrt($h));
}

// Dipakai server saat absen (proses_absen.php). Hasil: status sesuai | luar | mati | belum
function cek_lokasi_server($j, $lat, $lng)
{
    switch (MODE_LOKASI) {
        case 'simulasi_sesuai':
            return ['status' => 'sesuai', 'jarak' => 35];
        case 'simulasi_luar':
            return ['status' => 'luar', 'jarak' => 480];
        case 'simulasi_mati':
            return ['status' => 'mati', 'jarak' => null];
    }
    if ($j['latitude'] === null || $j['longitude'] === null || $j['radius_m'] === null)
        return ['status' => 'belum', 'jarak' => null];
    if ($lat === null || $lng === null)
        return ['status' => 'mati', 'jarak' => null];
    $d = (int) round(jarak_meter((float) $lat, (float) $lng, (float) $j['latitude'], (float) $j['longitude']));
    return ['status' => $d <= (int) $j['radius_m'] ? 'sesuai' : 'luar', 'jarak' => $d];
}

/* ===== [BARU] QR CODE ===== */
// Isi teks QR untuk satu jadwal, contoh: KARATE|3|a1b2c3d4e5f60718
// Dipakai admin_qr.php (menggambar QR) dan proses_absen.php (mencocokkan hasil scan)
function kode_qr($id_jadwal)
{
    return 'KARATE|' . (int) $id_jadwal . '|' . substr(hash_hmac('sha256', 'qr-' . (int) $id_jadwal, QR_RAHASIA), 0, 16);
}

/* ===== TEMPLATE HALAMAN ===== */
function mulai($judul, $kembali = null, $label = '')
{
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($judul) . ' | Karate</title>'
        . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">'
        . '<link rel="stylesheet" href="assets/style.css"></head><body><div class="app"><main class="isi">';
    if ($kembali)
        echo '<a class="kembali" href="' . e($kembali) . '">' . ikon('back') . e($label) . '</a>';
}

function selesai($aktif = '')
{
    $m = ['beranda' => ['Beranda', 'home'], 'jadwal' => ['Jadwal', 'calendar'], 'absensi' => ['Absensi', 'clipboard'], 'profil' => ['Profil', 'user']];
    echo '</main><nav class="nav">';
    foreach ($m as $k => [$t, $i]) {
        echo '<a href="' . ($k === 'absensi' ? 'jadwal.php' : $k . '.php') . '" class="' . ($aktif === $k ? 'aktif' : '') . '"><span>' . ikon($i) . '</span>' . $t . '</a>';
    }
    echo '</nav></div></body></html>';
}

function selesai_admin()
{
    echo '</main></div></body></html>';
}

function admin_menu($aktif)
{
    $m = [
        'peserta' => ['Peserta', 'admin_peserta.php'],
        'reset' => ['Reset Password', 'admin_reset.php'],
        'jadwal' => ['Jadwal & Lokasi', 'admin_jadwal.php'],
        'qr' => ['QR Code', 'admin_qr.php'],   // [BARU]
        'keluar' => ['Keluar', 'logout.php']
    ];
    echo '<div class="amenu">';
    foreach ($m as $k => [$t, $h])
        echo '<a href="' . $h . '" class="' . ($aktif === $k ? 'on' : '') . '">' . $t . '</a>';
    echo '</div>';
}