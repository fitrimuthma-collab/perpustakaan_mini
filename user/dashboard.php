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
$query_user = mysqli_query($conn, "SELECT nama_lengkap, username FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($query_user);
$nama_depan = !empty($user_data['nama_lengkap']) ? explode(" ", $user_data['nama_lengkap'])[0] : $user_data['username'];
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

// --- LOGIKA PENCARIAN BUKU ---
$search = "";
$query_string = "SELECT * FROM books";

// Jika pengguna mengetikkan sesuatu di kolom pencarian
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = mysqli_real_escape_string($conn, trim($_GET['search']));
    // Cari berdasarkan judul ATAU penulis menggunakan LIKE
    $query_string .= " WHERE judul LIKE '%$search%' OR penulis LIKE '%$search%'";
}

$query_string .= " ORDER BY id DESC";
$query_books = mysqli_query($conn, $query_string);
$total_books = mysqli_num_rows($query_books);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* Penyesuaian agar footer selalu di bawah */
        body { 
            background-color: #f8f9fa; 
            background-image: 
                radial-gradient(circle at 0% 0%, rgba(13, 110, 253, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(13, 110, 253, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 100% 0%, rgba(0, 70, 175, 0.02) 0%, transparent 40%),
                radial-gradient(circle at 0% 100%, rgba(0, 70, 175, 0.02) 0%, transparent 40%);
            background-attachment: fixed; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            display: flex; flex-direction: column; min-height: 100vh;
        }
        .content-wrapper { flex: 1; }
        
        .navbar { box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .navbar-brand { font-weight: 800; color: #0d6efd !important; }
        .nav-link { font-weight: 500; color: #6c757d; transition: color 0.3s; }
        .nav-link.active, .nav-link:hover { color: #0d6efd !important; }
        
        .welcome-banner { background: linear-gradient(135deg, #0d6efd, #0046af); color: white; border-radius: 20px; padding: 40px 30px; box-shadow: 0 10px 25px rgba(13, 110, 253, 0.2); position: relative; overflow: hidden; }
        .welcome-banner::after { content: '\F1BC'; font-family: "bootstrap-icons"; position: absolute; right: 20px; bottom: -40px; font-size: 15rem; opacity: 0.1; }
        
        .book-card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.04); transition: transform 0.3s ease, box-shadow 0.3s ease; height: 100%; display: flex; flex-direction: column; overflow: hidden; }
        .book-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .book-cover { height: 250px; object-fit: cover; width: 100%; background-color: #e9ecef; }
        .card-body { flex: 1; display: flex; flex-direction: column; }
        .book-title { font-weight: 700; color: #2b2b2b; font-size: 1.1rem; line-height: 1.3; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .book-author { font-size: 0.85rem; color: #6c757d; margin-bottom: 15px; }
        
        .badge-status { position: absolute; top: 15px; right: 15px; z-index: 2; font-weight: 600; padding: 6px 12px; border-radius: 50px; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .search-input:focus { box-shadow: none; border-color: #0d6efd; }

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
                    <li class="nav-item me-2"><a class="nav-link active" href="dashboard.php"><i class="bi bi-grid me-1"></i> Etalase</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="my_books.php"><i class="bi bi-journal-check me-1"></i> Buku Saya</a></li>
                    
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

    <div class="container mt-4 mb-5">
        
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

        <div class="welcome-banner mb-5">
            <div class="position-relative z-1">
                <span class="badge bg-white text-primary mb-2 px-3 py-2 rounded-pill fw-bold">Dashboard</span>
                <h2 class="fw-bold mb-2">Halo, <?= htmlspecialchars($nama_depan) ?>! 👋</h2>
                <p class="mb-0 opacity-75 fs-6">Siap untuk menjelajahi wawasan baru hari ini? Temukan buku favoritmu di bawah.</p>
            </div>
        </div>

        <div class="row align-items-center mb-4 border-bottom pb-3">
            <div class="col-md-5 mb-3 mb-md-0">
                <h4 class="fw-bold text-dark mb-0">Katalog Buku</h4>
                <span class="text-muted small">
                    <i class="bi bi-info-circle me-1"></i> 
                    <?php if(!empty($search)): ?>
                        Menampilkan <?= $total_books ?> hasil pencarian
                    <?php else: ?>
                        <?= $total_books ?> Buku tersedia
                    <?php endif; ?>
                </span>
            </div>
            <div class="col-md-7">
                <form method="GET" action="" class="d-flex justify-content-md-end">
                    <div class="input-group shadow-sm" style="max-width: 400px;">
                        <span class="input-group-text bg-white border-end-0 rounded-start-pill text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0 search-input" placeholder="Cari judul atau penulis..." value="<?= htmlspecialchars($search) ?>">
                        <?php if(!empty($search)): ?>
                            <a href="dashboard.php" class="btn btn-outline-secondary border-start-0 border-top border-bottom" title="Hapus pencarian">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                        <button class="btn btn-primary rounded-end-pill px-4 fw-bold" type="submit">Cari</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <?php if($total_books > 0): ?>
                <?php while($row = mysqli_fetch_assoc($query_books)): ?>
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card book-card position-relative">
                        
                        <span class="badge bg-success badge-status"><i class="bi bi-check-circle me-1"></i> Tersedia</span>

                        <?php if(!empty($row['cover_image'])): ?>
                            <img src="<?= htmlspecialchars($row['cover_image']) ?>" class="book-cover" alt="Cover <?= htmlspecialchars($row['judul']) ?>">
                        <?php else: ?>
                            <div class="book-cover d-flex align-items-center justify-content-center text-muted bg-light">
                                <div class="text-center">
                                    <i class="bi bi-image fs-1 opacity-50 mb-2 d-block"></i>
                                    <span class="small opacity-50">Cover Tidak Tersedia</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="card-body p-4">
                            <h5 class="book-title" title="<?= htmlspecialchars($row['judul']) ?>"><?= htmlspecialchars($row['judul']) ?></h5>
                            <div class="book-author"><i class="bi bi-pen me-1"></i> <?= htmlspecialchars($row['penulis']) ?></div>
                            
                            <div class="mt-auto">
                                <div class="d-flex gap-2">
                                    <a href="book_detail.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary w-50 rounded-pill btn-sm fw-bold">Detail</a>
                                    <a href="borrow.php?id=<?= $row['id'] ?>" class="btn btn-primary w-50 rounded-pill btn-sm fw-bold" onclick="return confirm('Apakah Anda yakin ingin meminjam buku ini?')">Pinjam</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-search text-muted opacity-25 d-block mb-3" style="font-size: 4rem;"></i>
                    
                    <?php if(!empty($search)): ?>
                        <h5 class="text-dark fw-bold">Oops! Buku tidak ditemukan.</h5>
                        <p class="text-muted">Kami tidak menemukan buku atau penulis dengan kata kunci "<b><?= htmlspecialchars($search) ?></b>".</p>
                        <a href="dashboard.php" class="btn btn-outline-primary rounded-pill mt-2 px-4 shadow-sm">Tampilkan Semua Buku</a>
                    <?php else: ?>
                        <h5 class="text-muted fw-bold">Belum ada buku di perpustakaan.</h5>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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
        <p class="mb-1 text-secondary-50">Dashboard</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>