<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['borrow_id']) && isset($_GET['book_id'])) {
    $borrow_id = $_GET['borrow_id'];
    $book_id = $_GET['book_id'];
    $tanggal_kembali = date('Y-m-d');

    // 1. Update status di tabel peminjaman
    $update_borrow = mysqli_query($conn, "UPDATE borrowings SET status = 'dikembalikan', tanggal_kembali = '$tanggal_kembali' WHERE id = '$borrow_id'");

    // 2. Kembalikan stok buku (+1)
    if ($update_borrow) {
        $get_stok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stok FROM books WHERE id = '$book_id'"));
        $new_stok = $get_stok['stok'] + 1;
        
        // Update stok dan pastikan status buku menjadi 'tersedia' jika sebelumnya habis
        mysqli_query($conn, "UPDATE books SET stok = '$new_stok', status = 'tersedia' WHERE id = '$book_id'");
        
        echo "<script>alert('Buku berhasil dikembalikan! Stok bertambah.'); window.location='manage_loans.php';</script>";
    } else {
        echo "<script>alert('Gagal memproses pengembalian.'); window.location='manage_loans.php';</script>";
    }
} else {
    header("Location: manage_loans.php");
}
?>