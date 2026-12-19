<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

// Proteksi halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data pengguna saat ini
$query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($query);

$nama_tampil = !empty($user_data['nama_lengkap']) ? $user_data['nama_lengkap'] : $user_data['username'];
$inisial = strtoupper(substr($nama_tampil, 0, 1));
$is_verified = (isset($user_data['is_verified']) && $user_data['is_verified'] == 1);

// --- PROSES KIRIM PESAN BANTUAN ---
if (isset($_POST['kirim_bantuan'])) {
    $subjek = mysqli_real_escape_string($conn, $_POST['subjek']);
    $pesan = mysqli_real_escape_string($conn, $_POST['pesan']);
    $tgl = date('Y-m-d H:i:s');
    
    $query_bantuan = "INSERT INTO messages (user_id, subjek, pesan, tanggal, status) 
                      VALUES ('$user_id', '$subjek', '$pesan', '$tgl', 'belum dibaca')";
    if (mysqli_query($conn, $query_bantuan)) {
        $msg_success = "Pesan berhasil dikirim! Admin kami akan segera meninjaunya.";
    } else {
        $msg_error = "Gagal mengirim pesan: " . mysqli_error($conn);
    }
}

// --- 1. PROSES KIRIM KODE VERIFIKASI ---
if (isset($_POST['send_verification'])) {
    $otp = rand(100000, 999999);
    $expire_time = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    mysqli_query($conn, "UPDATE users SET reset_code = '$otp', code_expire = '$expire_time' WHERE id = '$user_id'");
    
    $_SESSION['verify_mode'] = true;
    $_SESSION['test_otp'] = $otp; 
    $success = "Kode verifikasi 6-digit telah dikirim ke email Anda!";
}

// --- 2. PROSES CEK KODE VERIFIKASI ---
if (isset($_POST['submit_verification'])) {
    $input_code = trim($_POST['verification_code']);
    $current_time = date('Y-m-d H:i:s');
    $check_otp = mysqli_query($conn, "SELECT id FROM users WHERE id = '$user_id' AND reset_code = '$input_code' AND code_expire >= '$current_time'");
    
    if (mysqli_num_rows($check_otp) > 0) {
        mysqli_query($conn, "UPDATE users SET is_verified = 1, reset_code = NULL, code_expire = NULL WHERE id = '$user_id'");
        unset($_SESSION['verify_mode']);
        unset($_SESSION['test_otp']);
        $success = "Email berhasil diverifikasi! Akun Anda kini sepenuhnya aman.";
        $is_verified = true;
        $user_data['is_verified'] = 1;
    } else {
        $error = "Kode verifikasi salah atau sudah kedaluwarsa!";
    }
}

// --- 3. BATALKAN VERIFIKASI ---
if (isset($_POST['cancel_verification'])) {
    unset($_SESSION['verify_mode']);
    unset($_SESSION['test_otp']);
}

// --- 4. PROSES UPLOAD FOTO PROFIL SECARA OTOMATIS ---
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    $file_name = $_FILES['foto_profil']['name'];
    $file_size = $_FILES['foto_profil']['size'];
    $file_tmp = $_FILES['foto_profil']['tmp_name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if (in_array($file_ext, $allowed_ext)) {
        if ($file_size <= 2000000) { 
            $new_file_name = "profil_" . $user_id . "_" . time() . "." . $file_ext;
            $upload_dir = '../assets/img/profiles/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                if (!empty($user_data['foto_profil']) && file_exists($upload_dir . $user_data['foto_profil'])) {
                    unlink($upload_dir . $user_data['foto_profil']);
                }
                
                mysqli_query($conn, "UPDATE users SET foto_profil = '$new_file_name' WHERE id = '$user_id'");
                $user_data['foto_profil'] = $new_file_name; 
                $success = "Foto profil berhasil diperbarui!";
            } else {
                $error = "Gagal mengunggah gambar ke server.";
            }
        } else {
            $error = "Ukuran gambar terlalu besar (Maksimal 2MB).";
        }
    } else {
        $error = "Format file tidak didukung (Hanya JPG, JPEG, PNG).";
    }
}

