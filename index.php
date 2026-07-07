<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

$is_admin = (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'administrator' || $_SESSION['role'] === 'ADMINISTRATOR'));

if (isset($_POST['execute_change_password_dash']) && !$is_admin) {
    $password_baru = $_POST['new_password'];
    $id_target = (int)$_SESSION['member_id'];
    
    $update_pw = "UPDATE anggota SET password = '$password_baru' WHERE id_anggota = $id_target";

    if (mysqli_query($conn, $update_pw)) {
        echo "<script>alert('Berhasil! Password Anda telah diperbarui.'); window.location.href='index.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui password.'); window.history.back();</script>";
        exit;
    }
}

include_once 'includes/layout_header.php';

/// ====================================================
// AMBIL DATA STATISTIK UNTUK ADMIN
// ====================================================
$total_buku = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as j FROM buku"))['j'];
$total_anggota = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as j FROM anggota"))['j'];
$total_pinjam_luar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as j FROM peminjaman WHERE status = 'Dipinjam'"))['j'];

// Hitung akumulasi kas denda dari riwayat pengembalian (Admin)
$query_denda_kas = mysqli_query($conn, "SELECT SUM(IFNULL(h.denda, 0)) as total FROM pengembalian h JOIN peminjaman p ON h.id_peminjaman = p.id_peminjaman");
$res_denda_kas = mysqli_fetch_assoc($query_denda_kas);
$total_denda_kas = isset($res_denda_kas['total']) && $res_denda_kas['total'] !== null ? (int)$res_denda_kas['total'] : 0;


// ====================================================
// AMBIL DATA STATISTIK UNTUK MAHASISWA / ANGGOTA AKTIF
// ====================================================
// Pastikan pencocokan ID Mahasiswa menggunakan session yang benar (id_anggota atau member_id)
$id_mhs_aktif = isset($_SESSION['id_anggota']) ? (int)$_SESSION['id_anggota'] : (isset($_SESSION['member_id']) ? (int)$_SESSION['member_id'] : 0);

