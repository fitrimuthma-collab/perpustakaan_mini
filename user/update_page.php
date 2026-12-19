<?php
session_start();
require '../config/db.php';

// Cek apakah request valid dari POST AJAX
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Akses Ditolak');
}

$user_id = $_SESSION['user_id'];
$borrow_id = (int)$_POST['borrow_id'];
$last_page = (int)$_POST['page'];

// Update progres halaman terakhir ke database
$query = "UPDATE borrowings SET last_page = '$last_page' WHERE id = '$borrow_id' AND user_id = '$user_id'";
if (mysqli_query($conn, $query)) {
    echo "OK";
} else {
    echo "ERROR";
}
?>