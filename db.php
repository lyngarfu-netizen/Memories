<?php
$host = "localhost";
$user = "root";
$pass = ""; // Kosongkan jika guna default XAMPP
$dbname = "gallery_db";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Penyambungan Gagal: " . $conn->connect_error);
}
?>