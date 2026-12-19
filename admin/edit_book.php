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

// Cek apakah ada parameter ID di URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_books.php");
    exit;
}

$book_id = (int)$_GET['id'];

$unread_msg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE status='belum dibaca'"))['total'];

// Ambil data buku saat ini 
$query_book = mysqli_query($conn, "SELECT * FROM books WHERE id = '$book_id'");

if (mysqli_num_rows($query_book) === 0) {
    header("Location: manage_books.php");
    exit;
}

$book = mysqli_fetch_assoc($query_book);

// --- PROSES UPDATE BUKU ---
if (isset($_POST['update_book'])) {
    $kode_buku = mysqli_real_escape_string($conn, $_POST['kode_buku']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $cover_image = mysqli_real_escape_string($conn, $_POST['cover_image']); 

    // Proses Upload PDF Baru (Opsional)
    $update_pdf_query = "";
    if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
        $pdf_ext = strtolower(pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION));
        if ($pdf_ext === 'pdf') {
            $pdf_name = "book_" . time() . ".pdf";
            
            if (move_uploaded_file($_FILES['file_pdf']['tmp_name'], "../storage/pdf/" . $pdf_name)) {
                if (!empty($book['file_pdf']) && file_exists("../storage/pdf/" . $book['file_pdf'])) {
                    unlink("../storage/pdf/" . $book['file_pdf']);
                }
                $update_pdf_query = ", file_pdf = '$pdf_name'";
                $book['file_pdf'] = $pdf_name; 
            } else {
                $error = "Gagal mengunggah file PDF ke server.";
            }
        } else {
            $error = "Format file tidak didukung. Harap unggah file .pdf";
        }
    }

    if (!isset($error)) {
        $cek_kode = mysqli_query($conn, "SELECT id FROM books WHERE kode_buku = '$kode_buku' AND id != '$book_id'");
        
        if(mysqli_num_rows($cek_kode) > 0) {
            $error = "Kode buku <b>$kode_buku</b> sudah digunakan oleh buku lain!";
        } else {
            // Eksekusi Update dihapus stoknya
            $query_update = "UPDATE books SET 
                                kode_buku = '$kode_buku', 
                                judul = '$judul', 
                                penulis = '$penulis', 
                                deskripsi = '$deskripsi', 
                                cover_image = '$cover_image', 
                                status = 'tersedia' 
                                $update_pdf_query
                             WHERE id = '$book_id'";
            
            if (mysqli_query($conn, $query_update)) {
                $success = "Data buku <b>$judul</b> berhasil diperbarui!";
                
                $book['kode_buku'] = $kode_buku;
                $book['judul'] = $judul;
                $book['penulis'] = $penulis;
                $book['deskripsi'] = $deskripsi;
                $book['cover_image'] = $cover_image;
            } else {
                $error = "Gagal memperbarui buku: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku - Admin PerpusMini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .navbar-brand { font-weight: 800; color: #212529 !important; }
        .nav-link { font-weight: 500; color: #6c757d; transition: color 0.3s; }
        .nav-link.active, .nav-link:hover { color: #0d6efd !important; }
        
        .custom-card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); background: white; overflow: hidden; }
        .card-header-custom { background-color: transparent; border-bottom: 1px solid #f0f0f0; padding: 1.5rem; font-weight: 700; }
        .form-control { border-radius: 10px; padding: 10px 15px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
            <i class="bi bi-shield-lock-fill text-warning me-2 fs-2"></i> Administrator Panel
        </a>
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

<div class="container mt-4 mb-5" style="max-width: 800px;">
    
    <a href="manage_books.php" class="btn btn-light border shadow-sm rounded-pill mb-4 px-4 fw-bold text-muted hover-primary">
        <i class="bi bi-arrow-left me-2"></i> Kembali
    </a>

    <div class="custom-card">
        <div class="card-header-custom text-primary d-flex align-items-center">
            <i class="bi bi-pencil-square me-2 fs-5"></i> <h5 class="mb-0 fw-bold">Edit Informasi Buku</h5>
        </div>
        <div class="card-body p-4 p-md-5">
            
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

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Kode Buku <span class="text-danger">*</span></label>
                    <input type="text" name="kode_buku" class="form-control fw-bold bg-light" value="<?= htmlspecialchars($book['kode_buku']) ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Judul Buku <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($book['judul']) ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Nama Penulis <span class="text-danger">*</span></label>
                    <input type="text" name="penulis" class="form-control" value="<?= htmlspecialchars($book['penulis']) ?>" required>
                </div>
                
                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Deskripsi Singkat / Sinopsis</label>
                    <textarea name="deskripsi" class="form-control" rows="5"><?= htmlspecialchars($book['deskripsi']) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small text-muted">Cover <span class="fw-normal">(Opsional)</span></label>
                    <input type="text" name="cover_image" class="form-control" value="<?= htmlspecialchars($book['cover_image']) ?>">
                </div>

                <div class="mb-5 bg-light p-3 rounded-3 border">
                    <label class="form-label fw-bold small text-dark"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> File E-Book (PDF) <span class="fw-normal text-muted">(Opsional)</span></label>
                    
                    <?php if(!empty($book['file_pdf'])): ?>
                        <div class="mb-2 small text-success"><i class="bi bi-check-circle-fill me-1"></i> Buku ini sudah memiliki file PDF terlampir.</div>
                    <?php else: ?>
                        <div class="mb-2 small text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Buku ini belum memiliki file PDF.</div>
                    <?php endif; ?>
                    
                    <input type="file" name="file_pdf" class="form-control form-control-sm" accept="application/pdf">
                    <div class="form-text small">Unggah dokumen PDF baru HANYA jika Anda ingin mengganti file yang lama.</div>
                </div>
                
                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="manage_books.php" class="btn btn-light border rounded-pill px-4 fw-bold">Batal</a>
                    <button type="submit" name="update_book" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>