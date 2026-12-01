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

mulai('Absensi Manual', 'metode.php?id=' . $id, 'Pilih metode');
?>
<h1>Absensi Manual</h1>
<p class="kecil" style="margin-bottom:12px">Isi status kehadiran untuk latihan ini.</p>
<?= kartu_jadwal($j) ?>
<div class="kartu" id="lokcard"></div>
<div id="err" class="alert" hidden></div>

<h2>Status kehadiran</h2>
<div class="radio-grup">
  <label class="radio hadir on" id="rh" onclick="setStatus('Hadir')"><span class="badge hadir">
      <?= ikon('check') ?>Hadir
    </span></label>
  <label class="radio izin" id="ri" onclick="setStatus('Izin')"><span class="badge izin">
      <?= ikon('clock') ?>Izin
    </span></label>
</div>
<p class="kecil" id="petunjuk" style="margin-top:8px">Pilih Hadir jika Anda mengikuti latihan.</p>

<div id="kotakAlasan" hidden>
  <h2>Alasan Izin</h2>
  <textarea id="txt" rows="4" placeholder="Tuliskan alasan tidak mengikuti latihan"></textarea>
  <p class="kecil">Sertakan alasan izin sebelum mengirim absensi.</p>
</div>
<p class="kecil" id="catLok" style="margin-top:10px"></p>
<button class="btn" id="btnKirim" disabled onclick="kirim()">Kirim Absensi</button>

<script src="assets/lokasi.js"></script>
<script>
  LOK.id = <?= $id ?>;
  LOK.mode = <?= json_encode(MODE_LOKASI === 'gps' ? 'gps' : 'sim') ?>;
  LOK.nama = <?= json_encode($j['lokasi']) ?>;
  LOK.peta = 'lokasi.php?id=<?= $id ?>';
  var manStatus = 'Hadir';

  function setStatus(s) {
    manStatus = s;
    document.getElementById('rh').classList.toggle('on', s === 'Hadir');
    document.getElementById('ri').classList.toggle('on', s === 'Izin');
    document.getElementById('kotakAlasan').hidden = s !== 'Izin';
    document.getElementById('petunjuk').hidden = s === 'Izin';
    sync();
  }
  function sync() {
    document.getElementById('btnKirim').disabled = (manStatus === 'Hadir' && LOK.status !== 'sesuai');
    document.getElementById('catLok').textContent = manStatus === 'Hadir'
      ? 'Absensi Hadir memerlukan lokasi di area latihan.' : 'Izin tidak memerlukan lokasi.';
  }
  function kirim() {
    var a = document.getElementById('txt').value.trim();
    if (manStatus === 'Izin' && a === '') { lokPesan('Tuliskan alasan izin sebelum mengirim absensi.'); return; }
    kirimAbsen('Manual', manStatus, a);
  }
  LOK.hook = sync;
  lokCek();
</script>
<?php selesai('absensi');