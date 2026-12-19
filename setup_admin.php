<?php
require 'config/db.php';

// Data akun Admin yang akan dibuat
$nama_lengkap = 'Administrator Utama';
$nim = 'ADMIN001';
$email = 'admin@perpusmini.com';
$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Cek apakah akun dengan username 'admin' sudah pernah dibuat sebelumnya
$cek_admin = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");

if (mysqli_num_rows($cek_admin) > 0) {
    // Jika sudah ada, kita UPDATE saja datanya agar sesuai dengan kolom tabel terbaru
    $query = "UPDATE users SET 
                nama_lengkap = '$nama_lengkap', 
                nim = '$nim', 
                email = '$email', 
                password = '$hashed_password', 
                role = 'admin', 
                is_verified = 1 
              WHERE username = '$username'";
    $status = "diperbarui";
} else {
    // Jika belum ada, kita INSERT baru
    $query = "INSERT INTO users (nama_lengkap, nim, email, username, password, role, is_verified) 
              VALUES ('$nama_lengkap', '$nim', '$email', '$username', '$hashed_password', 'admin', 1)";
    $status = "dibuat";
}

// Eksekusi query
if (mysqli_query($conn, $query)) {
    echo "<div style='font-family: sans-serif; text-align: center; margin-top: 100px;'>";
    echo "<h2 style='color: #198754;'>✅ Akun Admin Berhasil $status!</h2>";
    echo "<p>Sekarang kamu bisa login menggunakan:</p>";
    echo "<p>Username / NIM : <b>$username</b> atau <b>$nim</b></p>";
    echo "<p>Password : <b>$password</b></p>";
    echo "<br><br>";
    echo "<a href='auth/login.php' style='padding: 10px 25px; background: #0d6efd; color: white; text-decoration: none; border-radius: 50px; font-weight: bold;'>Gas Login Sekarang</a>";
    echo "<p style='color: red; margin-top: 20px; font-size: 14px;'>Penting: Hapus file <b>setup_admin.php</b> ini setelah berhasil login!</p>";
    echo "</div>";
} else {
    echo "Gagal: " . mysqli_error($conn);
}
?>