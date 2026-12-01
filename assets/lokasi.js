/* Deteksi lokasi bersama untuk qr.php, manual.php, dan lokasi.php */
var LOK = { status: 'cek', jarak: null, lat: null, lng: null, id: 0, mode: 'sim', nama: 'Dojo Utama', peta: '', hook: null, tok: 0, kirim: false };

function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

var PIN = '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>';

function lokKartu() {
    var teks = {
        cek: ['cek', 'Mendeteksi lokasi...', '', '', false],
        sesuai: ['sesuai', 'Anda berada di area latihan (' + esc(LOK.nama) + ')', 'Sesuai', 'hadir', false],
        luar: ['luar', 'Anda berada di luar area latihan. Absensi tidak dapat dikirim.', 'Di luar area', 'tidak', false],
        mati: ['mati', 'Izinkan akses lokasi untuk melakukan absensi.', 'Lokasi mati', 'izin', true],
        belum: ['belum', 'Titik lokasi latihan belum diatur oleh admin.', 'Belum diatur', 'izin', false]
    }[LOK.status];
    var tambahan = '';
    if (LOK.status === 'mati' && LOK.mode === 'gps' && !window.isSecureContext) {
        tambahan = '<small style="margin-top:4px">Halaman harus dibuka lewat HTTPS atau localhost agar lokasi dapat dibaca.</small>';
    }
    var kanan = teks[4]
        ? '<button type="button" class="btn kecilbtn" onclick="lokCek()">Aktifkan Lokasi</button>'
        : '<a class="link" onclick="lokCek()" style="cursor:pointer">Perbarui lokasi</a>';
    var peta = LOK.peta ? '<a class="link" href="' + LOK.peta + '">Lihat peta →</a>' : '<span></span>';
    return '<div class="lok ' + teks[0] + '"><span class="pin">' + (teks[0] === 'cek' ? '<span class="spin"></span>' : PIN) + '</span>' +
        '<div style="flex:1"><strong>Lokasi Anda</strong><small>' + teks[1] + '</small>' + tambahan + '</div>' +
        (teks[2] ? '<span class="badge ' + teks[3] + '">' + teks[2] + '</span>' : '') + '</div>' +
        '<div class="baris-judul" style="margin-top:8px">' + peta + kanan + '</div>';
}

function lokRender() {
    var c = document.getElementById('lokcard');
    if (c) c.innerHTML = lokKartu();
    if (LOK.hook) LOK.hook();
}

function lokCek() {
    var t = ++LOK.tok;
    LOK.status = 'cek'; LOK.jarak = null; lokRender();

    function selesai(status, jarak) { if (t !== LOK.tok) return; LOK.status = status; LOK.jarak = jarak; lokRender(); }
    function tanya(lat, lng) {
        var f = new FormData();
        f.append('aksi', 'cek'); f.append('id_jadwal', LOK.id);
        if (lat !== null) { f.append('lat', lat); f.append('lng', lng); }
        fetch('proses_absen.php', { method: 'POST', body: f })
            .then(function (r) { return r.json(); })
            .then(function (d) { selesai(d.status || 'mati', d.jarak === undefined ? null : d.jarak); })
            .catch(function () { selesai('mati', null); });
    }

    if (LOK.mode !== 'gps') { tanya(null, null); return; }
    if (!navigator.geolocation) { selesai('mati', null); return; }
    navigator.geolocation.getCurrentPosition(function (p) {
        LOK.lat = p.coords.latitude; LOK.lng = p.coords.longitude;
        tanya(LOK.lat, LOK.lng);
    }, function () { selesai('mati', null); }, { enableHighAccuracy: true, timeout: 10000 });
}

function lokPesan(m) {
    var e = document.getElementById('err');
    if (e) { e.textContent = m; e.hidden = false; return; }
    var t = document.getElementById('toast');
    if (!t) { alert(m); return; }
    t.textContent = m; t.hidden = false;
    clearTimeout(lokPesan.t);
    lokPesan.t = setTimeout(function () { t.hidden = true; }, 2800);
}

function kirimAbsen(metode, status, alasan, kode) {
    if (LOK.kirim) return;
    LOK.kirim = true;
    var f = new FormData();
    f.append('aksi', 'simpan'); f.append('id_jadwal', LOK.id);
    f.append('metode', metode); f.append('status', status); f.append('alasan', alasan || '');
    if (kode) f.append('kode', kode);
    if (LOK.lat !== null) { f.append('lat', LOK.lat); f.append('lng', LOK.lng); }
    fetch('proses_absen.php', { method: 'POST', body: f })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            LOK.kirim = false;
            if (d.ok) { location.href = d.redirect; } else { lokPesan(d.msg || 'Absensi gagal dikirim.'); }
        })
        .catch(function () { LOK.kirim = false; lokPesan('Terjadi kesalahan jaringan. Coba lagi.'); });
}