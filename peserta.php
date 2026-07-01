<?php
session_start();
require 'koneksi.php';
$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$sukses = '';

// --- CRUD: Create (Tambah) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_peserta'])) {
    $nim       = trim($_POST['nim']);
    $nama      = trim($_POST['nama']);
    $jk        = $_POST['jenis_kelamin'];
    $no_hp     = trim($_POST['no_hp']);
    $email     = trim($_POST['email']);
    $jurusan   = trim($_POST['jurusan']);
    $alamat    = trim($_POST['alamat']);

    if (empty($nim) || empty($nama) || empty($jk) || empty($no_hp) || empty($email) || empty($jurusan) || empty($alamat)) {
        $error = "Gagal! Semua kolom wajib diisi lengkap.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        $cek = $conn->prepare("SELECT nim FROM tb_peserta WHERE nim = ?");
        $cek->bind_param("s", $nim);
        $cek->execute();
        $cek->get_result()->num_rows > 0
            ? $error = "NIM sudah terdaftar sebagai peserta!"
            : null;
        $cek->close();

        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO tb_peserta (nim, nama, jenis_kelamin, no_hp, email, jurusan, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $nim, $nama, $jk, $no_hp, $email, $jurusan, $alamat);
            if ($stmt->execute()) {
                setcookie('pendaftar_terakhir', $nama, time() + 3600, "/");
                header("Location: peserta.php?status=sukses");
                exit;
            } else {
                $error = "Kesalahan sistem saat menyimpan data.";
            }
            $stmt->close();
        }
    }
}

// --- CRUD: Update (Edit) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_peserta'])) {
    $id_peserta  = (int)$_POST['id_peserta'];
    $nama        = trim($_POST['nama']);
    $jk          = $_POST['jenis_kelamin'];
    $no_hp       = trim($_POST['no_hp']);
    $email       = trim($_POST['email']);
    $jurusan     = trim($_POST['jurusan']);
    $alamat      = trim($_POST['alamat']);

    if (empty($nama) || empty($jk) || empty($no_hp) || empty($email) || empty($jurusan) || empty($alamat)) {
        $error = "Gagal! Semua kolom edit wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        $stmt = $conn->prepare("UPDATE tb_peserta SET nama=?, jenis_kelamin=?, no_hp=?, email=?, jurusan=?, alamat=? WHERE id_peserta=?");
        $stmt->bind_param("ssssssi", $nama, $jk, $no_hp, $email, $jurusan, $alamat, $id_peserta);
        if ($stmt->execute()) {
            header("Location: peserta.php?status=diedit");
            exit;
        } else {
            $error = "Kesalahan sistem saat memperbarui data.";
        }
        $stmt->close();
    }
}

// Tangkap status redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'sukses')   $sukses = "Data peserta berhasil ditambahkan!";
    if ($_GET['status'] == 'diedit')   $sukses = "Data peserta berhasil diperbarui!";
    if ($_GET['status'] == 'terhapus') $sukses = "Data peserta berhasil dihapus!";
    if ($_GET['status'] == 'gagal_hapus') $error = "Gagal menghapus data peserta.";
}

