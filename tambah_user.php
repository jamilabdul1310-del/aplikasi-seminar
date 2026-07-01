<?php
session_start();
require 'koneksi.php';

// Jika ingin membatasi hanya Admin yang bisa menambah user, aktifkan kode di bawah ini:
/*
if (!isset($_SESSION['nim']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
*/

$error = '';
$sukses = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    // Validasi Error Handling: Cek apakah ada form yang kosong[cite: 1]
    if (empty($nim) || empty($nama) || empty($password) || empty($role)) {
        $error = "Semua kolom wajib diisi!";
    } else {
        // Validasi Error Handling: Cek apakah NIM sudah terdaftar sebelumnya[cite: 1]
        $stmt_cek = $conn->prepare("SELECT nim FROM tb_users WHERE nim = ?");
        $stmt_cek->bind_param("s", $nim);
        $stmt_cek->execute();
        $result_cek = $stmt_cek->get_result();

        if ($result_cek->num_rows > 0) {
            $error = "NIM sudah terdaftar dalam sistem! Gunakan NIM lain.";
        } else {
            // Insert data ke database (Menggunakan teks biasa agar sinkron dengan login sebelumnya)
            $stmt_insert = $conn->prepare("INSERT INTO tb_users (nim, nama, password, role) VALUES (?, ?, ?, ?)");
            $stmt_insert->bind_param("ssss", $nim, $nama, $password, $role);

            if ($stmt_insert->execute()) {
                $sukses = "Pengguna baru dengan NIM <strong>$nim</strong> berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan pengguna baru.";
            }
            $stmt_insert->close();
        }
        $stmt_cek->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna Baru - Sistem Seminar</title>
    <!-- UI Rapi & Konsisten menggunakan Bootstrap[cite: 1] -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <!-- Desain Card dengan shadow-lg dan rounded-4 agar visualnya menarik bagi asisten praktikum[cite: 1] -->
                <div class="card shadow-lg rounded-4 border-0">
                    <div class="card-body p-5">
                        <h3 class="fw-bold text-primary mb-4 text-center">Tambah Pengguna Baru</h3>
                        
                        <!-- Notifikasi Validasi Error / Sukses[cite: 1] -->
                        <?php if($error): ?>
                            <div class="alert alert-danger rounded-3"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <?php if($sukses): ?>
                            <div class="alert alert-success rounded-3"><?= $sukses ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">NIM / Username</label>
                                <input type="text" name="nim" class="form-control rounded-3" placeholder="Contoh: 60900124001" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Password</label>
                                <input type="password" name="password" class="form-control rounded-3" placeholder="Masukkan password baru" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Hak Akses (Role)</label>
                                <select name="role" class="form-select rounded-3" required>
                                    <option value="" disabled selected>-- Pilih Role --</option>
                                    <option value="peserta">Peserta</option>
                                    <option value="pemateri">Pemateri</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary rounded-4 py-2 fw-bold">Daftarkan Pengguna</button>
                                <a href="login.php" class="btn btn-outline-secondary rounded-4 py-2">Kembali ke Login</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>