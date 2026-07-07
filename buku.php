<?php
include_once 'config.php';

if (isset($_POST['execute_save_buku'])) {
    $id_kategori = (int)$_POST['id_kategori'];
    $judul       = sanitize($_POST['judul']);
    $pengarang   = sanitize($_POST['pengarang']);
    $penerbit    = sanitize($_POST['penerbit']);
    $tahun       = (int)$_POST['tahun_terbit'];
    $stok        = (int)$_POST['stok'];
    
    $file_img_name = $_FILES['foto_sampul']['name'];
    $file_img_tmp  = $_FILES['foto_sampul']['tmp_name'];
    
    if (!empty($file_img_name)) {
        $file_extension = pathinfo($file_img_name, PATHINFO_EXTENSION);
        $encrypted_filename = "COVER_" . time() . "_" . md5($file_img_name) . "." . $file_extension;
        
        $destination_path = "images/covers/" . $encrypted_filename;
        move_uploaded_file($file_img_tmp, $destination_path);
        
        $img_db_syntax = ", foto = '$encrypted_filename'";
        $img_insert_val = "'$encrypted_filename'";
    } else {
        $img_db_syntax = "";
        $img_insert_val = "NULL";
    }

    if (empty($_POST['id_buku'])) {
        $query_action = "INSERT INTO buku (id_kategori, judul, pengarang, penerbit, tahun_terbit, stok, foto) 
                         VALUES ($id_kategori, '$judul', '$pengarang', '$penerbit', $tahun, $stok, $img_insert_val)";
    } else {
        $id_buku = (int)$_POST['id_buku'];
        
        if (!empty($file_img_name)) {
            $old_img_query = mysqli_query($conn, "SELECT foto FROM buku WHERE id_buku = $id_buku");
            $old_row = mysqli_fetch_assoc($old_img_query);
            if (!empty($old_row['foto']) && file_exists("images/covers/" . $old_row['foto'])) {
                unlink("images/covers/" . $old_row['foto']);
            }
        }
        
        $query_action = "UPDATE buku SET id_kategori = $id_kategori, judul = '$judul', pengarang = '$pengarang', 
                         penerbit = '$penerbit', tahun_terbit = $tahun, stok = $stok $img_db_syntax WHERE id_buku = $id_buku";
    }
    
    mysqli_query($conn, $query_action);
    header("Location: buku.php");
    exit;
}

