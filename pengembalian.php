<?php

include_once 'config.php';

if (isset($_POST['execute_return_transaction'])) {
    $id_peminjaman    = (int)$_POST['id_peminjaman'];
    $tgl_dikembalikan = $_POST['tgl_dikembalikan'];
    $denda            = (int)$_POST['denda'];

    $relation_query = mysqli_query($conn, "SELECT id_buku, tgl_pinjam, tgl_kembali FROM peminjaman WHERE id_peminjaman = $id_peminjaman");
    $relation_row = mysqli_fetch_assoc($relation_query);
    
    if ($relation_row) {
        $id_buku = $relation_row['id_buku'];
        $tgl_pinjam = $relation_row['tgl_pinjam'];
        $tgl_kembali = $relation_row['tgl_kembali'];
        $today = date('Y-m-d');

        if (empty($tgl_dikembalikan) || $tgl_dikembalikan != $today) {
            echo "<script>alert('Gagal! Tanggal pengembalian hanya bisa dicatat hari ini.'); window.history.back();</script>";
            exit;
        }
        
        mysqli_query($conn, "INSERT INTO pengembalian (id_peminjaman, tgl_dikembalikan, denda) VALUES ($id_peminjaman, '$tgl_dikembalikan', $denda)");
        mysqli_query($conn, "UPDATE peminjaman SET status = 'Kembali' WHERE id_peminjaman = $id_peminjaman");
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku = $id_buku");
        
        header("Location: pengembalian.php");
        exit;
    }
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-xl-5 col-lg-6 mb-4">
            <div class="enterprise-card h-100">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-right-to-bracket text-success me-2"></i>Form Pengembalian & Denda</h5>
                </div>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label text-dark fw-medium">Pilih Transaksi Buku Diluar</label>
                        <select name="id_peminjaman" id="jqueryPeminjamanDropdown" class="form-select text-dark" required>
                            <option value="">-- Pilih Transaksi Pengguna --</option>
                            <?php
                            $get_unreturned = "SELECT p.id_peminjaman, p.tgl_pinjam, p.tgl_kembali, a.nama as nama_mhs, b.judul as judul_buku 
                                               FROM peminjaman p 
                                               JOIN anggota a ON p.id_anggota = a.id_anggota 
                                               JOIN buku b ON p.id_buku = b.id_buku 
                                               WHERE p.status = 'Dipinjam' ORDER BY p.id_peminjaman ASC";
                            $un_res = mysqli_query($conn, $get_unreturned);
                            while($un = mysqli_fetch_assoc($un_res)) {
                                echo "<option value='{$un['id_peminjaman']}' data-borrow-date='{$un['tgl_pinjam']}' data-deadline-date='{$un['tgl_kembali']}'>{$un['nama_mhs']} — {$un['judul_buku']}</option>";
                            }
                            ?>
                        </select>
                        <div id="transactionInfoBox" class="form-text text-muted mt-2" style="display:none;"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-dark fw-medium">Tanggal Pengembalian Riil</label>
                        <input type="date" name="tgl_dikembalikan" id="jqueryTglRealReturn" class="form-control text-dark" value="<?= date('Y-m-d'); ?>" required readonly>
                        <div class="form-text text-muted mt-1">Tanggal pengembalian otomatis hari ini dan tidak bisa diubah.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-dark fw-medium">Kalkulasi Final Denda Keterlambatan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-dark fw-bold">Rp</span>
                            <input type="number" name="denda" id="jqueryDendaField" class="form-control text-dark fw-bold" value="0" readonly>
                        </div>
                        <div class="form-text text-danger mt-2">
                            <i class="fa-solid fa-circle-info me-1"></i> Aturan: Denda keterlambatan Rp 1.000 per hari kalender.
                        </div>
                    </div>

                    <button type="submit" name="execute_return_transaction" class="btn btn-success w-100 py-2 fw-bold uppercase-text shadow-sm"><i class="fa-solid fa-folder-minus me-2"></i>Selesaikan Pemulihan Buku</button>
                </form>
            </div>
        </div>

        <div class="col-xl-7 col-lg-6 mb-4">
            <div class="enterprise-card h-100">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-check text-secondary me-2"></i>Arsip Pengembalian Selesai</h5>
                </div>
                
                <div class="table-responsive custom-data-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Informasi Pustaka</th>
                                <th>Riil Kembali</th>
                                <th>Denda Dibayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $get_history = "SELECT h.*, a.nama as nama_mhs, b.judul as judul_buku FROM pengembalian h 
                                            JOIN peminjaman p ON h.id_peminjaman = p.id_peminjaman 
                                            JOIN anggota a ON p.id_anggota = a.id_anggota 
                                            JOIN buku b ON p.id_buku = b.id_buku 
                                            ORDER BY h.id_pengembalian DESC LIMIT 10";
                            $h_res = mysqli_query($conn, $get_history);
                            
                            if (mysqli_num_rows($h_res) === 0) {
                                echo '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada riwayat buku kembali.</td></tr>';
                            }
                            
                            while($h = mysqli_fetch_assoc($h_res)):
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark mb-0"><?= $h['nama_mhs']; ?></div>
                                    <small class="text-muted truncate-text"><?= $h['judul_buku']; ?></small>
                                </td>
                                <td><?= date('d/m/Y', strtotime($h['tgl_dikembalikan'])); ?></td>
                                <td><strong class="<?= $h['denda'] > 0 ? 'text-danger' : 'text-success'; ?>"><?= formatRupiah($h['denda']); ?></strong></td>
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
    const today = new Date().toISOString().split('T')[0];
    $('#jqueryTglRealReturn').val(today).attr('max', today).attr('min', today);

    function updateReturnDateLimits() {
        const selectedOption = $('#jqueryPeminjamanDropdown').find(':selected');
        const borrowDate = selectedOption.data('borrow-date');
        const deadlineDate = selectedOption.data('deadline-date');
        const actualReturnInput = $('#jqueryTglRealReturn');
        const infoBox = $('#transactionInfoBox');

        actualReturnInput.val(today).attr('max', today).attr('min', today);

        if (borrowDate && deadlineDate) {
            infoBox.html(`<i class="fa-solid fa-info-circle me-1"></i> Dipinjam pada <strong>${borrowDate}</strong> dan jatuh tempo pada <strong>${deadlineDate}</strong>.`).show();
        } else {
            infoBox.hide();
        }
    }

    function realtimeCalculatePenalty() {
        let deadlineString = $('#jqueryPeminjamanDropdown').find(':selected').data('deadline-date');
        let actualReturnString = $('#jqueryTglRealReturn').val();
        
        if (deadlineString && actualReturnString) {
            let deadlineDate = new Date(deadlineString);
            let actualReturnDate = new Date(actualReturnString);
            
            let differenceInTime = actualReturnDate.getTime() - deadlineDate.getTime();
            let rawDaysOverdue = Math.ceil(differenceInTime / (1000 * 3600 * 24));
            
            if (rawDaysOverdue > 0) {
                let absoluteFineValue = rawDaysOverdue * 1000; 
                $('#jqueryDendaField').val(absoluteFineValue);
            } else {
                $('#jqueryDendaField').val(0);
            }
        } else {
            $('#jqueryDendaField').val(0);
        }
    }

    $('#jqueryPeminjamanDropdown').on('change', function() {
        updateReturnDateLimits();
        realtimeCalculatePenalty();
    });

    $('#jqueryTglRealReturn').on('change', function() {
        updateReturnDateLimits();
        realtimeCalculatePenalty();
    });

    updateReturnDateLimits();
    realtimeCalculatePenalty();
});
</script>

<?php include_once 'includes/layout_footer.php'; ?>