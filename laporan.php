<?php
session_start();
require 'koneksi.php';
$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

// Proteksi Halaman
if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$sukses = '';

if (!isset($_SESSION['materi_terbuka'])) {
    $_SESSION['materi_terbuka'] = [];
}

// --- PROSES SIMPAN EVALUASI ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_evaluasi'])) {
    $id_jadwal = (int)$_POST['id_jadwal'];
    $rating = (int)$_POST['rating'];
    $rekomendasi = mysqli_real_escape_string($conn, $_POST['rekomendasi']);
    $kesan = mysqli_real_escape_string($conn, $_POST['kesan']);

    $nim_session = $_SESSION['nim'];
    $cari_peserta = mysqli_query($conn, "SELECT id_peserta FROM tb_peserta WHERE nim = '$nim_session'");
    $data_peserta = mysqli_fetch_assoc($cari_peserta);
    $id_peserta = $data_peserta ? $data_peserta['id_peserta'] : 'NULL';

    if ($rating < 1 || $rating > 5) {
        $error = "Gagal! Rating yang dimasukkan harus berkisar antara 1 sampai 5.";
    } elseif (empty($rekomendasi) || empty($kesan)) {
        $error = "Gagal! Kolom rekomendasi dan kesan tidak boleh kosong.";
    } else {
        $query_insert = "INSERT INTO tb_evaluasi (id_jadwal, id_peserta, rating, rekomendasi, kesan) 
                         VALUES ($id_jadwal, $id_peserta, $rating, '$rekomendasi', '$kesan')";
        if (mysqli_query($conn, $query_insert)) {
            $sukses = "Evaluasi Anda berhasil disimpan! Terima kasih atas umpan baliknya.";
            $_SESSION['materi_terbuka'][$id_jadwal] = true;
        } else {
            $error = "Terjadi kesalahan sistem saat menyimpan evaluasi: " . mysqli_error($conn);
        }
    }
}

// --- PROSES EDIT MATERI (Ganti file / update jadwal) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['proses_edit_materi'])) {
    $id_jadwal_edit = (int)$_POST['id_jadwal_edit'];

    // Jika ada file baru diunggah
    if (!empty($_FILES["file_ppt_edit"]["name"])) {
        $target_dir = "uploads/";
        $file_name = basename($_FILES["file_ppt_edit"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if ($_FILES["file_ppt_edit"]["size"] > 10000000) {
            $error = "Gagal! Ukuran file terlalu besar (Maksimal 10 MB).";
        } elseif ($file_type != "ppt" && $file_type != "pptx" && $file_type != "pdf") {
            $error = "Gagal! Hanya menerima file PPT, PPTX, dan PDF.";
        } else {
            // Hapus file lama jika ada
            $cari_lama = $conn->prepare("SELECT link_ppt FROM tb_jadwal WHERE id_jadwal = ?");
            $cari_lama->bind_param("i", $id_jadwal_edit);
            $cari_lama->execute();
            $lama = $cari_lama->get_result()->fetch_assoc();
            $cari_lama->close();
            if ($lama && $lama['link_ppt'] !== '#' && file_exists($lama['link_ppt'])) {
                unlink($lama['link_ppt']);
            }

            if (move_uploaded_file($_FILES["file_ppt_edit"]["tmp_name"], $target_file)) {
                $stmt_edit = $conn->prepare("UPDATE tb_jadwal SET link_ppt = ? WHERE id_jadwal = ?");
                $stmt_edit->bind_param("si", $target_file, $id_jadwal_edit);
                if ($stmt_edit->execute()) {
                    header("Location: laporan.php?status=edit_sukses");
                    exit;
                } else {
                    $error = "File diunggah, namun gagal memperbarui basis data.";
                }
                $stmt_edit->close();
            } else {
                $error = "Terjadi gangguan teknis saat mengunggah berkas ke server.";
            }
        }
    } else {
        $error = "Pilih file baru untuk mengganti materi yang ada.";
    }
}

// --- PROSES AJAX VALIDASI KODE KEHADIRAN ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['aksi_verifikasi'])) {
    $id_jadwal = (int)$_POST['id_jadwal'];
    $kode_user = trim($_POST['kode_user']);
    $kode_benar = trim($_POST['kode_benar']);
    if ($kode_user === $kode_benar) {
        $_SESSION['materi_terbuka'][$id_jadwal] = true;
        echo "sukses";
    } else {
        echo "gagal";
    }
    exit;
}

