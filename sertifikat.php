<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'peserta';
$nim_user  = $_SESSION['nim'];
$is_admin  = ($role_user === 'admin');

$pesan_sukses = '';
$pesan_error  = '';

// Hitung badge sidebar (sama seperti dashboard.php)
$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

// Nama tabel & kolom sesuai DB: tb_sertifikat_upload
// Kolom: id, nim_peserta, nama_sertifikat, file_sertifikat, kode_akses, tgl_upload

/* ══════════════════════════════════════════
   PROSES ADMIN: Upload Sertifikat
══════════════════════════════════════════ */
if ($is_admin && isset($_POST['aksi']) && $_POST['aksi'] === 'upload_sertifikat') {
    $nim_target      = trim($_POST['nim_target'] ?? '');
    $nama_sertifikat = trim($_POST['nama_sertifikat'] ?? '');
    $kode_akses      = trim($_POST['kode_akses'] ?? '');

    if (empty($nim_target) || empty($nama_sertifikat) || !isset($_FILES['file_sertifikat']) || $_FILES['file_sertifikat']['error'] !== UPLOAD_ERR_OK) {
    $pesan_error = "NIM, nama sertifikat, dan file wajib diisi.";
} else {
    // Cek apakah NIM terdaftar di tb_peserta
    $cek_nim = $conn->prepare("SELECT nim FROM tb_peserta WHERE nim = ?");
    $cek_nim->bind_param("s", $nim_target);
    $cek_nim->execute();
    $nim_terdaftar = $cek_nim->get_result()->num_rows > 0;
    $cek_nim->close();

    if (!$nim_terdaftar) {
        $pesan_error = "NIM <strong>" . htmlspecialchars($nim_target) . "</strong> tidak ditemukan di data peserta. Sertifikat tidak dapat diunggah.";
    } else {

    $file     = $_FILES['file_sertifikat'];
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $izin_ext = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($ext, $izin_ext)) {
            $pesan_error = "Format file tidak didukung. Gunakan PDF, JPG, atau PNG.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $pesan_error = "Ukuran file maksimal 5 MB.";
        } else {
            $folder = 'uploads/sertifikat/';
            if (!is_dir($folder)) mkdir($folder, 0755, true);

            $nama_file = 'SERT_' . $nim_target . '_' . time() . '.' . $ext;
            $tujuan    = $folder . $nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                $stmt = $conn->prepare(
                    "INSERT INTO tb_sertifikat_upload (nim_peserta, nama_sertifikat, file_sertifikat, kode_akses)
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->bind_param("ssss", $nim_target, $nama_sertifikat, $nama_file, $kode_akses);
                if ($stmt->execute()) {
                    $pesan_sukses = "Sertifikat berhasil diunggah untuk NIM <strong>$nim_target</strong>.";
                } else {
                    $pesan_error = "Gagal menyimpan ke database: " . $conn->error;
                    unlink($tujuan);
                }
                $stmt->close();
            } else {
                $pesan_error = "Gagal mengunggah file. Periksa izin folder uploads/sertifikat/.";
            }
        }
    }
    }
}

/* ══════════════════════════════════════════
   PROSES ADMIN: Hapus Sertifikat
══════════════════════════════════════════ */
if ($is_admin && isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $q = $conn->prepare("SELECT file_sertifikat FROM tb_sertifikat_upload WHERE id = ?");
    $q->bind_param("i", $id_hapus);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    $q->close();

    if ($r) {
        $path_file = 'uploads/sertifikat/' . $r['file_sertifikat'];
        if (file_exists($path_file)) unlink($path_file);

        $d = $conn->prepare("DELETE FROM tb_sertifikat_upload WHERE id = ?");
        $d->bind_param("i", $id_hapus);
        $d->execute();
        $d->close();
        $pesan_sukses = "Sertifikat berhasil dihapus.";
    }
}

