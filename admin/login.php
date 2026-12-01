<?php
require '../config.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . ($_SESSION['user']['role'] === 'admin' ? 'index.php' : '../beranda.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';

    $s = $pdo->prepare('SELECT * FROM pengguna WHERE email = ?');
    $s->execute([$email]);
    $user = $s->fetch();

    if ($user && password_verify($pw, $user['password_hash'])) {
        if ($user['role'] !== 'admin') {
            $error = 'Akun ini bukan akun admin. Silakan masuk melalui halaman peserta.';
        } elseif (isset($user['status_aktif']) && (int) $user['status_aktif'] !== 1) {
            $error = 'Akun admin Anda sedang dinonaktifkan.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'   => $user['id_pengguna'],
                'nama' => $user['nama'],
                'role' => $user['role'],
            ];
            header('Location: index.php');
            exit;
        }
    } else {
        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin | Karate</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/admin.css">
</head>
<body>
<div class="login-page">
  <section class="login-hero">
    <div class="login-deco c1"></div>
    <div class="login-deco c2"></div>
    <div class="login-deco c3"></div>

    <div class="login-brand">
      <div class="login-brand-badge">
        <img src="../assets/admin/logo-karate-white.svg" alt="Logo Karate">
      </div>
      <span class="login-brand-name">Latihan Karate</span>
    </div>

    <div class="login-hero-body">
      <div>
        <h2>Kelola Latihan Karate<br>dengan Lebih Mudah</h2>
        <p class="login-hero-sub">Pantau peserta, jadwal, dan absensi dalam satu tempat.</p>
      </div>
      <ul class="login-points">
        <li>
          <span class="login-point-icon"><img src="../assets/admin/check-white.svg" alt=""></span>
          <span>Data peserta terpusat</span>
        </li>
        <li>
          <span class="login-point-icon"><img src="../assets/admin/check-white.svg" alt=""></span>
          <span>Absensi dan lokasi terverifikasi</span>
        </li>
        <li>
          <span class="login-point-icon"><img src="../assets/admin/check-white.svg" alt=""></span>
          <span>Laporan siap cetak</span>
        </li>
      </ul>
    </div>

    <div class="login-hero-footer">Disiplin berlatih. Tertib mengelola.</div>
  </section>

  <section class="login-panel">
    <div class="login-box">
      <div class="login-header">
        <h1>Masuk sebagai Admin</h1>
        <p>Silakan masuk untuk mengelola kegiatan latihan.</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" class="login-form" autocomplete="off">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <div class="input-wrap">
            <span class="input-icon-left"><img src="../assets/admin/icon-mail.svg" alt=""></span>
            <input type="email" id="email" name="email" class="input-ctrl with-left <?= $error ? 'is-error' : '' ?>"
                   placeholder="Masukkan email admin" value="<?= e($_POST['email'] ?? '') ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="pw">Password</label>
          <div class="input-wrap">
            <span class="input-icon-left"><img src="../assets/admin/icon-lock.svg" alt=""></span>
            <input type="password" id="pw" name="password" class="input-ctrl with-left with-right <?= $error ? 'is-error' : '' ?>"
                   placeholder="Masukkan password" required>
            <button type="button" class="btn-eye" id="togglePw" aria-label="Tampilkan password">
              <img src="../assets/admin/icon-eye.svg" alt="">
            </button>
          </div>
        </div>

        <div class="login-forgot">
          <a href="../hubungi_admin.php" class="text-link">Lupa password?</a>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Login</button>
      </form>

      <p class="login-switch">
        Bukan admin? <a href="../login.php" class="text-link">Masuk sebagai peserta</a>
      </p>
    </div>
  </section>
</div>
<script>
  document.getElementById('togglePw').addEventListener('click', function () {
    var pw = document.getElementById('pw');
    pw.type = pw.type === 'password' ? 'text' : 'password';
  });
</script>
</body>
</html>
