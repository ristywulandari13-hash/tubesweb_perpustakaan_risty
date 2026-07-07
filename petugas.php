<?php
include_once 'config.php';

if (isset($_POST['execute_save_petugas'])) {
    $username = sanitize($_POST['username']);
    $password = sanitize($_POST['password']);
    $nama     = sanitize($_POST['nama']);

    if (empty($_POST['id_petugas'])) {
    $sql = "INSERT INTO petugas (username, password, nama_petugas) VALUES ('$username', '$password', '$nama')";
} else {
    $id_petugas = (int)$_POST['id_petugas'];
    $sql = "UPDATE petugas SET username = '$username', password = '$password', nama_petugas = '$nama' WHERE id_petugas = $id_petugas";
}
    mysqli_query($conn, $sql);
    header("Location: petugas.php");
    exit;
}

if (isset($_GET['remove_id'])) {
    $id = (int)$_GET['remove_id'];
    
    if ($id === (int)$_SESSION['petugas_id']) {
        echo "<script>alert('Gagal Eksekusi: Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!'); window.location='petugas.php';</script>";
        exit;
    }
    
    mysqli_query($conn, "DELETE FROM petugas WHERE id_petugas = $id");
    header("Location: petugas.php");
    exit;
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="enterprise-card d-flex justify-content-between align-items-center p-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Manajemen Petugas Administrasi</h3>
            <p class="text-muted mb-0">Pengaturan akun kredensial petugas loket perpustakaan BiblioTech.</p>
        </div>
        <button class="btn btn-primary px-4 fw-bold" onclick="launchPetugasModal()"><i class="fa-solid fa-user-shield me-2"></i>Tambah Akun Petugas</button>
    </div>

    <div class="enterprise-card">
        <div class="table-responsive custom-data-table">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID Sistem</th>
                        <th>Nama Lengkap Operator</th>
                        <th>ID Login (Username)</th>
                        <th>Kata Sandi / Kunci Rahasia</th>
                        <th class="text-center">Aksi Keamanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM petugas ORDER BY id_petugas DESC");
                    while($row = mysqli_fetch_assoc($res)):
                    ?>
                    <tr>
                        <td class="font-monospace text-muted">#ADM-<?= $row['id_petugas']; ?></td>
                        <td><strong class="text-dark"><?= $row['nama_petugas']; ?></strong></td>
                        <td class="text-primary fw-medium">@<?= $row['username']; ?></td>
                        <td class="font-monospace text-muted">•••••••• <small>(Encrypted System)</small></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning text-white me-1" onclick='editPetugasFiller(<?= json_encode($row); ?>)'><i class="fa-solid fa-user-gear"></i> Perbarui</button>
                            <a href="petugas.php?remove_id=<?= $row['id_petugas']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus permanen hak akses masuk petugas ini?')"><i class="fa-solid fa-user-xmark"></i> Cabut Akses</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="petugasModalForm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" method="POST" action="">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="petugasFormTitle">Form Hak Akses Petugas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <input type="hidden" name="id_petugas" id="modal_id_petugas">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nama Lengkap Petugas</label>
                    <input type="text" name="nama" id="modal_nama_petugas" class="form-control text-dark" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Username Unik</label>
                    <input type="text" name="username" id="modal_username_petugas" class="form-control text-dark" required>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-medium">Password Kunci Akses</label>
                    <input type="password" name="password" id="modal_password_petugas" class="form-control text-dark" required placeholder="Masukkan kata sandi baru">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="execute_save_petugas" class="btn btn-primary px-4">Simpan Autentikasi</button>
            </div>
        </form>
    </div>
</div>

<script>
let bootstrapPetugasModal = null;
document.addEventListener("DOMContentLoaded", function() {
    bootstrapPetugasModal = new bootstrap.Modal(document.getElementById('petugasModalForm'));
});

function launchPetugasModal() {
    document.getElementById('modal_id_petugas').value = '';
    document.getElementById('modal_nama_petugas').value = '';
    document.getElementById('modal_username_petugas').value = '';
    document.getElementById('modal_password_petugas').value = '';
    document.getElementById('petugasFormTitle').innerText = "Registrasi Hak Akses Petugas";
    bootstrapPetugasModal.show();
}

function editPetugasFiller(data) {
    document.getElementById('petugasFormTitle').innerText = "Ubah Kredensial Pengguna Petugas";
    document.getElementById('modal_id_petugas').value = data.id_petugas;
    document.getElementById('modal_nama_petugas').value = data.nama;
    document.getElementById('modal_username_petugas').value = data.username;
    document.getElementById('modal_password_petugas').value = data.password;
    bootstrapPetugasModal.show();
}
</script>

<?php include_once 'includes/layout_footer.php'; ?>