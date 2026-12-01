<?php
require 'config.php';
$admin = wajib_admin();

$error = $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $ada = $pdo->prepare('SELECT 1 FROM pengguna WHERE email = ?');
    $ada->execute([$email]);

    if ($nama === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($ada->fetch()) {
        $error = 'Email sudah terdaftar.';
    } else {
        $pdo->prepare('INSERT INTO pengguna (username, email, password_hash, nama, role) VALUES (?,?,?,?,?)')
            ->execute([$email, $email, password_hash($password, PASSWORD_DEFAULT), $nama, 'peserta']);
        $ok = 'Akun ' . $email . ' berhasil dibuat.';
        $_POST = [];
    }
}

$daftar = $pdo->query("SELECT nama, email FROM pengguna WHERE role = 'peserta' ORDER BY id_pengguna DESC")->fetchAll();

mulai('Data Peserta');
admin_menu('peserta');
?>
<h1>Data Peserta</h1>
<p class="kecil">Tambahkan akun untuk peserta latihan, <?= e($admin['nama']) ?>.</p>

<?php if ($error): ?>
    <div class="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($ok): ?>
    <div class="alert ok"><?= e($ok) ?></div><?php endif; ?>

<form method="post" autocomplete="off">
    <label>Nama peserta
        <span class="field"><?= ikon('user') ?><input name="nama" placeholder="Masukkan nama"
                value="<?= e($_POST['nama'] ?? '') ?>" required></span></label>
    <label>Email
        <span class="field"><?= ikon('mail') ?><input type="email" name="email" placeholder="Masukkan email peserta"
                value="<?= e($_POST['email'] ?? '') ?>" required></span></label>
    <label>Password awal
        <span class="field"><?= ikon('lock') ?><input type="text" name="password" placeholder="Minimal 6 karakter"
                required></span></label>
    <button class="btn">Tambah Peserta</button>
</form>

<div class="baris-judul">
    <h2>Peserta terdaftar</h2><small><?= count($daftar) ?> peserta</small>
</div>
<?php foreach ($daftar as $p): ?>
    <div class="kartu jadwal-info">
        <div class="ikon-box"><?= ikon('user') ?></div>
        <div><strong><?= e($p['nama']) ?></strong><small><?= e($p['email'] ?: '(belum ada email)') ?></small></div>
    </div>
<?php endforeach; ?>
<?php if (!$daftar): ?>
    <div class="kartu">
        <p class="kecil">Belum ada peserta.</p>
    </div><?php endif; ?>
<?php selesai_admin();