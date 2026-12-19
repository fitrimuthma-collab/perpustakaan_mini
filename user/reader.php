<?php
session_start();
require '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$borrow_id = (int)$_GET['id'];

// Ambil data peminjaman, info user, dan last_page
$query = mysqli_query($conn, "SELECT b.*, bk.judul, u.nama_lengkap, u.nim 
                               FROM borrowings b 
                               JOIN books bk ON b.book_id = bk.id 
                               JOIN users u ON b.user_id = u.id
                               WHERE b.id = '$borrow_id' AND b.user_id = '$user_id'");

$data = mysqli_fetch_assoc($query);

// Validasi akses tambahan jika langsung mengetik URL
if (!$data || $data['is_approved'] != 1 || $data['status'] !== 'dipinjam') {
    echo "<script>alert('Akses tidak valid atau masa pinjam telah habis.'); window.location='my_books.php';</script>";
    exit;
}

// Cek kedaluwarsa 5 hari
$now = new DateTime();
$expiry = new DateTime($data['expiry_date']);
if ($now > $expiry) {
    echo "<script>alert('Masa pinjam 5 hari sudah berakhir.'); window.location='my_books.php';</script>";
    exit;
}

$nama_user = !empty($data['nama_lengkap']) ? $data['nama_lengkap'] : "User";
$nim_user = !empty($data['nim']) ? $data['nim'] : "N/A";
$last_page_read = (!empty($data['last_page']) && $data['last_page'] > 0) ? (int)$data['last_page'] : 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Membaca: <?= htmlspecialchars($data['judul']) ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #2c2e33; margin: 0; user-select: none; -webkit-user-select: none; color: white; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        
        .reader-navbar { background: #1a1b1e; padding: 12px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.5); z-index: 100; }
        .reader-controls { background: #25262b; padding: 10px; border-top: 1px solid #373a40; display: flex; justify-content: center; align-items: center; gap: 15px; }
        
        #pdf-render-container { flex: 1; overflow: auto; display: flex; justify-content: center; align-items: flex-start; padding: 30px; }
        
        .canvas-wrapper { position: relative; display: inline-block; box-shadow: 0 10px 30px rgba(0,0,0,0.6); background: white; }
        canvas { display: block; max-width: 100%; height: auto; }
        
        .textLayer { display: none !important; }

        /* BAGIAN BARU: Layar Hitam Anti-Screenshot */
        #blackout-screen {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background-color: #000000; z-index: 99999;
            display: none; /* Sembunyikan secara default */
            flex-direction: column; justify-content: center; align-items: center;
        }
    </style>
</head>
<body oncontextmenu="return false">

<div id="blackout-screen">
    <i class="bi bi-shield-lock-fill text-danger mb-3" style="font-size: 6rem;"></i>
    <h2 class="text-danger fw-bold text-center">TANGKAPAN LAYAR DIBLOKIR</h2>
    <p class="text-secondary text-center">Demi melindungi Hak Cipta, membaca hanya dapat dilakukan saat layar aktif.</p>
</div>

<div class="reader-navbar d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
        <a href="my_books.php" class="text-white text-decoration-none me-3 hover-primary"><i class="bi bi-arrow-left fs-4"></i></a>
        <h6 class="mb-0 fw-bold text-truncate" style="max-width: 300px;"><?= htmlspecialchars($data['judul']) ?></h6>
    </div>
    <div class="small text-warning fw-bold">
        <i class="bi bi-clock-history"></i> Kedaluwarsa: <?= date('d M, H:i', strtotime($data['expiry_date'])) ?>
    </div>
</div>

<div id="pdf-render-container">
    <div id="loading-spinner" class="text-center mt-5 text-muted">
        <div class="spinner-border text-primary mb-3" role="status"></div>
        <p>Memuat dan mendekripsi buku...</p>
    </div>
    
    <div class="canvas-wrapper d-none" id="canvas-wrapper">
        <canvas id="the-canvas"></canvas>
    </div>
</div>

<div class="reader-controls">
    <button class="btn btn-outline-light btn-sm rounded-pill px-4" id="prev-page" disabled>
        <i class="bi bi-chevron-left me-1"></i> Prev
    </button>
    <span class="fw-bold px-3 py-1 bg-dark rounded-pill">
        Hal <span id="page-num" class="text-primary">0</span> dari <span id="page-count">0</span>
    </span>
    <button class="btn btn-outline-light btn-sm rounded-pill px-4" id="next-page" disabled>
        Next <i class="bi bi-chevron-right ms-1"></i>
    </button>
</div>

<script>
    // --- 1. FITUR KEAMANAN ANTI-SCREENSHOT ---
    const blackout = document.getElementById('blackout-screen');

    // Trik 1: Hitamkan layar saat browser kehilangan fokus (Buka Snipping Tool / Alt+Tab)
    window.addEventListener('blur', function() {
        blackout.style.display = 'flex';
    });

    // Kembalikan layar normal saat kembali ke browser
    window.addEventListener('focus', function() {
        blackout.style.display = 'none';
    });

    // Trik 2: Hitamkan sebentar & kosongkan Clipboard jika tombol PrintScreen ditekan
    document.addEventListener('keyup', function(e) {
        if (e.key === 'PrintScreen' || e.keyCode === 44) {
            // Timpa gambar di clipboard dengan teks peringatan
            navigator.clipboard.writeText("Tangkapan layar dilindungi hak cipta.");
            blackout.style.display = 'flex';
            setTimeout(() => { blackout.style.display = 'none'; }, 10000);
        }
    });

    // Trik 3: Blokir tombol pintasan Save/Print/Inspect
    document.onkeydown = function(e) {
        if (e.key === "F12" || (e.ctrlKey && (e.key === "s" || e.key === "S" || e.key === "p" || e.key === "P" || e.key === "u" || e.key === "U"))) {
            alert("🔒 Peringatan Keamanan: Tindakan ini dilarang.");
            e.preventDefault();
            return false;
        }
    };


    // --- 2. RENDER PDF.JS ---
    const url = 'stream_pdf.php?id=<?= $borrow_id ?>';
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

    let pdfDoc = null,
        pageNum = <?= $last_page_read ?>, 
        pageRendering = false,
        pageNumPending = null,
        scale = 1.3,
        canvas = document.getElementById('the-canvas'),
        ctx = canvas.getContext('2d'),
        wrapper = document.getElementById('canvas-wrapper'),
        spinner = document.getElementById('loading-spinner');

    function renderPage(num) {
        pageRendering = true;
        pdfDoc.getPage(num).then(function(page) {
            let viewport = page.getViewport({ scale: scale });
            canvas.height = viewport.height;
            canvas.width = viewport.width;

            let renderContext = { canvasContext: ctx, viewport: viewport };
            let renderTask = page.render(renderContext);
            
            renderTask.promise.then(function() {
                pageRendering = false;
                if (pageNumPending !== null) {
                    renderPage(pageNumPending);
                    pageNumPending = null;
                }
            });
        });

        document.getElementById('page-num').textContent = num;
        document.getElementById('prev-page').disabled = (num <= 1);
        document.getElementById('next-page').disabled = (num >= pdfDoc.numPages);

        let formData = new FormData();
        formData.append('borrow_id', <?= $borrow_id ?>);
        formData.append('page', num);
        fetch('update_page.php', { method: 'POST', body: formData }).catch(e => console.log("Gagal simpan halaman"));
    }

    function queueRenderPage(num) {
        if (pageRendering) pageNumPending = num;
        else renderPage(num);
    }

    document.getElementById('prev-page').addEventListener('click', function() {
        if (pageNum <= 1) return;
        pageNum--; queueRenderPage(pageNum);
        document.getElementById('pdf-render-container').scrollTop = 0;
    });

    document.getElementById('next-page').addEventListener('click', function() {
        if (pageNum >= pdfDoc.numPages) return;
        pageNum++; queueRenderPage(pageNum);
        document.getElementById('pdf-render-container').scrollTop = 0;
    });

    pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
        pdfDoc = pdfDoc_;
        document.getElementById('page-count').textContent = pdfDoc.numPages;
        spinner.classList.add('d-none');
        wrapper.classList.remove('d-none');
        
        if(pageNum > pdfDoc.numPages) pageNum = pdfDoc.numPages;
        renderPage(pageNum);
    }).catch(function(err) {
        spinner.innerHTML = `<div class="alert alert-danger mx-4">Gagal memuat buku. Pastikan file PDF tersedia.</div>`;
    });
</script>

</body>
</html>