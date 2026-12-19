<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) exit("Akses ditolak.");

$user_id = $_SESSION['user_id'];
$borrow_id = (int)$_GET['id'];

// Cek izin akses: Harus disetujui, belum expired, dan milik user ini
$query = mysqli_query($conn, "SELECT b.*, bk.file_pdf FROM borrowings b 
                               JOIN books bk ON b.book_id = bk.id 
                               WHERE b.id = '$borrow_id' AND b.user_id = '$user_id' 
                               AND b.is_approved = 1 AND b.status = 'dipinjam'");

if (mysqli_num_rows($query) === 0) exit("Akses tidak valid atau masa pinjam habis.");

$data = mysqli_fetch_assoc($query);
$now = new DateTime();
$expiry = new DateTime($data['expiry_date']);

if ($now > $expiry) exit("Masa pinjam 5 hari sudah berakhir.");

$file_path = "../storage/pdf/" . $data['file_pdf'];

if (!file_exists($file_path)) exit("File tidak ditemukan di server.");

// Kirim header agar browser tahu ini adalah PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="book.pdf"');
header('Content-Transfer-Encoding: binary');
header('Accept-Ranges: bytes');

// Baca file dan tampilkan
readfile($file_path);
?>