<?php
require 'config.php';
$wa = KONTAK_WA !== '' ? e(KONTAK_WA) : '[nomor WhatsApp admin]';
$em = KONTAK_EMAIL !== '' ? e(KONTAK_EMAIL) : '[email admin]';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hubungi Admin | Karate</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="app">
        <main class="isi login">
            <a class="kembali" href="login.php"><?= ikon('back') ?>Login</a>
            <h1>Hubungi Admin</h1>
            <p class="kecil" style="margin-bottom:14px">Butuh akun baru atau bantuan login? Hubungi admin melalui kontak
                berikut.</p>
            <div class="kartu jadwal-info">
                <div class="ikon-box"><?= ikon('chat') ?></div>
                <div><strong>WhatsApp</strong><small><?= $wa ?></small></div>
            </div>
            <div class="kartu jadwal-info">
                <div class="ikon-box"><?= ikon('mail') ?></div>
                <div><strong>Email</strong><small><?= $em ?></small></div>
            </div>
            <?php if (KONTAK_WA !== ''): ?>
                <a class="btn" href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener">Chat via WhatsApp</a>
            <?php else: ?>
                <span class="btn off">Chat via WhatsApp</span>
            <?php endif; ?>
            <p class="center" style="margin-top:14px"><a class="link" href="login.php">Kembali ke Login</a></p>
        </main>
    </div>
</body>

</html>