// --- 5. PROSES UPDATE AKUN (EMAIL & PASSWORD) ---
if (isset($_POST['update_account'])) {
    $pesan_sukses = [];
    $pesan_error = [];

    // Proses Update Email (Hanya jika belum diverifikasi)
    if (!$is_verified && isset($_POST['email'])) {
        $new_email = trim($_POST['email']);
        if ($new_email !== $user_data['email']) {
            // Pastikan email baru belum dipakai orang lain
            $cek_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$new_email' AND id != '$user_id'");
            if (mysqli_num_rows($cek_email) > 0) {
                $pesan_error[] = "Email <b>$new_email</b> sudah digunakan oleh akun lain!";
            } else {
                if (mysqli_query($conn, "UPDATE users SET email = '$new_email' WHERE id = '$user_id'")) {
                    $user_data['email'] = $new_email; // Update data lokal agar langsung tampil
                    $pesan_sukses[] = "Alamat email berhasil diperbarui.";
                } else {
                    $pesan_error[] = "Gagal memperbarui email.";
                }
            }
        }
    }

    // Proses Update Password
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($new_password)) {
        if ($new_password === $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            if (mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'")) {
                $pesan_sukses[] = "Password berhasil diperbarui.";
            } else {
                $pesan_error[] = "Terjadi kesalahan sistem saat memperbarui password.";
            }
        } else {
            $pesan_error[] = "Konfirmasi password baru tidak cocok!";
        }
    }

    // Gabungkan pesan jika ada
    if (!empty($pesan_sukses)) {
        $success = implode(" ", $pesan_sukses);
    }
    if (!empty($pesan_error)) {
        $error = implode(" ", $pesan_error);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* Penyesuaian agar footer selalu di bawah */
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; display: flex; flex-direction: column; min-height: 100vh; }
        .content-wrapper { flex: 1; }

        .navbar { box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .navbar-brand { font-weight: 800; color: #0d6efd !important; }
        .nav-link { font-weight: 500; color: #6c757d; transition: color 0.3s; }
        .nav-link.active, .nav-link:hover { color: #0d6efd !important; }
        .profile-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); background: white; overflow: hidden; }
        
        .avatar-wrapper { position: relative; display: inline-block; cursor: pointer; transition: transform 0.2s; }
        .avatar-wrapper:hover { transform: scale(1.05); }
        .avatar-wrapper:hover .avatar-img, .avatar-wrapper:hover .avatar-circle { opacity: 0.8; }
        .avatar-circle { width: 120px; height: 120px; background: linear-gradient(135deg, #0d6efd, #0046af); color: white; font-size: 3rem; font-weight: bold; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; box-shadow: 0 8px 20px rgba(13, 110, 253, 0.2); transition: 0.3s; }
        .avatar-img { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; box-shadow: 0 8px 20px rgba(0,0,0,0.1); border: 4px solid white; transition: 0.3s; }
        .camera-badge { position: absolute; bottom: 0; right: 0; background-color: #f8f9fa; color: #0d6efd; border-radius: 50%; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.15); font-size: 1.2rem; }

        .form-control { border-radius: 10px; padding: 10px 15px; }
        .input-group-text { background: white; border-radius: 0 10px 10px 0; cursor: pointer; }
        .form-control:disabled, .form-control[readonly] { background-color: #f8f9fa; opacity: 1; border-color: #e9ecef; }

        /* Style Footer Abu-abu Kegelapan */
        .user-footer { background-color: #212529; color: rgba(255, 255, 255, 0.5); font-size: 0.85rem; }
        .user-footer a { color: inherit; text-decoration: underline; }
        .user-footer a:hover { color: #fff; }
    </style>
</head>
<body>

<div class="content-wrapper">
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <i class="bi bi-book-half me-2"></i> Perpus<span class="text-dark">Mini</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-2"><a class="nav-link" href="dashboard.php"><i class="bi bi-grid me-1"></i> Etalase</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="my_books.php"><i class="bi bi-journal-check me-1"></i> Buku Saya</a></li>
                    
                    <li class="nav-item me-2">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#modalBantuan">
                            <i class="bi bi-headset me-1"></i> Bantuan
                        </a>
                    </li>
                    
                    <li class="nav-item me-3"><a class="nav-link active" href="profile.php"><i class="bi bi-person-circle me-1"></i> Profil</a></li>
                    <li class="nav-item"><a class="btn btn-danger btn-sm rounded-pill px-3" href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')"><i class="bi bi-box-arrow-right me-1"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        
        <?php if(isset($msg_success)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $msg_success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if(isset($msg_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $msg_error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row align-items-start">
            
            <div class="col-md-4 mb-4">
                <div class="profile-card text-center p-4">
                    
                    <form id="formFoto" method="POST" action="" enctype="multipart/form-data">
                        <label class="avatar-wrapper mb-3" for="uploadFoto" title="Klik untuk mengubah foto profil">
                            <?php if(!empty($user_data['foto_profil'])): ?>
                                <img src="../assets/img/profiles/<?= $user_data['foto_profil'] ?>" class="avatar-img" alt="Foto Profil">
                            <?php else: ?>
                                <div class="avatar-circle"><?= $inisial ?></div>
                            <?php endif; ?>
                            <div class="camera-badge"><i class="bi bi-camera-fill"></i></div>
                        </label>
                        <input type="file" name="foto_profil" id="uploadFoto" class="d-none" accept=".jpg, .jpeg, .png" onchange="document.getElementById('formFoto').submit();">
                    </form>

                    <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($nama_tampil) ?></h4>
                    <p class="text-muted mb-3"><i class="bi bi-person-badge me-1"></i> <?= !empty($user_data['nim']) ? htmlspecialchars($user_data['nim']) : 'NIM Belum Diatur' ?></p>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill mb-4">Pengguna</span>
                    
                    <hr class="text-muted opacity-25">
                    
                    <div class="text-start mt-4">
                        <div class="mb-3">
                            <small class="text-muted fw-bold">Nomor Induk Mahasiswa</small>
                            <p class="mb-0 text-dark"><?= htmlspecialchars($user_data['username']) ?></p>
                        </div>
                        <div>
                            <small class="text-muted fw-bold">Alamat Email</small>
                            <p class="mb-1 text-dark"><?= !empty($user_data['email']) ? htmlspecialchars($user_data['email']) : '-' ?></p>
                            <?php if($is_verified): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="bi bi-check-circle-fill me-1"></i> Terverifikasi</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark border border-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> Belum Diverifikasi</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="profile-card p-4 p-md-5 h-100">
                    <h4 class="fw-bold text-dark mb-1"><i class="bi bi-shield-lock me-2 text-primary"></i> Keamanan Akun</h4>
                    <p class="text-muted mb-4">Perbarui informasi email atau kata sandi Anda di sini untuk menjaga keamanan akun.</p>
                    
                    <?php if(isset($success)): ?>
                        <div class="alert alert-success d-flex align-items-center mb-4"><i class="bi bi-check-circle-fill me-2 fs-5"></i><div><?= $success ?></div></div>
                    <?php endif; ?>
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger d-flex align-items-center mb-4"><i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i><div><?= $error ?></div></div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['verify_mode'])): ?>
                        <div class="bg-light p-4 rounded-3 text-center mb-4 border">
                            <h5 class="fw-bold text-dark mb-2"><i class="bi bi-envelope-check me-2 text-primary"></i> Masukkan Kode Verifikasi</h5>
                            <p class="text-muted small mb-3">Kami telah mengirimkan OTP ke <b><?= htmlspecialchars($user_data['email']) ?></b>.</p>
                            <?php if(isset($_SESSION['test_otp'])): ?>
                                <div class="alert alert-warning text-center py-2 mb-3 small">
                                    <strong>Mode Testing:</strong> Kode OTP Anda adalah <b><?= $_SESSION['test_otp'] ?></b>
                                </div>
                            <?php endif; ?>
                            <form method="POST" class="d-inline-block text-start w-100" style="max-width: 250px;">
                                <div class="mb-3">
                                    <input type="text" name="verification_code" class="form-control text-center fs-4 py-2" maxlength="6" placeholder="------" required autofocus style="letter-spacing: 5px;">
                                </div>
                                <button type="submit" name="submit_verification" class="btn btn-success w-100 rounded-pill mb-2 fw-bold btn-sm">Verifikasi</button>
                                <button type="submit" name="cancel_verification" class="btn btn-outline-secondary w-100 rounded-pill btn-sm" formnovalidate>Batalkan</button>
                            </form>
                        </div>
                    <?php else: ?>
                        
                        <?php if(!$is_verified): ?>
                            <div class="alert alert-warning d-flex align-items-center justify-content-between py-2 px-3 mb-4 rounded-3 border-warning shadow-sm">
                                <div class="small text-dark"><i class="bi bi-exclamation-triangle-fill text-warning me-1 fs-6 align-middle"></i> Email belum diverifikasi.</div>
                                <form method="POST" class="m-0">
                                    <button type="submit" name="send_verification" class="btn btn-warning btn-sm rounded-pill fw-bold px-3 shadow-sm">Verifikasi</button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            
                            <h6 class="fw-bold mb-3 border-bottom pb-2">Informasi Kontak</h6>
                            <div class="mb-5">
                                <label class="form-label text-muted">Alamat Email</label>
                                <?php if($is_verified): ?>
                                    <input type="email" class="form-control text-muted fw-bold" value="<?= htmlspecialchars($user_data['email']) ?>" readonly>
                                    <div class="form-text small text-success"><i class="bi bi-shield-check me-1"></i>Email sudah terverifikasi dan tidak dapat diubah lagi.</div>
                                <?php else: ?>
                                    <input type="email" name="email" class="form-control fw-bold text-dark" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                                    <div class="form-text small text-muted">Catatan: Anda masih dapat memperbarui email sebelum melakukan verifikasi.</div>
                                <?php endif; ?>
                            </div>

                            <h6 class="fw-bold mb-3 border-bottom pb-2 mt-4">Kata Sandi Baru </h6>
                            <div class="mb-3">
                                <label class="form-label small text-muted">Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" id="new_pass" class="form-control" placeholder="Masukkan password baru">
                                    <span class="input-group-text" onclick="togglePass('new_pass', 'icon_new')"><i class="bi bi-eye text-muted" id="icon_new"></i></span>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small text-muted">Konfirmasi Password Baru</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" id="conf_pass" class="form-control" placeholder="Ulangi password baru">
                                    <span class="input-group-text" onclick="togglePass('conf_pass', 'icon_conf')"><i class="bi bi-eye text-muted" id="icon_conf"></i></span>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_account" class="btn btn-primary rounded-pill px-4 shadow-sm w-100 w-md-auto">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan
                            </button>
                        </form>
                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="modalBantuan" tabindex="-1" aria-labelledby="modalBantuanLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      
      <div class="modal-header bg-primary text-white rounded-top-4 border-0">
        <h5 class="modal-title fw-bold" id="modalBantuanLabel"><i class="bi bi-headset me-2"></i> Pusat Bantuan</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <form method="POST" action="">
          <div class="modal-body p-4">
              <p class="text-muted small mb-4">Punya kendala teknis, pertanyaan, atau saran buku baru? Kirimkan pesanmu di bawah ini, dan admin akan segera meresponsnya.</p>
              
              <div class="mb-3">
                  <label class="form-label fw-bold small text-dark">Topik / Subjek <span class="text-danger">*</span></label>
                  <input type="text" name="subjek" class="form-control" placeholder="Contoh: Buku tidak bisa dibuka" required>
              </div>
              
              <div class="mb-3">
                  <label class="form-label fw-bold small text-dark">Detail Pesan / Saran <span class="text-danger">*</span></label>
                  <textarea name="pesan" class="form-control" rows="5" placeholder="Ceritakan detail kendala atau saranmu di sini secara lengkap..." required></textarea>
              </div>
          </div>
          
          <div class="modal-footer border-top-0 bg-light rounded-bottom-4">
            <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Batal</button>
            <button type="submit" name="kirim_bantuan" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-send-fill me-2"></i> Kirim Pesan
            </button>
          </div>
      </form>
      
    </div>
  </div>
</div>

<footer class="user-footer py-4 border-top border-secondary">
    <div class="container text-start">
        <p class="mb-1 text-white-50">
            Anda masuk sebagai <a href="profile.php" class="text-white text-decoration-underline"><?= htmlspecialchars($nama_tampil) ?></a> 
            (<a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')">Log out</a>)
        </p>
        <p class="mb-1 text-secondary-50">Profil</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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