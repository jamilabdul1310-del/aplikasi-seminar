<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

$hitung_pemateri = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pemateri"))['total'];
$hitung_jadwal   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_jadwal"))['total'];
$hitung_peserta = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_peserta"))['total'];
$hitung_pendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_pendaftaran"))['total'];

$error = '';
$sukses = '';
$nim_login = $_SESSION['nim'];

// --- PROSES SIMPAN PENDAFTARAN MANDIRI / ADMIN ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_pendaftaran'])) {
    $id_jadwal = $_POST['id_jadwal'];
    
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $jenis_kelamin = trim($_POST['jenis_kelamin']);
    $no_hp = trim($_POST['no_hp']);
    $email = trim($_POST['email']);
    $jurusan = trim($_POST['jurusan']);

    if (empty($id_jadwal) || empty($nim) || empty($nama)) {
        $error = "Gagal! Semua field biodata wajib terisi dan tidak boleh kosong.";
    } else {
        $stmt_cek_peserta = $conn->prepare("SELECT id_peserta FROM tb_peserta WHERE nim = ?");
        $stmt_cek_peserta->bind_param("s", $nim);
        $stmt_cek_peserta->execute();
        $res_peserta = $stmt_cek_peserta->get_result();
        
        if ($res_peserta->num_rows > 0) {
            $data_peserta = $res_peserta->fetch_assoc();
            $id_peserta = $data_peserta['id_peserta'];
        } else {
            $stmt_ins_peserta = $conn->prepare("INSERT INTO tb_peserta (nim, nama, jenis_kelamin, no_hp, email, jurusan, alamat) VALUES (?, ?, ?, ?, ?, ?, '-')");
            $stmt_ins_peserta->bind_param("ssssss", $nim, $nama, $jenis_kelamin, $no_hp, $email, $jurusan);
            $stmt_ins_peserta->execute();
            $id_peserta = $conn->insert_id;
            $stmt_ins_peserta->close();
        }
        $stmt_cek_peserta->close();

        $stmt_cek_reg = $conn->prepare("SELECT id_pendaftaran FROM tb_pendaftaran WHERE id_peserta = ? AND id_jadwal = ?");
        $stmt_cek_reg->bind_param("ii", $id_peserta, $id_jadwal);
        $stmt_cek_reg->execute();
        $res_cek_reg = $stmt_cek_reg->get_result();

        if ($res_cek_reg->num_rows > 0) {
            $error = "Peringatan! Anda/Peserta sudah terdaftar pada agenda seminar ini sebelumnya.";
        } else {
            $stmt_ins_reg = $conn->prepare("INSERT INTO tb_pendaftaran (id_peserta, id_jadwal) VALUES (?, ?)");
            $stmt_ins_reg->bind_param("ii", $id_peserta, $id_jadwal);
            
            if ($stmt_ins_reg->execute()) {
                $sukses = "Pendaftaran seminar berhasil diproses dan data profil telah disinkronkan!";
            } else {
                $error = "Terjadi gangguan sistem saat memproses transaksi registrasi.";
            }
            $stmt_ins_reg->close();
        }
        $stmt_cek_reg->close();
    }
}

