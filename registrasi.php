<?php
// Menangkap pesan error dari proses_registrasi.php secara dinamis
$pesan_error = "";
if (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal') {
    $pesan_error = "NIM sudah terdaftar atau terjadi kesalahan sistem!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/registrasi.CSS" rel="stylesheet">
</head>
<body>

<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>

<div class="auth-card">

    <div class="text-center">
        <div class="logo-wrap">
            <i class="bi bi-easel-fill text-white fs-3"></i>
        </div>
        <div class="auth-title">Daftar Akun Baru</div>
        <div class="auth-sub">Bergabung di SiSeminar &mdash; UINAM</div>
    </div>

    <div class="steps">
        <div class="step-dot active" id="step1">1</div>
        <div class="step-line" id="line1"></div>
        <div class="step-dot" id="step2">2</div>
        <div class="step-line" id="line2"></div>
        <div class="step-dot" id="step3">3</div>
    </div>

    <?php if (!empty($pesan_error)): ?>
    <div class="alert-custom">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <span><?php echo $pesan_error; ?></span>
    </div>
    <?php endif; ?>

    <form action="proses_registrasi.php" method="POST" id="regForm" novalidate>

        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-card-text me-1 text-primary"></i>NIM Mahasiswa
            </label>
            <div class="input-group-custom">
                <input type="text" name="nim" id="nim"
                       placeholder="Contoh: 60900124067"
                       inputmode="numeric" maxlength="20"
                       autocomplete="off" required>
                <i class="bi bi-card-text field-icon-left"></i>
            </div>
            <span class="field-hint" id="hintNim"></span>
        </div>

        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-person me-1 text-primary"></i>Nama Lengkap
            </label>
            <div class="input-group-custom">
                <input type="text" name="nama" id="nama"
                       placeholder="Masukkan nama asli Anda"
                       autocomplete="name" required>
                <i class="bi bi-person field-icon-left"></i>
            </div>
            <span class="field-hint" id="hintNama"></span>
        </div>

        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-lock me-1 text-primary"></i>Buat Password
            </label>
            <div class="input-group-custom">
                <input type="password" name="password" id="password"
                       placeholder="Minimal 6 karakter"
                       autocomplete="new-password" required
                       oninput="cekPassword(this.value)">
                <i class="bi bi-lock field-icon-left"></i>
                <i class="bi bi-eye-slash field-icon-right" id="togglePass" onclick="togglePassword()"></i>
            </div>

            <div class="strength-bars">
                <div class="strength-bar" id="bar1"></div>
                <div class="strength-bar" id="bar2"></div>
                <div class="strength-bar" id="bar3"></div>
                <div class="strength-bar" id="bar4"></div>
            </div>
            <span class="field-hint" id="hintPass"></span>

            <ul class="req-list">
                <li id="req_len"><i class="bi bi-circle"></i> Minimal 6 karakter</li>
                <li id="req_up" ><i class="bi bi-circle"></i> Huruf kapital (A–Z)</li>
                <li id="req_num"><i class="bi bi-circle"></i> Angka (0–9)</li>
            </ul>
        </div>

        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-shield-lock me-1 text-primary"></i>Konfirmasi Password
            </label>
            <div class="input-group-custom">
                <input type="password" name="konfirmasi" id="konfirmasi"
                       placeholder="Ulangi password Anda"
                       autocomplete="new-password" required
                       oninput="cekKonfirmasi()">
                <i class="bi bi-shield-lock field-icon-left"></i>
                <i class="bi bi-eye-slash field-icon-right" id="toggleKonfirmasi" onclick="toggleKonfirmasi()"></i>
            </div>
            <span class="field-hint" id="hintKonfirmasi"></span>
        </div>

        <button type="submit" class="btn-auth" id="btnDaftar">
            <span id="btnText">
                <i class="bi bi-person-check-fill me-2"></i>Buat Akun Saya
            </span>
            <div class="spinner" id="btnSpinner"></div>
        </button>
    </form>

    <hr class="auth-divider">

    <div class="footer-link">
        Sudah punya akun? <a href="login.php">Masuk sekarang</a>
    </div>

</div>

<script>
/* ---- Toggle view password ---- */
function togglePassword() {
    var p = document.getElementById('password');
    var icon = document.getElementById('togglePass');
    if (p.type === 'password') {
        p.type = 'text';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    } else {
        p.type = 'password';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    }
}

function toggleKonfirmasi() {
    var c = document.getElementById('konfirmasi');
    var icon = document.getElementById('toggleKonfirmasi');
    if (c.type === 'password') {
        c.type = 'text';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    } else {
        c.type = 'password';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    }
}

/* ---- Password Strength Meter ---- */
function cekPassword(val) {
    var b1 = document.getElementById('bar1'),
        b2 = document.getElementById('bar2'),
        b3 = document.getElementById('bar3'),
        b4 = document.getElementById('bar4');
    var rLen = document.getElementById('req_len'),
        rUp  = document.getElementById('req_up'),
        rNum = document.getElementById('req_num');
    var inp  = document.getElementById('password');
    var hint = document.getElementById('hintPass');

    b1.style.background = b2.style.background = b3.style.background = b4.style.background = '#e2e8f0';
    updateReqStatus(rLen, val.length >= 6);
    updateReqStatus(rUp,  /[A-Z]/.test(val));
    updateReqStatus(rNum, /[0-9]/.test(val));

    if (val === "") {
        inp.className = ""; hint.textContent = ""; return;
    }

    var score = 0;
    if (val.length >= 6) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    if (score <= 2) {
        b1.style.background = '#dc3545';
        hint.textContent = "Sangat Lemah"; hint.style.color = '#dc3545';
        inp.className = "is-error";
    } else if (score === 3) {
        b1.style.background = b2.style.background = '#ffc107';
        hint.textContent = "Sedang"; hint.style.color = '#b58100';
        inp.className = "";
    } else if (score === 4) {
        b1.style.background = b2.style.background = b3.style.background = '#0d6efd';
        hint.textContent = "Kuat"; hint.style.color = '#0d6efd';
        inp.className = "is-valid";
    } else {
        b1.style.background = b2.style.background = b3.style.background = b4.style.background = '#198754';
        hint.textContent = "Sangat Kuat"; hint.style.color = '#198754';
        inp.className = "is-valid";
    }
    cekKonfirmasi();
}

function updateReqStatus(el, isValid) {
    var icon = el.querySelector('i');
    if (isValid) {
        el.className = "ok";
        icon.className = "bi bi-check-circle-fill";
    } else {
        el.className = "";
        icon.className = "bi bi-circle";
    }
}

/* ---- Cek Konfirmasi Match ---- */
function cekKonfirmasi() {
    var p = document.getElementById('password').value;
    var c = document.getElementById('konfirmasi').value;
    var inp = document.getElementById('konfirmasi');
    var hint = document.getElementById('hintKonfirmasi');

    if (c === "") { inp.className = ""; hint.textContent = ""; return; }
    if (p === c) {
        inp.className = "is-valid";
        hint.textContent = "Password cocok"; hint.style.color = "#198754";
    } else {
        inp.className = "is-error";
        hint.textContent = "Konfirmasi password tidak sesuai!"; hint.style.color = "#dc3545";
    }
}

/* ---- Validasi Input NIM & Nama ---- */
document.getElementById('nim').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, ''); 
    var hint = document.getElementById('hintNim');
    if (this.value.length < 5) {
        this.className = "is-error"; hint.textContent = "NIM tidak valid"; hint.style.color = "#dc3545";
    } else {
        this.className = "is-valid"; hint.textContent = "";
    }
    checkStepProgress();
});

