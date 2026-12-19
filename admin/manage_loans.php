<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../config/db.php';

// Proteksi halaman khusus Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Menghitung jumlah pesan bantuan yang belum dibaca untuk notifikasi navbar
$unread_msg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status='belum dibaca'"))['total'];

// --- PROSES AKSI ADMIN (SETUJUI / TOLAK / TUTUP AKSES) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_borrow = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action == 'approve') {
        // Setujui: Berikan akses 5 hari dari sekarang
        $expiry = date('Y-m-d H:i:s', strtotime('+5 days'));
        mysqli_query($conn, "UPDATE borrowings SET is_approved = 1, expiry_date = '$expiry' WHERE id = '$id_borrow'");
        $success = "Permintaan disetujui! Pengguna kini bisa membaca buku tersebut selama 5 hari.";
        
    } elseif ($action == 'reject') {
        // Tolak: Ubah status menjadi ditolak (tanpa mengembalikan stok fisik)
        mysqli_query($conn, "UPDATE borrowings SET is_approved = 2, status = 'ditolak' WHERE id = '$id_borrow'");
        $success = "Permintaan peminjaman berhasil ditolak.";
        
    } elseif ($action == 'close') {
        // Tutup Akses: Catat tanggal kembali (tanpa mengembalikan stok fisik)
        $tgl_kembali = date('Y-m-d H:i:s');
        mysqli_query($conn, "UPDATE borrowings SET status = 'dikembalikan', tanggal_kembali = '$tgl_kembali' WHERE id = '$id_borrow'");
        $success = "Akses membaca ditutup paksa.";
    }
}

// Ambil statistik ringkas untuk header
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE is_approved = 0 AND status = 'dipinjam'"))['total'];
$total_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE is_approved = 1 AND status = 'dipinjam'"))['total'];

// Ambil semua data peminjaman beserta kolom baru
$query = "SELECT borrowings.id AS borrow_id, users.nama_lengkap, users.nim, users.username, 
          books.judul, books.id AS book_id, books.kode_buku, 
          borrowings.tanggal_pinjam, borrowings.tanggal_kembali, borrowings.status, 
          borrowings.is_approved, borrowings.expiry_date 
          FROM borrowings 
          JOIN users ON borrowings.user_id = users.id 
          JOIN books ON borrowings.book_id = books.id 
          ORDER BY borrowings.status ASC, borrowings.tanggal_pinjam DESC";
