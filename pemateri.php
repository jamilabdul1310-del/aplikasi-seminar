<?php
session_start();
require 'koneksi.php';
$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$error  = '';
$sukses = '';

// --- CRUD: Create ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_pemateri'])) {
    $nama         = trim($_POST['nama']);
    $spesialisasi = trim($_POST['spesialisasi']);
    $instansi     = trim($_POST['instansi']);
    $email        = trim($_POST['email']);

    if (empty($nama) || empty($spesialisasi) || empty($instansi) || empty($email)) {
        $error = "Gagal! Semua kolom data pemateri wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        $stmt = $conn->prepare("INSERT INTO tb_pemateri (nama, spesialisasi, instansi, email) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nama, $spesialisasi, $instansi, $email);
        if ($stmt->execute()) {
            header("Location: pemateri.php?status=sukses");
            exit;
        } else {
            $error = "Kesalahan sistem saat menyimpan data pemateri.";
        }
        $stmt->close();
    }
}

// --- CRUD: Update (Edit) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_pemateri'])) {
    $id_pemateri  = (int)$_POST['id_pemateri'];
    $nama         = trim($_POST['nama']);
    $spesialisasi = trim($_POST['spesialisasi']);
    $instansi     = trim($_POST['instansi']);
    $email        = trim($_POST['email']);

    if (empty($nama) || empty($spesialisasi) || empty($instansi) || empty($email)) {
        $error = "Gagal! Semua kolom edit wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        $stmt = $conn->prepare("UPDATE tb_pemateri SET nama=?, spesialisasi=?, instansi=?, email=? WHERE id_pemateri=?");
        $stmt->bind_param("ssssi", $nama, $spesialisasi, $instansi, $email, $id_pemateri);
        if ($stmt->execute()) {
            header("Location: pemateri.php?status=diedit");
            exit;
        } else {
            $error = "Kesalahan sistem saat memperbarui data.";
        }
        $stmt->close();
    }
}

// Tangkap status redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'sukses')   $sukses = "Profil pemateri berhasil ditambahkan!";
    if ($_GET['status'] == 'diedit')   $sukses = "Profil pemateri berhasil diperbarui!";
    if ($_GET['status'] == 'terhapus') $sukses = "Data pemateri berhasil dihapus!";
}

// --- CRUD: Read ---
$result = mysqli_query($conn, "SELECT * FROM tb_pemateri ORDER BY id_pemateri DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pemateri - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/pemateri.css" rel="stylesheet">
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
                    <a href="peserta.php" class="nav-link">
                        <i class="bi bi-people"></i> Data Peserta
                        <span class="nav-badge"><?= $hitung_peserta ?></span>
                    <?php endif; ?>
                    <a href="pemateri.php" class="nav-link active">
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
                    <h4 class="fw-bold mb-0 text-dark">Kelola Data Pemateri</h4>
                    <small class="text-muted">Manajemen profil pembicara / narasumber seminar</small>
                </div>
                <div>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <button type="button" class="btn btn-primary fw-bold rounded-3 shadow-sm px-3 py-2"
                                data-bs-toggle="modal" data-bs-target="#modalTambahPemateri">
                            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pemateri Baru
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($sukses): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $sukses ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-workspace me-2 text-secondary"></i>Daftar Narasumber</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th><th>Nama Pembicara</th><th>Spesialisasi</th>
                                <th>Instansi</th><th>Email</th>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                    <th class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($result) > 0): $no = 1; while($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="fw-bold text-capitalize"><?= htmlspecialchars($row['nama']) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-2"><?= htmlspecialchars($row['spesialisasi']) ?></span></td>
                                <td><?= htmlspecialchars($row['instansi']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                    <td class="text-center" style="white-space:nowrap;">
                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-3 me-1"
                                                data-bs-toggle="modal" data-bs-target="#modalEditPemateri"
                                                data-id="<?= $row['id_pemateri'] ?>"
                                                data-nama="<?= htmlspecialchars($row['nama']) ?>"
                                                data-spesialisasi="<?= htmlspecialchars($row['spesialisasi']) ?>"
                                                data-instansi="<?= htmlspecialchars($row['instansi']) ?>"
                                                data-email="<?= htmlspecialchars($row['email']) ?>">
                                            <i class="bi bi-pencil-fill"></i> Edit
                                        </button>
                                        <a href="hapus_pemateri.php?id=<?= $row['id_pemateri'] ?>"
                                           class="btn btn-sm btn-outline-danger rounded-3"
                                           onclick="return confirm('Hapus pemateri <?= htmlspecialchars($row['nama']) ?>?')">
                                            <i class="bi bi-trash3-fill"></i> Hapus
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pemateri.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Pemateri -->
<div class="modal fade" id="modalTambahPemateri" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-person-plus-fill me-2"></i>Tambah Pemateri Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap & Gelar</label>
                        <input type="text" name="nama" class="form-control rounded-3" placeholder="Dr. Nama, M.T." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Spesialisasi / Keahlian</label>
                        <input type="text" name="spesialisasi" class="form-control rounded-3" placeholder="AI Engineer, UI/UX Designer" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asal Instansi</label>
                        <input type="text" name="instansi" class="form-control rounded-3" placeholder="Google, Universitas Hasanuddin" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Email Aktif</label>
                        <input type="email" name="email" class="form-control rounded-3" placeholder="pemateri@example.com" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_pemateri" class="btn btn-sm btn-primary rounded-3 px-4 fw-bold">
                        <i class="bi bi-save me-1"></i>Simpan Pemateri
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pemateri -->
<div class="modal fade" id="modalEditPemateri" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-warning-subtle border-0 rounded-top-4 p-3 px-4">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-pencil-fill me-2"></i>Edit Data Pemateri</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_pemateri" id="edit_id_pemateri">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap & Gelar</label>
                        <input type="text" name="nama" id="edit_pemateri_nama" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Spesialisasi / Keahlian</label>
                        <input type="text" name="spesialisasi" id="edit_pemateri_spesialisasi" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Asal Instansi</label>
                        <input type="text" name="instansi" id="edit_pemateri_instansi" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Email Aktif</label>
                        <input type="email" name="email" id="edit_pemateri_email" class="form-control rounded-3" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_pemateri" class="btn btn-sm btn-warning rounded-3 px-4 fw-bold">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modalEditPemateri = document.getElementById('modalEditPemateri');
modalEditPemateri.addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('edit_id_pemateri').value              = btn.dataset.id;
    document.getElementById('edit_pemateri_nama').value            = btn.dataset.nama;
    document.getElementById('edit_pemateri_spesialisasi').value    = btn.dataset.spesialisasi;
    document.getElementById('edit_pemateri_instansi').value        = btn.dataset.instansi;
    document.getElementById('edit_pemateri_email').value           = btn.dataset.email;
});
</script>
</body>
</html>