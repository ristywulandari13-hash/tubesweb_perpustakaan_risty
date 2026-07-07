<?php
include_once 'config.php';
include_once 'includes/layout_header.php';

$apply_filter = isset($_GET['start_date']) && isset($_GET['end_date']) && $_GET['start_date'] !== '' && $_GET['end_date'] !== '';

if ($apply_filter) {
    $filter_start_date = sanitize($_GET['start_date']);
    $filter_end_date   = sanitize($_GET['end_date']);

    // Validate date format (YYYY-MM-DD); fallback to safe defaults
    $start_dt = DateTime::createFromFormat('Y-m-d', $filter_start_date);
    $end_dt   = DateTime::createFromFormat('Y-m-d', $filter_end_date);
    if (!$start_dt) {
        $filter_start_date = date('Y-m-d');
        $start_dt = DateTime::createFromFormat('Y-m-d', $filter_start_date);
    }
    if (!$end_dt) {
        $filter_end_date = date('Y-m-d');
        $end_dt = DateTime::createFromFormat('Y-m-d', $filter_end_date);
    }

    // Ensure start is not after end; swap if needed
    if (strtotime($filter_start_date) > strtotime($filter_end_date)) {
        $tmp = $filter_start_date;
        $filter_start_date = $filter_end_date;
        $filter_end_date = $tmp;
    }

    $report_base_query = "SELECT p.*, a.nama as nama_mhs, a.nim_nis, b.judul as judul_buku, h.tgl_dikembalikan, h.denda
                          FROM peminjaman p
                          JOIN anggota a ON p.id_anggota = a.id_anggota
                          JOIN buku b ON p.id_buku = b.id_buku
                          LEFT JOIN pengembalian h ON p.id_peminjaman = h.id_peminjaman
                          WHERE p.tgl_pinjam BETWEEN '$filter_start_date' AND '$filter_end_date'
                          ORDER BY p.tgl_pinjam DESC";
    $report_result = mysqli_query($conn, $report_base_query);
} else {
    // No filter applied: don't run query and keep empty values for inputs
    $filter_start_date = '';
    $filter_end_date   = '';
    $report_result = false;
}
?>

<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-12">
            <form class="row g-2 align-items-end" method="get" action="laporan.php">
                <div class="col-auto">
                    <label class="form-label small">Dari</label>
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($filter_start_date); ?>">
                </div>
                <div class="col-auto">
                    <label class="form-label small">Sampai</label>
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($filter_end_date); ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <a href="laporan.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="enterprise-card">
        <div class="text-center mb-4 py-2 border-bottom border-2 border-dark">
            <h2 class="fw-bold text-dark mb-1" style="letter-spacing:-1px;">LAPORAN AUDIT SIRKULASI PERPUSTAKAAN</h2>
            <h4 class="fw-medium text-secondary mb-2">Sistem Informasi Manajemen Otomasi BiblioTech</h4>
            <?php if ($apply_filter && $filter_start_date && $filter_end_date): ?>
                <p class="text-muted font-monospace small mb-2">Rentang Audit: <?= date('d M Y', strtotime($filter_start_date)); ?> s/d <?= date('d M Y', strtotime($filter_end_date)); ?></p>
            <?php else: ?>
                <p class="text-muted font-monospace small mb-2">Pilih rentang tanggal untuk menampilkan laporan.</p>
            <?php endif; ?>
        </div>

        <div class="table-responsive custom-data-table">
            <table class="table table-bordered table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 20%;">Identitas Anggota</th>
                        <th style="width: 30%;">Judul Buku Terpinjam</th>
                        <th style="width: 20%;">Masa Registrasi Pinjam</th>
                        <th style="width: 15%;">Realisasi Kembali</th>
                        <th style="width: 10%;">Denda Tarif</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $sum_total_penalty = 0;

                    if (!$apply_filter) {
                        echo '<tr><td colspan="6" class="text-center text-muted py-4">Silakan pilih rentang tanggal di atas dan klik Tampilkan.</td></tr>';
                    } elseif ($report_result && mysqli_num_rows($report_result) === 0) {
                        echo '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada rekaman transaksi sirkulasi pada rentang tanggal yang dipilih.</td></tr>';
                    } elseif ($report_result) {
                        while($rep = mysqli_fetch_assoc($report_result)):
                            $rendered_return_date = ($rep['tgl_dikembalikan']) ? date('d/m/Y', strtotime($rep['tgl_dikembalikan'])) : '<span class="text-warning fw-bold">Aktif Diluar</span>';
                            $penalty_numeric = ($rep['denda'] !== null) ? (int)$rep['denda'] : 0;
                            $sum_total_penalty += $penalty_numeric;
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td>
                            <div class="fw-bold text-dark mb-0"><?= $rep['nama_mhs']; ?></div>
                            <small class="text-muted font-monospace"><?= $rep['nim_nis']; ?></small>
                        </td>
                        <td><?= $rep['judul_buku']; ?></td>
                        <td>
                            <small class="d-block text-muted">Awal: <?= date('d/m/Y', strtotime($rep['tgl_pinjam'])); ?></small>
                            <small class="d-block text-dark">Batas: <?= date('d/m/Y', strtotime($rep['tgl_kembali'])); ?></small>
                        </td>
                        <td><?= $rendered_return_date; ?></td>
                        <td><strong class="<?= $penalty_numeric > 0 ? 'text-danger' : 'text-dark'; ?>"><?= $penalty_numeric > 0 ? formatRupiah($penalty_numeric) : '-'; ?></strong></td>
                    </tr>
                    <?php endwhile; } ?>
                    
                    <tr class="table-dark text-white fw-bold">
                        <td colspan="5" class="text-end py-3">TOTAL KAS MASUK HASIL DENDA PERIODE:</td>
                        <td class="py-3"><?= formatRupiah($sum_total_penalty); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row mt-5 pt-4 d-none d-print-flex justify-content-end">
            <div class="col-4 text-center">
                <p class="mb-5 text-dark">Makassar, <?= date('d F Y'); ?><br>Petugas Berwenang Perpustakaan,</p>
                <div class="mt-4 border-top border-dark mx-auto pt-2 fw-bold text-dark" style="width: 200px;">
                    <?= htmlspecialchars($_SESSION['petugas_nama']); ?>
                </div>
                <small class="text-muted font-monospace d-block">ID Petugas: #ADM-<?= $_SESSION['petugas_id']; ?></small>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/layout_footer.php'; ?>