$loans = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan E-Library - Admin PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* Penyesuaian agar footer selalu di bawah */
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; display: flex; flex-direction: column; min-height: 100vh; }
        .content-wrapper { flex: 1; }
        
        .navbar { box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .navbar-brand { font-weight: 800; color: #212529 !important; }
        .nav-link { font-weight: 500; color: #6c757d; transition: color 0.3s; }
        .nav-link.active, .nav-link:hover { color: #0d6efd !important; }
        
        .custom-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); background: white; overflow: hidden; }
        .table > :not(caption) > * > * { padding: 1.2rem 1.5rem; vertical-align: middle; }
        .table thead th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px; font-weight: 700; color: #64748b; border-top: none; }
        .user-info .name { font-weight: 700; color: #1e293b; display: block; }
        .user-info .sub { font-size: 0.8rem; color: #94a3b8; }
        
        /* Style Footer Abu-abu Kegelapan */
        .admin-footer { background-color: #212529; color: rgba(255, 255, 255, 0.5); font-size: 0.85rem; }
        .admin-footer a { color: inherit; text-decoration: underline; }
        .admin-footer a:hover { color: #fff; }
    </style>
</head>
<body>

<div class="content-wrapper">
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top py-3">
        <div class="container"> <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <i class="bi bi-shield-lock-fill text-warning me-2 fs-2"></i> Administrator Panel
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-2"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="manage_books.php"><i class="bi bi-journals me-1"></i> Kelola Buku</a></li>
                    <li class="nav-item me-2"><a class="nav-link active" href="manage_loans.php"><i class="bi bi-arrow-left-right me-1"></i> Peminjaman</a></li>
                    
                    <li class="nav-item me-4">
                        <a class="nav-link position-relative" href="manage_messages.php">
                            <i class="bi bi-envelope me-1"></i> Kotak Masuk
                            <?php if($unread_msg > 0): ?>
                                <span class="position-absolute top-25 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                    <?= $unread_msg ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>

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
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h3 class="fw-bold text-dark mb-0">Persetujuan Peminjaman Buku</h3>
                <p class="text-muted mb-0">Kelola permintaan baca online dan pantau masa aktif pengguna.</p>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger p-2 px-3 rounded-pill me-2 shadow-sm">
                    <i class="bi bi-bell-fill me-1"></i> <?= $total_pending ?> Menunggu
                </span>
                <span class="badge bg-success bg-opacity-10 text-success border border-success p-2 px-3 rounded-pill shadow-sm">
                    <i class="bi bi-book-half me-1"></i> <?= $total_aktif ?> Sedang Membaca
                </span>
            </div>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="custom-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Peminjam</th>
                            <th>Buku (E-Book)</th>
                            <th>Batas Waktu (5 Hari)</th>
                            <th class="text-center">Status Akses</th>
                            <th class="text-center">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($loans) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($loans)): 
                                // Logika Cek Expired
                                $is_expired = false;
                                $now = new DateTime();
                                if ($row['is_approved'] == 1 && $row['status'] == 'dipinjam' && !empty($row['expiry_date'])) {
                                    $expiry = new DateTime($row['expiry_date']);
                                    if ($now > $expiry) {
                                        $is_expired = true;
                                    }
                                }
                            ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <span class="name"><?= !empty($row['nama_lengkap']) ? htmlspecialchars($row['nama_lengkap']) : htmlspecialchars($row['username']) ?></span>
                                        <span class="sub"><i class="bi bi-card-text me-1"></i><?= !empty($row['nim']) ? htmlspecialchars($row['nim']) : 'N/A' ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <span class="name text-truncate" style="max-width: 250px;"><?= htmlspecialchars($row['judul']) ?></span>
                                        <span class="sub"><i class="bi bi-hash me-1"></i><?= htmlspecialchars($row['kode_buku']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <?php if($row['is_approved'] == 0 && $row['status'] == 'dipinjam'): ?>
                                            <span class="text-muted fst-italic">Belum dimulai</span>
                                        <?php elseif($row['is_approved'] == 1 && $row['status'] == 'dipinjam'): ?>
                                            <div class="text-dark"><i class="bi bi-calendar-event me-2 text-primary"></i>Hingga: <b><?= date('d M Y, H:i', strtotime($row['expiry_date'])) ?></b></div>
                                        <?php else: ?>
                                            <span class="text-muted"><i class="bi bi-calendar-x me-1"></i> Akses Ditutup</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if($row['status'] == 'ditolak'): ?>
                                        <span class="badge bg-danger rounded-pill px-3">DITOLAK</span>
                                    <?php elseif($row['status'] == 'dikembalikan'): ?>
                                        <span class="badge bg-secondary rounded-pill px-3">SELESAI</span>
                                    <?php elseif($is_expired): ?>
                                        <span class="badge bg-dark rounded-pill px-3">KEDALUWARSA</span>
                                    <?php elseif($row['is_approved'] == 0): ?>
                                        <span class="badge bg-warning text-dark border border-warning rounded-pill px-3"><i class="bi bi-hourglass-split me-1"></i>PENDING</span>
                                    <?php elseif($row['is_approved'] == 1): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3"><i class="bi bi-play-circle-fill me-1"></i>AKTIF</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($row['status'] == 'dipinjam' && $row['is_approved'] == 0): ?>
                                        <div class="btn-group shadow-sm">
                                            <a href="?action=approve&id=<?= $row['borrow_id'] ?>" class="btn btn-sm btn-success fw-bold" onclick="return confirm('Berikan akses membaca 5 hari untuk user ini?')"><i class="bi bi-check-lg"></i> Setujui</a>
                                            <a href="?action=reject&id=<?= $row['borrow_id'] ?>" class="btn btn-sm btn-danger fw-bold" onclick="return confirm('Tolak permintaan ini?')"><i class="bi bi-x-lg"></i> Tolak</a>
                                        </div>
                                    <?php elseif($row['status'] == 'dipinjam' && $row['is_approved'] == 1): ?>
                                        <a href="?action=close&id=<?= $row['borrow_id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Tutup akses baca secara paksa sebelum waktunya habis?')">
                                            <i class="bi bi-stop-circle me-1"></i> Tutup Akses
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <i class="bi bi-clipboard-x text-muted opacity-25" style="font-size: 4rem;"></i>
                                    <h5 class="mt-3 text-muted fw-bold">Belum ada permintaan baca masuk.</h5>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<footer class="admin-footer py-4 border-top border-secondary">
    <div class="container text-start">
        <p class="mb-1 text-white-50">
            Anda masuk sebagai <span class="text-decoration-underline text-white">Administrator</span> 
            (<a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel admin?')">Log out</a>)
        </p>
        <p class="mb-1 text-secondary-50">Peminjaman</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>