<?php
// Pengaturan Database
$host     = "localhost";
$user     = "root";     
$password = "";         
$database = "db_toko_online"; 

// Membuat Koneksi
$koneksi = mysqli_connect($host, $user, $password, $database);

// Cek Koneksi
if (!$koneksi) {
    header('Content-Type: application/json');
    die(json_encode([
        "status" => "error", 
        "message" => "Koneksi ke database gagal: " . mysqli_connect_error()
    ]));
}
?>