// --- PROSES HAPUS MATERI ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['hapus_total_laporan'])) {
    $id_jadwal_hapus = $_POST['id_jadwal_materi'];
    $cari_file = $conn->prepare("SELECT link_ppt FROM tb_jadwal WHERE id_jadwal = ?");
    $cari_file->bind_param("i", $id_jadwal_hapus);
    $cari_file->execute();
    $res_file = $cari_file->get_result()->fetch_assoc();
    if ($res_file) {
        if ($res_file['link_ppt'] !== '#' && file_exists($res_file['link_ppt'])) {
            unlink($res_file['link_ppt']);
        }
        $stmt_hapus = $conn->prepare("UPDATE tb_jadwal SET link_ppt = '#' WHERE id_jadwal = ?");
        $stmt_hapus->bind_param("i", $id_jadwal_hapus);
        if ($stmt_hapus->execute()) {
            unset($_SESSION['materi_terbuka'][$id_jadwal_hapus]);
            header("Location: laporan.php?status=hapus_sukses");
            exit;
        } else {
            $error = "Gagal mengeluarkan data dari halaman laporan.";
        }
        $stmt_hapus->close();
    }
    $cari_file->close();
}

// --- PROSES UPLOAD MATERI BARU ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['proses_upload'])) {
    $id_jadwal = $_POST['id_jadwal'];
    $target_dir = "uploads/";
    $file_name = basename($_FILES["file_ppt"]["name"]);
    $target_file = $target_dir . time() . "_" . $file_name;
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    if (empty($id_jadwal) || empty($_FILES["file_ppt"]["name"])) {
        $error = "Gagal! Silakan pilih agenda seminar dan file yang ingin diunggah.";
    } elseif ($_FILES["file_ppt"]["size"] > 10000000) {
        $error = "Gagal! Ukuran file terlalu besar (Maksimal 10 MB).";
    } elseif ($file_type != "ppt" && $file_type != "pptx" && $file_type != "pdf") {
        $error = "Gagal! Hanya menerima file PPT, PPTX, dan PDF.";
    } else {
        if (move_uploaded_file($_FILES["file_ppt"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("UPDATE tb_jadwal SET link_ppt = ? WHERE id_jadwal = ?");
            $stmt->bind_param("si", $target_file, $id_jadwal);
            if ($stmt->execute()) {
                header("Location: laporan.php?status=upload_sukses");
                exit;
            } else {
                $error = "File berhasil diunggah, namun gagal memperbarui basis data.";
            }
            $stmt->close();
        } else {
            $error = "Terjadi gangguan teknis saat mengunggah berkas ke server.";
        }
    }
}

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'upload_sukses') $sukses = "Berkas materi presentasi berhasil diunggah dan dipublikasikan!";
    if ($_GET['status'] == 'hapus_sukses')  $sukses = "Data materi laporan telah berhasil dihapus!";
    if ($_GET['status'] == 'edit_sukses')   $sukses = "Berkas materi berhasil diperbarui!";
}

$res_pilihan_jadwal = mysqli_query($conn, "SELECT id_jadwal, judul_seminar FROM tb_jadwal ORDER BY judul_seminar ASC");
$query_laporan = "SELECT * FROM tb_jadwal WHERE link_ppt != '#' ORDER BY tanggal DESC";
$result_laporan = mysqli_query($conn, $query_laporan);

// Simpan ke array agar bisa dipakai untuk modal edit
$data_laporan = [];
while ($row = mysqli_fetch_assoc($result_laporan)) {
    $data_laporan[] = $row;
}