$total_pinjam_saya = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as j FROM peminjaman WHERE id_anggota = $id_mhs_aktif"))['j'];
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Dashboard Analitik</h2>
            <p class="text-muted mb-0">Pemantauan metrik sirkulasi otomasi pustaka secara langsung.</p>
        </div>
    </div>

    <!-- ==================================================== -->
    <!-- WIDGET CARD BERDASARKAN ROLE LOGIN                  -->
    <!-- ==================================================== -->
    <?php if ($is_admin) : ?>
        <!-- LAYOUT 4 BOX METRIK ASLI KHUSUS ADMIN -->
        <div class="row mb-2">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="widget-card widget-blue">
                    <span class="widget-title">KOLEKSI BUKU</span>
                    <div class="widget-value"><?= $total_buku; ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-layer-group me-1"></i> Judul Terdaftar</span>
                    <div class="widget-icon"><i class="fa-solid fa-book"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="widget-card widget-green">
                    <span class="widget-title">ANGGOTA TERDAFTAR</span>
                    <div class="widget-value"><?= $total_anggota; ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-users me-1"></i> Jiwa Aktif</span>
                    <div class="widget-icon"><i class="fa-solid fa-user-group"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="widget-card widget-amber">
                    <span class="widget-title">PEMINJAMAN LUAR</span>
                    <div class="widget-value"><?= $total_pinjam_luar; ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-hourglass-half me-1"></i> Buku Belum Kembali</span>
                    <div class="widget-icon"><i class="fa-solid fa-business-time"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="widget-card widget-red">
                    <span class="widget-title">AKUMULASI KAS DENDA</span>
                    <div class="widget-value">Rp <?= number_format($total_denda_kas, 0, ',', '.'); ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-wallet me-1"></i> Dana Kas Masuk</span>
                    <div class="widget-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
                </div>
            </div>
        </div>
    <?php else : ?>
        <!-- LAYOUT 2 BOX METRIK KHUSUS MAHASISWA -->
        <div class="row mb-2">
            <div class="col-xl-6 col-md-6 mb-4">
                <div class="widget-card widget-blue">
                    <span class="widget-title">KOLEKSI BUKU</span>
                    <div class="widget-value"><?= $total_buku; ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-layer-group me-1"></i> Judul Terdaftar</span>
                    <div class="widget-icon"><i class="fa-solid fa-book"></i></div>
                </div>
            </div>
            <div class="col-xl-6 col-md-6 mb-4">
                <div class="widget-card widget-amber">
                    <span class="widget-title">RIWAYAT BUKU YANG SAYA PINJAM</span>
                    <div class="widget-value"><?= $total_pinjam_saya; ?></div>
                    <span class="small opacity-75"><i class="fa-solid fa-clock-rotate-left me-1"></i> Total Histori Peminjaman</span>
                    <div class="widget-icon"><i class="fa-solid fa-history"></i></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- MESIN PENCARI MULTI-TABEL ASLI -->
    <div class="enterprise-card mb-4">
        <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-magnifying-glass text-primary me-2"></i>Mesin Pencari Informasi Multi-Tabel</h5>
        <form method="GET" action="" class="mb-0" id="globalSearchForm">
            <div class="input-group">
                <input type="text" id="search_keyword" name="search_keyword" class="form-control form-control-lg text-dark" placeholder="Masukkan judul buku, nama anggota, nomor induk, atau pengarang..." value="<?= isset($_GET['search_keyword']) ? htmlspecialchars($_GET['search_keyword']) : ''; ?>" required autocomplete="off">
            </div>
        </form>
        <script>
            (function(){
                // Debounce helper to avoid firing request on every keystroke instantly
                function debounce(fn, wait) {
                    var t;
                    return function() {
                        var ctx = this, args = arguments;
                        clearTimeout(t);
                        t = setTimeout(function(){ fn.apply(ctx, args); }, wait);
                    };
                }

                var input = document.getElementById('search_keyword');
                var form = document.getElementById('globalSearchForm');

                if (input && form) {
                    // When user types, wait 500ms after last keystroke then submit the form
                    input.addEventListener('input', debounce(function(e){
                        // Only submit if there is at least 1 character
                        if (this.value.trim().length >= 1) {
                            form.submit();
                        } else {
                            // If cleared, still submit to show full list
                            form.submit();
                        }
                    }, 500));
                }
            })();
        </script>
    </div>

    <!-- ==================================================== -->
    <!-- KONDISI STRUKTUR BAWAH (GANTI PASSWORD & KATALOG)     -->
    <!-- ==================================================== -->
    <div class="row mb-4">
        <?php if (!$is_admin) : ?>
            <!-- FORM GANTI PASSWORD HANYA MUNCUL DI MAHASISWA -->
            <div class="col-xl-4 col-lg-5 mb-4">
                <div class="enterprise-card">
                    <div class="enterprise-card-header mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-key text-warning me-2"></i>Ubah Keamanan Akun</h5>
                    </div>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label text-dark fw-medium">Akun Anda</label>
                            <?php
                                $nim_display = isset($_SESSION['petugas_user']) ? htmlspecialchars($_SESSION['petugas_user']) : '';
                                $name_display = isset($_SESSION['petugas_nama']) ? ' - ' . htmlspecialchars($_SESSION['petugas_nama']) : '';
                            ?>
                            <input type="text" class="form-control bg-light text-dark fw-bold" value="<?= $nim_display . $name_display; ?>" readonly>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-dark fw-medium">Masukkan Password Baru</label>
                            <input type="password" name="new_password" class="form-control text-dark" placeholder="Ketik sandi baru Anda..." required minlength="4">
                        </div>
                        <button type="submit" name="execute_change_password_dash" class="btn btn-warning w-100 py-2 text-white fw-bold" onclick="return confirm('Apakah Anda yakin ingin memperbarui kata sandi akun?')">
                            <i class="fa-solid fa-shield-halved me-2"></i>Eksekusi Ganti Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- KATALOG BUKU UKURAN SEDANG JIKA LOGGED AS MAHASISWA -->
            <div class="col-xl-8 col-lg-7 mb-4">
        <?php else : ?>
            <!-- JIKA ADMIN, KATALOG BUKU OTOMATIS MELEBAR PENUH (100%) KARENA FORM PASSWORDNYA SEMBUNYI -->
            <div class="col-lg-12 mb-4">
        <?php endif; ?>
        
            <div class="enterprise-card">
                <div class="enterprise-card-header mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-book-bookmark text-info me-2"></i>Katalog Koleksi Buku Perpustakaan</h5>
                </div>
                <div class="table-responsive custom-data-table">
                    <?php
                    $search_keyword = isset($_GET['search_keyword']) ? trim($_GET['search_keyword']) : '';
                    $search_keyword_safe = !empty($search_keyword) ? mysqli_real_escape_string($conn, $search_keyword) : '';

                    if (!empty($search_keyword_safe)) {
                        echo '<div class="alert alert-info py-2 mb-3">Hasil pencarian untuk: <strong>' . htmlspecialchars($search_keyword) . '</strong></div>';
                    }
                    ?>
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 8%;">Sampul</th>
                                <th>Judul Koleksi Buku</th>
                                <th>Pengarang</th>
                                <th>Penerbit</th>
                                <th class="text-center">Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $buku_query = "SELECT * FROM buku";
                            if (!empty($search_keyword_safe)) {
                                $buku_query .= " WHERE judul LIKE '%$search_keyword_safe%' OR pengarang LIKE '%$search_keyword_safe%' OR penerbit LIKE '%$search_keyword_safe%'";
                            }
                            $buku_query .= " ORDER BY judul ASC";

                            $all_buku_q = mysqli_query($conn, $buku_query);
                            if (mysqli_num_rows($all_buku_q) === 0) {
                                echo '<tr><td colspan="4" class="text-center text-muted py-3">' . (!empty($search_keyword) ? 'Tidak ada hasil pencarian untuk kata kunci tersebut.' : 'Belum ada koleksi buku yang tersimpan.') . '</td></tr>';
                            }
                            while ($bk = mysqli_fetch_assoc($all_buku_q)):
                                $img_render = (!empty($bk['foto']) && file_exists("images/covers/".$bk['foto'])) ? "images/covers/".$bk['foto'] : "https://placehold.co/120x160?text=No+Cover";
                                if ($bk['stok'] > 0) {
                                    $stok_badge = '<span class="badge bg-success text-white px-2 py-1 fw-bold">Tersedia ('.$bk['stok'].')</span>';
                                } else {
                                    $stok_badge = '<span class="badge bg-danger text-white px-2 py-1 fw-bold">Stok Habis</span>';
                                }
                            ?>
                            <tr>
                                <td><img src="<?= $img_render; ?>" class="img-cover-table" alt="Sampul <?= htmlspecialchars($bk['judul']); ?>"></td>
                                <td><strong class="text-dark"><?= htmlspecialchars($bk['judul']); ?></strong></td>
                                <td><?= htmlspecialchars($bk['pengarang']); ?></td>
                                <td><?= htmlspecialchars($bk['penerbit']); ?></td>
                                <td class="text-center"><?= $stok_badge; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- LOG AKTIVITAS PEMINJAMAN TERKINI ASLI -->
    <div class="row">
        <div class="col-lg-12">
            <div class="enterprise-card">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-info me-2"></i>Log Aktivitas Peminjaman Terkini</h5>
                </div>
                <div class="table-responsive custom-data-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama Peminjam</th>
                                <th>Judul Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Kembali</th>
                                <th>Status Berjalan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($is_admin) {
                                $log_q = "SELECT p.*, a.nama as nama_mhs, b.judul as judul_buku FROM peminjaman p 
                                          JOIN anggota a ON p.id_anggota = a.id_anggota 
                                          JOIN buku b ON p.id_buku = b.id_buku 
                                          ORDER BY p.id_peminjaman DESC LIMIT 5";
                            } else {
                                $log_q = "SELECT p.*, a.nama as nama_mhs, b.judul as judul_buku FROM peminjaman p 
                                          JOIN anggota a ON p.id_anggota = a.id_anggota 
                                          JOIN buku b ON p.id_buku = b.id_buku 
                                          WHERE p.id_anggota = $id_mhs_aktif
                                          ORDER BY p.id_peminjaman DESC LIMIT 5";
                            }
                            
                            $log_res = mysqli_query($conn, $log_q);
                            if (mysqli_num_rows($log_res) == 0) {
                                echo '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat aktivitas peminjaman.</td></tr>';
                            }
                            while($log = mysqli_fetch_assoc($log_res)):
                                $status_badge = ($log['status'] == 'Dipinjam') ? '<span class="badge bg-warning text-white">Dipinjam</span>' : '<span class="badge bg-success text-white">Kembali</span>';
                            ?>
                            <tr>
                                <td><strong><?= $log['nama_mhs']; ?></strong></td>
                                <td><?= $log['judul_buku']; ?></td>
                                <td><?= date('d M Y', strtotime($log['tgl_pinjam'])); ?></td>
                                <td><?= date('d M Y', strtotime($log['tgl_kembali'])); ?></td>
                                <td><?= $status_badge; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/layout_footer.php'; ?>