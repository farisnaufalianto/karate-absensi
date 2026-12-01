<?php
require '../config.php';
require '_layout.php';

$admin = admin_mulai('Data Peserta', 'peserta');

$aksi = $_GET['aksi'] ?? '';
$editId = (int) ($_GET['id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'semua';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$errors = [];
$flashOk = '';
$flashErr = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $flashOk = 'Peserta berhasil ditambahkan.';
    elseif ($_GET['msg'] === 'ubah') $flashOk = 'Data peserta berhasil diperbarui.';
    elseif ($_GET['msg'] === 'hapus') $flashOk = 'Peserta berhasil dihapus.';
}

$form = [
    'nama'         => '',
    'email'        => '',
    'status_aktif' => 1,
];

if ($aksi === 'ubah' && $editId > 0) {
    $st = $pdo->prepare("SELECT id_pengguna, nama, email, status_aktif FROM pengguna WHERE id_pengguna = ? AND role = 'peserta'");
    $st->execute([$editId]);
    $rowEdit = $st->fetch();
    if (!$rowEdit) {
        $flashErr = 'Peserta tidak ditemukan.';
        $aksi = '';
    } else {
        $form = [
            'nama'         => $rowEdit['nama'],
            'email'        => $rowEdit['email'] ?? '',
            'status_aktif' => (int) $rowEdit['status_aktif'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $postAksi = $_POST['post_aksi'] ?? '';

    if ($postAksi === 'hapus') {
        $delId = (int) ($_POST['id_pengguna'] ?? 0);
        $cekUser = $pdo->prepare("SELECT id_pengguna, nama FROM pengguna WHERE id_pengguna = ? AND role = 'peserta'");
        $cekUser->execute([$delId]);
        $target = $cekUser->fetch();

        if (!$target) {
            $flashErr = 'Peserta tidak ditemukan.';
        } else {
            $cekAbsen = $pdo->prepare('SELECT COUNT(*) FROM kehadiran WHERE id_pengguna = ?');
            $cekAbsen->execute([$delId]);
            if ((int) $cekAbsen->fetchColumn() > 0) {
                $flashErr = 'Peserta "' . $target['nama'] . '" tidak dapat dihapus karena sudah memiliki data kehadiran. Silakan nonaktifkan statusnya saja.';
            } else {
                $pdo->prepare('DELETE FROM permintaan_reset WHERE id_pengguna = ?')->execute([$delId]);
                $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ? AND role = 'peserta'")->execute([$delId]);
                header('Location: peserta.php?msg=hapus');
                exit;
            }
        }
    } elseif ($postAksi === 'simpan') {
        $modeId = (int) ($_POST['id_pengguna'] ?? 0);
        $aksi = $modeId > 0 ? 'ubah' : 'tambah';
        $editId = $modeId;

        $nama = trim($_POST['nama'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $statusAktif = isset($_POST['status_aktif']) ? 1 : 0;
        $pw = $_POST['password'] ?? '';
        $pw2 = $_POST['password_konfirmasi'] ?? '';

        $form = [
            'nama'         => $nama,
            'email'        => $email,
            'status_aktif' => $statusAktif,
        ];

        if ($nama === '') {
            $errors['nama'] = 'Nama lengkap wajib diisi.';
        }
        if ($email === '') {
            $errors['email'] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        } else {
            $cekEmail = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE (email = ? OR username = ?) AND id_pengguna != ?');
            $cekEmail->execute([$email, $email, $modeId]);
            if ($cekEmail->fetch()) {
                $errors['email'] = 'Email sudah terdaftar.';
            }
        }

        if ($modeId === 0) {
            if ($pw === '' || strlen($pw) < 6) {
                $errors['password'] = 'Password minimal 6 karakter';
            }
            if ($pw2 !== $pw) {
                $errors['password_konfirmasi'] = 'Password tidak sama';
            }
        } else {
            if ($pw !== '' || $pw2 !== '') {
                if (strlen($pw) < 6) {
                    $errors['password'] = 'Password minimal 6 karakter';
                }
                if ($pw2 !== $pw) {
                    $errors['password_konfirmasi'] = 'Password tidak sama';
                }
            }
        }

        if (!$errors) {
            if ($modeId === 0) {
                $pdo->prepare('INSERT INTO pengguna (username, email, password_hash, nama, role, status_aktif) VALUES (?,?,?,?,?,?)')
                    ->execute([$email, $email, password_hash($pw, PASSWORD_DEFAULT), $nama, 'peserta', $statusAktif]);
                header('Location: peserta.php?aksi=tambah&msg=tambah');
                exit;
            } else {
                if ($pw !== '') {
                    $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, status_aktif = ?, password_hash = ? WHERE id_pengguna = ? AND role = 'peserta'")
                        ->execute([$nama, $email, $statusAktif, password_hash($pw, PASSWORD_DEFAULT), $modeId]);
                } else {
                    $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, status_aktif = ? WHERE id_pengguna = ? AND role = 'peserta'")
                        ->execute([$nama, $email, $statusAktif, $modeId]);
                }
                header('Location: peserta.php?msg=ubah');
                exit;
            }
        }
    }
}

if ($aksi === 'tambah' || $aksi === 'ubah'):
    $isEdit = $aksi === 'ubah';
    ?>
    <div class="section-head">
      <div>
        <div class="breadcrumb">
          <a href="peserta.php">Data Peserta</a>
          <span>&gt;</span>
          <strong><?= $isEdit ? 'Ubah Peserta' : 'Tambah Peserta' ?></strong>
        </div>
        <h2><?= $isEdit ? 'Ubah Peserta' : 'Tambah Peserta' ?></h2>
        <p>Lengkapi data peserta. Kolom bertanda * wajib diisi.</p>
      </div>
      <?php if ($flashOk): ?>
        <div class="toast-banner">
          <span class="material-symbols-outlined">check_circle</span>
          <span><?= e($flashOk) ?></span>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-error">Periksa kembali kolom yang bertanda merah sebelum menyimpan.</div>
    <?php endif; ?>

    <article class="card">
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="post_aksi" value="simpan">
        <input type="hidden" name="id_pengguna" value="<?= (int) $editId ?>">

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="nama">Nama Lengkap*</label>
            <input type="text" id="nama" name="nama" class="input-ctrl <?= isset($errors['nama']) ? 'is-error' : '' ?>"
                   placeholder="Contoh: Raka Pratama" value="<?= e($form['nama']) ?>" required>
            <?php if (isset($errors['nama'])): ?>
              <div class="field-error"><span class="material-symbols-outlined">error</span><?= e($errors['nama']) ?></div>
            <?php else: ?>
              <span class="field-hint">Masukkan nama lengkap sesuai kartu identitas.</span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Email*</label>
            <input type="email" id="email" name="email" class="input-ctrl <?= isset($errors['email']) ? 'is-error' : '' ?>"
                   placeholder="nama@karatedojo.id" value="<?= e($form['email']) ?>" required>
            <?php if (isset($errors['email'])): ?>
              <div class="field-error"><span class="material-symbols-outlined">error</span><?= e($errors['email']) ?></div>
            <?php else: ?>
              <span class="field-hint">Digunakan peserta untuk masuk ke aplikasi.</span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label" for="pw">Password <?= $isEdit ? 'Baru (Opsional)' : 'awal*' ?></label>
            <input type="password" id="pw" name="password" class="input-ctrl <?= isset($errors['password']) ? 'is-error' : '' ?>"
                   placeholder="<?= $isEdit ? 'Kosongkan jika tidak ingin mengganti' : 'Minimal 6 karakter' ?>" <?= $isEdit ? '' : 'required' ?>>
            <?php if (isset($errors['password'])): ?>
              <div class="field-error"><span class="material-symbols-outlined">error</span><?= e($errors['password']) ?></div>
            <?php else: ?>
              <span class="field-hint">Minimal 6 karakter<?= $isEdit ? ' jika diisi.' : '.' ?></span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label class="form-label" for="pw2">Konfirmasi Password<?= $isEdit ? '' : '*' ?></label>
            <input type="password" id="pw2" name="password_konfirmasi" class="input-ctrl <?= isset($errors['password_konfirmasi']) ? 'is-error' : '' ?>"
                   placeholder="Ulangi password" <?= $isEdit ? '' : 'required' ?>>
            <?php if (isset($errors['password_konfirmasi'])): ?>
              <div class="field-error"><span class="material-symbols-outlined">error</span><?= e($errors['password_konfirmasi']) ?></div>
            <?php else: ?>
              <span class="field-hint">Harus sama persis dengan password di sebelah kiri.</span>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <span class="form-label">Status</span>
            <div class="toggle-box">
              <span id="statusText"><?= $form['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
              <label class="switch" style="margin:0">
                <input type="checkbox" id="statusAktif" name="status_aktif" value="1" <?= $form['status_aktif'] ? 'checked' : '' ?>
                       onchange="document.getElementById('statusText').textContent = this.checked ? 'Aktif' : 'Nonaktif'">
                <span class="switch-slider"></span>
              </label>
            </div>
            <span class="field-hint">Nonaktifkan jika peserta sedang cuti atau berhenti.</span>
          </div>
        </div>

        <div class="form-actions-end">
          <a href="peserta.php" class="btn btn-outline">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </article>
<?php
else:
    $where = ["role = 'peserta'"];
    $params = [];
    if ($q !== '') {
        $where[] = '(nama LIKE ? OR email LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($statusFilter === 'aktif') {
        $where[] = 'status_aktif = 1';
    } elseif ($statusFilter === 'nonaktif') {
        $where[] = 'status_aktif = 0';
    }
    $whereSql = implode(' AND ', $where);

    $stCount = $pdo->prepare("SELECT COUNT(*) FROM pengguna WHERE $whereSql");
    $stCount->execute($params);
    $totalRows = (int) $stCount->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stList = $pdo->prepare("SELECT id_pengguna, nama, email, status_aktif FROM pengguna WHERE $whereSql ORDER BY id_pengguna DESC LIMIT $perPage OFFSET $offset");
    $stList->execute($params);
    $daftar = $stList->fetchAll();

    $startShow = $totalRows > 0 ? $offset + 1 : 0;
    $endShow = min($offset + $perPage, $totalRows);
    $qsBase = http_build_query(['q' => $q, 'status' => $statusFilter]);
    $highlight = function ($text, $needle) {
        $safe = e($text);
        if ($needle === '') return $safe;
        $pattern = '/' . preg_quote(e($needle), '/') . '/iu';
        return preg_replace($pattern, '<mark style="background:#FEF3C7;color:#92400E;border-radius:3px;padding:0 2px">$0</mark>', $safe);
    };
    ?>
    <?php if ($flashOk): ?>
      <div class="alert alert-success"><?= e($flashOk) ?></div>
    <?php endif; ?>
    <?php if ($flashErr): ?>
      <div class="alert alert-error"><?= e($flashErr) ?></div>
    <?php endif; ?>

    <div class="toolbar">
      <form method="get" class="filter-inline" style="flex:1">
        <div class="search-box">
          <span class="material-symbols-outlined">search</span>
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau email">
        </div>
        <span class="filter-label">Status</span>
        <select name="status" class="select-ctrl" onchange="this.form.submit()">
          <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
          <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q !== '' || $statusFilter !== 'semua'): ?>
          <a href="peserta.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
      </form>
      <a href="peserta.php?aksi=tambah" class="btn btn-primary">+ Tambah Peserta</a>
    </div>

    <article class="card">
      <?php if ($q !== '' && $daftar): ?>
        <p style="margin:0 0 14px;font-size:13px;color:var(--teks-sekunder)">
          <strong style="color:var(--teks)"><?= $totalRows ?></strong> hasil untuk '<?= e($q) ?>'
        </p>
      <?php endif; ?>
      <?php if (!$daftar): ?>
        <div class="empty-state">
          <div style="width:56px;height:56px;border-radius:9999px;background:var(--biru-muda);color:var(--biru);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
            <span class="material-symbols-outlined" style="font-size:26px;margin:0"><?= $q !== '' ? 'search' : 'groups' ?></span>
          </div>
          <h3 style="margin:0 0 6px;font-size:16px;color:var(--teks)">
            <?= $q !== '' ? 'Hasil pencarian kosong' : 'Belum ada peserta terdaftar' ?>
          </h3>
          <p>
            <?= $q !== ''
              ? "Tidak ada peserta yang cocok dengan '" . e($q) . "'. Coba kata kunci lain."
              : 'Tambahkan peserta baru menggunakan tombol + Tambah Peserta di atas.' ?>
          </p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:56px">No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Status</th>
                <th style="text-align:right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftar as $i => $row):
                  $aktif = (int) $row['status_aktif'] === 1; ?>
                <tr>
                  <td><?= $offset + $i + 1 ?></td>
                  <td style="font-weight:600"><?= $highlight($row['nama'], $q) ?></td>
                  <td style="color:var(--teks-sekunder)"><?= $row['email'] ? $highlight($row['email'], $q) : '-' ?></td>
                  <td>
                    <span class="status-pill <?= $aktif ? 'hadir' : 'tidak' ?>">
                      <span class="dot"></span><?= $aktif ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </td>
                  <td style="text-align:right">
                    <div class="aksi-group">
                      <a href="peserta.php?aksi=ubah&id=<?= (int) $row['id_pengguna'] ?>" class="btn-soft-blue">Ubah</a>
                      <form method="post" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus peserta <?= e(addslashes($row['nama'])) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_aksi" value="hapus">
                        <input type="hidden" name="id_pengguna" value="<?= (int) $row['id_pengguna'] ?>">
                        <button type="submit" class="btn-soft-red">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <span>Menampilkan <?= $startShow ?>–<?= $endShow ?> dari <?= $totalRows ?> peserta</span>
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
<?php
endif;
admin_selesai();
