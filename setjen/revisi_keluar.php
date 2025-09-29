<?php
session_start();
require_once "../include/koneksi.php";
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: daftar_berkas_masuk.php"); exit; }

$berkas_id = (int)($_POST['berkas_id'] ?? 0);
$catatan   = trim($_POST['catatan_revisi'] ?? '');
$nama      = trim($_POST['nama'] ?? '');
$user_id   = $_SESSION['user_id'] ?? null;

if (!$berkas_id || $catatan === '' || $nama === '') {
  $_SESSION['error'] = "Data tidak lengkap.";
  header("Location: daftar_berkas_masuk.php"); exit;
}

// ambil urutan terakhir
$sqlMax = "SELECT COALESCE(MAX(urutan),0) FROM status_berkas WHERE berkas_id = ?";
$stmt = mysqli_prepare($koneksi, $sqlMax);
mysqli_stmt_bind_param($stmt, "i", $berkas_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $maxUrutan);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$nextUrutan = (int)$maxUrutan + 1;

// insert event keluar
$sql = "INSERT INTO status_berkas
        (berkas_id, tahap, urutan, waktu, catatan_revisi, nama, dibuat_oleh)
        VALUES (?, 'keluar', ?, NOW(), ?, ?, ?)";
$stmt2 = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt2, "iissi", $berkas_id, $nextUrutan, $catatan, $nama, $user_id);
$ok = mysqli_stmt_execute($stmt2);
mysqli_stmt_close($stmt2);

$_SESSION['success'] = $ok ? "Berkas ditandai sebagai REVISI (keluar)." : "Gagal menyimpan status revisi: " . mysqli_error($koneksi);
header("Location: daftar_berkas_masuk.php");
