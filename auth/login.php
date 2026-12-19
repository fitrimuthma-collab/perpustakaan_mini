<?php
// Mencegah error session active jika db.php sudah menyalakannya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']); // Bisa menerima username atau NIM
    $password = $_POST['password'];

    // Cek apakah input cocok dengan kolom username atau nim
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' OR nim = '$username'");
    
    if (mysqli_num_rows($query) === 1) {
        $row = mysqli_fetch_assoc($query);
        // Verifikasi password hash
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            
            // Redirect berdasarkan role
            if ($row['role'] == 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../user/dashboard.php");
            }
            exit;
        } else {
            $error = "Password yang Anda masukkan salah!";
        }
    } else {
        $error = "NIM atau Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PerpusMini</title>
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
            box-shadow: 0 15px 40px rgba(0,0,0,0.3); 
            max-width: 900px;
            width: 100%;
            display: flex;
        }
        /* Bagian Kiri: Visual */
        .login-info {
            background: linear-gradient(135deg, var(--primary-color), #ff7ea5);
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
            box-shadow: 0 0 0 0.25rem rgba(255, 158, 181, 0.25);
            border-color: #ff9eb5;
        }
        .btn-login {
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 158, 181, 0.4);
        }
        .input-group-text {
            background: white;
            border-radius: 0 10px 10px 0;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .login-info { display: none; }
            .login-form { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="bg-overlay"></div>

    <a href="../index.php" class="back-btn">
        <i class="bi bi-arrow-left me-2"></i> Kembali ke Beranda
    </a>

    <div class="login-container">
        <div class="login-card">
            
            <div class="login-info text-center">
                <i class="bi bi-book-half display-1 mb-4"></i>
                <h2 class="fw-bold">Selamat Datang Kembali!</h2>
                <p class="opacity-75">Login untuk melanjutkan bacaanmu dan menjelajahi lebih banyak koleksi buku di Perpustakaan Mini.</p>
                <div class="mt-4 pt-4 border-top border-white border-opacity-25">
                    <small>Belum punya akun?</small><br>
                    <a href="register.php" class="btn btn-outline-light rounded-pill px-4 mt-2">Daftar Sekarang</a>
                </div>
            </div>

            <div class="login-form">
                <div class="d-flex align-items-center mb-4 d-md-none">
                    <i class="bi bi-book-half text-primary fs-2 me-2"></i>
                    <span class="fw-bold fs-4">PerpusMini</span>
                </div>
                
                <h3 class="fw-bold text-dark mb-1">Login</h3>
                <p class="text-muted mb-4">Silakan masukkan kredensial Anda untuk mengakses akun.</p>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle-fill me-2"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">NIM</label>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan NIM" required>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label small fw-bold mb-0">Password</label>
                            <a href="forgot_password.php" class="text-decoration-none small text-primary">Lupa Password?</a>
                        </div>
                        <div class="input-group mt-2">
                            <input type="password" name="password" id="pass" class="form-control" placeholder="Masukkan password" required>
                            <span class="input-group-text" onclick="togglePass('pass', 'iconPass')">
                                <i class="bi bi-eye text-muted" id="iconPass"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary btn-login w-100 shadow-sm mt-2">
                        Masuk <i class="bi bi-box-arrow-in-right ms-1"></i>
                    </button>
                    
                    <div class="mt-4 text-center d-md-none">
                        <small class="text-muted">Belum punya akun? <a href="register.php" class="text-decoration-none">Daftar di sini</a></small>
                    </div>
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