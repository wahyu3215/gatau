<?php
session_start();

// Ganti ini sesuai yang kamu mau (simple auth lokal)
$valid_user = "admin";
$valid_pass = "12345";

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if ($username === $valid_user && $password === $valid_pass) {
    $_SESSION['logged_in'] = true;
    $_SESSION['username'] = $username;
    header("Location: create.php");
    exit;
} else {
    // Bila mau tampilkan pesan di halaman login.html, ganti jadi redirect + query param
    echo "<p>Login gagal. <a href='login.html'>Kembali</a></p>";
}