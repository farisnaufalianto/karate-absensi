<?php
require 'config.php';
if (!empty($_SESSION['user'])) {
    header('Location: beranda.php');
    exit;
}

$error = '';
$terkirim = isset($_GET['terkirim']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } else {
        $s = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE email = ? AND role = 'peserta'");
        $s->execute([$email]);
        $id = $s->fetchColumn();
        if ($id) {
            $c = $pdo->prepare("SELECT 1 FROM permintaan_reset WHERE id_pengguna = ? AND status = 'Menunggu'");
            $c->execute([$id]);
            if (!$c->fetchColumn()) {
                $pdo->prepare('INSERT INTO permintaan_reset (id_pengguna, email, waktu) VALUES (?,?,NOW())')->execute([$id, $email]);
            }
        }
        header('Location: lupa_password.php?terkirim=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password | Karate</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="app">
        <main class="isi login">
            <?php if ($terkirim): ?>
                <div class="sukses">
                    <div class="lingkaran"><?= ikon('check') ?></div>
                    <h1>Permintaan Terkirim</h1>
                    <p class="kecil">Admin akan mengatur ulang password Anda.<br>Hubungi admin jika belum ada kabar.</p>
                </div>
                <a class="btn" href="login.php">Kembali ke Login</a>
                <a class="btn garis" href="hubungi_admin.php">Hubungi Admin</a>
            <?php else: ?>
                <a class="kembali" href="login.php"><?= ikon('back') ?>Login</a>
                <div class="logo-box"><?= logo() ?></div>
                <h1 class="center">Lupa Password</h1>
                <p class="kecil center">Masukkan email akun Anda. Permintaan reset password akan dikirim ke admin.</p>
                <?php if ($error): ?>
                    <div class="alert"><?= e($error) ?></div><?php endif; ?>
                <form method="post" autocomplete="off">
                    <label>Email
                        <span class="field <?= $error ? 'salah' : '' ?>"><?= ikon('user') ?>
                            <input type="email" name="email" placeholder="Masukkan email"
                                value="<?= e($_POST['email'] ?? '') ?>" required></span></label>
                    <button class="btn">Kirim Permintaan</button>
                </form>
                <p class="center" style="margin-top:14px"><a class="link" href="login.php">Kembali ke Login</a></p>
            <?php endif; ?>
        </main>
    </div>
</body>

</html>