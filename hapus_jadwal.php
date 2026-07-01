<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id_jadwal = $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM tb_jadwal WHERE id_jadwal = ?");
    $stmt->bind_param("i", $id_jadwal);

    if ($stmt->execute()) {
        header("Location: jadwal.php?status=terhapus");
        exit;
    } else {
        header("Location: jadwal.php?status=gagal");
        exit;
    }
    $stmt->close();
} else {
    header("Location: jadwal.php");
    exit;
}
?>