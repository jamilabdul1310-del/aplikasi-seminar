<?php
session_start();
require 'koneksi.php';
$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

// Proteksi Halaman
if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$sukses = '';

// --- PROSES TAMBAH JADWAL (CRUD - Create) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_jadwal'])) {
    $judul = trim($_POST['judul_seminar']);
    $id_pemateri = $_POST['id_pemateri'];
    $tanggal = $_POST['tanggal'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];
    $ruangan = trim($_POST['ruangan']);
    $kode_kehadiran = trim($_POST['kode_kehadiran']); 

    // Validasi Error Handling
    if (empty($judul) || empty($id_pemateri) || empty($tanggal) || empty($jam_mulai) || empty($jam_selesai) || empty($ruangan) || empty($kode_kehadiran)) {
        $error = "Gagal! Semua kolom informasi jadwal seminar dan kode kehadiran harus diisi.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tb_jadwal (judul_seminar, id_pemateri, tanggal, jam_mulai, jam_selesai, ruangan, kode_kehadiran) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisssss", $judul, $id_pemateri, $tanggal, $jam_mulai, $jam_selesai, $ruangan, $kode_kehadiran);
        
        if ($stmt->execute()) {
            header("Location: jadwal.php?status=sukses");
            exit;
        } else {
            $error = "Terjadi kesalahan sistem saat menyimpan jadwal.";
        }
        $stmt->close();
    }
}

// --- PROSES EDIT JADWAL (CRUD - Update) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_jadwal'])) {
    $id      = $_POST['id_jadwal'];
    $judul   = trim($_POST['judul_seminar']);
    $pemateri = $_POST['id_pemateri'];
    $tanggal = $_POST['tanggal'];
    $mulai   = $_POST['jam_mulai'];
    $selesai = $_POST['jam_selesai'];
    $ruangan = trim($_POST['ruangan']);
    $kode    = trim($_POST['kode_kehadiran']);

    if (empty($judul) || empty($pemateri) || empty($tanggal) || empty($mulai) || empty($selesai) || empty($ruangan) || empty($kode)) {
        $error = "Gagal! Semua kolom wajib diisi saat mengedit jadwal.";
    } else {
        $stmt = $conn->prepare("UPDATE tb_jadwal SET judul_seminar=?, id_pemateri=?, tanggal=?, jam_mulai=?, jam_selesai=?, ruangan=?, kode_kehadiran=? WHERE id_jadwal=?");
        $stmt->bind_param("sisssssi", $judul, $pemateri, $tanggal, $mulai, $selesai, $ruangan, $kode, $id);
        if ($stmt->execute()) {
            header("Location: jadwal.php?status=diedit");
            exit;
        } else {
            $error = "Terjadi kesalahan saat memperbarui jadwal.";
        }
        $stmt->close();
    }
}

// Tangkap status redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'sukses')   $sukses = "Jadwal agenda seminar baru berhasil diterbitkan!";
    if ($_GET['status'] == 'terhapus') $sukses = "Agenda jadwal seminar telah berhasil dihapus dari sistem.";
    if ($_GET['status'] == 'diedit')   $sukses = "Jadwal seminar berhasil diperbarui!";
}

// --- AMBIL DATA PEMATERI UNTUK DROPDOWN SELECT ---
$pemateri_res = mysqli_query($conn, "SELECT id_pemateri, nama FROM tb_pemateri ORDER BY nama ASC");

// Taruh data pemateri ke dalam array agar select option bisa dipanggil di dalam modal pop-up
$daftar_pemateri = [];
while($pemateri = mysqli_fetch_assoc($pemateri_res)) {
    $daftar_pemateri[] = $pemateri;
}

// --- AMBIL DATA JADWAL + NAMA PEMATERI ---
$query_jadwal = "SELECT tb_jadwal.*, tb_pemateri.nama AS nama_pemateri 
                 FROM tb_jadwal 
                 JOIN tb_pemateri ON tb_jadwal.id_pemateri = tb_pemateri.id_pemateri 
                 ORDER BY tb_jadwal.tanggal ASC, tb_jadwal.jam_mulai ASC";
