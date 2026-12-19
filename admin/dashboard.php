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

// Ambil nama admin untuk disapa
$admin_id = $_SESSION['user_id'];
$query_admin = mysqli_query($conn, "SELECT nama_lengkap, username FROM users WHERE id = '$admin_id'");
$admin_data = mysqli_fetch_assoc($query_admin);
$nama_admin = !empty($admin_data['nama_lengkap']) ? explode(" ", $admin_data['nama_lengkap'])[0] : $admin_data['username'];

// Menghitung statistik sistem
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM books"))['total'];
$total_siswa = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='siswa'"))['total'];
$buku_dipinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowings WHERE status='dipinjam'"))['total'];

// Menghitung jumlah pesan bantuan yang belum dibaca
$unread_msg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status='belum dibaca'"))['total'];

// Ambil 5 data peminjaman terbaru untuk tabel sekilas
$query_recent = "SELECT users.nama_lengkap, users.username, books.judul, borrowings.tanggal_pinjam, borrowings.status 
                 FROM borrowings 
                 JOIN users ON borrowings.user_id = users.id 
                 JOIN books ON borrowings.book_id = books.id 
                 ORDER BY borrowings.tanggal_pinjam DESC LIMIT 5";
$recent_loans = mysqli_query($conn, $query_recent);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PerpusMini</title>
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
        
        /* Kustomisasi Banner Admin */
        .admin-banner {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        .admin-banner::after {
            content: '\F32E'; /* Ikon bi-speedometer2 */
            font-family: "bootstrap-icons";
            position: absolute;
            right: -10px;
            bottom: -30px;
            font-size: 12rem;
            opacity: 0.05;
        }

        /* Kartu Statistik */
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .icon-box {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        /* Kartu Aksi Cepat */
        .action-card {
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            text-decoration: none;
            color: #475569;
            background: white;
            transition: all 0.3s ease;
            display: block;
        }
        .action-card:hover {
            border-color: #0d6efd;
            background: #f8faff;
            color: #0d6efd;
        }

        /* Style Footer Abu-abu Kegelapan */
        .admin-footer { background-color: #212529; color: rgba(255, 255, 255, 0.5); font-size: 0.85rem; }
        .admin-footer a { color: inherit; text-decoration: underline; }
        .admin-footer a:hover { color: #fff; }
    </style>
</head>
<body>

<div class="content-wrapper">
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <i class="bi bi-shield-lock-fill text-warning me-2 fs-2"></i> Administrator Panel
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-2"><a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="manage_books.php"><i class="bi bi-journals me-1"></i> Kelola Buku</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="manage_loans.php"><i class="bi bi-arrow-left-right me-1"></i> Peminjaman</a></li>
                    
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
                        <a class="btn btn-danger btn-sm rounded-pill px-3" href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel admin?')">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        
        <div class="admin-banner mb-5">
            <div class="position-relative z-1">
                <span class="badge bg-white bg-opacity-25 text-white mb-2 px-3 py-2 rounded-pill"><i class="bi bi-shield-check me-1"></i> Administrator System</span>
                <h2 class="fw-bold mb-2">Selamat Datang, <?= htmlspecialchars($nama_admin) ?>!</h2>
                <p class="mb-0 opacity-75 fs-5">Berikut adalah ringkasan aktivitas dan status Perpustakaan Mini hari ini.</p>
            </div>
        </div>

        <h5 class="fw-bold text-dark mb-3">Ringkasan Sistem</h5>
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-sm-6">
                <div class="card stat-card h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-primary bg-opacity-10 text-primary me-3">
                            <i class="bi bi-book"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0 fw-bold small text-uppercase">Total Buku</p>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_buku ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card stat-card h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-warning bg-opacity-10 text-warning me-3">
                            <i class="bi bi-play-circle"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0 fw-bold small text-uppercase">Akses Aktif</p>
                            <h3 class="fw-bold mb-0 text-dark"><?= $buku_dipinjam ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card stat-card h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-success bg-opacity-10 text-success me-3">
                            <i class="bi bi-people"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0 fw-bold small text-uppercase">Siswa Terdaftar</p>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_siswa ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card stat-card h-100 p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-danger bg-opacity-10 text-danger me-3">
                            <i class="bi bi-envelope-paper"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0 fw-bold small text-uppercase">Pesan Baru</p>
                            <h3 class="fw-bold mb-0 text-dark"><?= $unread_msg ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card stat-card p-4 h-100">
                    <h5 class="fw-bold text-dark mb-4"><i class="bi bi-lightning-charge text-warning me-2"></i>Aksi Cepat</h5>
                    <div class="d-flex flex-column gap-3">
                        <a href="manage_books.php" class="action-card">
                            <i class="bi bi-plus-circle fs-3 d-block mb-2 text-primary"></i>
                            <span class="fw-bold">Tambah Buku Baru</span>
                        </a>
                        <a href="manage_loans.php" class="action-card">
                            <i class="bi bi-check2-square fs-3 d-block mb-2 text-success"></i>
                            <span class="fw-bold">Tinjau Persetujuan Akses</span>
                        </a>
                        <a href="manage_messages.php" class="action-card position-relative">
                            <i class="bi bi-chat-left-text fs-3 d-block mb-2 text-danger"></i>
                            <span class="fw-bold">Cek Pesan Bantuan</span>
                            <?php if($unread_msg > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light">
                                    <?= $unread_msg ?> Baru
                                </span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card stat-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-secondary me-2"></i>Peminjaman Terbaru</h5>
                        <a href="manage_loans.php" class="btn btn-sm btn-outline-primary rounded-pill">Lihat Semua</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Peminjam</th>
                                    <th>Buku</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($recent_loans) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($recent_loans)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= !empty($row['nama_lengkap']) ? htmlspecialchars($row['nama_lengkap']) : htmlspecialchars($row['username']) ?></div>
                                        </td>
                                        <td class="text-muted text-truncate" style="max-width: 200px;"><?= htmlspecialchars($row['judul']) ?></td>
                                        <td><?= date('d M Y', strtotime($row['tanggal_pinjam'])) ?></td>
                                        <td>
                                            <?php if($row['status'] == 'dipinjam'): ?>
                                                <span class="badge bg-warning text-dark rounded-pill">Aktif Membaca</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary rounded-pill">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas peminjaman.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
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
        <p class="mb-1 text-secondary-50">Dashboard</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>