$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$role_user = $_SESSION['role'] ?? 'peserta';
$nim_user  = $_SESSION['nim'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan & Materi - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/laporan.css" rel="stylesheet">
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
            </a>
            <a href="sertifikat.php" class="nav-link">
              <i class="bi bi-award"></i> Sertifikat
            </a>
            <a href="laporan.php" class="nav-link active">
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
          <div class="page-title">Laporan & Pusat Berkas</div>
          <div class="page-breadcrumb">Beranda / Laporan</div>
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

        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h5 class="fw-bold mb-0 text-dark">Manifes Publikasi Berkas & Umpan Balik</h5>
            <small class="text-muted">Kelola berkas materi narasumber dan evaluasi peserta</small>
          </div>
          <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
          <button type="button" class="btn btn-primary fw-bold rounded-3 shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalUploadMateri">
              <i class="bi bi-cloud-arrow-up-fill me-1"></i> Unggah Materi Baru
          </button>
          <?php endif; ?>
        </div>

        <?php if($error): ?>
            <div class="alert alert-danger rounded-3 shadow-sm mb-3"><?= $error ?></div>
        <?php endif; ?>
        <?php if($sukses): ?>
            <div class="alert alert-success rounded-3 shadow-sm mb-3"><?= $sukses ?></div>
        <?php endif; ?>

        <div class="panel-laporan">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-laporan">
                    <thead>
                        <tr>
                            <th style="width:40px;">No</th>
                            <th>Topik / Judul Agenda Seminar</th>
                            <th style="width:160px;">Pelaksanaan</th>
                            <th class="text-center" style="width:200px;">Aksi Peserta</th>
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                            <th class="text-center" style="width:180px;">Aksi Admin</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data_laporan)): ?>
                            <?php $no = 1; foreach($data_laporan as $row): ?>
                                <tr>
                                    <td class="text-muted fw-semibold"><?= $no++ ?></td>
                                    <td>
                                        <strong class="text-dark text-capitalize d-block"><?= htmlspecialchars($row['judul_seminar']) ?></strong>
                                        <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($row['ruangan']) ?></small>
                                    </td>
                                    <td>
                                        <small class="d-block fw-semibold text-secondary">
                                            <i class="bi bi-calendar-event me-1"></i><?= date('d M Y', strtotime($row['tanggal'])) ?>
                                        </small>
                                    </td>

                                    <!-- KOLOM AKSI PESERTA -->
                                    <td class="text-center">
                                        <div class="d-flex flex-column gap-1 align-items-center">
                                            <!-- Tombol Evaluasi -->
                                            <button type="button" class="btn btn-sm btn-primary fw-bold rounded-3 btn-aksi"
                                                data-bs-toggle="modal" data-bs-target="#modalKesan_<?= $row['id_jadwal'] ?>">
                                                <i class="bi bi-star-fill me-1"></i> Evaluasi
                                            </button>

                                            <!-- Tombol Download (muncul setelah evaluasi) -->
                                            <a href="<?= htmlspecialchars($row['link_ppt']) ?>"
                                               id="btn_download_<?= $row['id_jadwal'] ?>"
                                               target="_blank"
                                               class="btn btn-sm btn-success fw-bold rounded-3 btn-aksi <?= isset($_SESSION['materi_terbuka'][$row['id_jadwal']]) ? '' : 'd-none' ?>">
                                                <i class="bi bi-cloud-arrow-down-fill me-1"></i> Download
                                            </a>

                                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                            <!-- Lihat Inputan (hanya admin, di kolom peserta agar tidak terlalu sempit) -->
                                            <a href="detail_inputan.php?id_jadwal=<?= $row['id_jadwal'] ?>"
                                               class="btn btn-sm btn-outline-dark fw-bold rounded-3 btn-aksi">
                                                <i class="bi bi-eye-fill me-1"></i> Inputan
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- KOLOM AKSI ADMIN -->
                                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                    <td class="text-center">
                                        <div class="d-flex flex-column gap-1 align-items-center">
                                            <!-- Tombol Edit -->
                                            <button type="button"
                                                class="btn btn-sm btn-warning fw-bold rounded-3 btn-aksi"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditMateri_<?= $row['id_jadwal'] ?>">
                                                <i class="bi bi-pencil-fill me-1"></i> Edit Materi
                                            </button>

                                            <!-- Tombol Hapus -->
                                            <form method="POST" action=""
                                                  onsubmit="return confirm('Hapus data materi laporan ini secara permanen?')">
                                                <input type="hidden" name="id_jadwal_materi" value="<?= $row['id_jadwal'] ?>">
                                                <button type="submit" name="hapus_total_laporan"
                                                        class="btn btn-sm btn-danger fw-bold rounded-3 btn-aksi">
                                                    <i class="bi bi-trash3-fill me-1"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                </tr>

                                <!-- MODAL EVALUASI -->
                                <div class="modal fade" id="modalKesan_<?= $row['id_jadwal'] ?>" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-light border-0 rounded-top-4 p-3 px-4">
                                                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-journal-check me-2"></i>Evaluasi & Akses Materi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST" action="">
                                                <div class="modal-body p-4 text-start">
                                                    <input type="hidden" name="id_jadwal" value="<?= $row['id_jadwal'] ?>">
                                                    <div class="mb-3 bg-primary-subtle text-primary-emphasis p-2 rounded-3 small">
                                                        <strong>Topik Seminar:</strong> <?= htmlspecialchars($row['judul_seminar']) ?>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark"><i class="bi bi-pencil me-1"></i>Penilaian Narasumber (1-5)</label>
                                                        <input type="number" id="rating_<?= $row['id_jadwal'] ?>" name="rating" class="form-control rounded-3" min="1" max="5" placeholder="Contoh: 5" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark"><i class="bi bi-chat-right-text me-1"></i>Rekomendasi Tema (Ya / Tidak)</label>
                                                        <input type="text" id="rekomendasi_<?= $row['id_jadwal'] ?>" name="rekomendasi" class="form-control rounded-3" placeholder="Ketik jawaban Anda..." required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark"><i class="bi bi-pencil-square me-1"></i>Kesan & Pesan</label>
                                                        <textarea id="kesan_<?= $row['id_jadwal'] ?>" name="kesan" class="form-control rounded-3" rows="3" placeholder="Tuliskan pengalaman singkat Anda..." required></textarea>
                                                    </div>
                                                    <hr class="text-muted my-3">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold text-dark"><i class="bi bi-shield-lock-fill text-danger me-1"></i>Kode Kehadiran Seminar</label>
                                                        <input type="text" id="kode_input_<?= $row['id_jadwal'] ?>" class="form-control rounded-3 border-danger-subtle" placeholder="Contoh: KODE-XXXX" required>
                                                        <small class="text-muted d-block mt-1">Sandi absensi diperlukan untuk membuka berkas materi.</small>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light border-0 rounded-bottom-4 p-3">
                                                    <button type="button" class="btn btn-sm btn-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" name="tambah_evaluasi" class="btn btn-sm btn-success rounded-3 px-4 fw-bold"
                                                        onclick="return verifikasiKodeDanSimpan(event, '<?= $row['id_jadwal'] ?>', '<?= $row['kode_kehadiran'] ?>')">
                                                        <i class="bi bi-check-circle-fill me-1"></i> Simpan & Validasi
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '5' : '4'; ?>" class="text-center text-muted py-4">
                                    Belum ada agenda seminar terdata. Silakan menginput jadwal/materi baru terlebih dahulu.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

      </div>
    </div>

  </div>
