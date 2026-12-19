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

// Cek apakah parameter ID tersedia di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$book_id = (int)$_GET['id'];

// Ambil detail buku dari database
$query_book = mysqli_query($conn, "SELECT * FROM books WHERE id = '$book_id'");

// Jika buku tidak ditemukan di database
if (mysqli_num_rows($query_book) === 0) {
    echo "<script>alert('Buku tidak ditemukan!'); window.location='dashboard.php';</script>";
    exit;
}

$book = mysqli_fetch_assoc($query_book);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Buku - <?= htmlspecialchars($book['judul']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .navbar-brand { font-weight: 800; color: #0d6efd !important; }
        .nav-link { font-weight: 500; color: #6c757d; transition: color 0.3s; }
        
        .detail-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); background: white; overflow: hidden; }
        .book-cover-large { width: 100%; height: auto; max-height: 500px; object-fit: contain; background-color: #f8f9fa; border-radius: 15px; padding: 10px; border: 1px solid #e9ecef; }
        .info-label { font-size: 0.85rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; }
        .info-value { font-size: 1.1rem; color: #1e293b; font-weight: 500; margin-bottom: 20px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
            <i class="bi bi-book-half me-2"></i> Perpus<span class="text-dark">Mini</span>
        </a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item me-2"><a class="nav-link" href="dashboard.php"><i class="bi bi-grid me-1"></i> Etalase</a></li>
                <li class="nav-item me-2"><a class="nav-link" href="my_books.php"><i class="bi bi-journal-check me-1"></i> Buku Saya</a></li>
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
    
    <a href="dashboard.php" class="btn btn-light border shadow-sm rounded-pill mb-4 px-4 fw-bold text-muted hover-primary">
        <i class="bi bi-arrow-left me-2"></i> Kembali
    </a>

    <div class="detail-card p-4 p-md-5">
        <div class="row g-5 align-items-center">
            
            <div class="col-lg-4 text-center">
                <?php if(!empty($book['cover_image'])): ?>
                    <img src="<?= htmlspecialchars($book['cover_image']) ?>" class="book-cover-large shadow-sm" alt="Cover <?= htmlspecialchars($book['judul']) ?>">
                <?php else: ?>
                    <div class="book-cover-large d-flex align-items-center justify-content-center text-muted bg-light border shadow-sm">
                        <div class="text-center py-5">
                            <i class="bi bi-image fs-1 opacity-25 d-block mb-3" style="font-size: 5rem !important;"></i>
                            <span class="fw-bold opacity-50">Gambar Tidak Tersedia</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-8">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-2 me-2"><i class="bi bi-check-circle me-1"></i> Tersedia untuk dipinjam</span>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><i class="bi bi-upc-scan me-1"></i> <?= htmlspecialchars($book['kode_buku']) ?></span>
                </div>

                <h2 class="fw-bold text-dark mt-3 mb-1"><?= htmlspecialchars($book['judul']) ?></h2>
                <p class="text-muted fs-5 mb-4 border-bottom pb-4"><i class="bi bi-pen me-2"></i>Ditulis oleh <b><?= htmlspecialchars($book['penulis']) ?></b></p>

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="info-label">Kode Identitas Buku</div>
                        <div class="info-value"><span class="font-monospace text-primary bg-primary bg-opacity-10 px-2 py-1 rounded"><?= htmlspecialchars($book['kode_buku']) ?></span></div>
                    </div>
                    
                    <?php if(!empty($book['deskripsi'])): ?>
                    <div class="col-12 mt-3">
                        <div class="info-label">Deskripsi Singkat</div>
                        <div class="info-value text-muted" style="font-size: 0.95rem; line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($book['deskripsi'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

                <div class="mt-5 pt-4 border-top">
                    <a href="borrow.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm" onclick="return confirm('Apakah Anda yakin ingin meminjam buku ini?')">
                        <i class="bi bi-bookmark-plus me-2"></i> Pinjam Buku Sekarang
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>