/* ══════════════════════════════════════════
   DAFTAR SERTIFIKAT ADMIN (semua data)
══════════════════════════════════════════ */
$daftar_sertifikat = [];
if ($is_admin) {
    $q = $conn->query("SELECT * FROM tb_sertifikat_upload ORDER BY tgl_upload DESC");
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            $daftar_sertifikat[] = $row;
        }
    }
}

/* ══════════════════════════════════════════
   PENCARIAN SERTIFIKAT BERDASARKAN NIM
══════════════════════════════════════════ */
$search_nim      = '';
$hasil_cari      = [];
$error_pencarian = '';

if (isset($_GET['cari_nim'])) {
    $search_nim = trim($_GET['cari_nim']);
    if (empty($search_nim)) {
        $error_pencarian = "Silakan masukkan NIM terlebih dahulu.";
    } elseif (!$is_admin && $search_nim !== $nim_user) {
        $error_pencarian = "Anda hanya dapat melihat sertifikat milik NIM Anda sendiri.";
    } else {
        $stmt = $conn->prepare(
            "SELECT * FROM tb_sertifikat_upload WHERE nim_peserta = ? ORDER BY tgl_upload DESC"
        );
        $stmt->bind_param("s", $search_nim);
        $stmt->execute();
        $r = $stmt->get_result();
        while ($row = $r->fetch_assoc()) {
            $hasil_cari[] = $row;
        }
        $stmt->close();
        if (empty($hasil_cari)) {
            $error_pencarian = "Tidak ada sertifikat yang tersedia untuk NIM <strong>" . htmlspecialchars($search_nim) . "</strong>.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/si.css" rel="stylesheet">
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
                        <a href="dashboard.php" class="nav-link">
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
                        <a href="sertifikat.php" class="nav-link active">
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
          <div class="page-title">Sertifikat</div>
          <div class="page-breadcrumb">Beranda / Sertifikat</div>
        </div>
        <div class="d-flex align-items-center gap-2" style="font-size:13px;color:#64748b;">
          <i class="bi bi-person-circle me-1"></i>
          <?= htmlspecialchars($nama_user) ?>
          <span class="ms-1 text-muted">(<?= htmlspecialchars($role_user) ?>)</span>
        </div>
      </div>

      <!-- Content -->
      <div class="p-4 flex-grow-1">

        <?php if ($pesan_sukses): ?>
        <div class="alert-info-custom mb-3">
          <i class="bi bi-check-circle-fill"></i>
          <span><?= $pesan_sukses ?></span>
        </div>
        <?php endif; ?>

        <?php if ($pesan_error): ?>
        <div class="alert-danger-custom mb-3">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span><?= $pesan_error ?></span>
        </div>
        <?php endif; ?>


        <!-- ════════════════════════════════
             BAGIAN ADMIN
        ════════════════════════════════ -->
        <?php if ($is_admin): ?>

        <!-- Form Upload -->
        <div class="content-card mb-3">
          <div class="content-card-title">
            <i class="bi bi-cloud-arrow-up-fill"></i>
            Upload Sertifikat untuk Peserta
          </div>
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="upload_sertifikat">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" style="font-size:12px;font-weight:600;color:#475569;">
                  NIM Peserta <span class="text-danger">*</span>
                </label>
                <input type="text" name="nim_target" class="form-control" style="font-size:13px;"
                       placeholder="Contoh: 60900124067" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" style="font-size:12px;font-weight:600;color:#475569;">
                  Nama / Judul Sertifikat <span class="text-danger">*</span>
                </label>
                <input type="text" name="nama_sertifikat" class="form-control" style="font-size:13px;"
                       placeholder="Contoh: Seminar Nasional AI 2026" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" style="font-size:12px;font-weight:600;color:#475569;">
                  Kode Akses <span style="color:#94a3b8;font-weight:400;">(opsional)</span>
                </label>
                <input type="text" name="kode_akses" class="form-control" style="font-size:13px;"
                       placeholder="Biarkan kosong jika tidak perlu kode">
              </div>
              <div class="col-md-6">
                <label class="form-label" style="font-size:12px;font-weight:600;color:#475569;">
                  File Sertifikat <span class="text-danger">*</span>
                </label>
                <div class="upload-zone" id="uploadZone"
                     onclick="document.getElementById('fileSertifikat').click()">
                  <i class="bi bi-file-earmark-arrow-up d-block"></i>
                  <div class="upload-text" id="uploadText">Klik atau seret file ke sini</div>
                  <div class="upload-hint">PDF, JPG, PNG — maks 5 MB</div>
                </div>
                <input type="file" id="fileSertifikat" name="file_sertifikat"
                       accept=".pdf,.jpg,.jpeg,.png" class="d-none" required>
              </div>
              <div class="col-12 text-end">
                <button type="submit" class="btn-download">
                  <i class="bi bi-upload"></i> Unggah Sertifikat
                </button>
              </div>
            </div>
          </form>
        </div>

        <!-- Tabel Daftar Sertifikat Admin -->
        <div class="content-card mb-3">
          <div class="content-card-title">
            <i class="bi bi-list-ul"></i>
            Daftar Semua Sertifikat Terunggah
          </div>

          <?php if (empty($daftar_sertifikat)): ?>
            <div class="empty-state">
              <i class="bi bi-award d-block"></i>
              <p>Belum ada sertifikat yang diunggah.</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="cert-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>NIM Peserta</th>
                    <th>Nama Sertifikat</th>
                    <th>Kode Akses</th>
                    <th>Diunggah</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($daftar_sertifikat as $i => $s): ?>
                  <tr>
                    <td style="color:#94a3b8;"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($s['nim_peserta']) ?></strong></td>
                    <td><?= htmlspecialchars($s['nama_sertifikat']) ?></td>
                    <td>
                      <?php if (!empty($s['kode_akses'])): ?>
                        <code style="font-size:12px;background:#f1f5f9;padding:2px 7px;border-radius:4px;">
                          <?= htmlspecialchars($s['kode_akses']) ?>
                        </code>
                      <?php else: ?>
                        <span style="color:#94a3b8;font-size:12px;">—</span>
                      <?php endif; ?>
                    </td>
                    <td style="color:#94a3b8;font-size:12px;">
                      <?= date('d M Y H:i', strtotime($s['tgl_upload'])) ?>
                    </td>
                    <td>
                      <a href="uploads/sertifikat/<?= htmlspecialchars($s['file_sertifikat']) ?>"
                         class="btn-sm-action btn-download me-1" download
                         title="Unduh file sertifikat">
                        <i class="bi bi-download"></i> Unduh
                      </a>
                      <a href="sertifikat.php?hapus=<?= $s['id'] ?>"
                         class="btn-sm-action btn-del"
                         onclick="return confirm('Hapus sertifikat NIM <?= htmlspecialchars($s['nim_peserta']) ?> ini?')">
                        <i class="bi bi-trash"></i> Hapus
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <?php endif; /* end is_admin */ ?>


        <!-- ════════════════════════════════
             PENCARIAN — semua role
        ════════════════════════════════ -->
        <div class="content-card">
          <div class="content-card-title">
            <i class="bi bi-search"></i>
            <?= $is_admin ? 'Cari Sertifikat Berdasarkan NIM' : 'Temukan Sertifikat Anda' ?>
          </div>

          <?php if (!$is_admin): ?>
          <div class="alert-info-custom mb-3">
            <i class="bi bi-info-circle-fill"></i>
            <span>Masukkan NIM Anda untuk melihat sertifikat yang telah disiapkan admin, lalu unduh langsung.</span>
          </div>
          <?php endif; ?>

          <form method="GET" action="sertifikat.php">
            <div class="row g-2 align-items-center search-wrap">
              <div class="col-md-8 col-lg-6">
                <div class="input-group">
                  <input type="text" name="cari_nim" class="form-control"
                         placeholder="<?= $is_admin ? 'Masukkan NIM peserta…' : 'Masukkan NIM Anda…' ?>"
                         value="<?= htmlspecialchars($search_nim ?: ($is_admin ? '' : $nim_user)) ?>"
                         required>
                  <button type="submit" class="btn-search">
                    <i class="bi bi-arrow-right-circle me-1"></i> Cari
                  </button>
                </div>
              </div>
              <?php if (!$is_admin): ?>
              <div class="col-auto">
                <span style="font-size:12px;color:#94a3b8;">
                  NIM Anda: <strong style="color:#1d4ed8;"><?= htmlspecialchars($nim_user) ?></strong>
                </span>
              </div>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <!-- Hasil Pencarian -->
        <?php if ($error_pencarian): ?>
          <div class="alert-warning-custom mt-2">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span><?= $error_pencarian ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($hasil_cari)): ?>
          <div style="font-size:12px;color:#64748b;margin:1rem 0 .5rem;">
            Ditemukan <strong><?= count($hasil_cari) ?></strong> sertifikat
            untuk NIM <strong><?= htmlspecialchars($search_nim) ?></strong>
          </div>

          <?php foreach ($hasil_cari as $s): ?>
          <?php
            $punya_kode = !empty($s['kode_akses']);
            $id_card    = 'cert_' . $s['id'];
            // Kode di-encode base64 agar tidak terlihat di HTML source secara langsung
            $kode_b64   = base64_encode($s['kode_akses'] ?? '');
          ?>
          <div class="cert-result-card" id="card_<?= $id_card ?>">
            <div class="cert-result-header">
              <div class="cert-icon-wrap">
                <i class="bi bi-award-fill"></i>
              </div>
              <div class="cert-header-info">
                <div class="cert-title"><?= htmlspecialchars($s['nama_sertifikat']) ?></div>
                <div class="cert-sub">NIM: <?= htmlspecialchars($s['nim_peserta']) ?></div>
              </div>
              <!-- Ikon gembok status -->
              <div class="ms-auto">
                <?php if ($punya_kode): ?>
                  <span class="badge-locked" id="ikon_<?= $id_card ?>">
                    <i class="bi bi-lock-fill"></i> Terkunci
                  </span>
                <?php else: ?>
                  <span class="badge-available">
                    <i class="bi bi-check-circle-fill"></i> Tersedia
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div class="cert-result-body">
              <!-- Meta info -->
              <div class="cert-meta-grid mb-3">
                <div class="cert-meta-item">
                  <div class="cert-meta-label">Nama Sertifikat</div>
                  <div class="cert-meta-value"><?= htmlspecialchars($s['nama_sertifikat']) ?></div>
                </div>
                <div class="cert-meta-item">
                  <div class="cert-meta-label">Diunggah</div>
                  <div class="cert-meta-value"><?= date('d M Y', strtotime($s['tgl_upload'])) ?></div>
                </div>
                <div class="cert-meta-item">
                  <div class="cert-meta-label">Keamanan</div>
                  <div class="cert-meta-value">
                    <?= $punya_kode
                        ? '<span style="color:#d97706;font-size:12px;"><i class="bi bi-shield-lock-fill me-1"></i>Perlu Kode Kehadiran</span>'
                        : '<span style="color:#16a34a;font-size:12px;"><i class="bi bi-shield-check me-1"></i>Bebas Unduh</span>'
                    ?>
                  </div>
                </div>
              </div>

              <?php if ($punya_kode): ?>
              <!-- BOX VERIFIKASI KODE — hanya muncul jika ada kode_akses -->
              <div class="verify-box" id="vbox_<?= $id_card ?>">
                <div class="verify-box-label">
                  <i class="bi bi-key-fill me-1"></i>
                  Masukkan Kode Kehadiran Seminar untuk membuka akses download
                </div>
                <div class="verify-row">
                  <input type="text"
                         id="input_<?= $id_card ?>"
                         class="verify-input"
                         placeholder="Ketik kode kehadiran…"
                         autocomplete="off">
                  <button type="button"
                          class="verify-btn"
                          onclick="cekKode('<?= $id_card ?>','<?= $kode_b64 ?>','<?= htmlspecialchars($s['file_sertifikat']) ?>')">
                    <i class="bi bi-unlock-fill me-1"></i> Buka Kunci
                  </button>
                </div>
                <div class="verify-msg d-none" id="msg_<?= $id_card ?>"></div>
              </div>
              <?php endif; ?>

              <!-- TOMBOL DOWNLOAD — tersembunyi sampai kode benar (atau tidak ada kode) -->
              <div class="d-flex justify-content-end mt-3">
                <a href="uploads/sertifikat/<?= htmlspecialchars($s['file_sertifikat']) ?>"
                   class="btn-download <?= $punya_kode ? 'd-none' : '' ?>"
                   id="btn_<?= $id_card ?>"
                   download>
                  <i class="bi bi-download"></i> Download Sertifikat
                </a>
              </div>

            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

      </div><!-- /p-4 -->
    </div><!-- /col main -->
  </div><!-- /row -->
</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Preview nama file saat dipilih ──
document.getElementById('fileSertifikat')?.addEventListener('change', function () {
    const label = document.getElementById('uploadText');
    if (this.files && this.files[0]) {
        label.textContent = this.files[0].name;
        document.getElementById('uploadZone').style.borderColor = '#1d4ed8';
        document.getElementById('uploadZone').style.background  = '#eff6ff';
    }
});

// ── Drag & drop upload ──
const zone = document.getElementById('uploadZone');
if (zone) {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('drag-over');
        const input = document.getElementById('fileSertifikat');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            document.getElementById('uploadText').textContent = e.dataTransfer.files[0].name;
            zone.style.borderColor = '#1d4ed8';
            zone.style.background  = '#eff6ff';
        }
    });
}

