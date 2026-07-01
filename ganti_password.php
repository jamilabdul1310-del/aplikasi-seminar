<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$nim_user   = $_SESSION['nim'];
$nama_user  = $_SESSION['nama'] ?? 'Pengguna';
$role_user  = $_SESSION['role'] ?? 'peserta';

$error_msg   = '';
$success_msg = '';

// ================================================================
// PROSES GANTI PASSWORD
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    $password_lama  = $_POST['password_lama']  ?? '';
    $password_baru  = $_POST['password_baru']  ?? '';
    $konfirmasi     = $_POST['konfirmasi']      ?? '';

    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi)) {
        $error_msg = "Semua kolom wajib diisi.";

    } elseif (strlen($password_baru) < 6) {
        $error_msg = "Password baru minimal 6 karakter.";

    } elseif ($password_baru !== $konfirmasi) {
        $error_msg = "Konfirmasi password tidak cocok.";

    } else {
        // --------------------------------------------------------
        // Cari akun di semua tabel yang mungkin menyimpan user
        // Urutan: tb_users → tb_peserta
        // Kolom identifier: nim, username, user, id_user
        // Kolom password  : password, kata_sandi, pass, passwd, sandi
        // --------------------------------------------------------
        $kandidat_tabel = ['tb_users', 'tb_peserta'];
        $kandidat_nim   = ['nim', 'username', 'user', 'id_user', 'email'];
        $kandidat_pass  = ['password', 'kata_sandi', 'pass', 'passwd', 'sandi'];

        $akun        = null;
        $tabel_akun  = null;
        $kolom_nim   = null;
        $kolom_pass  = null;

        foreach ($kandidat_tabel as $tbl) {
            // Cek apakah tabel ada
            $cek_tbl = $conn->query("SHOW TABLES LIKE '$tbl'");
            if (!$cek_tbl || $cek_tbl->num_rows === 0) continue;

            // Ambil info kolom tabel
            $res_col = $conn->query("SHOW COLUMNS FROM `$tbl`");
            $kolom_tbl = [];
            while ($c = $res_col->fetch_assoc()) $kolom_tbl[] = $c['Field'];

            // Temukan kolom nim & password di tabel ini
            $k_nim  = null;
            $k_pass = null;
            foreach ($kandidat_nim  as $k) { if (in_array($k, $kolom_tbl)) { $k_nim  = $k; break; } }
            foreach ($kandidat_pass as $k) { if (in_array($k, $kolom_tbl)) { $k_pass = $k; break; } }

            if (!$k_nim || !$k_pass) continue;

            // Coba ambil baris dengan NIM / username yang cocok
            $stmt = $conn->prepare("SELECT * FROM `$tbl` WHERE `$k_nim` = ? LIMIT 1");
            $stmt->bind_param("s", $nim_user);
            $stmt->execute();
            $baris = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($baris) {
                $akun       = $baris;
                $tabel_akun = $tbl;
                $kolom_nim  = $k_nim;
                $kolom_pass = $k_pass;
                break;
            }
        }

        if (!$akun) {
            $error_msg = "Akun tidak ditemukan di database. Hubungi administrator.";
        } else {
            $hash_tersimpan = $akun[$kolom_pass];

            // Dukung bcrypt, MD5, SHA1, maupun plain-text
            $cocok = false;
            if (password_verify($password_lama, $hash_tersimpan))      $cocok = true;
            elseif ($hash_tersimpan === md5($password_lama))            $cocok = true;
            elseif ($hash_tersimpan === sha1($password_lama))           $cocok = true;
            elseif ($hash_tersimpan === $password_lama)                 $cocok = true;

            if (!$cocok) {
                $error_msg = "Password lama tidak sesuai.";
            } else {
                $hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE `$tabel_akun` SET `$kolom_pass` = ? WHERE `$kolom_nim` = ?");
                $stmt->bind_param("ss", $hash_baru, $nim_user);
                if ($stmt->execute()) {
                    $success_msg = "Password berhasil diubah!";
                } else {
                    $error_msg = "Gagal menyimpan password baru. Coba lagi.";
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background-color: #fff; box-shadow: 2px 0 5px rgba(0,0,0,.05); }
        .nav-link { color: #495057; padding: 12px 20px; border-radius: 8px; margin-bottom: 5px; transition: all .3s; }
        .nav-link:hover, .nav-link.active { background-color: #0d6efd; color: #fff !important; }

        .pass-card {
            max-width: 520px;
            margin: 0 auto;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 6px 28px rgba(0,0,0,.09);
            padding: 40px;
        }
        .pass-icon {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #0d6efd, #4a9eff);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
        }
        .strength-bar { height: 6px; border-radius: 3px; transition: width .4s, background .4s; }
        .input-group .btn-toggle { border-left: 0; background: #fff; border-color: #dee2e6; }
        .input-group .btn-toggle:hover { background: #f0f4ff; }
    </style>
</head>
<body>
<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<div class="col-md-3 col-lg-2 sidebar p-3 d-flex flex-column justify-content-between">
    <div>
        <div class="text-center py-3 mb-4 border-bottom">
            <h5 class="fw-bold text-primary"><i class="bi bi-easel-fill me-2"></i>SiSeminar</h5>
        </div>
        <div class="nav flex-column nav-pills">
            <a href="dashboard.php"   class="nav-link mb-2"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <?php if ($role_user === 'admin'): ?>
            <a href="peserta.php"     class="nav-link mb-2"><i class="bi bi-people me-2"></i> Data Peserta</a>
            <?php endif; ?>
            <a href="pemateri.php"    class="nav-link mb-2"><i class="bi bi-person-badge me-2"></i> Data Pemateri</a>
            <a href="jadwal.php"      class="nav-link mb-2"><i class="bi bi-calendar3 me-2"></i> Jadwal Seminar</a>
            <a href="pendaftaran.php" class="nav-link mb-2"><i class="bi bi-clipboard-check me-2"></i> Pendaftaran</a>
            <a href="sertifikat.php"  class="nav-link mb-2"><i class="bi bi-award me-2"></i> Sertifikat</a>
            <a href="laporan.php"     class="nav-link mb-2"><i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan</a>
        </div>
    </div>
    <div class="border-top pt-3">
        <a href="logout.php" class="btn btn-sm btn-danger w-100 rounded-3"
           onclick="return confirm('Keluar?')">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
        </a>
    </div>
</div>

<!-- KONTEN -->
<div class="col-md-9 col-lg-10 p-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-4 shadow-sm">
        <div>
            <h4 class="fw-bold mb-0 text-dark">Ganti Password</h4>
            <small class="text-muted">Perbarui kata sandi akun Anda</small>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary rounded-3 px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <!-- CARD FORM -->
    <div class="pass-card">

        <!-- Ikon & judul -->
        <div class="text-center mb-4">
            <div class="pass-icon">
                <i class="bi bi-key-fill text-white fs-3"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">Ubah Kata Sandi</h5>
            <p class="text-muted small mb-0">
                Akun: <strong class="text-primary"><?= htmlspecialchars($nama_user) ?></strong>
                <span class="badge bg-secondary ms-1"><?= htmlspecialchars($nim_user) ?></span>
            </p>
        </div>

        <!-- Alert sukses -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success rounded-3 d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>
                <?= $success_msg ?>
                <div class="mt-1">
                    <a href="dashboard.php" class="alert-link small">← Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Alert error -->
        <?php if ($error_msg): ?>
        <div class="alert alert-danger rounded-3 d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-x-circle-fill fs-5"></i>
            <?= $error_msg ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" id="formGantiPass" novalidate>
            <input type="hidden" name="ganti_password" value="1">

            <!-- Password lama -->
            <div class="mb-3">
                <label class="form-label fw-semibold small">
                    <i class="bi bi-lock-fill text-primary me-1"></i> Password Lama
                </label>
                <div class="input-group">
                    <input type="password" name="password_lama" id="passLama"
                           class="form-control rounded-start-3"
                           placeholder="Masukkan password saat ini" required autocomplete="current-password">
                    <button type="button" class="btn btn-toggle rounded-end-3 border"
                            onclick="togglePass('passLama', 'iconLama')">
                        <i id="iconLama" class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>

            <!-- Password baru -->
            <div class="mb-1">
                <label class="form-label fw-semibold small">
                    <i class="bi bi-lock-fill text-success me-1"></i> Password Baru
                </label>
                <div class="input-group">
                    <input type="password" name="password_baru" id="passBaru"
                           class="form-control rounded-start-3"
                           placeholder="Minimal 6 karakter" required autocomplete="new-password"
                           oninput="cekKekuatan(this.value); cekCocok()">
                    <button type="button" class="btn btn-toggle rounded-end-3 border"
                            onclick="togglePass('passBaru', 'iconBaru')">
                        <i id="iconBaru" class="bi bi-eye-slash"></i>
                    </button>
                </div>
            </div>

            <!-- Indikator kekuatan -->
            <div class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <small class="text-muted">Kekuatan password</small>
                    <small id="labelKekuatan" class="fw-semibold text-muted">—</small>
                </div>
                <div class="bg-light rounded" style="height:6px;">
                    <div id="barKekuatan" class="strength-bar" style="width:0%; background:#dee2e6;"></div>
                </div>
                <ul class="mt-2 ps-3 mb-0" style="font-size:.78rem; color:#6c757d;">
                    <li id="hint_len"  class="text-muted">Minimal 6 karakter</li>
                    <li id="hint_up"   class="text-muted">Huruf kapital (A–Z)</li>
                    <li id="hint_num"  class="text-muted">Angka (0–9)</li>
                    <li id="hint_sym"  class="text-muted">Simbol (!@#$…)</li>
                </ul>
            </div>

            <!-- Konfirmasi password baru -->
            <div class="mb-4">
                <label class="form-label fw-semibold small">
                    <i class="bi bi-shield-lock-fill text-warning me-1"></i> Konfirmasi Password Baru
                </label>
                <div class="input-group">
                    <input type="password" name="konfirmasi" id="passKonfirmasi"
                           class="form-control rounded-start-3"
                           placeholder="Ulangi password baru" required autocomplete="new-password"
                           oninput="cekCocok()">
                    <button type="button" class="btn btn-toggle rounded-end-3 border"
                            onclick="togglePass('passKonfirmasi', 'iconKonfirmasi')">
                        <i id="iconKonfirmasi" class="bi bi-eye-slash"></i>
                    </button>
                </div>
                <small id="pesanCocok" class="d-block mt-1"></small>
            </div>

            <button type="submit" class="btn btn-primary fw-bold w-100 rounded-3 py-2" id="btnSimpan">
                <i class="bi bi-floppy-fill me-2"></i> Simpan Password Baru
            </button>
        </form>

        <hr class="my-4">
        <p class="text-center small text-muted mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Jika lupa password lama, hubungi administrator sistem.
        </p>
    </div>

</div><!-- end col -->
</div><!-- end row -->
</div><!-- end container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle lihat/sembunyikan password
function togglePass(inputId, iconId) {
    var inp  = document.getElementById(inputId);
    var icon = document.getElementById(iconId);
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye-slash';
    }
}

// Indikator kekuatan password
function cekKekuatan(val) {
    var skor = 0;
    var hints = {
        hint_len : val.length >= 6,
        hint_up  : /[A-Z]/.test(val),
        hint_num : /[0-9]/.test(val),
        hint_sym : /[^a-zA-Z0-9]/.test(val)
    };

    for (var k in hints) {
        var el = document.getElementById(k);
        if (hints[k]) {
            skor++;
            el.style.color = '#198754';
        } else {
            el.style.color = '#6c757d';
        }
    }

    var bar   = document.getElementById('barKekuatan');
    var label = document.getElementById('labelKekuatan');
    var levels = [
        { pct:'0%',   bg:'#dee2e6', txt:'—',          cls:'text-muted'   },
        { pct:'25%',  bg:'#dc3545', txt:'Lemah',       cls:'text-danger'  },
        { pct:'50%',  bg:'#ffc107', txt:'Sedang',      cls:'text-warning' },
        { pct:'75%',  bg:'#0dcaf0', txt:'Kuat',        cls:'text-info'    },
        { pct:'100%', bg:'#198754', txt:'Sangat Kuat', cls:'text-success' }
    ];
    var lv = val.length === 0 ? 0 : skor;
    bar.style.width      = levels[lv].pct;
    bar.style.background = levels[lv].bg;
    label.textContent    = levels[lv].txt;
    label.className      = 'fw-semibold ' + levels[lv].cls;
}

// Cek kecocokan konfirmasi
function cekCocok() {
    var baru  = document.getElementById('passBaru').value;
    var conf  = document.getElementById('passKonfirmasi').value;
    var pesan = document.getElementById('pesanCocok');
    var btn   = document.getElementById('btnSimpan');

    if (conf === '') {
        pesan.textContent = '';
        return;
    }
    if (baru === conf) {
        pesan.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Password cocok.</span>';
        btn.disabled = false;
    } else {
        pesan.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>Password tidak cocok.</span>';
        btn.disabled = true;
    }
}
</script>
</body>
</html>