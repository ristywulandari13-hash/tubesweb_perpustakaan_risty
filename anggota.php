<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

// Validasi Login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

// Cek Role Aktif
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// ====================================================
// PROSES SIMPAN DATA BARU (HANYA UNTUK ADMIN)
// ====================================================
if (isset($_POST['execute_add_member'])) {
    if ($is_admin) {
        $nim_nis   = sanitize($_POST['nim_nis']);
        $nama      = sanitize($_POST['nama']);
        $password  = $_POST['password']; 
        $jurusan   = sanitize($_POST['jurusan']);
        $kontak    = sanitize($_POST['kontak']);

        $check_duplicate = mysqli_query($conn, "SELECT id_anggota FROM anggota WHERE nim_nis = '$nim_nis' LIMIT 1");
        if (mysqli_num_rows($check_duplicate) > 0) {
            echo "<script>alert('Gagal! Nomor Induk Mahasiswa sudah terdaftar dalam sistem.'); window.history.back();</script>";
            exit;
        }

        $insert_query = "INSERT INTO anggota (id_anggota, nim_nis, nama, password, jurusan, kontak) 
                         VALUES (NULL, '$nim_nis', '$nama', '$password', '$jurusan', '$kontak')";
        
        if (mysqli_query($conn, $insert_query)) {
            header("Location: anggota.php?status=success");
            exit;
        } else {
            echo "<script>alert('Gagal menyimpan data ke database.'); window.history.back();</script>";
            exit;
        }
    } else {
        echo "<script>alert('Akses Ditolak!'); window.location.href='anggota.php';</script>";
        exit;
    }
}

// ====================================================
// PROSES UBAH PASSWORD (MANDIRI & ADMIN)
// ====================================================
if (isset($_POST['execute_change_password'])) {
    $password_baru = $_POST['new_password'];

    // Hanya anggota (mahasiswa) yang boleh mengganti password melalui halaman ini.
    if ($is_admin) {
        echo "<script>alert('Akses Ditolak! Admin tidak dapat mengganti password mahasiswa melalui halaman ini.'); window.location.href='anggota.php';</script>";
        exit;
    }

    $id_target = (int)$_SESSION['member_id'];
    $update_pw = "UPDATE anggota SET password = '$password_baru' WHERE id_anggota = $id_target";

    if (mysqli_query($conn, $update_pw)) {
        echo "<script>alert('Berhasil! Password telah diperbarui.'); window.location.href='anggota.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui password.'); window.history.back();</script>";
        exit;
    }
}

// ====================================================
// PROSES HAPUS DATA (HANYA UNTUK ADMIN)
// ====================================================
if (isset($_GET['delete_id'])) {
    if ($is_admin) {
        $id_hapus = (int)$_GET['delete_id'];
        mysqli_query($conn, "DELETE FROM anggota WHERE id_anggota = $id_hapus");
        header("Location: anggota.php?status=deleted");
        exit;
    } else {
        echo "<script>alert('Akses Ditolak!'); window.location.href='anggota.php';</script>";
        exit;
    }
}

include_once 'includes/layout_header.php';
?>

