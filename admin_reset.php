<?php
require 'config.php';
wajib_admin();

$err = $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $pw = $_POST['password_baru'] ?? '';
    $s = $pdo->prepare("SELECT * FROM permintaan_reset WHERE id_permintaan = ? AND status = 'Menunggu'");
    $s->execute([$id]);
    $r = $s->fetch();
    if (!$r) {
        $err = 'Permintaan tidak ditemukan atau sudah selesai.';
    } elseif (strlen($pw) < 6) {
        $err = 'Password minimal 6 karakter.';
    } else {
        $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $r['id_pengguna']]);
        $pdo->prepare("UPDATE permintaan_reset SET status = 'Selesai' WHERE id_permintaan = ?")->execute([$id]);
        $msg = 'Password ' . $r['email'] . ' berhasil diatur ulang.';
    }
}

$daftar = $pdo->query('SELECT r.*, p.nama FROM permintaan_reset r JOIN pengguna p ON p.id_pengguna = r.id_pengguna ORDER BY r.waktu DESC')->fetchAll();

mulai('Reset Password');
admin_menu('reset');
?>
<h1>Permintaan Reset Password</h1>
<p class="kecil">Atur ulang password peserta yang mengajukan permintaan.</p>

<?php if ($err): ?>
    <div class="alert">
        <?= e($err) ?>
    </div>
<?php endif; ?>
<?php if ($msg): ?>
    <div class="alert ok">
        <?= e($msg) ?>
    </div>
<?php endif; ?>

<?php foreach ($daftar as $r):
    $tunggu = $r['status'] === 'Menunggu'; ?>
    <div class="kartu">
        <div class="baris-judul"><strong>
                <?= e($r['nama']) ?>
            </strong>
            <span class="badge <?= $tunggu ? 'izin' : 'hadir' ?>">
                <?= e($r['status']) ?>
            </span>
        </div>
        <small>
            <?= e($r['email']) ?> ·
            <?= tgl_pendek($r['waktu']) ?>,
            <?= date('H.i', strtotime($r['waktu'])) ?>
        </small>
        <?php if ($tunggu): ?>
            <form method="post" autocomplete="off" style="margin-top:10px">
                <input type="hidden" name="id" value="<?= (int) $r['id_permintaan'] ?>">
                <span class="field">
                    <?= ikon('lock') ?><input type="text" name="password_baru" placeholder="Password baru (min. 6 karakter)"
                        required>
                </span>
                <button class="btn">Atur Ulang</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php if (!$daftar): ?>
    <div class="kartu">
        <p class="kecil">Belum ada permintaan reset password.</p>
    </div>
<?php endif; ?>
<?php selesai_admin();