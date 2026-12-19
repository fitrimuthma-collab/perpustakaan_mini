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

// --- PROSES TAMBAH BUKU ---
if (isset($_POST['add_book'])) {
    $kode_buku = mysqli_real_escape_string($conn, $_POST['kode_buku']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']); 
    $cover_image = mysqli_real_escape_string($conn, $_POST['cover_image']); 
    $status = 'tersedia'; // Status selalu tersedia untuk E-Library
    
    // Proses Upload PDF
    $file_pdf = "";
    if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
        $pdf_ext = strtolower(pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION));
        if ($pdf_ext === 'pdf') {
            $pdf_name = "book_" . time() . ".pdf";
            move_uploaded_file($_FILES['file_pdf']['tmp_name'], "../storage/pdf/" . $pdf_name);
            $file_pdf = $pdf_name;
        } else {
            $error = "Format file tidak didukung. Harap unggah file berektensi .pdf";
        }
    }

    if (!isset($error)) {
        // Cek apakah kode buku sudah ada
        $cek_kode = mysqli_query($conn, "SELECT id FROM books WHERE kode_buku = '$kode_buku'");
        if(mysqli_num_rows($cek_kode) > 0) {
            $error = "Kode buku <b>$kode_buku</b> sudah digunakan! Silakan gunakan kode lain.";
        } else {
            // Query diubah: menghapus stok
            $query = "INSERT INTO books (kode_buku, judul, penulis, deskripsi, cover_image, file_pdf, status) 
              VALUES ('$kode_buku', '$judul', '$penulis', '$deskripsi', '$cover_image', '$file_pdf', '$status')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Buku <b>$judul</b> berhasil ditambahkan ke katalog!";
            } else {
                $error = "Gagal menambahkan buku: " . mysqli_error($conn);
            }
        }
    }
}

// --- PROSES HAPUS BUKU ---
if (isset($_GET['delete'])) {
    $id_hapus = (int)$_GET['delete'];
    
    // Ambil nama file pdf untuk dihapus dari server
    $q_file = mysqli_query($conn, "SELECT file_pdf FROM books WHERE id = '$id_hapus'");
    if(mysqli_num_rows($q_file) > 0) {
        $pdf_lama = mysqli_fetch_assoc($q_file)['file_pdf'];
        if (!empty($pdf_lama) && file_exists("../storage/pdf/" . $pdf_lama)) {
            unlink("../storage/pdf/" . $pdf_lama);
        }
    }

    $hapus_query = mysqli_query($conn, "DELETE FROM books WHERE id = '$id_hapus'");
    if ($hapus_query) {
        $success = "Satu buku berhasil dihapus dari database.";
    } else {
        $error = "Gagal menghapus buku karena mungkin masih ada riwayat peminjaman terkait.";
    }
}

// --- GENERATE KODE BUKU OTOMATIS ---
$query_kode = mysqli_query($conn, "SELECT kode_buku FROM books WHERE kode_buku LIKE 'BK-%' ORDER BY id DESC LIMIT 1");
if (mysqli_num_rows($query_kode) > 0) {
    $data_kode = mysqli_fetch_assoc($query_kode);
    $last_kode = $data_kode['kode_buku'];
    $urutan = (int) substr($last_kode, 3, 3);
    $urutan++; 
    $new_kode = "BK-" . sprintf("%03s", $urutan);
} else {
    $new_kode = "BK-001";
}

