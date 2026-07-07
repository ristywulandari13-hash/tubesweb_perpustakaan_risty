<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

$durasi_timeout = 200; 

if (isset($_SESSION['terakhir_aktif'])) {
    $durasi_nganggur = time() - $_SESSION['terakhir_aktif'];
    
    if ($durasi_nganggur > $durasi_timeout) {
        session_unset();
        session_destroy();
        header("Location: login.php?pesan=sesi_habis");
        exit;
    }
}

$_SESSION['terakhir_aktif'] = time();

$active_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risty Write — Administrator Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

    <aside class="app-sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">
                <span>Risty</span><strong>Write</strong>
            </div>
            <div class="user-profile-mini">
                <div class="avatar-box">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="user-info">
                    <h6 class="mb-0 text-white truncate-text" style="font-size: 13px; font-weight: 600;"><?= htmlspecialchars($_SESSION['petugas_nama']); ?></h6>
                    <small class="text-uppercase font-monospace" style="font-size: 9px; color: #94a3b8; letter-spacing: 0.5px;">
                        <?= (isset($_SESSION['role']) && $_SESSION['role'] === 'anggota') ? 'Anggota' : 'Administrator'; ?>
                    </small>
                </div>

            </div>
        </div>
        
        <nav class="sidebar-nav">
            <span class="nav-category-title">Menu Utama</span>
            <a href="index.php" class="nav-item-link <?= ($active_page == 'index.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-house"></i> <span>Dashboard Analitik</span>
            </a>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
                <span class="nav-category-title">Data Master Utama</span>
                <a href="kategori.php" class="nav-item-link <?= ($active_page == 'kategori.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-bookmark"></i> <span>Kategori Buku</span>
                </a>
                <a href="buku.php" class="nav-item-link <?= ($active_page == 'buku.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-book"></i> <span>Katalog Koleksi</span>
                </a>
                <a href="anggota.php" class="nav-item-link <?= ($active_page == 'anggota.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-address-card"></i> <span>Registrasi Anggota</span>
                </a>
                <a href="petugas.php" class="nav-item-link <?= ($active_page == 'petugas.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-user-gear"></i> <span>Manajemen Petugas</span>
                </a>
            <?php endif; ?>
            
            <span class="nav-category-title">Sirkulasi & Transaksi</span>
            <a href="peminjaman.php" class="nav-item-link <?= ($active_page == 'peminjaman.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-arrow-up-from-bracket"></i> 
                <span><?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'Peminjaman Baru' : 'Riwayat Pinjaman Saya'; ?></span>
            </a>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
                <a href="pengembalian.php" class="nav-item-link <?= ($active_page == 'pengembalian.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-arrow-down-to-bracket"></i> <span>Form Pengembalian</span>
                </a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
                <span class="nav-category-title">Pelaporan</span>
                <a href="laporan.php" class="nav-item-link <?= ($active_page == 'laporan.php') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-lines"></i> <span>Laporan Terintegrasi</span>
                </a>
            <?php endif; ?>
            
            <div class="sidebar-divider"></div>
            
            <a href="logout.php" class="nav-item-link logout-btn" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem Risty Write?')">
                <i class="fa-solid fa-power-off"></i> <span>Keluar Sistem</span>
            </a>
        </nav>
    </aside>

    <main class="app-main-viewport">
        <header class="app-topbar d-flex justify-content-between align-items-center">
            <div class="topbar-left-info">
                <span style="font-size: 13px; font-weight: 500; color: var(--text-muted);">
                    <i class="fa-regular fa-calendar me-2"></i><?= date('l, d F Y'); ?>
                </span>
            </div>
            <div class="topbar-right-info">
                <span class="badge px-3 py-2">
                    <i class="fa-solid fa-circle text-success me-2" style="font-size: 8px;"></i>System Active
                </span>
            </div>
        </header>