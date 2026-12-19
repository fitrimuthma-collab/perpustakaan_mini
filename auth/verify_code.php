<?php
session_start();
require '../config/db.php';

// Cek apakah ada parameter email di URL
if (!isset($_GET['email'])) {
    header("Location: forgot_password.php");
    exit;
}

$email = $_GET['email'];

if (isset($_POST['reset_password'])) {
    $input_code = $_POST['reset_code'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $current_time = date('Y-m-d H:i:s');

    if ($new_password !== $confirm_password) {
        $error = "Konfirmasi password baru tidak cocok!";
    } else {
        // Cek validitas kode dan waktu expired di database
        $query = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email' AND reset_code = '$input_code' AND code_expire >= '$current_time'");
        
        if (mysqli_num_rows($query) > 0) {
            // Kode valid, enkripsi password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password dan kosongkan kembali kode reset agar tidak bisa dipakai ulang
            $update = mysqli_query($conn, "UPDATE users SET password = '$hashed_password', reset_code = NULL, code_expire = NULL WHERE email = '$email'");
            
            if ($update) {
                // Hapus session testing OTP
                unset($_SESSION['test_otp']);
                echo "<script>alert('Password berhasil diubah! Silakan login dengan password baru.'); window.location='login.php';</script>";
            } else {
                $error = "Gagal memperbarui password.";
            }
        } else {
            $error = "Kode verifikasi salah atau sudah kedaluwarsa!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Verifikasi Kode - Perpustakaan Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="bg-light d-flex align-items-center vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="text-center mb-4">Reset Password</h4>
                        
                        <?php if(isset($_SESSION['test_otp'])): ?>
                            <div class="alert alert-warning text-center">
                                <strong>Mode Testing Localhost:</strong><br>
                                Kode OTP Anda adalah: <b class="fs-4"><?= $_SESSION['test_otp'] ?></b>
                            </div>
                        <?php endif; ?>
                        <?php if(isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="fw-bold">Kode Verifikasi 6-Digit</label>
                                <input type="text" name="reset_code" class="form-control text-center fs-4 letter-spacing-3" maxlength="6" required placeholder="------">
                            </div>
                            
                            <hr>

                            <div class="mb-3">
                                <label>Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="newPass" class="form-control" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('newPass', 'iconNew')">
                                        <i class="bi bi-eye" id="iconNew"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label>Konfirmasi Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="confPass" class="form-control" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confPass', 'iconConf')">
                                        <i class="bi bi-eye" id="iconConf"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" name="reset_password" class="btn btn-success w-100">Simpan Password Baru</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                passwordInput.type = "password";
                toggleIcon.classList.replace("bi-eye-slash", "bi-eye");
            }
        }
    </script>
</body>
</html>