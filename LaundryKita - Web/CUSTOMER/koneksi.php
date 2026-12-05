<?php
// koneksi.php - koneksi PHP ke MySQL menggunakan mysqli
// Database: laundrykita (import database/schema.sql lewat phpMyAdmin)
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'laundrykita';

// Membuka koneksi ke server MySQL
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Periksa apakah koneksi berhasil
if (!$koneksi) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

// Pastikan karakter (emoji, aksara, dll.) tersimpan dengan benar
mysqli_set_charset($koneksi, 'utf8mb4');
