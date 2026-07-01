<?php
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nim = trim($_POST['nim']);
    $nama = trim($_POST['nama']);
    $password = trim($_POST['password']); 
    $role = 'peserta'; // Otomatis diset sebagai peserta saat registrasi mandiri

    if (empty($nim) || empty($nama) || empty($password)) {
        header("Location: registrasi.php?pesan=gagal");
        exit;
    }

    // Pengecekan agar NIM tidak duplikat di tabel tb_users
    $cek_user = $conn->prepare("SELECT nim FROM tb_users WHERE nim = ?");
    $cek_user->bind_param("s", $nim);
    $cek_user->execute();
    $result = $cek_user->get_result();

    if ($result->num_rows > 0) {
        header("Location: registrasi.php?pesan=gagal");
        exit;
    } else {
        // Pada gambar password-mu belum terenkripsi (admin123), 
        // jadi di sini kita simpan teks biasa agar sama dengan data admin kamu.
        $stmt = $conn->prepare("INSERT INTO tb_users (nim, nama, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nim, $nama, $password, $role);

        if ($stmt->execute()) {
            $stmt->close();

            // Otomatis masukkan data ke tb_peserta juga
            // Kolom tambahan (jenis_kelamin, no_hp, email, jurusan, alamat)
            // diisi kosong dulu, bisa dilengkapi nanti lewat menu Edit di peserta.php
            $jk = '';
            $no_hp = '';
            $email = '';
            $jurusan = '';
            $alamat = '';

            $stmt2 = $conn->prepare("INSERT INTO tb_peserta (nim, nama, jenis_kelamin, no_hp, email, jurusan, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("sssssss", $nim, $nama, $jk, $no_hp, $email, $jurusan, $alamat);
            $stmt2->execute();
            $stmt2->close();

            header("Location: login.php?pesan=registrasi_sukses");
            exit;
        } else {
            header("Location: registrasi.php?pesan=gagal");
            exit;
        }
    }
    $cek_user->close();
} else {
    header("Location: registrasi.php");
    exit;
}
?>