$result_jadwal = mysqli_query($conn, $query_jadwal);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Seminar - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/jadwal.css" rel="stylesheet">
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
                        </a>
                        <?php endif; ?>
                        <a href="pemateri.php" class="nav-link">
                            <i class="bi bi-person-badge"></i> Data Pemateri
                            <span class="nav-badge"><?= $hitung_pemateri ?></span>
                        </a>
                        <a href="jadwal.php" class="nav-link active">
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
        
       <div class="col-md-9 col-lg-10 main-area p-4">

            <!-- Topbar -->
            <div class="topbar-jadwal">
                <div>
                    <div class="page-title">Agenda & Jadwal Seminar</div>
                    <div class="page-breadcrumb">Beranda / Jadwal Seminar</div>
                </div>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <button type="button" class="btn-tambah-jadwal"
                        data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
                    <i class="bi bi-calendar-plus"></i> Tambah Agenda Baru
                </button>
                <?php endif; ?>
            </div>

            <!-- Alert -->
            <?php if ($error): ?>
            <div class="alert-custom alert-custom-danger">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?>
            </div>
            <?php endif; ?>
            <?php if ($sukses): ?>
            <div class="alert-custom alert-custom-success">
                <i class="bi bi-check-circle-fill"></i> <?= $sukses ?>
            </div>
            <?php endif; ?>

            <!-- Section label -->
            <div class="section-label">
                <i class="bi bi-grid-3x3-gap"></i> Daftar Agenda Seminar Mendatang
            </div>

            <!-- Grid kartu jadwal -->
            <div class="row g-3">
                <?php if (mysqli_num_rows($result_jadwal) > 0): ?>
                    <?php while($jadwal = mysqli_fetch_assoc($result_jadwal)): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card-jadwal">
                            <div class="jadwal-meta">
                                <span class="badge-tanggal">
                                    <i class="bi bi-calendar-event"></i>
                                    <?= date('d M Y', strtotime($jadwal['tanggal'])) ?>
                                </span>
                                <span class="badge-ruangan">
                                    <i class="bi bi-geo-alt"></i>
                                    <?= htmlspecialchars($jadwal['ruangan']) ?>
                                </span>
                            </div>

                            <div class="jadwal-judul"><?= htmlspecialchars($jadwal['judul_seminar']) ?></div>

                            <div class="jadwal-pemateri">
                                <i class="bi bi-person-workspace" style="color:#1d4ed8;"></i>
                                Pembicara: <strong><?= htmlspecialchars($jadwal['nama_pemateri']) ?></strong>
                            </div>

                            <div class="jadwal-footer">
                                <span class="jadwal-jam">
                                    <i class="bi bi-clock"></i>
                                    <?= date('H:i', strtotime($jadwal['jam_mulai'])) ?> – <?= date('H:i', strtotime($jadwal['jam_selesai'])) ?> WITA
                                </span>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                <div class="d-flex gap-2">
                                    <a href="#" class="btn-card-edit"
                                       data-bs-toggle="modal" data-bs-target="#modalEditJadwal"
                                       onclick="isiEditJadwal(
                                           '<?= $jadwal['id_jadwal'] ?>',
                                           '<?= addslashes(htmlspecialchars($jadwal['judul_seminar'])) ?>',
                                           '<?= $jadwal['id_pemateri'] ?>',
                                           '<?= $jadwal['tanggal'] ?>',
                                           '<?= $jadwal['jam_mulai'] ?>',
                                           '<?= $jadwal['jam_selesai'] ?>',
                                           '<?= addslashes(htmlspecialchars($jadwal['ruangan'])) ?>',
                                           '<?= addslashes(htmlspecialchars($jadwal['kode_kehadiran'])) ?>'
                                       )">
                                        <i class="bi bi-pencil-fill"></i> Edit
                                    </a>
                                    <a href="hapus_jadwal.php?id=<?= $jadwal['id_jadwal'] ?>"
                                       class="btn-card-hapus"
                                       onclick="return confirm('Batalkan agenda seminar ini?')">
                                        <i class="bi bi-trash-fill"></i> Hapus
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="bi bi-calendar-x"></i>
                            <div>Belum ada agenda jadwal seminar</div>
                            <small>Klik "Tambah Agenda Baru" untuk menerbitkan jadwal pertama</small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Modal Tambah Jadwal -->