<div class="container-fluid">
    <div class="row">
        
        <div class="col-xl-4 col-lg-5 mb-4">
            
            <?php if ($is_admin) : ?>
                <div class="enterprise-card mb-4">
                    <div class="enterprise-card-header">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user-plus text-success me-2"></i>Registrasi Mahasiswa</h5>
                    </div>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label text-dark fw-medium">Nomor Induk Mahasiswa</label>
                            <input type="text" name="nim_nis" class="form-control text-dark" placeholder="Contoh: 2024001" required autocomplete="off" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-dark fw-medium">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control text-dark" placeholder="Masukkan nama lengkap" required autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-dark fw-medium">Kata Sandi Awal</label>
                            <input type="password" name="password" class="form-control text-dark" placeholder="•••••" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-dark fw-medium">Prodi / Jurusan</label>
                            <input type="text" name="jurusan" class="form-control text-dark" placeholder="Contoh: Sistem Informasi" required autocomplete="off" pattern="[A-Za-z\s]*" oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '');">
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-dark fw-medium">Nomor Kontak</label>
                            <input type="text" name="kontak" class="form-control text-dark" placeholder="Contoh: 081234xxx" required autocomplete="off" pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                        </div>
                        <button type="submit" name="execute_add_member" class="btn btn-success w-100 py-2 text-white fw-bold"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Daftarkan Akun</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (!$is_admin) : ?>
            <div class="enterprise-card">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-key text-warning me-2"></i>Ubah Keamanan Akun</h5>
                </div>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label text-dark fw-medium">Akun Anda</label>
                        <input type="text" class="form-control bg-light text-dark fw-bold" value="<?= isset($_SESSION['petugas_nama']) ? htmlspecialchars($_SESSION['petugas_nama']) : 'Mahasiswa Aktif'; ?>" readonly>
                    </div>
                    <div class="alert alert-info py-2 small mb-3">
                        Anda bisa mengubah password akun mahasiswa kapan saja setelah login.
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-dark fw-medium">Masukkan Password Baru</label>
                        <input type="password" name="new_password" class="form-control text-dark" placeholder="Ketik sandi baru Anda..." required minlength="4">
                    </div>

                    <button type="submit" name="execute_change_password" class="btn btn-warning w-100 py-2 text-white fw-bold" onclick="return confirm('Apakah Anda yakin ingin memperbarui kata sandi?')">
                        <i class="fa-solid fa-shield-halved me-2"></i>Eksekusi Ganti Password
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="<?= ($is_admin) ? 'col-xl-8 col-lg-7' : 'col-12'; ?> mb-4">
            <div class="enterprise-card h-100">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-address-book text-primary me-2"></i>
                        <?= ($is_admin) ? 'Daftar Seluruh Anggota Pustaka' : 'Profil Keanggotaan Saya'; ?>
                    </h5>
                </div>
                
                <div class="table-responsive custom-data-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nomor Induk Mahasiswa</th>
                                <th>Nama Mahasiswa</th>
                                <th>Prodi / Jurusan</th>
                                <th>Kontak</th>
                                <?php if ($is_admin) : ?>
                                    <th class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($is_admin) {
                                $get_members_sql = "SELECT * FROM anggota ORDER BY nama ASC";
                            } else {
                                $id_mahasiswa_aktif = (int)$_SESSION['member_id'];
                                $get_members_sql = "SELECT * FROM anggota WHERE id_anggota = $id_mahasiswa_aktif";
                            }
                            
                            $members_res = mysqli_query($conn, $get_members_sql);
                            while($m = mysqli_fetch_assoc($members_res)):
                            ?>
                            <tr>
                                <td><code class="text-primary fw-bold"><?= htmlspecialchars($m['nim_nis']); ?></code></td>
                                <td><strong class="text-dark"><?= htmlspecialchars($m['nama']); ?></strong></td>
                                <td><?= htmlspecialchars($m['jurusan']); ?></td>
                                <td><?= htmlspecialchars($m['kontak']); ?></td>
                                <?php if ($is_admin) : ?>
                                <td class="text-center">
                                    <a href="anggota.php?delete_id=<?= $m['id_anggota']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus akun mahasiswa ini?')" class="btn btn-sm btn-outline-danger px-2"><i class="fa-solid fa-trash-can"></i></a>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <div class="row mt-2">
        <div class="col-12">
            <div class="enterprise-card">
                <div class="enterprise-card-header">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-book-bookmark text-info me-2"></i>Katalog Koleksi Buku Perpustakaan</h5>
                </div>
                <div class="table-responsive custom-data-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Judul Koleksi Buku</th>
                                <th>Pengarang / Kreator</th>
                                <th>Penerbit</th>
                                <th class="text-center">Ketersediaan Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $all_buku_q = mysqli_query($conn, "SELECT * FROM buku ORDER BY judul ASC");
                            if (mysqli_num_rows($all_buku_q) === 0) {
                                echo '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada koleksi buku yang tersimpan.</td></tr>';
                            }
                            while ($bk = mysqli_fetch_assoc($all_buku_q)):
                                if ($bk['stok'] > 0) {
                                    $stok_badge = '<span class="badge bg-success-soft text-success border border-success px-3 py-1.5 fw-bold">Tersedia ('.$bk['stok'].' Eks)</span>';
                                } else {
                                    $stok_badge = '<span class="badge bg-danger-soft text-danger border border-danger px-3 py-1.5 fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Stok Habis</span>';
                                }
                            ?>
                            <tr>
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
</div>

<?php include_once 'includes/layout_footer.php'; ?>