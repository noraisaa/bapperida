<?php
$conn = mysqli_connect("localhost", "root", "", "bapperida");

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>