if (isset($_GET['remove_id'])) {
    $remove_id = (int)$_GET['remove_id'];
    
    $img_check = mysqli_query($conn, "SELECT foto FROM buku WHERE id_buku = $remove_id");
    $img_row = mysqli_fetch_assoc($img_check);
    if (!empty($img_row['foto']) && file_exists("images/covers/" . $img_row['foto'])) {
        unlink("images/covers/" . $img_row['foto']);
    }
    
    mysqli_query($conn, "DELETE FROM buku WHERE id_buku = $remove_id");
    header("Location: buku.php");
    exit;
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="enterprise-card d-flex justify-content-between align-items-center p-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Manajemen Katalog Koleksi</h3>
            <p class="text-muted mb-0">Manajemen total buku, ketersediaan sirkulasi stok, dan unggah foto cover.</p>
        </div>
        <button class="btn btn-primary px-4 fw-bold" onclick="launchBukuModal()"><i class="fa-solid fa-plus me-2"></i>Registrasi Buku Baru</button>
    </div>

    <div class="enterprise-card">
        <div class="table-responsive custom-data-table">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 10%;">Media Sampul</th>
                        <th style="width: 35%;">Informasi Judul & Pengarang</th>
                        <th style="width: 20%;">Klasifikasi Kategori</th>
                        <th style="width: 15%;">Kuantitas Stok</th>
                        <th style="width: 15%;" class="text-center">Opsi Panel</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = 1;
                    $sql_get = "SELECT b.*, k.nama_kategori FROM buku b 
                                LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                ORDER BY b.id_buku DESC";
                    $res_get = mysqli_query($conn, $sql_get);
                    while($buku = mysqli_fetch_assoc($res_get)):
                        $img_render = (!empty($buku['foto']) && file_exists("images/covers/".$buku['foto'])) ? "images/covers/".$buku['foto'] : "https://placehold.co/150x200?text=No+Cover";
                    ?>
                    <tr>
                        <td><?= $counter++; ?></td>
                        <td><img src="<?= $img_render; ?>" class="img-cover-preview img-cover-table" alt="Sampul"></td>
                        <td>
                            <div class="fw-bold text-dark mb-0"><?= $buku['judul']; ?></div>
                            <span class="text-muted small">Penulis: <?= $buku['pengarang']; ?> | Penerbit: <?= $buku['penerbit']; ?> (<?= $buku['tahun_terbit']; ?>)</span>
                        </td>
                        <td><span class="badge bg-secondary px-3 py-2 text-dark border"><?= $buku['nama_kategori'] ? $buku['nama_kategori'] : 'Uncategorized'; ?></span></td>
                        <td><strong class="text-primary fs-6"><?= $buku['stok']; ?></strong> <span class="text-muted small">Eks.</span></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning text-white me-1" onclick='editBukuFiller(<?= json_encode($buku); ?>)'><i class="fa-solid fa-edit"></i></button>
                            <a href="buku.php?remove_id=<?= $buku['id_buku']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus permanen record buku ini dari server database?')"><i class="fa-solid fa-trash-can"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="bukuModalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content border-0 shadow-lg" method="POST" action="" enctype="multipart/form-data">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="bukuFormTitle">Form Manajemen Buku</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <input type="hidden" name="id_buku" id="modal_id_buku">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-medium">Judul Buku Utama</label>
                        <input type="text" name="judul" id="modal_judul" class="form-control text-dark" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-medium">Kategori Klasifikasi</label>
                        <select name="id_kategori" id="modal_id_kategori_select" class="form-select text-dark" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php
                            $cat_res = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                            while($c = mysqli_fetch_assoc($cat_res)) {
                                echo "<option value='{$c['id_kategori']}'>{$c['nama_kategori']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-medium">Nama Pengarang / Penulis</label>
                        <input type="text" name="pengarang" id="modal_pengarang" class="form-control text-dark" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-medium">Perusahaan Penerbit</label>
                        <input type="text" name="penerbit" id="modal_penerbit" class="form-control text-dark" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-medium">Tahun Terbitan</label>
                        <input type="number" name="tahun_terbit" id="modal_tahun" class="form-control text-dark" required min="1800" max="<?= date('Y')+1; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-medium">Jumlah Ketersediaan Stok</label>
                        <input type="number" name="stok" id="modal_stok" class="form-control text-dark" required min="0">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-medium">Pilih Berkas Foto Sampul Baru <span class="text-muted small">(Abaikan jika tidak ingin diubah)</span></label>
                    <input type="file" name="foto_sampul" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="execute_save_buku" class="btn btn-primary px-4">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
let bootstrapBukuModal = null;
document.addEventListener("DOMContentLoaded", function() {
    bootstrapBukuModal = new bootstrap.Modal(document.getElementById('bukuModalForm'));
});

function launchBukuModal() {
    document.getElementById('modal_id_buku').value = '';
    document.getElementById('modal_judul').value = '';
    document.getElementById('modal_id_kategori_select').value = '';
    document.getElementById('modal_pengarang').value = '';
    document.getElementById('modal_penerbit').value = '';
    document.getElementById('modal_tahun').value = '';
    document.getElementById('modal_stok').value = '';
    document.getElementById('bukuFormTitle').innerText = "Unggah & Registrasi Buku Baru";
    bootstrapBukuModal.show();
}

function editBukuFiller(data) {
    document.getElementById('bukuFormTitle').innerText = "Ubah Metadata Koleksi Buku";
    document.getElementById('modal_id_buku').value = data.id_buku;
    document.getElementById('modal_judul').value = data.judul;
    document.getElementById('modal_id_kategori_select').value = data.id_kategori;
    document.getElementById('modal_pengarang').value = data.pengarang;
    document.getElementById('modal_penerbit').value = data.penerbit;
    document.getElementById('modal_tahun').value = data.tahun_terbit;
    document.getElementById('modal_stok').value = data.stok;
    bootstrapBukuModal.show();
}
</script>

<?php include_once 'includes/layout_footer.php'; ?>