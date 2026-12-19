<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

// Proteksi halaman khusus Siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data nama user untuk ditampilkan di footer
$query_user = mysqli_query($conn, "SELECT nama_lengkap, username FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($query_user);
$nama_lengkap_user = !empty($user_data['nama_lengkap']) ? $user_data['nama_lengkap'] : $user_data['username'];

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

// Ambil data peminjaman, ditambah kolom borrow_id, is_approved, dan expiry_date
$query = "SELECT borrowings.id AS borrow_id, books.judul, books.penulis, 
          borrowings.tanggal_pinjam, borrowings.tanggal_kembali, borrowings.status, 
          borrowings.is_approved, borrowings.expiry_date 
          FROM borrowings 
          JOIN books ON borrowings.book_id = books.id 
          WHERE borrowings.user_id = '$user_id' 
          ORDER BY borrowings.tanggal_pinjam DESC, borrowings.status ASC";
$result = mysqli_query($conn, $query);

$now = new DateTime(); // Waktu saat ini
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Saya - PerpusMini</title>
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
        
        .history-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); overflow: hidden; background: white; }
        .table > :not(caption) > * > * { padding: 1rem 1.5rem; vertical-align: middle; }
        .table > thead th { background-color: #f8f9fa; border-bottom-width: 1px; font-weight: 600; color: #495057; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; }
        .empty-state { padding: 60px 20px; text-align: center; }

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
                    <li class="nav-item me-2"><a class="nav-link active" href="my_books.php"><i class="bi bi-journal-check me-1"></i> Buku Saya</a></li>
                    
                    <li class="nav-item me-2">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#modalBantuan">
                            <i class="bi bi-headset me-1"></i> Bantuan
                        </a>
                    </li>
                    
                    <li class="nav-item me-3"><a class="nav-link" href="profile.php"><i class="bi bi-person-circle me-1"></i> Profil</a></li>
                    <li class="nav-item">
                        <a class="btn btn-danger btn-sm rounded-pill px-3" href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </li>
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

        <div class="d-flex align-items-center mb-4">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                <i class="bi bi-clock-history fs-4"></i>
            </div>
            <div>
                <h3 class="fw-bold text-dark mb-0">Riwayat Peminjaman</h3>
                <p class="text-muted mb-0">Pantau buku yang sedang kamu pinjam dan riwayat bacaanmu.</p>
            </div>
        </div>

        <div class="history-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="35%">Detail Buku</th>
                            <th width="20%">Batas Waktu Akses</th>
                            <th width="40%" class="text-center">Status & Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($result) > 0): ?>
                            <?php $no = 1; while($row = mysqli_fetch_assoc($result)): 
                                
                                if ($row['status'] == 'dipinjam' && $row['is_approved'] == 1 && !empty($row['expiry_date'])) {
                                    $expiry = new DateTime($row['expiry_date']);
                                    
                                    if ($now > $expiry) {
                                        $borrow_id = $row['borrow_id'];
                                        $tgl_kembali = $now->format('Y-m-d H:i:s');
                                        mysqli_query($conn, "UPDATE borrowings SET status = 'dikembalikan', tanggal_kembali = '$tgl_kembali' WHERE id = '$borrow_id'");
                                        
                                        $row['status'] = 'dikembalikan';
                                    }
                                }
                            ?>
                            <tr>
                                <td><span class="fw-bold text-muted"><?= $no++ ?></span></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold text-dark"><?= htmlspecialchars($row['judul']) ?></span>
                                        <span class="text-muted small"><i class="bi bi-pen me-1"></i> <?= htmlspecialchars($row['penulis']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if($row['is_approved'] == 1 && $row['status'] == 'dipinjam' && !empty($row['expiry_date'])): ?>
                                        <div class="text-dark fw-bold"><i class="bi bi-calendar-event text-primary me-1"></i> <?= date('d M Y', strtotime($row['expiry_date'])) ?></div>
                                        <div class="small text-muted"><?= date('H:i', strtotime($row['expiry_date'])) ?> WIB</div>
                                    <?php elseif($row['status'] == 'dikembalikan'): ?>
                                        <span class="text-muted small">Akses Berakhir</span>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Menunggu Persetujuan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($row['status'] == 'dipinjam'): ?>
                                    
                                        <?php if($row['is_approved'] == 1): ?>
                                            <a href="reader.php?id=<?= $row['borrow_id'] ?>" class="btn btn-success rounded-pill fw-bold w-100 shadow-sm">
                                            <i class="bi bi-book-fill me-1"></i> Buka Buku
                                            </a>
                                            
                                        <?php elseif($row['is_approved'] == 0): ?>
                                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm border border-warning w-100">
                                                <i class="bi bi-hourglass-split me-1"></i> Menunggu Admin
                                            </span>
                                            
                                        <?php elseif($row['is_approved'] == 2): ?>
                                            <span class="badge bg-danger px-3 py-2 rounded-pill shadow-sm w-100">
                                                <i class="bi bi-x-circle me-1"></i> Ditolak Admin
                                            </span>
                                        <?php endif; ?>
                                        
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill border w-100">
                                            <i class="bi bi-lock-fill me-1"></i> Selesai / Kedaluwarsa
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <i class="bi bi-journal-x text-muted opacity-50" style="font-size: 4rem;"></i>
                                        <h5 class="mt-3 fw-bold text-dark">Belum Ada Riwayat</h5>
                                        <p class="text-muted">Kamu belum pernah meminjam buku. Yuk, mulai cari buku di etalase!</p>
                                        <a href="dashboard.php" class="btn btn-outline-primary rounded-pill mt-2">Pergi ke Etalase</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
            Anda masuk sebagai <a href="profile.php" class="text-white text-decoration-underline"><?= htmlspecialchars($nama_lengkap_user) ?></a> 
            (<a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')">Log out</a>)
        </p>
        <p class="mb-1 text-secondary-50">Buku Saya</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>