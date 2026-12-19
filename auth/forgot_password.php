<?php
// Mencegah error session active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

if (isset($_POST['send_code'])) {
    $email = trim($_POST['email']);
    
    // Cek apakah email terdaftar beserta status verifikasinya
    $query = mysqli_query($conn, "SELECT id, nama_lengkap, is_verified FROM users WHERE email = '$email'");
    
    if (mysqli_num_rows($query) > 0) {
        $user = mysqli_fetch_assoc($query);
        
        // Pengecekan: Tolak jika email belum terverifikasi
        if (isset($user['is_verified']) && $user['is_verified'] == 0) {
            $error = "Akses Ditolak! Email ini belum berstatus 'Terverifikasi'. Silakan login dan verifikasi email Anda di halaman profil terlebih dahulu.";
        } else {
            // Generate 6 digit angka acak
            $reset_code = rand(100000, 999999);
            // Set waktu kedaluwarsa (15 menit dari sekarang)
            $expire_time = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Update database dengan kode dan waktu expired
            $update = mysqli_query($conn, "UPDATE users SET reset_code = '$reset_code', code_expire = '$expire_time' WHERE email = '$email'");
            
            if ($update) {
                // Karena ini untuk localhost, kita lempar kodenya lewat session untuk simulasi testing
                $_SESSION['test_otp'] = $reset_code; 
                
                echo "<script>alert('Kode reset telah dikirim ke email Anda!'); window.location='verify_code.php?email=$email';</script>";
            } else {
                $error = "Gagal memproses permintaan.";
            }
        }
    } else {
        $error = "Alamat email tidak ditemukan dalam sistem kami.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #0d6efd;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* Latar belakang gambar perpustakaan dari Unsplash */
            background: url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') no-repeat center center fixed;
            background-size: cover;
        }
        /* Efek dark overlay dan blur untuk background */
        .bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.65); /* Tingkat kegelapan */
            backdrop-filter: blur(8px); /* Tingkat blur */
            z-index: -1;
        }
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3); /* Shadow ditebalkan menyesuaikan background gelap */
            max-width: 900px;
            width: 100%;
            display: flex;
        }
        /* Bagian Kiri: Visual */
        .login-info {
            background: linear-gradient(135deg, var(--primary-color), #0046af);
            color: white;
            padding: 40px;
            width: 45%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        /* Bagian Kanan: Form */
        .login-form {
            padding: 50px 40px;
            width: 55%;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.1);
        }
        .btn-login {
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }
        @media (max-width: 768px) {
            .login-info { display: none; }
            .login-form { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="bg-overlay"></div>

    <div class="login-container">
        <div class="login-card">
            
            <div class="login-info text-center">
                <i class="bi bi-shield-lock display-1 mb-4"></i>
                <h2 class="fw-bold">Lupa Password?</h2>
                <p class="opacity-75">Tenang saja, kami akan membantu memulihkan aksesmu. Masukkan email yang terdaftar dan ikuti langkah selanjutnya.</p>
                <div class="mt-4 pt-4 border-top border-white border-opacity-25">
                    <small>Sudah ingat password Anda?</small><br>
                    <a href="login.php" class="btn btn-outline-light rounded-pill px-4 mt-2">Kembali ke Login</a>
                </div>
            </div>

            <div class="login-form">
                <div class="d-flex align-items-center mb-4 d-md-none">
                    <i class="bi bi-book-half text-primary fs-2 me-2"></i>
                    <span class="fw-bold fs-4">PerpusMini</span>
                </div>
                
                <h3 class="fw-bold text-dark mb-1">Pulihkan Akun</h3>
                <p class="text-muted mb-4">Kami akan mengirimkan 6-digit kode verifikasi ke email Anda.</p>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle-fill me-2"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Alamat Email</label>
                        <input type="email" name="email" class="form-control" placeholder="contoh@email.com" required>
                    </div>

                    <button type="submit" name="send_code" class="btn btn-primary btn-login w-100 shadow-sm">
                        Kirim Kode <i class="bi bi-send ms-1"></i>
                    </button>
                    
                    <div class="mt-4 text-center d-md-none">
                        <small class="text-muted"><a href="login.php" class="text-decoration-none">Kembali ke halaman Login</a></small>
                    </div>
                </form>
            </div>

        </div>
    </div>

</body>
</html>