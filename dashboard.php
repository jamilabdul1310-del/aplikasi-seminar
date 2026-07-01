<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'peserta';
$nim_user  = $_SESSION['nim'];

$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Pengelolaan Seminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid p-0">
  <div class="row g-0">

    <!-- ═══════ SIDEBAR ═══════ -->
    <div class="col-md-3 col-lg-2 sidebar p-0 d-flex flex-column justify-content-between">
      <div>
        <div class="sidebar-brand">
          <div class="brand-icon"><i class="bi bi-easel-fill"></i></div>
          <div>
            <div class="brand-name">SiSeminar</div>
            <div class="brand-sub">Pengelolaan Seminar</div>
          </div>
        </div>

        <div class="nav-section">
          <div class="nav-label">Menu utama</div>
          <div class="nav flex-column nav-pills">
            <a href="dashboard.php" class="nav-link active">
              <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <a href="peserta.php" class="nav-link">
              <i class="bi bi-people"></i> Data Peserta
              <span class="nav-badge"><?= $hitung_peserta ?></span>
            </a>
            <?php endif; ?>
            <a href="pemateri.php" class="nav-link">
              <i class="bi bi-person-badge"></i> Data Pemateri
              <span class="nav-badge"><?= $hitung_pemateri ?></span>
            </a>
            <a href="jadwal.php" class="nav-link">
              <i class="bi bi-calendar3"></i> Jadwal Seminar
              <span class="nav-badge"><?= $hitung_jadwal ?></span>
            </a>
            <a href="pendaftaran.php" class="nav-link">
              <i class="bi bi-clipboard-check"></i> Pendaftaran
              <span class="nav-badge"><?= $hitung_pendaftaran ?></span>
            </a>
            <a href="sertifikat.php" class="nav-link">
              <i class="bi bi-award"></i> Sertifikat
            </a>
            <a href="laporan.php" class="nav-link">
              <i class="bi bi-file-earmark-bar-graph"></i> Laporan
            </a>
          </div>
        </div>
      </div>

      <div class="p-3 border-top">
        <a href="logout.php" class="logout-btn"
           onclick="return confirm('Apakah Anda yakin ingin keluar?')">
          <i class="bi bi-box-arrow-right"></i> Keluar
        </a>
      </div>
    </div>

    <!-- ═══════ MAIN ═══════ -->
    <div class="col-md-9 col-lg-10 d-flex flex-column" style="min-height:100vh;">

      <!-- Topbar -->
      <div class="topbar d-flex align-items-center justify-content-between">
        <div>
          <div class="page-title">Dashboard</div>
          <div class="page-breadcrumb">Beranda / Dashboard</div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="topbar-btn">
            <i class="bi bi-bell"></i>
            <span class="notif-dot"></span>
          </div>

          <div class="dropdown">
            <div class="profile-chip dropdown-toggle" id="dropdownUserMenu"
                 data-bs-toggle="dropdown" aria-expanded="false">
              <div class="avatar-circle">
                <?= strtoupper(substr($nama_user, 0, 2)) ?>
              </div>
              <div>
                <div class="profile-name"><?= htmlspecialchars($nama_user) ?></div>
                <div class="profile-role"><?= htmlspecialchars($role_user) ?></div>
              </div>
              <i class="bi bi-chevron-down" style="font-size:11px;color:#94a3b8;"></i>
            </div>

            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-3 mt-2"
                aria-labelledby="dropdownUserMenu" style="width:260px;">
              <li class="text-center pb-3 border-bottom mb-2">
                <div class="dropdown-avatar mx-auto mb-2">
                  <?= strtoupper(substr($nama_user, 0, 2)) ?>
                </div>
                <div class="fw-semibold text-dark"><?= htmlspecialchars($nama_user) ?></div>
                <small class="text-muted">ID: <?= htmlspecialchars($nim_user) ?></small>
              </li>
              <div class="dropdown-info rounded-3 p-2 mb-2">
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Hak Akses</span>
                  <span class="fw-semibold text-capitalize text-dark"><?= htmlspecialchars($role_user) ?></span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Status</span>
                  <span class="text-success fw-semibold">
                    <i class="bi bi-check-circle-fill small me-1"></i>Aktif
                  </span>
                </div>
              </div>
              <li>
                <a href="ganti_password.php"
                   class="dropdown-item rounded-3 border text-secondary d-flex align-items-center gap-2 py-2 dropdown-action">
                  <i class="bi bi-key-fill text-primary"></i> Ganti Password
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Content -->
      <div class="p-4 flex-grow-1">

        <!-- Welcome Banner -->
        <div class="welcome-card mb-4">
          <i class="bi bi-easel-fill welcome-big-icon"></i>
          <h2 class="mb-1">Halo, <?= htmlspecialchars($nama_user) ?>!</h2>
          <p class="mb-3">Berikut ringkasan aktivitas sistem seminar hari ini.</p>
          <span class="nim-badge me-2">
            <i class="bi bi-hash"></i> NIM: <?= htmlspecialchars($nim_user) ?>
          </span>
          <span class="role-pill text-capitalize"><?= htmlspecialchars($role_user) ?></span>
        </div>

        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="stat-card">
              <div class="stat-icon blue mb-2"><i class="bi bi-person-badge"></i></div>
              <div class="stat-value"><?= $hitung_pemateri ?></div>
              <div class="stat-label">Pemateri Terdaftar</div>
              <div class="stat-trend neutral mt-2">Total keseluruhan</div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-card">
              <div class="stat-icon amber mb-2"><i class="bi bi-calendar3"></i></div>
              <div class="stat-value"><?= $hitung_jadwal ?></div>
              <div class="stat-label">Jadwal Seminar</div>
              <div class="stat-trend neutral mt-2">Total keseluruhan</div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-card">
              <div class="stat-icon green mb-2"><i class="bi bi-clipboard-check"></i></div>
              <div class="stat-value"><?= $hitung_pendaftaran ?></div>
              <div class="stat-label">Pendaftaran Masuk</div>
              <div class="stat-trend neutral mt-2">Lihat detail</div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="stat-card">
              <div class="stat-icon purple mb-2"><i class="bi bi-award"></i></div>
              <div class="stat-value">—</div>
              <div class="stat-label">Sertifikat Diterbitkan</div>
              <div class="stat-trend neutral mt-2">Lihat detail</div>
            </div>
          </div>
        </div>
        
        <!-- Info Strip -->
        <div class="info-strip">
          <i class="bi bi-info-circle-fill"></i>
          <span>
            Gunakan menu di sebelah kiri untuk mengelola operasional seminar. Anda masuk sebagai
            <strong><?= htmlspecialchars($role_user) ?></strong> dengan NIM
            <strong><?= htmlspecialchars($nim_user) ?></strong> — semua fitur tersedia penuh untuk akun ini.
          </span>
        </div>

      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>