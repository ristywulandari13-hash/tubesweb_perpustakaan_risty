<?php
include_once 'config.php';

if (!isset($_SESSION['login_status'])) {
    die("Akses Ilegal: Hak otorisasi ditolak!");
}

$id_peminjaman = isset($_GET['id_peminjaman']) ? (int)$_GET['id_peminjaman'] : 0;

$query_slip = "SELECT p.*, a.nama as nama_mhs, a.nim_nis, a.jurusan, b.judul as judul_buku, b.pengarang 
               FROM peminjaman p 
               JOIN anggota a ON p.id_anggota = a.id_anggota 
               JOIN buku b ON p.id_buku = b.id_buku 
               WHERE p.id_peminjaman = $id_peminjaman LIMIT 1";
$res_slip = mysqli_query($conn, $query_slip);

if (mysqli_num_rows($res_slip) === 0) {
    die("Error: Berkas nomor nota peminjaman tidak valid dalam database.");
}

$slip = mysqli_fetch_assoc($res_slip);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Bukti Peminjaman #SLIP-<?= $slip['id_peminjaman']; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #fff; color: #000; padding: 20px; max-width: 500px; margin: 0 auto; }
        .receipt-box { border: 1px dashed #000; padding: 20px; }
        .text-center { text-align: center; }
        .divider { border-top: 1px dashed #000; margin: 15px 0; }
        .flex-row { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13px; }
        .btn-print { background: #000; color: #fff; padding: 6px 12px; border: none; cursor: pointer; font-weight: bold; margin-bottom: 15px; width: 100%; }
        @media print { .btn-print { display: none !important; } body { padding: 0; } .receipt-box { border: none; } }
    </style>
</head>
<body>

    <button class="btn-print" onclick="window.print()">EKSEKUSI CETAK NOTA SLIP</button>

    <div class="receipt-box">
        <h3 class="text-center" style="margin: 0 0 4px 0;">BIBLIO-TECH PERPUSTAKAAN</h3>
        <p class="text-center" style="font-size: 11px; margin: 0;">Nota Bukti Resmi Penyerahan Buku Koleksi Pustaka</p>
        
        <div class="divider"></div>
        
        <div class="flex-row"><span>No. Transaksi</span> <span>#TRX-<?= $slip['id_peminjaman']; ?></span></div>
        <div class="flex-row"><span>Tanggal Pinjam</span> <span><?= date('d/m/Y', strtotime($slip['tgl_pinjam'])); ?></span></div>
        <div class="flex-row"><span>Batas Kembali</span> <span style="font-weight: bold;"><?= date('d/m/Y', strtotime($slip['tgl_kembali'])); ?></span></div>
        <div class="flex-row"><span>Status Berkas</span> <span><?= $slip['status']; ?></span></div>
        
        <div class="divider"></div>
        
        <div class="flex-row"><span style="font-weight: bold;">DATA PEMINJAM:</span></div>
        <div class="flex-row"><span>Nama Anggota</span> <span><?= $slip['nama_mhs']; ?></span></div>
        <div class="flex-row"><span>NIM / NIS</span> <span><?= $slip['nim_nis']; ?></span></div>
        <div class="flex-row"><span>Prodi / Jurusan</span> <span><?= $slip['jurusan']; ?></span></div>
        
        <div class="divider"></div>
        
        <div class="flex-row"><span style="font-weight: bold;">DAFTAR BUKU BAWAAN:</span></div>
        <div class="flex-row"><span style="width: 70%;"><?= $slip['judul_buku']; ?></span> <span style="width: 30%; text-align: right;">1 Eks.</span></div>
        <div class="flex-row"><span style="font-size: 11px; color:#555;">Oleh: <?= $slip['pengarang']; ?></span></div>
        
        <div class="divider"></div>
        
        <p class="text-center" style="font-size: 11px; margin: 15px 0 0 0;">* Harap kembalikan buku tepat waktu sebelum masa tenggat berakhir demi menghindari akumulasi tarif denda perpustakaan. Terima kasih *</p>
    </div>

</body>
</html>