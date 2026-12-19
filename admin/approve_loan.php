<?php
require '../config/db.php';
session_start();

if ($_SESSION['role'] !== 'admin') exit;

$borrow_id = $_GET['id'];
$expiry = date('Y-m-d H:i:s', strtotime('+5 days'));

// Setuju, set tanggal expired, dan kurangi stok buku
$query = "UPDATE borrowings SET is_approved = 1, expiry_date = '$expiry' WHERE id = '$borrow_id'";

if (mysqli_query($conn, $query)) {
    header("Location: manage_loans.php?msg=disetujui");
}
?>