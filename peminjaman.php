<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

// Validasi Login: Pastikan user sudah login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['execute_borrow_transaction'])) {
    // Pengkondisian ID Anggota sesuai role login
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $id_anggota = (int)$_POST['id_anggota'];
    } else {
        $id_anggota = (int)$_SESSION['member_id'];
    }

    $today = date('Y-m-d');
    $tgl_pinjam = $today;

    if (empty($tgl_pinjam) || $tgl_pinjam != $today) {
        echo "<script>alert('Gagal! Tanggal peminjaman admin harus hari ini.'); window.history.back();</script>";
        exit;
    }

    $tgl_kembali = date('Y-m-d', strtotime($tgl_pinjam . ' +7 days'));
    
    $daftar_buku = isset($_POST['id_buku']) ? $_POST['id_buku'] : []; 

    if (empty($daftar_buku)) {
        echo "<script>alert('Gagal! Harap centang minimal 1 buku yang ingin dipinjam.'); window.history.back();</script>";
        exit;
    }

    foreach ($daftar_buku as $id_buku_dipilih) {
        $id_buku_clean = (int)$id_buku_dipilih;

        $stock_check_query = mysqli_query($conn, "SELECT stok FROM buku WHERE id_buku = $id_buku_clean");
        $stock_row = mysqli_fetch_assoc($stock_check_query);

        if ($stock_row && $stock_row['stok'] > 0) {
            // Jika mahasiswa yang input, status otomatis menjadi 'Menunggu'
            $status_awal = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'Dipinjam' : 'Menunggu';

            mysqli_query($conn, "INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_kembali, status) 
                                 VALUES ($id_anggota, $id_buku_clean, '$tgl_pinjam', '$tgl_kembali', '$status_awal')");
            
            // Stok HANYA berkurang jika admin yang mendaftarkan langsung
            if ($status_awal === 'Dipinjam') {
                mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id_buku = $id_buku_clean");
            }
        } else {
            echo "<script>alert('Gagal! Salah satu buku yang dipilih sedang habis.'); window.history.back();</script>";
            exit;
        }
    }

    $is_admin_submit = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    $success_message = $is_admin_submit
        ? 'Berhasil mencatat peminjaman buku untuk anggota.'
        : 'Berhasil diajukan! Silakan tunggu konfirmasi/persetujuan dari Admin.';

    echo "<script>alert('$success_message'); window.location.href='peminjaman.php';</script>";
    exit;
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="enterprise-card h-100">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-keyboard text-warning me-2"></i>Sirkulasi Pinjam</h5>
                </div>
                
                <form method="POST" action="" id="jqueryCirculationForm">
                    <div class="mb-3">
                        <label class="form-label text-dark fw-medium">Profil Peminjam</label>
                        
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
                            <select name="id_anggota" class="form-select text-dark" required>
                                <option value="">-- Pilih Anggota --</option>
                                <?php
                                $ang_res = mysqli_query($conn, "SELECT id_anggota, nim_nis, nama FROM anggota ORDER BY nama ASC");
                                while($a = mysqli_fetch_assoc($ang_res)) {
                                    echo "<option value='{$a['id_anggota']}'>{$a['nim_nis']} - {$a['nama']}</option>";
                                }
                                ?>
                            </select>
                        <?php else : ?>
                            <input type="text" class="form-control bg-light text-dark fw-bold" value="<?= htmlspecialchars($_SESSION['petugas_user']); ?> - <?= htmlspecialchars($_SESSION['petugas_nama']); ?>" readonly>
                            <small class="text-muted mt-1 d-block">Sistem mendeteksi data peminjaman otomatis atas nama Anda.</small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-dark">Pilih Koleksi Buku (Bisa Centang Lebih dari 1)</label>
                        <div class="card p-3 bg-light" style="max-height: 200px; overflow-y: auto; border-radius: 10px;">
                            <?php
                            $query_buku = mysqli_query($conn, "SELECT * FROM buku WHERE stok > 0 ORDER BY judul ASC");
                            while ($buku = mysqli_fetch_assoc($query_buku)) {
                                ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="id_buku[]" value="<?= $buku['id_buku']; ?>" id="buku_<?= $buku['id_buku']; ?>">
                                    <label class="form-check-label text-dark" for="buku_<?= $buku['id_buku']; ?>">
                                        <?= $buku['judul']; ?> <span class="text-muted small">(Stok: <?= $buku['stok']; ?>)</span>
                                    </label>
                                </div>
                                <?php
                            }
                            ?>
                        </div>
                        <small class="text-muted d-block mt-1">Silakan centang buku yang ingin dipinjam.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dark fw-medium">Tanggal Mulai Peminjaman</label>
                        <input type="date" name="tgl_pinjam" id="jqueryTglPinjam" class="form-control text-dark" value="<?= date('Y-m-d'); ?>" required readonly>
                        <small class="text-muted mt-1 d-block">Untuk admin, tanggal peminjaman otomatis hari ini dan tidak bisa diubah.</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-dark fw-medium">Batas Waktu Pengembalian (H+7 Otomatis)</label>
                        <input type="date" name="tgl_kembali" id="jqueryTglKembali" class="form-control text-dark" readonly required>
                        <small class="text-muted mt-1 d-block">Admin dapat mencatat apakah buku sudah dikembalikan melalui proses pengembalian.</small>
                    </div>

                    <button type="submit" name="execute_borrow_transaction" class="btn btn-warning w-100 py-2 text-white fw-bold uppercase-text shadow-sm"><i class="fa-solid fa-check-double me-2"></i>Daftarkan Peminjaman</button>
                </form>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="enterprise-card h-100">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-hourglass-half text-primary me-2"></i>
                        <?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'Buku Luar (Semua Status)' : 'Status Pengajuan Pinjaman Saya'; ?>
                    </h5>
                </div>
                
                <div class="table-responsive custom-data-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama Peminjam</th>
                                <th>Judul Koleksi Buku</th>
                                <th>Masa Tenggat Peminjaman</th>
                                <th>Status</th>
                                <th class="text-center">Aksi / Nota</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                                $get_p_sql = "SELECT p.*, a.nama as nama_mhs, b.judul as judul_buku FROM peminjaman p 
                                              JOIN anggota a ON p.id_anggota = a.id_anggota 
                                              JOIN buku b ON p.id_buku = b.id_buku 
                                              ORDER BY p.id_peminjaman DESC";
                            } else {
                                $id_mahasiswa_aktif = (int)$_SESSION['member_id'];
                                $get_p_sql = "SELECT p.*, a.nama as nama_mhs, b.judul as judul_buku FROM peminjaman p 
                                              JOIN anggota a ON p.id_anggota = a.id_anggota 
                                              JOIN buku b ON p.id_buku = b.id_buku 
                                              WHERE p.id_anggota = $id_mahasiswa_aktif ORDER BY p.id_peminjaman DESC";
                            }
                            
                            $p_res = mysqli_query($conn, $get_p_sql);
                            
                            if (mysqli_num_rows($p_res) === 0) {
                                echo '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada riwayat atau pengajuan peminjaman.</td></tr>';
                            }
                            
                            while($p = mysqli_fetch_assoc($p_res)):
                            ?>
                            <tr>
                                <td><strong class="text-dark"><?= htmlspecialchars($p['nama_mhs']); ?></strong></td>
                                <td><?= htmlspecialchars($p['judul_buku']); ?></td>
                                <td>
                                    <small class="d-block text-muted">Pinjam: <?= date('d/m/Y', strtotime($p['tgl_pinjam'])); ?></small>
                                    <span class="text-danger fw-bold small">Batas: <?= date('d/m/Y', strtotime($p['tgl_kembali'])); ?></span>
                                </td>
                                <td>
                                    <?php if ($p['status'] == 'Menunggu'): ?>
                                        <span class="badge bg-warning text-dark">Menunggu Admin</span>
                                    <?php elseif ($p['status'] == 'Dipinjam'): ?>
                                        <span class="badge bg-success">Disetujui / Aktif</span>
                                    <?php elseif ($p['status'] == 'Ditolak'): ?>
                                        <span class="badge bg-danger">Ditolak</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($p['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($p['status'] == 'Dipinjam'): ?>
                                        <a href="nota_pinjam.php?id_peminjaman=<?= $p['id_peminjaman']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Nota"><i class="fa-solid fa-receipt text-secondary"></i></a>
                                    <?php elseif ($p['status'] == 'Menunggu'): ?>
                                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
                                            <div class="btn-group" role="group">
                                                <a href="proses_persetujuan.php?aksi=setuju&id=<?= $p['id_peminjaman']; ?>" class="btn btn-sm btn-success fw-bold px-2" onclick="return confirm('Setujui permintaan peminjaman buku ini?')"><i class="fa-solid fa-check me-1"></i>Setuju</a>
                                                <a href="proses_persetujuan.php?aksi=tolak&id=<?= $p['id_peminjaman']; ?>" class="btn btn-sm btn-danger fw-bold px-2" onclick="return confirm('Tolak permintaan peminjaman ini?')"><i class="fa-solid fa-xmark me-1"></i>Tolak</a>
                                            </div>
                                        <?php else : ?>
                                            <button class="btn btn-sm btn-light text-muted" disabled title="Menunggu Konfirmasi Admin"><i class="fa-solid fa-lock"></i></button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-light text-muted" disabled><i class="fa-solid fa-ban"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script>
$(document).ready(function() {
    function autoCalculateDueDate() {
        let originDateValue = $('#jqueryTglPinjam').val() || new Date().toISOString().split('T')[0];
        let parsedDate = new Date(originDateValue);
        parsedDate.setDate(parsedDate.getDate() + 7); 
        
        let year  = parsedDate.getFullYear();
        let month = String(parsedDate.getMonth() + 1).padStart(2, '0');
        let day   = String(parsedDate.getDate()).padStart(2, '0');
        
        $('#jqueryTglKembali').val(`${year}-${month}-${day}`);
    }

    autoCalculateDueDate();
});
</script>

<?php include_once 'includes/layout_footer.php'; ?>