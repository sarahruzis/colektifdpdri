<?php
session_start();
require_once "../include/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: daftar_berkas_masuk.php");
  exit;
}

$berkas_id       = (int)($_POST['berkas_id'] ?? 0);
$tanggal_kembali = trim($_POST['tanggal_kembali'] ?? '');
$nama            = trim($_POST['nama'] ?? '');        // konsisten: 'nama'
$user_id         = $_SESSION['user_id'] ?? null;

// Validasi
if (!$berkas_id || $tanggal_kembali === '' || $nama === '') {
  $_SESSION['error'] = "Data tidak lengkap (berkas_id/tanggal_kembali/nama).";
  header("Location: daftar_berkas_masuk.php");
  exit;
}

// Normalisasi format datetime-local HTML5 -> 'Y-m-d H:i:s'
$waktuMasuk = date('Y-m-d H:i:s', strtotime($tanggal_kembali));

// Ambil urutan terakhir
$sqlMax = "SELECT COALESCE(MAX(urutan),0) FROM status_berkas WHERE berkas_id = ?";
$stmt = mysqli_prepare($koneksi, $sqlMax);
mysqli_stmt_bind_param($stmt, "i", $berkas_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $maxUrutan);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$nextUrutan = (int)$maxUrutan + 1;

// Insert event 'masuk'
$sql = "INSERT INTO status_berkas
          (berkas_id, tahap, urutan, waktu, nama, dibuat_oleh)
        VALUES (?, 'masuk', ?, ?, ?, ?)";
$stmt2 = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt2, "isssi", $berkas_id, $nextUrutan, $waktuMasuk, $nama, $user_id);
$ok = mysqli_stmt_execute($stmt2);
$err = mysqli_error($koneksi);
mysqli_stmt_close($stmt2);

if ($ok) {
  $_SESSION['success'] = "Berkas ditandai KEMBALI (masuk).";
} else {
  $_SESSION['error'] = "Gagal menyimpan status kembali: " . htmlspecialchars($err);
}
header("Location: daftar_berkas_masuk.php");