// --- CRUD: Read ---
$result = mysqli_query($conn, "SELECT * FROM tb_peserta ORDER BY id_peserta DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peserta - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/peserta.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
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
                        <a href="peserta.php" class="nav-link active">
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

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn"
                onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </a>
            </div>
        </div>

        <div class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-4 shadow-sm">
                <div>
                    <h4 class="fw-bold mb-0 text-dark">Kelola Data Peserta</h4>
                    <small class="text-muted">Master database biodata peserta seminar terdaftar</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <?php if (isset($_COOKIE['pendaftar_terakhir'])): ?>
                        <div class="alert alert-info py-1 px-3 mb-0 rounded-3 small d-none d-sm-block">
                            <i class="bi bi-cookie me-1"></i> Terakhir Input: <strong><?= htmlspecialchars($_COOKIE['pendaftar_terakhir']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <button type="button" class="btn btn-primary fw-bold rounded-3 shadow-sm px-3 py-2"
                            data-bs-toggle="modal" data-bs-target="#modalTambahPeserta">
                        <i class="bi bi-person-plus-fill me-1"></i> Tambah Peserta Baru
                    </button>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($sukses): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $sukses ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3"><i class="bi bi-table me-2 text-secondary"></i>Daftar Peserta</h5>
                <div class="table-responsive-scroll">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th><th>NIM</th><th>Nama Lengkap</th><th>Gender</th>
                                <th>No. HP</th><th>Email</th><th>Jurusan</th><th>Alamat</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($result) > 0): $no = 1; while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['nim']) ?></td>
                                <td class="text-capitalize"><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><span class="badge bg-secondary-subtle text-secondary border rounded-2"><?= htmlspecialchars($row['jurusan']) ?></span></td>
                                <td><?= htmlspecialchars($row['alamat'] ?? '-') ?></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <!-- Tombol Edit -->
                                    <button type="button" class="btn btn-sm btn-outline-warning rounded-3 px-2 me-1"
                                            data-bs-toggle="modal" data-bs-target="#modalEditPeserta"
                                            data-id="<?= $row['id_peserta'] ?>"
                                            data-nama="<?= htmlspecialchars($row['nama']) ?>"
                                            data-jk="<?= htmlspecialchars($row['jenis_kelamin'] ?? '') ?>"
                                            data-nohp="<?= htmlspecialchars($row['no_hp'] ?? '') ?>"
                                            data-email="<?= htmlspecialchars($row['email']) ?>"
                                            data-jurusan="<?= htmlspecialchars($row['jurusan']) ?>"
                                            data-alamat="<?= htmlspecialchars($row['alamat'] ?? '') ?>">
                                        <i class="bi bi-pencil-fill"></i> Edit
                                    </button>
                                    <!-- Tombol Hapus -->
                                    <a href="hapus_peserta.php?id=<?= $row['id_peserta'] ?>"
                                       class="btn btn-sm btn-outline-danger rounded-3 px-2"
                                       onclick="return confirm('Hapus data <?= htmlspecialchars($row['nama']) ?>?')">
                                        <i class="bi bi-trash3-fill"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data peserta.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Peserta -->
<div class="modal fade" id="modalTambahPeserta" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-person-plus-fill me-2"></i>Tambah Peserta Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIM Mahasiswa</label>
                            <input type="text" name="nim" class="form-control rounded-3" placeholder="Contoh: 60900124067" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-select rounded-3" required>
                                <option value="" disabled selected>-- Pilih --</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control rounded-3" placeholder="08123456789" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Aktif</label>
                            <input type="email" name="email" class="form-control rounded-3" placeholder="name@example.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jurusan / Prodi</label>
                            <input type="text" name="jurusan" class="form-control rounded-3" placeholder="Teknik Informatika" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat Lengkap</label>
                            <textarea name="alamat" class="form-control rounded-3" rows="3" placeholder="Alamat domisili lengkap" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_peserta" class="btn btn-sm btn-primary rounded-3 px-4 fw-bold">
                        <i class="bi bi-save me-1"></i>Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Peserta -->
<div class="modal fade" id="modalEditPeserta" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-warning-subtle border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-pencil-fill me-2"></i>Edit Data Peserta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_peserta" id="edit_id_peserta">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama" id="edit_nama" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="edit_jk" class="form-select rounded-3" required>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" id="edit_nohp" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Aktif</label>
                            <input type="email" name="email" id="edit_email" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jurusan / Prodi</label>
                            <input type="text" name="jurusan" id="edit_jurusan" class="form-control rounded-3" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat Lengkap</label>
                            <textarea name="alamat" id="edit_alamat" class="form-control rounded-3" rows="3" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_peserta" class="btn btn-sm btn-warning rounded-3 px-4 fw-bold">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Isi otomatis form edit saat modal dibuka
const modalEdit = document.getElementById('modalEditPeserta');
modalEdit.addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('edit_id_peserta').value = btn.dataset.id;
    document.getElementById('edit_nama').value       = btn.dataset.nama;
    document.getElementById('edit_nohp').value       = btn.dataset.nohp;
    document.getElementById('edit_email').value      = btn.dataset.email;
    document.getElementById('edit_jurusan').value    = btn.dataset.jurusan;
    document.getElementById('edit_alamat').value     = btn.dataset.alamat;
    const jkSelect = document.getElementById('edit_jk');
    for (let i = 0; i < jkSelect.options.length; i++) {
        if (jkSelect.options[i].value === btn.dataset.jk) {
            jkSelect.selectedIndex = i; break;
        }
    }
});
</script>
</body>
</html>