<?php
// Mencegah error session active jika db.php sudah menyalakannya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

if (isset($_POST['register'])) {
    $nama_lengkap = ucwords(strtolower(trim($_POST['nama_lengkap']))); 
    $nim = trim($_POST['nim']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $check_query = mysqli_query($conn, "SELECT * FROM users WHERE nim = '$nim' OR email = '$email'");
        if (mysqli_num_rows($check_query) > 0) {
            $error = "NIM atau Email sudah terdaftar!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (nama_lengkap, nim, email, username, password, role) 
                      VALUES ('$nama_lengkap', '$nim', '$email', '$nim', '$hashed_password', 'siswa')";
            
            if (mysqli_query($conn, $query)) {
                echo "<script>alert('Pendaftaran berhasil! Silakan login.'); window.location='login.php';</script>";
            } else {
                $error = "Terjadi kesalahan: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* OVERRIDE TEMA BOOTSTRAP: UBAH JADI PINK PASTEL LEMBUT */
        :root {
            --primary-color: #ff9eb5;
            --bs-primary: #ff9eb5;
            --bs-primary-rgb: 255, 158, 181;
        }
        .text-primary { color: #ff9eb5 !important; }
        .bg-primary { background-color: #ff9eb5 !important; }
        .btn-primary {
            background-color: #ff9eb5 !important;
            border-color: #ff9eb5 !important;
            color: white !important;
        }
        .btn-primary:hover, .btn-primary:active {
            background-color: #ff7ea5 !important;
            border-color: #ff7ea5 !important;
        }
        .btn-primary:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 158, 181, 0.5) !important;
        }
        .btn-outline-primary {
            color: #ff9eb5 !important;
            border-color: #ff9eb5 !important;
        }
        .btn-outline-primary:hover {
            background-color: #ff9eb5 !important;
            color: white !important;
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
        
        /* TOMBOL KEMBALI DI POJOK KIRI ATAS */
        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 10;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            background: rgba(0,0,0,0.3);
            padding: 8px 16px;
            border-radius: 50px;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.2);
            font-size: 0.9rem;
        }
        .back-btn:hover {
            background: rgba(0,0,0,0.6);
            color: white;
            transform: translateX(-3px);
        }

        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3); 
            max-width: 1000px;
            width: 100%;
            display: flex;
        }
        /* Sisi Kiri: Visual */
        .register-info {
            background: linear-gradient(135deg, var(--primary-color), #ff7ea5);
            color: white;
            padding: 40px;
            width: 40%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        /* Sisi Kanan: Form */
        .register-form {
            padding: 40px;
            width: 60%;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
        }
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 158, 181, 0.25);
            border-color: #ff9eb5;
        }
        .btn-register {
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 158, 181, 0.4);
        }
        .input-group-text {
            background: white;
            border-radius: 0 10px 10px 0;
            cursor: pointer;
        }
        @media (max-width: 850px) {
            .register-info { display: none; }
            .register-form { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="bg-overlay"></div>

    <a href="../index.php" class="back-btn">
        <i class="bi bi-arrow-left me-2"></i> Kembali ke Beranda
    </a>

    <div class="register-container">
        <div class="register-card">
            
            <div class="register-info text-center">
                <i class="bi bi-book-half display-1 mb-4"></i>
                <h2 class="fw-bold">Gabung Bersama Kami!</h2>
                <p class="opacity-75">Daftarkan dirimu untuk mengakses ribuan koleksi buku digital dan fisik di Perpustakaan Mini.</p>
                <div class="mt-4 pt-4 border-top border-white border-opacity-25">
                    <small>Sudah punya akun?</small><br>
                    <a href="login.php" class="btn btn-outline-light rounded-pill px-4 mt-2">Login Sekarang</a>
                </div>
            </div>

            <div class="register-form">
                <div class="d-flex align-items-center mb-4 d-lg-none">
                    <i class="bi bi-book-half text-primary fs-2 me-2"></i>
                    <span class="fw-bold fs-4">PerpusMini</span>
                </div>
                
                <h3 class="fw-bold text-dark mb-1">Pendaftaran Peserta</h3>
                <p class="text-muted mb-4">Lengkapi data diri untuk membuat akun baru.</p>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label small fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Input nama sesuai KTP/KTM" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">NIM</label>
                            <input type="text" name="nim" class="form-control" placeholder="Nomor Induk Mahasiswa" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Alamat Email</label>
                            <input type="email" name="email" class="form-control" placeholder="contoh@email.com" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="pass" class="form-control" placeholder="Buat sandi" required>
                                <span class="input-group-text" onclick="togglePass('pass', 'icon1')">
                                    <i class="bi bi-eye text-muted" id="icon1"></i>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="form-label small fw-bold">Konfirmasi Password</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="conf" class="form-control" placeholder="Ulangi sandi" required>
                                <span class="input-group-text" onclick="togglePass('conf', 'icon2')">
                                    <i class="bi bi-eye text-muted" id="icon2"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="register" class="btn btn-primary btn-register w-100 shadow-sm mb-3">
                        Daftar Akun <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    
                    <p class="text-center small text-muted">
                        Dengan mendaftar, Anda menyetujui <a href="#" class="text-decoration-none">Syarat & Ketentuan</a> kami.
                    </p>
                </form>
            </div>

        </div>
    </div>

    <script>
        function togglePass(id, iconId) {
            const input = document.getElementById(id);
            const icon = document.getElementById(iconId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                input.type = "password";
                icon.classList.replace("bi-eye-slash", "bi-eye");
            }
        }
    </script>
</body>
</html>