// --- PROSES EDIT PENDAFTARAN (biodata + ganti seminar) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_edit_pendaftaran'])) {
    $id_pendaftaran = $_POST['id_pendaftaran'];
    $id_peserta     = $_POST['id_peserta'];
    $id_jadwal_baru = $_POST['id_jadwal_baru'];
    $nama           = trim($_POST['nama']);
    $jenis_kelamin  = trim($_POST['jenis_kelamin']);
    $no_hp          = trim($_POST['no_hp']);
    $email          = trim($_POST['email']);
    $jurusan        = trim($_POST['jurusan']);

    if (empty($nama) || empty($jenis_kelamin) || empty($no_hp) || empty($email) || empty($jurusan) || empty($id_jadwal_baru)) {
        $error = "Gagal! Semua field wajib diisi saat mengedit pendaftaran.";
    } else {
        $stmt_upd_peserta = $conn->prepare("UPDATE tb_peserta SET nama=?, jenis_kelamin=?, no_hp=?, email=?, jurusan=? WHERE id_peserta=?");
        $stmt_upd_peserta->bind_param("sssssi", $nama, $jenis_kelamin, $no_hp, $email, $jurusan, $id_peserta);
        $stmt_upd_peserta->execute();
        $stmt_upd_peserta->close();

        $stmt_cek_dup = $conn->prepare("SELECT id_pendaftaran FROM tb_pendaftaran WHERE id_peserta=? AND id_jadwal=? AND id_pendaftaran != ?");
        $stmt_cek_dup->bind_param("iii", $id_peserta, $id_jadwal_baru, $id_pendaftaran);
        $stmt_cek_dup->execute();
        $res_dup = $stmt_cek_dup->get_result();
        $stmt_cek_dup->close();

        if ($res_dup->num_rows > 0) {
            $error = "Gagal! Peserta sudah terdaftar di seminar yang dipilih.";
        } else {
            $stmt_upd_reg = $conn->prepare("UPDATE tb_pendaftaran SET id_jadwal=? WHERE id_pendaftaran=?");
            $stmt_upd_reg->bind_param("ii", $id_jadwal_baru, $id_pendaftaran);
            if ($stmt_upd_reg->execute()) {
                $sukses = "Data pendaftaran berhasil diperbarui!";
            } else {
                $error = "Terjadi kesalahan saat memperbarui pendaftaran.";
            }
            $stmt_upd_reg->close();
        }
    }
}

// AMBIL PROFIL DEFAULT PESERTA
$stmt_user = $conn->prepare("SELECT nama, jenis_kelamin, email, jurusan, no_hp FROM tb_peserta WHERE nim = ?");
$stmt_user->bind_param("s", $nim_login);
$stmt_user->execute();
$peserta_login = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

// AMBIL DATA PESERTA UNTUK DROPDOWN ADMIN
$res_peserta_aktif = mysqli_query($conn, "SELECT id_peserta, nama, nim, jenis_kelamin, email, jurusan, no_hp FROM tb_peserta ORDER BY nama ASC");
$daftar_peserta = [];
while ($p = mysqli_fetch_assoc($res_peserta_aktif)) {
    $daftar_peserta[] = $p;
}

// AMBIL DATA KATALOG AGENDA
$query_katalog = "SELECT tb_jadwal.*, tb_pemateri.nama AS nama_pemateri FROM tb_jadwal JOIN tb_pemateri ON tb_jadwal.id_pemateri = tb_pemateri.id_pemateri ORDER BY tb_jadwal.tanggal ASC";
$result_katalog = mysqli_query($conn, $query_katalog);
$semua_jadwal = [];
while ($j = mysqli_fetch_assoc($result_katalog)) {
    $semua_jadwal[] = $j;
}

