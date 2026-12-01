/* Kamera dan pemindai QR untuk qr.php (butuh jsQR dan HTTPS atau localhost) */
var SCAN = { stream: null, aktif: false, jeda: false, onKode: null, tmr: null, kanvas: null };

function scanTeks(m) {
    var t = document.getElementById('scanTeks'), s = document.querySelector('#scanTeks span');
    if (s) s.textContent = m;
    if (t) t.hidden = (m === '');
}
function scanGagal(m) { SCAN.aktif = false; scanTeks(m); }

function scanMulai() {
    if (!window.isSecureContext) { scanGagal('Kamera hanya bisa diakses lewat HTTPS atau localhost.'); return; }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { scanGagal('Browser ini tidak mendukung kamera.'); return; }
    if (!window.jsQR) { scanGagal('Pemindai QR belum termuat. Periksa koneksi internet.'); return; }
    scanTeks('Menyalakan kamera...');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
        .then(function (s) {
            var v = document.getElementById('video');
            SCAN.stream = s; v.srcObject = s; v.setAttribute('playsinline', 'true'); v.play();
            SCAN.aktif = true; scanTeks(''); scanLoop();
        })
        .catch(function () { scanGagal('Izinkan akses kamera di browser untuk memindai QR.'); });
}

function scanLoop() {
    if (!SCAN.aktif) return;
    var v = document.getElementById('video');
    if (!SCAN.jeda && v.readyState >= 2 && v.videoWidth) {
        if (!SCAN.kanvas) SCAN.kanvas = document.createElement('canvas');
        var w = Math.min(v.videoWidth, 480), h = Math.round(v.videoHeight * w / v.videoWidth);
        SCAN.kanvas.width = w; SCAN.kanvas.height = h;
        var x = SCAN.kanvas.getContext('2d');
        x.drawImage(v, 0, 0, w, h);
        var d = x.getImageData(0, 0, w, h), hasil = jsQR(d.data, w, h, { inversionAttempts: 'dontInvert' });
        if (hasil && hasil.data && SCAN.onKode) {
            SCAN.jeda = true; SCAN.onKode(hasil.data);
            setTimeout(function () { SCAN.jeda = false; }, 3000);
        }
    }
    SCAN.tmr = setTimeout(scanLoop, 200);
}

function scanBerhenti() {
    SCAN.aktif = false; clearTimeout(SCAN.tmr);
    if (SCAN.stream) SCAN.stream.getTracks().forEach(function (t) { t.stop(); });
}
window.addEventListener('pagehide', scanBerhenti);