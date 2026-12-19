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

// --- PROSES AKSI PESAN (BACA / SELESAI / HAPUS) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_msg = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action == 'read') {
        mysqli_query($conn, "UPDATE messages SET status = 'dibaca' WHERE id = '$id_msg'");
        $success = "Status pesan diubah menjadi 'Sudah Dibaca'.";
    } elseif ($action == 'resolve') {
        mysqli_query($conn, "UPDATE messages SET status = 'selesai' WHERE id = '$id_msg'");
        $success = "Kendala pada pesan ini telah ditandai 'Selesai'.";
    } elseif ($action == 'delete') {
        mysqli_query($conn, "DELETE FROM messages WHERE id = '$id_msg'");
        $success = "Pesan berhasil dihapus dari sistem.";
    }
}

// Menghitung jumlah pesan baru
$unread_msg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status='belum dibaca'"))['total'];

// Ambil semua data pesan dan urutkan: Belum Dibaca paling atas, lalu Dibaca, lalu Selesai.
$query = "SELECT m.*, u.nama_lengkap, u.username, u.nim, u.email 
          FROM messages m 
          JOIN users u ON m.user_id = u.id 
          ORDER BY 
            FIELD(m.status, 'belum dibaca', 'dibaca', 'selesai'), 
            m.tanggal DESC";
$messages = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kotak Masuk Bantuan - Admin PerpusMini</title>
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
        
        .sender-name { font-weight: 700; color: #1e293b; display: block; }
        .sender-sub { font-size: 0.8rem; color: #94a3b8; }
        .msg-box { background-color: #f8f9fa; padding: 15px; border-radius: 10px; border-left: 4px solid #0d6efd; margin-top: 10px; font-size: 0.95rem; line-height: 1.6; }
        
        /* Baris pesan belum dibaca ditandai lebih tebal */
        .row-unread { background-color: rgba(13, 110, 253, 0.03); }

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
                    <li class="nav-item me-2"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="manage_books.php"><i class="bi bi-journals me-1"></i> Kelola Buku</a></li>
                    <li class="nav-item me-2"><a class="nav-link" href="manage_loans.php"><i class="bi bi-arrow-left-right me-1"></i> Peminjaman</a></li>
                    
                    <li class="nav-item me-4">
                        <a class="nav-link active position-relative" href="manage_messages.php">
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
        
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h3 class="fw-bold text-dark mb-0">Pusat Bantuan & Kendala</h3>
                <p class="text-muted mb-0">Tinjau keluhan, saran, dan pertanyaan dari pengguna perpustakaan.</p>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <?php if($unread_msg > 0): ?>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger p-2 px-3 rounded-pill shadow-sm">
                        <i class="bi bi-bell-fill me-1"></i> Ada <?= $unread_msg ?> Pesan Baru
                    </span>
                <?php else: ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success p-2 px-3 rounded-pill shadow-sm">
                        <i class="bi bi-check-all me-1"></i> Semua Pesan Terbaca
                    </span>
                <?php endif; ?>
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
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th width="20%">Pengirim</th>
                            <th width="45%">Subjek & Pesan</th>
                            <th width="15%">Waktu Kirim</th>
                            <th width="20%" class="text-center">Status & Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($messages) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($messages)): 
                                $is_unread = ($row['status'] == 'belum dibaca');
                            ?>
                            <tr class="<?= $is_unread ? 'row-unread' : '' ?>">
                                <td>
                                    <div class="sender-name"><?= !empty($row['nama_lengkap']) ? htmlspecialchars($row['nama_lengkap']) : htmlspecialchars($row['username']) ?></div>
                                    <div class="sender-sub"><i class="bi bi-person-badge me-1"></i><?= !empty($row['nim']) ? htmlspecialchars($row['nim']) : 'N/A' ?></div>
                                    <div class="sender-sub mt-1"><i class="bi bi-envelope-at me-1"></i><?= htmlspecialchars($row['email']) ?></div>
                                </td>
                                <td>
                                    <h6 class="fw-bold text-dark mb-1 <?= $is_unread ? 'text-primary' : '' ?>">
                                        <?php if($is_unread): ?>
                                            <span class="spinner-grow spinner-grow-sm text-danger me-1" role="status" style="width: 0.5rem; height: 0.5rem;"></span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($row['subjek']) ?>
                                    </h6>
                                    <div class="msg-box <?= !$is_unread ? 'border-secondary bg-white border' : '' ?> text-secondary">
                                        <?= nl2br(htmlspecialchars($row['pesan'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="small fw-bold text-dark"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                    <div class="small text-muted"><?= date('H:i', strtotime($row['tanggal'])) ?> WIB</div>
                                </td>
                                <td class="text-center">
                                    <div class="mb-3">
                                        <?php if($row['status'] == 'belum dibaca'): ?>
                                            <span class="badge bg-danger rounded-pill px-3">Belum Dibaca</span>
                                        <?php elseif($row['status'] == 'dibaca'): ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3">Ditinjau</span>
                                        <?php elseif($row['status'] == 'selesai'): ?>
                                            <span class="badge bg-success rounded-pill px-3">Selesai</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="btn-group shadow-sm">
                                        <?php if($row['status'] == 'belum dibaca'): ?>
                                            <a href="?action=read&id=<?= $row['id'] ?>" class="btn btn-sm btn-primary" title="Tandai Dibaca"><i class="bi bi-eye-fill"></i></a>
                                        <?php endif; ?>
                                        
                                        <?php if($row['status'] != 'selesai'): ?>
                                            <a href="?action=resolve&id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Tandai Selesai" onclick="return confirm('Tandai kendala ini sudah selesai ditangani?')"><i class="bi bi-check-lg"></i></a>
                                        <?php endif; ?>
                                        
                                        <a href="?action=delete&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" title="Hapus Pesan" onclick="return confirm('Yakin ingin menghapus pesan ini permanen?')"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <i class="bi bi-envelope-paper text-muted opacity-25" style="font-size: 4rem;"></i>
                                    <h5 class="mt-3 text-muted fw-bold">Kotak Masuk Kosong</h5>
                                    <p class="text-muted small">Belum ada pesan bantuan atau saran dari pengguna.</p>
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
        <p class="mb-1 text-secondary-50">Kotak Masuk</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>