// AMBIL DATA RIWAYAT PENDAFTARAN
if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $query_riwayat = "SELECT tb_pendaftaran.id_pendaftaran, tb_pendaftaran.id_peserta, tb_pendaftaran.id_jadwal, tb_pendaftaran.tgl_daftar_seminar,
                             tb_peserta.nama AS nama_peserta, tb_peserta.nim AS nim_peserta, 
                             tb_peserta.jenis_kelamin, tb_peserta.jurusan, tb_peserta.no_hp, tb_peserta.email,
                             tb_jadwal.judul_seminar, tb_jadwal.tanggal AS tgl_seminar, 
                             tb_jadwal.jam_mulai, tb_jadwal.jam_selesai, tb_jadwal.ruangan,
                             tb_pemateri.nama AS nama_pemateri
                      FROM tb_pendaftaran
                      JOIN tb_peserta ON tb_pendaftaran.id_peserta = tb_peserta.id_peserta
                      JOIN tb_jadwal ON tb_pendaftaran.id_jadwal = tb_jadwal.id_jadwal
                      JOIN tb_pemateri ON tb_jadwal.id_pemateri = tb_pemateri.id_pemateri
                      ORDER BY tb_pendaftaran.id_pendaftaran DESC";
    $result_riwayat = mysqli_query($conn, $query_riwayat);
} else {
    $query_riwayat = "SELECT tb_pendaftaran.id_pendaftaran, tb_pendaftaran.id_peserta, tb_pendaftaran.id_jadwal, tb_pendaftaran.tgl_daftar_seminar,
                             tb_peserta.nama AS nama_peserta, tb_peserta.nim AS nim_peserta, 
                             tb_peserta.jenis_kelamin, tb_peserta.jurusan, tb_peserta.no_hp, tb_peserta.email,
                             tb_jadwal.judul_seminar, tb_jadwal.tanggal AS tgl_seminar, 
                             tb_jadwal.jam_mulai, tb_jadwal.jam_selesai, tb_jadwal.ruangan,
                             tb_pemateri.nama AS nama_pemateri
                      FROM tb_pendaftaran
                      JOIN tb_peserta ON tb_pendaftaran.id_peserta = tb_peserta.id_peserta
                      JOIN tb_jadwal ON tb_pendaftaran.id_jadwal = tb_jadwal.id_jadwal
                      JOIN tb_pemateri ON tb_jadwal.id_pemateri = tb_pemateri.id_pemateri
                      WHERE tb_peserta.nim = ?
                      ORDER BY tb_pendaftaran.id_pendaftaran DESC";
    $stmt_r = $conn->prepare($query_riwayat);
    $stmt_r->bind_param("s", $nim_login);
    $stmt_r->execute();
    $result_riwayat = $stmt_r->get_result();
}

