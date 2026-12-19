<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['id'])) {
    $book_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    $tanggal_pinjam = date('Y-m-d');

    // Cek apakah buku benar-benar ada di dalam database
    $check_book = mysqli_query($conn, "SELECT id FROM books WHERE id = '$book_id'");
    
    if (mysqli_num_rows($check_book) > 0) {
        
        // Langsung catat ke tabel peminjaman tanpa mengurangi stok
        $insert_borrow = mysqli_query($conn, "INSERT INTO borrowings (user_id, book_id, tanggal_pinjam, status) VALUES ('$user_id', '$book_id', '$tanggal_pinjam', 'dipinjam')");
        
        if ($insert_borrow) {
            // Redirect pengguna ke halaman Buku Saya agar mereka bisa melihat status "Menunggu Persetujuan Admin"
            echo "<script>alert('Permintaan peminjaman berhasil dikirim! Menunggu persetujuan admin.'); window.location='my_books.php';</script>";
        } else {
            echo "<script>alert('Gagal memproses peminjaman.'); window.location='dashboard.php';</script>";
        }
        
    } else {
        echo "<script>alert('Maaf, buku tidak ditemukan di sistem kami.'); window.location='dashboard.php';</script>";
    }
} else {
    header("Location: dashboard.php");
}
?>