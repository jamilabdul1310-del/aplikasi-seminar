<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman: Jika belum login, tendang balik
if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

// Cek apakah ada parameter 'id' yang dikirim melalui URL
if (isset($_GET['id'])) {
    $id_peserta = $_GET['id'];

    // SQL untuk menghapus data berdasarkan ID peserta
    $stmt = $conn->prepare("DELETE FROM tb_peserta WHERE id_peserta = ?");
    $stmt->bind_param("i", $id_peserta);

    if ($stmt->execute()) {
        // Jika berhasil terhapus di database, kembali ke peserta.php dengan status sukses
        header("Location: peserta.php?status=terhapus");
        exit;
    } else {
        header("Location: peserta.php?status=gagal_hapus");
        exit;
    }
    $stmt->close();
} else {
    // Jika tidak ada ID yang dipilih, langsung kembalikan ke halaman utama
    header("Location: peserta.php");
    exit;
}
?>