// Ambil semua data buku dari database
$books = mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku - Admin PerpusMini</title>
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
        
        .custom-card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); background: white; overflow: hidden; }
        .card-header-custom { background-color: transparent; border-bottom: 1px solid #f0f0f0; padding: 1.5rem; font-weight: 700; }
        .form-control { border-radius: 10px; padding: 10px 15px; }
        .table > :not(caption) > * > * { padding: 1rem 1.5rem; vertical-align: middle; }
        .table > thead th { background-color: #f8f9fa; border-bottom: 2px solid #e9ecef; color: #495057; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        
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
                    <li class="nav-item me-2"><a class="nav-link active" href="manage_books.php"><i class="bi bi-journals me-1"></i> Kelola Buku</a></li>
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
                        <a class="btn btn-danger btn-sm rounded-pill px-3" href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar?')">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5"> 
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-0">Manajemen Katalog Buku</h3>
                <p class="text-muted mb-0">Tambah, edit, atau hapus koleksi buku perpustakaan.</p>
            </div>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            
            <div class="col-xl-4 col-lg-5">
                <div class="custom-card h-100">
                    <div class="card-header-custom text-primary">
                        <i class="bi bi-plus-circle-fill me-2"></i> Tambah Buku Baru
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Kode Buku <span class="text-danger">*</span></label>
                                <input type="text" name="kode_buku" class="form-control bg-light fw-bold text-primary" value="<?= $new_kode ?>" required>
                                <div class="form-text small">Dibuat otomatis. Boleh diganti manual ke ISBN.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Judul Buku <span class="text-danger">*</span></label>
                                <input type="text" name="judul" class="form-control" placeholder="Contoh: Laskar Pelangi" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Nama Penulis <span class="text-danger">*</span></label>
                                <input type="text" name="penulis" class="form-control" placeholder="Contoh: Andrea Hirata" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Deskripsi Singkat / Sinopsis</label>
                                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Tuliskan ringkasan buku di sini..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Cover <span class="fw-normal">(Opsional)</span></label>
                                <input type="text" name="cover_image" class="form-control" placeholder="URL Gambar">
                            </div>

                            <div class="mb-4 bg-light p-3 rounded-3 border">
                                <label class="form-label fw-bold small text-dark"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> File E-Book (PDF) <span class="text-danger">*</span></label>
                                <input type="file" name="file_pdf" class="form-control form-control-sm" accept="application/pdf" required>
                                <div class="form-text small">Unggah dokumen asli buku dengan format .pdf</div>
                            </div>

                            <button type="submit" name="add_book" class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm">
                                <i class="bi bi-save me-1"></i> Simpan ke Katalog
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-8 col-lg-7">
                <div class="custom-card h-100">
                    <div class="card-header-custom d-flex justify-content-between align-items-center">
                        <span class="text-dark"><i class="bi bi-collection-fill me-2 text-secondary"></i> Daftar Koleksi Buku</span>
                        <span class="badge bg-primary rounded-pill"><?= mysqli_num_rows($books) ?> Total Buku</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th width="15%" class="ps-4">Kode</th>
                                        <th width="50%">Detail Buku</th>
                                        <th width="15%">Status</th>
                                        <th width="20%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($books) > 0): ?>
                                        <?php while($row = mysqli_fetch_assoc($books)): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border font-monospace"><?= $row['kode_buku'] ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= $row['judul'] ?></div>
                                                <div class="text-muted small"><i class="bi bi-person me-1"></i><?= $row['penulis'] ?></div>
                                                <?php if(!empty($row['file_pdf'])): ?>
                                                    <div class="small text-success mt-1"><i class="bi bi-check-circle-fill me-1"></i>PDF Tersedia</div>
                                                <?php else: ?>
                                                    <div class="small text-danger mt-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>PDF Kosong</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1 rounded-pill">
                                                    <i class="bi bi-check-circle me-1"></i> Tersedia
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group shadow-sm">
                                                    <a href="edit_book.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-light text-primary border" title="Edit Buku">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="manage_books.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-light text-danger border" title="Hapus Buku" onclick="return confirm('Apakah Anda yakin ingin menghapus buku <?= $row['judul'] ?> secara permanen?');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5">
                                                <i class="bi bi-inboxes text-muted opacity-50 d-block mb-3" style="font-size: 3rem;"></i>
                                                <h6 class="text-muted fw-bold">Belum ada buku di katalog</h6>
                                                <p class="text-muted small">Silakan tambahkan buku baru melalui form di samping.</p>
                                            </td>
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
</div>

<footer class="admin-footer py-4 border-top border-secondary">
    <div class="container text-start">
        <p class="mb-1 text-white-50">
            Anda masuk sebagai <span class="text-decoration-underline text-white">Administrator</span> 
            (<a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari panel admin?')">Log out</a>)
        </p>
        <p class="mb-1 text-secondary-50">Kelola Buku</p>
        <p class="mb-0 text-white-50">&copy; 2026 PerpusMini. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>