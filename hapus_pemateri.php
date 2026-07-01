<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['nim'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id_pemateri = $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM tb_pemateri WHERE id_pemateri = ?");
    $stmt->bind_param("i", $id_pemateri);

    if ($stmt->execute()) {
        header("Location: pemateri.php?status=terhapus");
        exit;
    } else {
        header("Location: pemateri.php?status=gagal");
        exit;
    }
    $stmt->close();
} else {
    header("Location: pemateri.php");
    exit;
}
?>