document.getElementById('nama').addEventListener('input', function() {
    var hint = document.getElementById('hintNama');
    if (this.value.trim().length < 3) {
        this.className = "is-error"; hint.textContent = "Nama minimal 3 karakter"; hint.style.color = "#dc3545";
    } else {
        this.className = "is-valid"; hint.textContent = "";
    }
    checkStepProgress();
});

/* ---- Step Manager Realtime (1 sampai 3 Lengkap) ---- */
document.getElementById('password').addEventListener('input', checkStepProgress);
document.getElementById('konfirmasi').addEventListener('input', checkStepProgress);

function checkStepProgress() {
    var nim = document.getElementById('nim').value.trim();
    var nama = document.getElementById('nama').value.trim();
    var pass = document.getElementById('password').value;
    var conf = document.getElementById('konfirmasi').value;

    var isStep1Valid = (nim.length >= 5 && nama.length >= 3);
    var isStep2Valid = (pass.length >= 6);
    var isStep3Valid = (pass === conf && conf.length >= 6);

    setStep(1, isStep1Valid, !isStep1Valid, false);
    
    if (isStep1Valid) {
        setStep(2, isStep2Valid, !isStep2Valid, false);
    } else {
        setStep(2, false, false, true);
    }

    if (isStep1Valid && isStep2Valid) {
        setStep(3, isStep3Valid, !isStep3Valid, false);
    } else {
        setStep(3, false, false, true);
    }
}

function setStep(num, done, active, inactive) {
    var el = document.getElementById('step' + num);
    var line = document.getElementById('line' + (num-1));
    if (!el) return;
    
    if (line) {
        if (done) line.classList.add('done'); else line.classList.remove('done');
    }
    el.className = 'step-dot';
    if (done) {
        el.classList.add('done');
    } else if (active) {
        el.classList.add('active');
    }
}

/* ---- Ripple Effect ---- */
document.getElementById('btnDaftar').addEventListener('click', function (e) {
    var btn = this, d = Math.max(btn.clientWidth, btn.clientHeight);
    var rect = btn.getBoundingClientRect();
    var c    = document.createElement('span');
    c.className = 'ripple';
    c.style.cssText = 'width:' + d + 'px;height:' + d + 'px;'
        + 'left:' + (e.clientX - rect.left - d / 2) + 'px;'
        + 'top:'  + (e.clientY - rect.top  - d / 2) + 'px;';
    btn.appendChild(c);
    setTimeout(function () { c.remove(); }, 600);
});

/* ---- Interseptor Form Submit ---- */
document.getElementById('regForm').addEventListener('submit', function (e) {
    var nim  = document.getElementById('nim').value.trim();
    var nama = document.getElementById('nama').value.trim();
    var pass = document.getElementById('password').value;
    var conf = document.getElementById('konfirmasi').value;

    if (nim.length < 5 || nama.length < 3 || pass.length < 6 || pass !== conf) {
        e.preventDefault();
        alert("Mohon lengkapi semua kolom pendaftaran dengan benar!");
        return;
    }
    
    document.getElementById('btnText').style.display = 'none';
    document.getElementById('btnSpinner').style.display = 'block';
});
</script>
</body>
</html>