</div>

<!-- MODAL UPLOAD MATERI BARU (Admin) -->
<?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
<div class="modal fade" id="modalUploadMateri" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-cloud-arrow-up-fill me-2"></i>Unggah Berkas Materi Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Agenda Seminar</label>
                        <select name="id_jadwal" class="form-select rounded-3" required>
                            <option value="" disabled selected>-- Pilih Topik Kegiatan --</option>
                            <?php
                            mysqli_data_seek($res_pilihan_jadwal, 0);
                            while($j_pilihan = mysqli_fetch_assoc($res_pilihan_jadwal)):
                            ?>
                                <option value="<?= $j_pilihan['id_jadwal'] ?>"><?= htmlspecialchars($j_pilihan['judul_seminar']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Berkas (PPT / PPTX / PDF)</label>
                        <input type="file" name="file_ppt" class="form-control rounded-3" required>
                        <small class="text-muted d-block mt-1">Ukuran maksimal 10 MB.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="proses_upload" class="btn btn-sm btn-primary rounded-3 px-4 fw-bold"><i class="bi bi-upload me-1"></i> Mulai Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT MATERI (per baris, hanya Admin) -->
<?php foreach($data_laporan as $row): ?>
<div class="modal fade" id="modalEditMateri_<?= $row['id_jadwal'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-pencil-fill me-2"></i>Edit Berkas Materi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4 text-start">
                    <input type="hidden" name="id_jadwal_edit" value="<?= $row['id_jadwal'] ?>">

                    <div class="mb-3 bg-warning-subtle p-3 rounded-3 border-start border-warning border-4">
                        <small class="text-uppercase fw-bold text-warning-emphasis d-block mb-1">Seminar:</small>
                        <span class="fw-bold text-dark"><?= htmlspecialchars($row['judul_seminar']) ?></span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Baru (PPT / PPTX / PDF)</label>
                        <input type="file" name="file_ppt_edit" class="form-control rounded-3" accept=".ppt,.pptx,.pdf" required>
                        <small class="text-muted d-block mt-1">Ukuran maksimal 10 MB. File lama akan diganti otomatis.</small>
                    </div>

                    <div class="alert alert-info small rounded-3 py-2 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        File berkas lama: <code><?= htmlspecialchars(basename($row['link_ppt'])) ?></code>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="proses_edit_materi" class="btn btn-sm btn-warning rounded-3 px-4 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function verifikasiKodeDanSimpan(event, idJadwal, kodeBenar) {
    var inputKode = document.getElementById('kode_input_' + idJadwal).value.trim();
    var btnDownload = document.getElementById('btn_download_' + idJadwal);

    if (inputKode !== kodeBenar) {
        event.preventDefault();
        alert('Maaf, Kode Kehadiran yang Anda masukkan salah atau tidak valid! Akses materi ditolak.');
        return false;
    }

    var formData = new FormData();
    formData.append('aksi_verifikasi', '1');
    formData.append('id_jadwal', idJadwal);
    formData.append('kode_user', inputKode);
    formData.append('kode_benar', kodeBenar);

    fetch('laporan.php', {
        method: 'POST',
        body: formData
    }).then(response => response.text()).then(data => {
        if (data.trim() === 'sukses') {
            alert('Kode Kehadiran Valid! Evaluasi disimpan dan berkas download telah terbuka.');
            if (btnDownload) btnDownload.classList.remove('d-none');
            var modalEl = document.getElementById('modalKesan_' + idJadwal);
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }
    });

    return true;
}
</script>
</body>
</html>