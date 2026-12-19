<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        /* ========================================================
           OVERRIDE TEMA BOOTSTRAP: UBAH JADI PINK PASTEL LEMBUT
           ======================================================== */
        :root {
            --bs-primary: #ff9eb5;
            --bs-primary-rgb: 255, 158, 181;
        }
        .text-primary { color: #ff9eb5 !important; }
        .bg-primary { background-color: #ff9eb5 !important; }
        .btn-primary {
            background-color: #ff9eb5 !important;
            border-color: #ff9eb5 !important;
            color: white !important;
        }
        .btn-primary:hover, .btn-primary:active {
            background-color: #ff7ea5 !important;
            border-color: #ff7ea5 !important;
        }
        .btn-primary:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 158, 181, 0.5) !important;
        }
        .btn-outline-primary {
            color: #ff9eb5 !important;
            border-color: #ff9eb5 !important;
        }
        .btn-outline-primary:hover {
            background-color: #ff9eb5 !important;
            color: white !important;
        }

        /* Kustomisasi CSS tambahan untuk mempercantik tampilan */
        html {
            scroll-behavior: smooth; 
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 70px; 
        }
        
        /* Latar belakang "Soft Mesh Gradient" bernuansa Pink Pastel Ekstra Lembut */
        .hero-section {
            min-height: calc(100vh - 70px);
            display: flex;
            align-items: center;
            background-color: #fffafb; 
            background-image: 
                radial-gradient(at 10% 20%, rgba(255, 158, 181, 0.15) 0px, transparent 50%),
                radial-gradient(at 90% 80%, rgba(255, 192, 203, 0.18) 0px, transparent 50%),
                radial-gradient(at 90% 20%, rgba(255, 158, 181, 0.10) 0px, transparent 50%),
                radial-gradient(at 10% 80%, rgba(255, 192, 203, 0.10) 0px, transparent 50%);
            position: relative;
            overflow: hidden;
        }
        
        .brand-logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: #ff9eb5;
            letter-spacing: 0.5px;
        }
        .hero-image {
            transition: transform 0.3s ease;
        }
        .hero-image:hover {
            transform: translateY(-10px);
        }
        .nav-link {
            font-weight: 500;
            color: #495057;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: #ff9eb5 !important;
        }
        .feature-icon {
            font-size: 2.5rem;
            color: #ff9eb5;
            margin-bottom: 1rem;
        }

        /* Style untuk Footer Gelap & Ikon Sosial Media */
        .footer-dark {
            background-color: #212529; 
            color: #f8f9fa;
        }
        .social-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            transition: all 0.3s ease;
        }
        .social-icon:hover {
            background-color: #ff9eb5; 
            color: white;
            transform: translateY(-3px); 
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light fixed-top bg-white shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand brand-logo d-flex align-items-center" href="#beranda">
                <i class="bi bi-book-half text-primary me-2 fs-2"></i> 
                Perpus<span class="text-dark">Mini</span>
            </a>
            
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#beranda">Beranda</a>
                    </li>
                    <li class="nav-item me-3">
                        <a class="nav-link" href="#fitur">Fitur</a>
                    </li>
                    <li class="nav-item me-4">
                        <a class="nav-link" href="#tentang">Tentang Kami</a>
                    </li>
                    <li class="nav-item d-none d-lg-block">
                        <a href="auth/login.php" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">Mulai</a>
                    </li>
                </ul>
                <div class="d-lg-none mt-3">
                    <a href="auth/login.php" class="btn btn-primary rounded-pill w-100 fw-bold">Mulai Membaca</a>
                </div>
            </div>
        </div>
    </nav>

    <section id="beranda" class="hero-section">
        <div class="container mt-4">
            <div class="row align-items-center">
                
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <span class="badge bg-primary bg-opacity-10 text-white px-3 py-2 rounded-pill mb-3 fw-bold">
                        Perpustakaan Online
                    </span>
                    <h1 class="display-4 fw-bold text-dark mb-4">
                        Jelajahi Dunia Lewat <span class="text-primary">Lembaran Digital</span>
                    </h1>
                    <p class="lead text-secondary mb-5 pe-lg-4">
                        Tempat terbaik untuk menemukan, meminjam, dan membaca koleksi buku-buku favoritmu secara online. Tingkatkan wawasan dan literasimu sekarang juga bersama kami.
                    </p>
                    
                    <div class="d-grid gap-3 d-md-flex justify-content-md-start">
                        <a href="auth/login.php" class="btn btn-primary btn-lg px-5 shadow-sm rounded-pill d-flex align-items-center justify-content-center">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Masuk
                        </a>
                        <a href="auth/register.php" class="btn btn-outline-primary btn-lg px-5 rounded-pill d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-plus me-2"></i> Daftar Akun
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-6 text-center">
                    <img src="https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                         alt="Ilustrasi Membaca Buku" 
                         class="img-fluid rounded-4 shadow-lg hero-image"
                         style="border: 10px solid white;">
                </div>

            </div>
        </div>
    </section>

    <section id="fitur" class="py-5 bg-white">
        <div class="container py-5">
            <div class="text-center mb-5">
                <span class="text-primary fw-bold text-uppercase tracking-wider">Layanan Kami</span>
                <h2 class="fw-bold text-dark mt-2">Fitur Unggulan PerpusMini</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4 text-center px-4">
                    <div class="feature-icon"><i class="bi bi-phone"></i></div>
                    <h5 class="fw-bold text-dark">Akses Kapan Saja</h5>
                    <p class="text-muted">Baca buku favoritmu langsung dari browser HP atau Laptop tanpa perlu mengunduh aplikasi tambahan.</p>
                </div>
                <div class="col-md-4 text-center px-4">
                    <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                    <h5 class="fw-bold text-dark">Keamanan Digital</h5>
                    <p class="text-muted">Sistem kami dilengkapi dengan teknologi Anti-Screenshot dan Watermark untuk melindungi Hak Cipta penulis.</p>
                </div>
                <div class="col-md-4 text-center px-4">
                    <div class="feature-icon"><i class="bi bi-bookmark-star"></i></div>
                    <h5 class="fw-bold text-dark">Auto-Bookmark</h5>
                    <p class="text-muted">Tinggalkan buku kapan saja. Sistem akan otomatis menyimpan halaman terakhir yang kamu baca.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="tentang" class="py-5 bg-light">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0 pe-lg-5">
                    <span class="text-primary fw-bold text-uppercase tracking-wider">Tentang Kami</span>
                    <h2 class="fw-bold text-dark mt-2 mb-4">Membangun Ekosistem Literasi Digital</h2>
                    <p class="text-secondary text-lg" style="line-height: 1.8;">
                        PerpusMini hadir sebagai solusi modern untuk menjembatani kesenjangan akses literasi. Kami percaya bahwa pengetahuan harus mudah dijangkau oleh siapa saja, di mana saja.
                    </p>
                    <p class="text-secondary" style="line-height: 1.8;">
                        Melalui platform e-library ini, kami menyediakan ribuan koleksi buku digital yang dikelola secara profesional, aman, dan memprioritaskan kenyamanan membaca bagi setiap anggota perpustakaan kami.
                    </p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-6">
                            <img src="https://images.unsplash.com/photo-1568667256549-094345857637?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Library 1" class="img-fluid rounded-4 shadow-sm mb-3">
                            <div class="bg-primary text-white p-4 rounded-4 shadow-sm text-center">
                                <h3 class="fw-bold mb-0">1000+</h3>
                                <small>Koleksi Buku</small>
                            </div>
                        </div>
                        <div class="col-6 mt-4">
                            <div class="bg-dark text-white p-4 rounded-4 shadow-sm text-center mb-3">
                                <h3 class="fw-bold mb-0">24/7</h3>
                                <small>Akses Online</small>
                            </div>
                            <img src="https://images.unsplash.com/photo-1521587760476-6c12a4b040da?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Library 2" class="img-fluid rounded-4 shadow-sm">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer-dark py-5">
        <div class="container">
            <div class="row g-4">
                
                <div class="col-lg-6 pe-lg-5">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-book-half text-primary me-2 fs-3"></i> 
                        <span class="fs-4 fw-bold text-white">Perpus<span class="text-primary">Mini</span></span>
                    </div>
                    <p class="text-white-50 small" style="line-height: 1.8;">
                        PerpusMini adalah platform e-library modern yang memberikan kemudahan akses ke ribuan koleksi buku digital secara aman dan nyaman. Tingkatkan literasi Anda bersama kami, kapan saja dan di mana saja.
                    </p>
                </div>
                
                <div class="col-lg-3">
                    <h5 class="fw-bold mb-4 text-white">Hubungi Kami</h5>
                    <ul class="list-unstyled text-white-50 small">
                        <li class="mb-3 d-flex align-items-center">
                            <i class="bi bi-envelope-at me-2 text-primary fs-5"></i> help@perpusmini.com
                        </li>
                    </ul>
                </div>
                
                <div class="col-lg-3">
                    <h5 class="fw-bold mb-4 text-white">Ikuti Kami</h5>
                    <div class="d-flex gap-2">
                        <a href="javascript:void(0)" class="social-icon text-decoration-none" title="Facebook">
                            <i class="bi bi-facebook"></i>
                        </a>
                        <a href="javascript:void(0)" class="social-icon text-decoration-none" title="X / Twitter">
                            <i class="bi bi-twitter-x"></i>
                        </a>
                        <a href="javascript:void(0)" class="social-icon text-decoration-none" title="Instagram">
                            <i class="bi bi-instagram"></i>
                        </a>
                    </div>
                </div>

            </div>
            
            <hr class="border-secondary mt-5 mb-4 opacity-25">
            
            <div class="text-center text-white-50 small">
                &copy; <?= date('Y') ?> PerpusMini. Seluruh hak cipta dilindungi.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>