<?php
include_once 'config.php';

if (isset($_POST['save_kategori_action'])) {
    $nama_kategori = sanitize($_POST['nama_kategori']);

    if (empty($_POST['id_kategori'])) {
        $sql = "INSERT INTO kategori (nama_kategori) VALUES ('$nama_kategori')";
    } else {
        $id_kategori = (int)$_POST['id_kategori'];
        $sql = "UPDATE kategori SET nama_kategori = '$nama_kategori' WHERE id_kategori = $id_kategori";
    }
    mysqli_query($conn, $sql);
    header("Location: kategori.php");
    exit;
}

if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori = $del_id");
    header("Location: kategori.php");
    exit;
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="enterprise-card d-flex justify-content-between align-items-center p-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Klasifikasi Kategori Koleksi</h3>
            <p class="text-muted mb-0">Kelola master data pengelompokan rak buku berdasarkan kategori ilmiah.</p>
        </div>
        <button class="btn btn-primary px-4 fw-bold" onclick="launchKategoriModal()"><i class="fa-solid fa-folder-plus me-2"></i>Tambah Kategori Baru</button>
    </div>

    <div class="enterprise-card">
        <div class="table-responsive custom-data-table">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 10%;">ID Klasifikasi</th>
                        <th style="width: 70%;">Label / Nama Kategori Pustaka</th>
                        <th style="width: 20%;" class="text-center">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $res = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori DESC");
                    while($row = mysqli_fetch_assoc($res)):
                    ?>
                    <tr>
                        <td class="font-monospace text-secondary fw-bold">#KT-<?= $row['id_kategori']; ?></td>
                        <td><strong class="text-dark"><?= $row['nama_kategori']; ?></strong></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning text-white px-3 me-1" onclick='editKategoriFiller(<?= json_encode($row); ?>)'><i class="fa-solid fa-pen-to-square me-1"></i> Edit</button>
                            <a href="kategori.php?delete_id=<?= $row['id_kategori']; ?>" class="btn btn-sm btn-danger px-3" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Seluruh buku di kategori ini mungkin akan terpengaruh.')"><i class="fa-solid fa-trash-can me-1"></i> Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="kategoriModalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" method="POST" action="">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="kategoriFormTitle">Form Kategori</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="id_kategori" id="modal_id_kategori">
                <div class="mb-3">
                    <label class="form-label font-weight-semibold text-dark">Nama / Label Kategori</label>
                    <input type="text" name="nama_kategori" id="modal_nama_kategori" class="form-control text-dark py-2" required placeholder="Contoh: Teknologi Informasi, Sastra, Kedokteran">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batalkan</button>
                <button type="submit" name="save_kategori_action" class="btn btn-primary px-4">Simpan Record</button>
            </div>
        </form>
    </div>
</div>

<script>
let bootstrapKategoriModal = null;
document.addEventListener("DOMContentLoaded", function() {
    bootstrapKategoriModal = new bootstrap.Modal(document.getElementById('kategoriModalForm'));
});

function launchKategoriModal() {
    document.getElementById('modal_id_kategori').value = '';
    document.getElementById('modal_nama_kategori').value = '';
    document.getElementById('kategoriFormTitle').innerText = "Buat Label Kategori Baru";
    bootstrapKategoriModal.show();
}

function editKategoriFiller(data) {
    document.getElementById('kategoriFormTitle').innerText = "Perbarui Nama Kategori";
    document.getElementById('modal_id_kategori').value = data.id_kategori;
    document.getElementById('modal_nama_kategori').value = data.nama_kategori;
    bootstrapKategoriModal.show();
}
</script>

<?php include_once 'includes/layout_footer.php'; ?>