<div class="modal fade" id="modalTambahJadwal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalTambahJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header-primary">
                <h5 class="modal-title"><i class="bi bi-calendar-plus"></i> Buat Agenda Seminar Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4 px-5">
                    <h4 class="fw-bold text-primary mb-4 text-center">Formulir Informasi Jadwal</h4>
                    
                    <div class="row g-3 text-start">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Judul Topik Seminar</label>
                            <input type="text" name="judul_seminar" class="form-control rounded-3" placeholder="Contoh: Perkembangan AI di Era Modern" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pilih Pembicara / Pemateri</label>
                            <select name="id_pemateri" class="form-select rounded-3" required>
                                <option value="" disabled selected>-- Pilih Pemateri dari Database --</option>
                                <?php foreach($daftar_pemateri as $pemateri): ?>
                                    <option value="<?= $pemateri['id_pemateri'] ?>"><?= htmlspecialchars($pemateri['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan</label>
                            <input type="text" name="tanggal" class="form-control rounded-3" placeholder="YYYY-MM-DD" onfocus="(this.type='date')" onblur="if(!this.value) this.type='text'" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="text" name="jam_mulai" class="form-control rounded-3" placeholder="HH:MM" onfocus="(this.type='time')" onblur="if(!this.value) this.type='text'" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="text" name="jam_selesai" class="form-control rounded-3" placeholder="HH:MM" onfocus="(this.type='time')" onblur="if(!this.value) this.type='text'" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Tempat / Ruangan</label>
                            <input type="text" name="ruangan" class="form-control rounded-3" placeholder="Contoh: Aula lt.3 / Zoom" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-warning-emphasis">Kode Kehadiran Sertifikat</label>
                            <input type="text" name="kode_kehadiran" class="form-control rounded-3 border-warning" placeholder="Contoh: SEMINAR_AI" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer-custom">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Batal
                    </button>
                    <button type="submit" name="edit_jadwal" class="btn-modal-submit-warning">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Jadwal -->
<div class="modal fade" id="modalEditJadwal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header-warning">
                <h5 class="modal-title"><i class="bi bi-pencil-fill"></i> Edit Jadwal Seminar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4 px-5">
                    <input type="hidden" name="id_jadwal" id="edit_id_jadwal">
                    <div class="row g-3 text-start">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Judul Topik Seminar</label>
                            <input type="text" name="judul_seminar" id="edit_judul" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pilih Pembicara / Pemateri</label>
                            <select name="id_pemateri" id="edit_pemateri" class="form-select rounded-3" required>
                                <?php foreach($daftar_pemateri as $pemateri): ?>
                                    <option value="<?= $pemateri['id_pemateri'] ?>"><?= htmlspecialchars($pemateri['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan</label>
                            <input type="date" name="tanggal" id="edit_tanggal" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" name="jam_mulai" id="edit_jam_mulai" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" name="jam_selesai" id="edit_jam_selesai" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Tempat / Ruangan</label>
                            <input type="text" name="ruangan" id="edit_ruangan" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-warning-emphasis">Kode Kehadiran Sertifikat</label>
                            <input type="text" name="kode_kehadiran" id="edit_kode" class="form-control rounded-3 border-warning" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer-custom">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Batal
                    </button>
                    <button type="submit" name="edit_jadwal" class="btn-modal-submit-warning">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function isiEditJadwal(id, judul, pemateri, tanggal, mulai, selesai, ruangan, kode) {
    document.getElementById('edit_id_jadwal').value   = id;
    document.getElementById('edit_judul').value       = judul;
    document.getElementById('edit_pemateri').value    = pemateri;
    document.getElementById('edit_tanggal').value     = tanggal;
    document.getElementById('edit_jam_mulai').value   = mulai;
    document.getElementById('edit_jam_selesai').value = selesai;
    document.getElementById('edit_ruangan').value     = ruangan;
    document.getElementById('edit_kode').value        = kode;
}
</script>
</body>
</html>