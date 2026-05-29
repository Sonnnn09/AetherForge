<?php

$host     = "localhost"; 
$username = "root";
$password = "root";           
$database = "aetherforge";
$port    = 3306;

$conn = mysqli_connect($host, $username, $password, $database, $port);

// Cek koneksi
if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// Set charset ke utf8mb4
mysqli_set_charset($conn, "utf8mb4");

?>