// Simpan riwayat ke array agar bisa dipakai 2x (modal manifes + modal edit)
$data_riwayat = [];
while ($r = mysqli_fetch_assoc($result_riwayat)) {
    $data_riwayat[] = $r;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Seminar - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/pendaftaran.css" rel="stylesheet">
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0">

        <!-- SIDEBAR -->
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
                        <a href="pendaftaran.php" class="nav-link active">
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

        <!-- CONTENT BODY -->
        <div class="col-md-9 col-lg-10 main-area p-4">

            <!-- Topbar -->
            <div class="topbar-pendaftaran">
                <div>
                    <div class="page-title">Sistem Pendaftaran Seminar</div>
                    <div class="page-breadcrumb">Beranda / Pendaftaran</div>
                </div>
                <button type="button" class="btn-manifes" data-bs-toggle="modal" data-bs-target="#modalManifes">
                    <i class="bi bi-ticket-perforated" style="color:#f59e0b;"></i> Detail Pendaftaran
                </button>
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

            <!-- Panel Katalog -->
            <div class="panel-katalog">
                <div class="panel-katalog-header">
                    <i class="bi bi-journal-check"></i>
                    <span>Katalog Seminar Berlangsung</span>
                </div>
                <div style="overflow-x:auto;">
                    <table class="table-katalog">
                        <thead>
                            <tr>
                                <th>Detail Agenda Seminar</th>
                                <th style="width:150px; text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($semua_jadwal)): ?>
                                <?php foreach($semua_jadwal as $row): ?>
                                <tr>
                                    <td>
                                        <div class="katalog-judul"><?= htmlspecialchars($row['judul_seminar']) ?></div>
                                        <div class="katalog-pemateri">
                                            <i class="bi bi-person-workspace"></i>
                                            Narasumber: <strong><?= htmlspecialchars($row['nama_pemateri']) ?></strong>
                                        </div>
                                        <div class="katalog-meta">
                                            <span class="badge-tanggal">
                                                <i class="bi bi-calendar-event"></i>
                                                <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                            </span>
                                            <span class="badge-ruangan">
                                                <i class="bi bi-geo-alt"></i>
                                                <?= htmlspecialchars($row['ruangan']) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td style="text-align:center; padding:14px 16px;">
                                        <button type="button" class="btn-daftar"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalFormPendaftaran_<?= $row['id_jadwal'] ?>">
                                            <i class="bi bi-pencil-square"></i> Daftar
                                        </button>
                                    </td>
                                </tr>

                                <!-- MODAL FORM PENDAFTARAN -->
                                <div class="modal fade modal-pendaftaran" id="modalFormPendaftaran_<?= $row['id_jadwal'] ?>" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header-primary">
                                                <h5 class="modal-title"><i class="bi bi-file-earmark-person"></i> Formulir Pendaftaran</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST" action="">
                                                <div class="modal-body p-4">
                                                    <input type="hidden" name="id_jadwal" value="<?= $row['id_jadwal'] ?>">

                                                    <!-- Info agenda -->
                                                    <div class="agenda-info-box">
                                                        <div class="agenda-info-label">Agenda Pendaftaran</div>
                                                        <div class="agenda-info-judul"><?= htmlspecialchars($row['judul_seminar']) ?></div>
                                                    </div>

                                                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                                    <div class="admin-select-box">
                                                        <div class="admin-select-label">
                                                            <i class="bi bi-person-check-fill"></i> Pilih Peserta Terdata (Khusus Admin)
                                                        </div>
                                                        <select id="select_peserta_<?= $row['id_jadwal'] ?>" name="id_peserta"
                                                                class="form-select"
                                                                style="border-radius:8px; font-size:13.5px;"
                                                                onchange="isiBiodataOtomatis('<?= $row['id_jadwal'] ?>')">
                                                            <option value="" selected>-- Ketik Baru Manual Atau Pilih Di Sini --</option>
                                                            <?php foreach($daftar_peserta as $p_aktif): ?>
                                                                <option value="<?= $p_aktif['id_peserta'] ?>"
                                                                        data-nim="<?= htmlspecialchars($p_aktif['nim']) ?>"
                                                                        data-nama="<?= htmlspecialchars($p_aktif['nama']) ?>"
                                                                        data-jk="<?= htmlspecialchars($p_aktif['jenis_kelamin']) ?>"
                                                                        data-hp="<?= htmlspecialchars($p_aktif['no_hp']) ?>"
                                                                        data-email="<?= htmlspecialchars($p_aktif['email']) ?>"
                                                                        data-jurusan="<?= htmlspecialchars($p_aktif['jurusan']) ?>">
                                                                    <?= htmlspecialchars($p_aktif['nama']) ?> (NIM: <?= htmlspecialchars($p_aktif['nim']) ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <?php endif; ?>

                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">NIM Mahasiswa</label>
                                                            <input type="text" id="nim_<?= $row['id_jadwal'] ?>" name="nim" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($nim_login); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">Nama Lengkap</label>
                                                            <input type="text" id="nama_<?= $row['id_jadwal'] ?>" name="nama" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($peserta_login['nama'] ?? ''); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">Jenis Kelamin</label>
                                                            <input type="text" id="jk_<?= $row['id_jadwal'] ?>" name="jenis_kelamin" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($peserta_login['jenis_kelamin'] ?? ''); ?>"
                                                                   placeholder="Laki-laki / Perempuan" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">Nomor HP / WhatsApp</label>
                                                            <input type="text" id="hp_<?= $row['id_jadwal'] ?>" name="no_hp" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($peserta_login['no_hp'] ?? ''); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">Email Aktif</label>
                                                            <input type="email" id="email_<?= $row['id_jadwal'] ?>" name="email" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($peserta_login['email'] ?? ''); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label-custom">Jurusan / Program Studi</label>
                                                            <input type="text" id="jurusan_<?= $row['id_jadwal'] ?>" name="jurusan" class="form-control-custom"
                                                                   value="<?= (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? '' : htmlspecialchars($peserta_login['jurusan'] ?? ''); ?>" required>
                                                        </div>
                                                    </div>

                                                    <button type="submit" name="submit_pendaftaran" class="btn-konfirmasi">
                                                        <i class="bi bi-file-earmark-check"></i> Konfirmasi & Daftar Seminar
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="td-empty">
                                        <i class="bi bi-calendar-x"></i>
                                        <div>Belum ada jadwal seminar aktif</div>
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

<!-- MODAL MANIFES TIKET -->
<div class="modal fade modal-manifes" id="modalManifes" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header-dark">
                <h5 class="modal-title"><i class="bi bi-card-checklist"></i> Data Riwayat Manifes Pendaftaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-4">Berikut adalah daftar lengkap peserta yang telah mengisi formulir mandiri.</p>

                <?php if (!empty($data_riwayat)): ?>
                    <div class="accordion accordion-tiket" id="accordionTiket">
                        <?php
                        $no = 1;
                        foreach($data_riwayat as $riwayat):
                            $id_acc = "ticket_" . $riwayat['id_pendaftaran'];
                        ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#<?= $id_acc ?>"
                                        aria-expanded="false">
                                    <span class="badge-no">#<?= $no++ ?></span>
                                    <span class="nama-peserta-acc"><?= htmlspecialchars($riwayat['nama_peserta']) ?></span>
                                    <span class="judul-seminar-acc">— <?= htmlspecialchars($riwayat['judul_seminar']) ?></span>
                                </button>
                            </h2>
                            <div id="<?= $id_acc ?>" class="accordion-collapse collapse" data-bs-parent="#accordionTiket">
                                <div class="accordion-body p-4">

                                    <div class="ticket-box">
                                        <div class="ticket-badge-status">
                                            <i class="bi bi-check-circle-fill"></i> TERDAFTAR
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6" style="border-right: 1px solid #f1f5f9;">
                                                <div class="tiket-section-title blue">
                                                    <i class="bi bi-person-bounding-box"></i> Data Diri Pengguna
                                                </div>
                                                <table class="tiket-table">
                                                    <tr><td>NIM</td><td>: <?= htmlspecialchars($riwayat['nim_peserta']) ?></td></tr>
                                                    <tr><td>Nama Lengkap</td><td>: <?= htmlspecialchars($riwayat['nama_peserta']) ?></td></tr>
                                                    <tr><td>Gender</td><td>: <?= htmlspecialchars($riwayat['jenis_kelamin']) ?></td></tr>
                                                    <tr><td>Prodi/Jurusan</td><td>: <?= htmlspecialchars($riwayat['jurusan']) ?></td></tr>
                                                    <tr><td>Kontak WA</td><td>: <?= htmlspecialchars($riwayat['no_hp']) ?></td></tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6 ps-md-4 mt-3 mt-md-0">
                                                <div class="tiket-section-title amber">
                                                    <i class="bi bi-easel2-fill"></i> Atribut Seminar
                                                </div>
                                                <div style="font-size:13.5px; font-weight:700; color:#1e293b; margin-bottom:8px; text-transform:capitalize;">
                                                    <?= htmlspecialchars($riwayat['judul_seminar']) ?>
                                                </div>
                                                <table class="tiket-table">
                                                    <tr><td>Pemateri</td><td>: <?= htmlspecialchars($riwayat['nama_pemateri']) ?></td></tr>
                                                    <tr><td>Waktu</td><td>: <?= date('d M Y', strtotime($riwayat['tgl_seminar'])) ?></td></tr>
                                                    <tr><td>Jam</td><td>: <?= date('H:i', strtotime($riwayat['jam_mulai'])) ?> - <?= date('H:i', strtotime($riwayat['jam_selesai'])) ?> WITA</td></tr>
                                                    <tr><td>Tempat</td><td>: <span class="badge-terdaftar"><?= htmlspecialchars($riwayat['ruangan']) ?></span></td></tr>
                                                </table>
                                            </div>
                                        </div>

                                        <div class="tiket-footer">
                                            Registrasi masuk pada: <?= date('d/m/Y H:i', strtotime($riwayat['tgl_daftar_seminar'])) ?> WITA
                                        </div>
                                    </div>

                                    <!-- Tombol Edit & Batalkan -->
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn-tiket-edit"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditPendaftaran_<?= $riwayat['id_pendaftaran'] ?>"
                                                data-bs-dismiss="modal">
                                            <i class="bi bi-pencil-fill"></i> Edit
                                        </button>
                                        <a href="batalkan_pendaftaran.php?id=<?= $riwayat['id_pendaftaran']; ?>"
                                           class="btn-tiket-hapus"
                                           onclick="return confirm('Apakah Anda yakin ingin membatalkan pendaftaran ini?')">
                                            <i class="bi bi-x-circle"></i> Batalkan
                                        </a>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="manifes-empty">
                        <i class="bi bi-ticket-detailed"></i>
                        <div>Belum ada manifes pendaftaran seminar saat ini.</div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer-dark">
                <button type="button" class="btn-tutup" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT PENDAFTARAN (untuk setiap riwayat) -->
<?php foreach($data_riwayat as $riwayat): ?>
<div class="modal fade" id="modalEditPendaftaran_<?= $riwayat['id_pendaftaran'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none; border-radius:16px; overflow:hidden; box-shadow:0 24px 64px rgba(0,0,0,.18);">
            <div class="modal-header-warning">
                <h5 class="modal-title"><i class="bi bi-pencil-fill"></i> Edit Pendaftaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_pendaftaran" value="<?= $riwayat['id_pendaftaran'] ?>">
                    <input type="hidden" name="id_peserta" value="<?= $riwayat['id_peserta'] ?>">

                    <!-- Ganti Seminar -->
                    <div class="mb-3">
                        <label class="form-label-custom"><i class="bi bi-calendar3" style="color:#1d4ed8;"></i> Pilih Seminar</label>
                        <select name="id_jadwal_baru" class="form-select" style="border-radius:8px; font-size:13.5px;" required>
                            <?php foreach($semua_jadwal as $j): ?>
                                <option value="<?= $j['id_jadwal'] ?>" <?= ($j['id_jadwal'] == $riwayat['id_jadwal']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($j['judul_seminar']) ?> — <?= date('d M Y', strtotime($j['tanggal'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <hr class="divider-edit">
                    <div class="edit-biodata-label">
                        <i class="bi bi-person-fill"></i> Edit Biodata Peserta
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-custom">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control-custom" value="<?= htmlspecialchars($riwayat['nama_peserta']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Jenis Kelamin</label>
                            <input type="text" name="jenis_kelamin" class="form-control-custom" value="<?= htmlspecialchars($riwayat['jenis_kelamin']) ?>" placeholder="Laki-laki / Perempuan" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Nomor HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control-custom" value="<?= htmlspecialchars($riwayat['no_hp']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Email Aktif</label>
                            <input type="email" name="email" class="form-control-custom" value="<?= htmlspecialchars($riwayat['email']) ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label-custom">Jurusan / Program Studi</label>
                            <input type="text" name="jurusan" class="form-control-custom" value="<?= htmlspecialchars($riwayat['jurusan']) ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer-custom">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Batal
                    </button>
                    <button type="submit" name="submit_edit_pendaftaran" class="btn-modal-submit-warning">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function isiBiodataOtomatis(idJadwal) {
    var selectElement = document.getElementById('select_peserta_' + idJadwal);
    if (!selectElement) return; 
    var selectedOption = selectElement.options[selectElement.selectedIndex];
    if (selectedOption.value !== "") {
        document.getElementById('nim_' + idJadwal).value     = selectedOption.getAttribute('data-nim');
        document.getElementById('nama_' + idJadwal).value    = selectedOption.getAttribute('data-nama');
        document.getElementById('jk_' + idJadwal).value      = selectedOption.getAttribute('data-jk');
        document.getElementById('hp_' + idJadwal).value      = selectedOption.getAttribute('data-hp');
        document.getElementById('email_' + idJadwal).value   = selectedOption.getAttribute('data-email');
        document.getElementById('jurusan_' + idJadwal).value = selectedOption.getAttribute('data-jurusan');
    }
}
</script>
</body>
</html>