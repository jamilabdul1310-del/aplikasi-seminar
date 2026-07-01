<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman: Hanya Admin yang boleh melihat halaman ini
if (!isset($_SESSION['nim']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil ID Jadwal dari URL
$id_jadwal = isset($_GET['id_jadwal']) ? (int)$_GET['id_jadwal'] : 0;

// Ambil informasi detail seminar untuk judul halaman
$query_seminar = $conn->prepare("SELECT judul_seminar, tanggal FROM tb_jadwal WHERE id_jadwal = ?");
$query_seminar->bind_param("i", $id_jadwal);
$query_seminar->execute();
$detail_seminar = $query_seminar->get_result()->fetch_assoc();
$query_seminar->close();

// Jika jadwal tidak ditemukan, kembalikan ke halaman laporan
if (!$detail_seminar) {
    header("Location: laporan.php");
    exit;
}

// Query mengambil seluruh inputan evaluasi dari peserta untuk jadwal ini
// Mengubah p.nama_peserta menjadi p.nama AS nama_peserta agar sesuai dengan database Anda
$query_evaluasi = "SELECT e.*, p.nama AS nama_peserta 
                   FROM tb_evaluasi e 
                   LEFT JOIN tb_peserta p ON e.id_peserta = p.id_peserta 
                   WHERE e.id_jadwal = ? 
                   ORDER BY e.id_evaluasi DESC";

$stmt = $conn->prepare($query_evaluasi);
$stmt->bind_param("i", $id_jadwal);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Umpan Balik Peserta - SiSeminar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card-custom { background-color: #ffffff; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            
            <div class="mb-4">
                <a href="laporan.php" class="btn btn-sm btn-white bg-white shadow-sm rounded-3 fw-bold text-secondary px-3 py-2">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pusat Laporan
                </a>
            </div>

            <div class="card-custom p-4 mb-4 border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white p-3 rounded-3 me-3">
                        <i class="bi bi-journal-text fs-3"></i>
                    </div>
                    <div>
                        <span class="badge bg-primary-subtle text-primary mb-1 fw-bold">Log Evaluasi Admin</span>
                        <h4 class="fw-bold text-dark mb-1 text-capitalize"><?= htmlspecialchars($detail_seminar['judul_seminar']) ?></h4>
                        <small class="text-muted"><i class="bi bi-calendar-event me-1"></i>Tanggal Pelaksanaan: <?= date('d M Y', strtotime($detail_seminar['tanggal'])) ?></small>
                    </div>
                </div>
            </div>

            <div class="card-custom p-4 border-0">
                <h5 class="fw-bold text-dark mb-4"><i class="bi bi-people-fill text-secondary me-2"></i>Daftar Penilaian & Kesan Peserta</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th>Nama Peserta</th>
                                <th class="text-center" style="width: 150px;">Rating</th>
                                <th class="text-center" style="width: 180px;">Rekomendasi Kembali</th>
                                <th>Kesan & Pesan Umpan Balik</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="text-muted fw-semibold"><?= $no++ ?></span></td>
                                        <td>
                                            <strong class="text-dark">
                                                <?= htmlspecialchars($row['nama_peserta'] ?? 'Anonim / Peserta Luar') ?>
                                            </strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning text-dark fw-bold rounded-2">
                                                ⭐ <?= $row['rating'] ?>.0 / 5.0
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if(strtolower($row['rekomendasi']) == 'ya' || strtolower($row['rekomendasi']) == 'ya, sangat perlu'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Ya, Perlu</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">Tidak / Cari Tema Lain</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <p class="mb-0 text-secondary italic small">"<?= htmlspecialchars($row['kesan']) ?>"</p>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="bi bi-chat-left-dots fs-2 d-block mb-2 text-black-50"></i>
                                        Belum ada peserta yang mengisi kuesioner evaluasi untuk agenda seminar ini.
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $stmt->close(); ?>