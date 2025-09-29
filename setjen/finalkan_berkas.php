<?php
session_start();
require_once "../include/koneksi.php";

$berkas_id = (int)($_GET['id'] ?? 0);
$user_id   = $_SESSION['user_id'] ?? null;
if (!$berkas_id) { header("Location: daftar_berkas_masuk.php"); exit; }

// Pastikan belum final
$cek = mysqli_query($koneksi, "SELECT 1 FROM status_berkas WHERE berkas_id=$berkas_id AND tahap='final' LIMIT 1");
if (mysqli_num_rows($cek) === 0) {
  $stmt = mysqli_prepare($koneksi, "INSERT INTO status_berkas (berkas_id, tahap, urutan, waktu, dibuat_oleh) VALUES (?, 'final', 0, NOW(), ?)");
  mysqli_stmt_bind_param($stmt, "ii", $berkas_id, $user_id);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  $_SESSION['success'] = $ok ? "Berkas difinalkan." : "Gagal memfinalkan berkas.";
}
header("Location: daftar_berkas_masuk.php");
