<?php
session_start();
require 'koneksi.php';

if (isset($_COOKIE['login_nim']) && isset($_COOKIE['login_role'])) {
    $_SESSION['nim']  = $_COOKIE['login_nim'];
    $_SESSION['role'] = $_COOKIE['login_role'];
}
if (isset($_SESSION['nim'])) { header("Location: dashboard.php"); exit; }

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nim      = trim($_POST['nim']);
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']);

    if (empty($nim) || empty($password)) {
        $error = "NIM dan Password tidak boleh kosong!";
    } else {
        $stmt = $conn->prepare("SELECT * FROM tb_users WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user    = $result->fetch_assoc();
            $pass_db = $user['password'];
            $cocok   = ($password === $pass_db)
                    || password_verify($password, $pass_db)
                    || ($pass_db === md5($password))
                    || ($pass_db === sha1($password));

            if ($cocok) {
                $_SESSION['nim']  = $user['nim'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];
                if ($remember) {
                    setcookie('login_nim',  $user['nim'],  time() + (86400 * 30), "/");
                    setcookie('login_role', $user['role'], time() + (86400 * 30), "/");
                }
                header("Location: dashboard.php"); exit;
            } else {
                $error = "Password yang Anda masukkan salah!";
            }
        } else {
            $error = "NIM tidak terdaftar dalam sistem!";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/login.css" rel="stylesheet">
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
        <div class="auth-title">SiSeminar</div>
        <div class="auth-sub">Sistem Pengelolaan Seminar &mdash; UINAM</div>
    </div>

    <?php if ($error): ?>
    <div class="alert-custom">
        <i class="bi bi-exclamation-circle-fill fs-5 flex-shrink-0"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm" novalidate>

        <!-- NIM -->
        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-person me-1 text-primary"></i>NIM
            </label>
            <div class="input-wrap">
                <input type="text" name="nim" id="nim"
                       placeholder="Masukkan NIM Anda"
                       value="<?= isset($_POST['nim']) ? htmlspecialchars($_POST['nim']) : '' ?>"
                       autocomplete="username" required
                       <?= $error ? 'class="is-error"' : '' ?>>
                <i class="bi bi-person-fill field-icon-left"></i>
            </div>
        </div>

        <!-- Password -->
        <div class="field-wrap">
            <label class="field-label">
                <i class="bi bi-lock me-1 text-primary"></i>Password
            </label>
            <div class="input-wrap">
                <input type="password" name="password" id="password"
                       placeholder="Masukkan Password"
                       autocomplete="current-password" required
                       <?= $error ? 'class="is-error"' : '' ?>>
                <i class="bi bi-lock-fill field-icon-left"></i>
                <i class="bi bi-eye-slash field-icon-right" id="togglePass"
                   onclick="togglePassword()" title="Lihat password"></i>
            </div>
        </div>

        <!-- Remember Me -->
        <div class="remember-row">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember">Ingat saya selama 30 hari</label>
        </div>

        <button type="submit" class="btn-auth" id="btnMasuk">
            <span id="btnText"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk</span>
            <div class="spinner" id="btnSpinner"></div>
        </button>
    </form>

    <hr class="auth-divider">

    <div class="footer-link">
        Belum punya akun?
        <a href="registrasi.php">Daftar Akun Baru</a>
    </div>

</div>

<script>
function togglePassword() {
    var inp  = document.getElementById('password');
    var icon = document.getElementById('togglePass');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.className = 'bi bi-' + (inp.type === 'text' ? 'eye' : 'eye-slash') + ' field-icon-right';
}

document.getElementById('btnMasuk').addEventListener('click', function(e) {
    var btn = this, d = Math.max(btn.clientWidth, btn.clientHeight);
    var rect = btn.getBoundingClientRect();
    var c = document.createElement('span');
    c.className = 'ripple';
    c.style.cssText = 'width:'+d+'px;height:'+d+'px;'
        + 'left:'+(e.clientX - rect.left - d/2)+'px;'
        + 'top:' +(e.clientY - rect.top  - d/2)+'px;';
    btn.appendChild(c);
    setTimeout(function(){ c.remove(); }, 600);
});

document.getElementById('loginForm').addEventListener('submit', function() {
    document.getElementById('btnText').style.display    = 'none';
    document.getElementById('btnSpinner').style.display = 'block';
    document.getElementById('btnMasuk').disabled        = true;
});

['nim', 'password'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', function() {
        this.classList.remove('is-error');
    });
});
</script>
</body>
</html>