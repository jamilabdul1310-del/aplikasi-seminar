<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id_pendaftaran = $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM tb_pendaftaran WHERE id_pendaftaran = ?");
    $stmt->bind_param("i", $id_pendaftaran);

    if ($stmt->execute()) {
        header("Location: pendaftaran.php?status=terbatalkan");
        exit;
    } else {
        header("Location: pendaftaran.php?status=gagal");
        exit;
    }
    $stmt->close();
} else {
    header("Location: pendaftaran.php");
    exit;
}
?>