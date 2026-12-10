<?php

// koneksi database
$host = "localhost";
$port = "5432";
$dbname = "db_sekilasrv_web";
$user = "postgres";
$password = "aditya";

// menghubungkan database
try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

?>