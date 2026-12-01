<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Permintaan Reset Password', 'reset');

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'semua';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$flashOk = isset($_GET['msg']) && $_GET['msg'] === 'ok' ? 'Password berhasil diatur ulang.' : '';
$modalErr = '';
$modalId = 0;
$modalNama = '';
$modalEmail = '';
$modalPw = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $idPerm = (int) ($_POST['id_permintaan'] ?? 0);
    $pw = $_POST['password_baru'] ?? '';

    $st = $pdo->prepare("SELECT r.*, p.nama FROM permintaan_reset r JOIN pengguna p ON p.id_pengguna = r.id_pengguna WHERE r.id_permintaan = ? AND r.status = 'Menunggu'");
    $st->execute([$idPerm]);
    $req = $st->fetch();

    if (!$req) {
        $modalErr = 'Permintaan tidak ditemukan atau sudah selesai diproses.';
    } elseif (strlen($pw) < 6) {
        $modalId = $idPerm;
        $modalNama = $req['nama'];
        $modalEmail = $req['email'];
        $modalPw = $pw;
        $modalErr = 'Password minimal 6 karakter';
    } else {
        $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $req['id_pengguna']]);
        $pdo->prepare("UPDATE permintaan_reset SET status = 'Selesai' WHERE id_permintaan = ?")
            ->execute([$idPerm]);
        header('Location: reset.php?msg=ok');
        exit;
    }
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama LIKE ? OR r.email LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if (in_array($statusFilter, ['Menunggu', 'Selesai'], true)) {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stCount = $pdo->prepare("SELECT COUNT(*) FROM permintaan_reset r JOIN pengguna p ON p.id_pengguna = r.id_pengguna $whereSql");
$stCount->execute($params);
$totalRows = (int) $stCount->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stList = $pdo->prepare("
    SELECT r.*, p.nama
    FROM permintaan_reset r
    JOIN pengguna p ON p.id_pengguna = r.id_pengguna
    $whereSql
    ORDER BY (r.status = 'Menunggu') DESC, r.waktu DESC
    LIMIT $perPage OFFSET $offset
");
$stList->execute($params);
$daftar = $stList->fetchAll();

$startShow = $totalRows > 0 ? $offset + 1 : 0;
$endShow = min($offset + $perPage, $totalRows);
$qsBase = http_build_query(['q' => $q, 'status' => $statusFilter]);
?>
<div class="section-head">
  <div>
    <p>Atur ulang password peserta yang mengajukan permintaan.</p>
  </div>
  <?php if ($flashOk): ?>
    <div class="alert alert-success" style="margin:0">
      <span class="material-symbols-outlined">check_circle</span>
      <span><?= e($flashOk) ?></span>
    </div>
  <?php endif; ?>
</div>

<?php if ($modalErr && $modalId === 0): ?>
  <div class="alert alert-error"><?= e($modalErr) ?></div>
<?php endif; ?>

<form method="get" class="toolbar">
  <div class="search-box">
    <span class="material-symbols-outlined">search</span>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email">
  </div>
  <div class="filter-inline">
    <span class="filter-label">Status</span>
    <select name="status" class="select-ctrl" onchange="this.form.submit()">
      <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
      <option value="Menunggu" <?= $statusFilter === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
      <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
    </select>
    <button type="submit" class="btn btn-primary">Cari</button>
    <?php if ($q !== '' || $statusFilter !== 'semua'): ?>
      <a href="reset.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
  </div>
</form>

<article class="card">
  <?php if (!$daftar): ?>
    <div class="empty-state">
      <div style="width:56px;height:56px;border-radius:9999px;background:var(--biru-muda);color:var(--biru);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
        <span class="material-symbols-outlined" style="font-size:26px;margin:0">mail</span>
      </div>
      <h3 style="margin:0;font-size:16px;color:var(--teks)">Belum ada permintaan reset password.</h3>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:56px">No</th>
            <th>Nama</th>
            <th>Email</th>
            <th>Waktu Permintaan</th>
            <th>Status</th>
            <th style="text-align:right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $i => $r):
              $tunggu = $r['status'] === 'Menunggu'; ?>
            <tr>
              <td><?= $offset + $i + 1 ?></td>
              <td style="font-weight:600"><?= e($r['nama']) ?></td>
              <td style="color:var(--teks-sekunder)"><?= e($r['email']) ?></td>
              <td style="color:var(--teks-sekunder)">
                <?= e(tgl_pendek($r['waktu']) . ' ' . date('Y', strtotime($r['waktu'])) . ', ' . date('H:i', strtotime($r['waktu']))) ?>
              </td>
              <td>
                <span class="status-pill <?= $tunggu ? 'izin' : 'hadir' ?>">
                  <span class="dot"></span><?= e($r['status']) ?>
                </span>
              </td>
              <td style="text-align:right">
                <?php if ($tunggu): ?>
                  <button type="button" class="btn btn-primary btn-sm"
                          onclick='bukaResetModal(<?= (int) $r["id_permintaan"] ?>, <?= json_encode($r["nama"]) ?>, <?= json_encode($r["email"]) ?>)'>
                    Atur Ulang
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="pagination">
      <span>Menampilkan <?= $startShow ?>–<?= $endShow ?> dari <?= $totalRows ?> permintaan</span>
      <div class="page-links">
        <a class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>" href="?<?= e($qsBase . '&page=' . max(1, $page - 1)) ?>">Sebelumnya</a>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <a class="page-btn <?= $p === $page ? 'active' : '' ?>" href="?<?= e($qsBase . '&page=' . $p) ?>"><?= $p ?></a>
        <?php endfor; ?>
        <a class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>" href="?<?= e($qsBase . '&page=' . min($totalPages, $page + 1)) ?>">Berikutnya</a>
      </div>
    </div>
  <?php endif; ?>
</article>

<div class="modal-backdrop" id="resetModal" <?= $modalId > 0 ? '' : 'hidden' ?> onclick="if(event.target===this)tutupResetModal()">
  <div class="modal-box">
    <div class="modal-head">
      <div style="display:flex;align-items:center;gap:12px">
        <span style="width:40px;height:40px;border-radius:9999px;background:var(--biru-muda);color:var(--biru);display:inline-flex;align-items:center;justify-content:center">
          <span class="material-symbols-outlined">vpn_key</span>
        </span>
        <div>
          <h3>Atur Ulang Password</h3>
          <small style="color:var(--teks-sekunder);font-size:12px">Buat password baru untuk peserta</small>
        </div>
      </div>
      <button type="button" class="modal-close" onclick="tutupResetModal()" aria-label="Tutup">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <div style="background:var(--permukaan-lembut);border:1px solid var(--garis);border-radius:10px;padding:12px 14px;margin-bottom:16px">
      <strong id="resetNama" style="display:block;font-size:14px"><?= e($modalNama) ?></strong>
      <small id="resetEmail" style="display:block;color:var(--teks-sekunder);font-size:13px"><?= e($modalEmail) ?></small>
    </div>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="id_permintaan" id="resetId" value="<?= (int) $modalId ?>">

      <div class="form-group">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
          <label class="form-label" for="resetPw">Password Baru</label>
          <button type="button" class="btn btn-outline btn-sm" onclick="buatOtomatis()">
            <span class="material-symbols-outlined" style="font-size:14px">autorenew</span>
            <span>Buat Otomatis</span>
          </button>
        </div>
        <div class="input-wrap">
          <input type="text" id="resetPw" name="password_baru" class="input-ctrl with-right <?= ($modalId > 0 && $modalErr) ? 'is-error' : '' ?>"
                 placeholder="Minimal 6 karakter" value="<?= e($modalPw) ?>" required>
          <button type="button" class="btn-eye" onclick="toggleResetPw()" aria-label="Tampilkan atau sembunyikan password">
            <img src="../assets/admin/icon-eye.svg" alt="">
          </button>
        </div>
        <?php if ($modalId > 0 && $modalErr): ?>
          <div class="field-error"><span class="material-symbols-outlined">error</span><?= e($modalErr) ?></div>
        <?php else: ?>
          <span class="field-hint">Minimal 6 karakter</span>
        <?php endif; ?>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-outline" onclick="tutupResetModal()">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
  function bukaResetModal(id, nama, email) {
    document.getElementById('resetId').value = id;
    document.getElementById('resetNama').textContent = nama;
    document.getElementById('resetEmail').textContent = email;
    document.getElementById('resetPw').value = '';
    document.getElementById('resetPw').type = 'text';
    document.getElementById('resetModal').hidden = false;
  }
  function tutupResetModal() {
    document.getElementById('resetModal').hidden = true;
  }
  function toggleResetPw() {
    var el = document.getElementById('resetPw');
    el.type = el.type === 'password' ? 'text' : 'password';
  }
  function buatOtomatis() {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    var out = 'Karate';
    for (var i = 0; i < 4; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
    var el = document.getElementById('resetPw');
    el.type = 'text';
    el.value = out;
  }
</script>
<?php admin_selesai();