// ── Verifikasi kode kehadiran sebelum download ──
function cekKode(idCard, kodeB64, namaFile) {
    const inputEl = document.getElementById('input_'  + idCard);
    const msgEl   = document.getElementById('msg_'    + idCard);
    const btnEl   = document.getElementById('btn_'    + idCard);
    const ikonEl  = document.getElementById('ikon_'   + idCard);
    const vboxEl  = document.getElementById('vbox_'   + idCard);

    const inputUser = inputEl.value.trim();
    const kodeBenar = atob(kodeB64);   // decode base64

    msgEl.classList.remove('d-none', 'msg-error', 'msg-ok');

    if (!inputUser) {
        msgEl.className = 'verify-msg msg-error';
        msgEl.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i> Kode tidak boleh kosong.';
        return;
    }

    if (inputUser === kodeBenar) {
        // ✅ Kode benar
        msgEl.className = 'verify-msg msg-ok';
        msgEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Kode benar! Tombol download telah dibuka.';

        // Tampilkan tombol download
        btnEl.classList.remove('d-none');

        // Ganti ikon gembok → terbuka
        ikonEl.className = 'badge-available';
        ikonEl.innerHTML = '<i class="bi bi-unlock-fill"></i> Terverifikasi';

        // Sembunyikan box verifikasi setelah 1.5 detik
        setTimeout(() => { vboxEl.classList.add('d-none'); }, 1500);

        // Input kode bisa di-enter juga
        inputEl.disabled = true;
    } else {
        // ❌ Kode salah
        msgEl.className = 'verify-msg msg-error';
        msgEl.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i> Kode kehadiran salah. Periksa kembali.';
        inputEl.classList.add('shake');
        setTimeout(() => inputEl.classList.remove('shake'), 500);
    }
}

// ── Enter di input kode juga trigger verifikasi ──
document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && e.target.classList.contains('verify-input')) {
        e.target.closest('.verify-box')
                ?.querySelector('.verify-btn')
                ?.click();
    }
});
</script>
</body>
</html>