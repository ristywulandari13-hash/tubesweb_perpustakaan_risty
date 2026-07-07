<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

// Proteksi Keamanan: Pastikan hanya admin yang bisa mengeksekusi file ini
if (!isset($_SESSION['login_status']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses ditolak! Anda bukan admin.'); window.location.href='peminjaman.php';</script>";
    exit;
}

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_peminjaman = (int)$_GET['id'];
    $aksi = $_GET['aksi'];

    // Cari ID Buku berdasarkan ID Peminjaman
    $peminjaman_query = mysqli_query($conn, "SELECT id_buku FROM peminjaman WHERE id_peminjaman = $id_peminjaman");
    $data_p = mysqli_fetch_assoc($peminjaman_query);

    if ($data_p) {
        $id_buku = $data_p['id_buku'];

        if ($aksi === 'setuju') {
            // Cek ketersediaan stok sebelum menyetujui
            $stok_query = mysqli_query($conn, "SELECT stok FROM buku WHERE id_buku = $id_buku");
            $buku = mysqli_fetch_assoc($stok_query);

            if ($buku && $buku['stok'] > 0) {
                // Update status transaksi dan potong stok buku fisik
                mysqli_query($conn, "UPDATE peminjaman SET status = 'Dipinjam' WHERE id_peminjaman = $id_peminjaman");
                mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id_buku = $id_buku");
                
                echo "<script>alert('Peminjaman berhasil disetujui!'); window.location.href='peminjaman.php';</script>";
            } else {
                echo "<script>alert('Gagal! Stok buku sudah habis, tidak dapat disetujui.'); window.location.href='peminjaman.php';</script>";
            }

        } elseif ($aksi === 'tolak') {
            // Update status transaksi menjadi ditolak
            mysqli_query($conn, "UPDATE peminjaman SET status = 'Ditolak' WHERE id_peminjaman = $id_peminjaman");
            echo "<script>alert('Peminjaman telah ditolak.'); window.location.href='peminjaman.php';</script>";
        }
    } else {
        echo "<script>alert('Data transaksi tidak ditemukan.'); window.location.href='peminjaman.php';</script>";
    }
} else {
    header("Location: peminjaman.php");
    exit;
}
?>