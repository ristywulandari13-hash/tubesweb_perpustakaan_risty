<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'config.php';

$login_error = "";
$registration_message = "";
$registration_error = "";

if (isset($_POST['execute_register_member'])) {
    $nim_nis = sanitize($_POST['nim_nis']);
    $nama = sanitize($_POST['nama']);
    $kontak = sanitize($_POST['kontak']);

    if (empty($nim_nis) || empty($nama) || empty($kontak)) {
        $registration_error = "Semua field pendaftaran wajib diisi.";
    } else {
        $nim_value = (int)$nim_nis;
        if (!preg_match('/^\d+$/', $nim_nis) || $nim_value < 60900124001 || $nim_value > 60900124124) {
            $registration_error = "NIM Anda tidak terdaftar dalam rentang mahasiswa Sistem Informasi Univesitas Negeri Alauddin Makassar yang diizinkan.";
        } else {
            $check_duplicate = mysqli_query($conn, "SELECT id_anggota FROM anggota WHERE nim_nis = '$nim_nis' LIMIT 1");
            if (mysqli_num_rows($check_duplicate) > 0) {
                $registration_error = "NIM ini sudah terdaftar sebelumnya.";
            } else {
                $password_default = substr((string)$nim_nis, -5);
                $insert_query = "INSERT INTO anggota (id_anggota, nim_nis, nama, password, jurusan, kontak) 
                                 VALUES (NULL, '$nim_nis', '$nama', '$password_default', 'Sistem Informasi', '$kontak')";

                if (mysqli_query($conn, $insert_query)) {
                    $registration_message = "Akun berhasil dibuat. Silakan login dengan NIM dan password default 5 digit terakhir NIM Anda: $password_default";
                } else {
                    $registration_error = "Gagal membuat akun. Silakan coba lagi.";
                }
            }
        }
    }
}

if (isset($_POST['execute_login'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $role_pilihan = $_POST['role_akses']; // Menangkap pilihan masuk sebagai apa (admin/mahasiswa)

    if (!empty($username) && !empty($password) && !empty($role_pilihan)) {
        
        if ($role_pilihan === 'admin') {
            // ====================================================
            // JALUR 1: JIKA USER MEMILIH MASUK SEBAGAI ADMIN
            // ====================================================
            $query = "SELECT * FROM petugas WHERE username = '$username' LIMIT 1";
            $result = mysqli_query($conn, $query);

            if ($result && mysqli_num_rows($result) === 1) {
                $user_data = mysqli_fetch_assoc($result);

                if ($password === $user_data['password']) {
                    $_SESSION['login_status']  = true;
                    $_SESSION['terakhir_aktif'] = time();
                    $_SESSION['role']           = 'admin';
                    $_SESSION['petugas_id']     = $user_data['id_petugas'];
                    $_SESSION['petugas_nama']   = $user_data['nama_petugas'];
                    $_SESSION['petugas_user']   = $user_data['username'];

                    if (isset($_POST['remember_me'])) {
                        setcookie('biblio_admin_user', $username, time() + (86400 * 30), "/");
                    }

                    header("Location: index.php");
                    exit;
                } else {
                    $login_error = "Kombinasi kata sandi Administrator tidak cocok!";
                }
            } else {
                $login_error = "Akun pengenal Administratif tidak terdaftar!";
            }

        } else if ($role_pilihan === 'mahasiswa') {
            // ====================================================
            // JALUR 2: JIKA USER MEMILIH MASUK SEBAGAI MAHASISWA
            // ====================================================
            ensureStudentAccountsRange($conn, $username);

            $query = "SELECT * FROM anggota WHERE nim_nis = '$username' LIMIT 1";
            $result = mysqli_query($conn, $query);

            if ($result && mysqli_num_rows($result) === 1) {
                $member_data = mysqli_fetch_assoc($result);

                $password_db = isset($member_data['password']) ? $member_data['password'] : null;
                $default_password = substr($member_data['nim_nis'], -5);
                $accepted_passwords = array_values(array_unique(array_filter([$password_db, $default_password, $member_data['nim_nis']], 'strlen')));

                if (in_array($password, $accepted_passwords, true)) {
                    $_SESSION['login_status']  = true;
                    $_SESSION['terakhir_aktif'] = time();
                    $_SESSION['role']           = 'anggota'; // Untuk mencocokkan layout_header milikmu
                    $_SESSION['member_id']      = $member_data['id_anggota'];
                    $_SESSION['petugas_nama']   = $member_data['nama']; // Disamakan key-nya agar layout_header tidak error
                    $_SESSION['petugas_user']   = $member_data['nim_nis'];

                    header("Location: peminjaman.php"); // Mahasiswa langsung diarahkan ke list pinjaman mereka
                    exit;
                } else {
                    $login_error = "Kombinasi kata sandi Mahasiswa tidak cocok!";
                }
            } else {
                $login_error = "NIM Mahasiswa tidak terdaftar dalam sistem!";
            }
        }

    } else {
        $login_error = "Harap isi seluruh formulir dan pilih hak akses masuk!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RistyWrite - Login Sistem Informasi Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #0b132b;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            padding: 40px;
            width: 100%;
            max-width: 450px;
        }
        .btn-primary-custom {
            background-color: #2563eb;
            border: none;
            font-weight: 600;
        }
        .btn-primary-custom:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <h3 class="fw-bold mb-1" style="color: #0b132b;">Risty<span style="color: #2563eb;">Write</span></h3>
        <p class="text-muted small">Panel Autentikasi Pengelolaan Sistem Informasi Perpustakaan</p>
    </div>

    <?php if (!empty($login_error)) : ?>
        <div class="alert alert-danger text-center small py-2" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $login_error; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($registration_message)) : ?>
        <div class="alert alert-success text-center small py-2" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i> <?= $registration_message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($registration_error)) : ?>
        <div class="alert alert-warning text-center small py-2" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $registration_error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Masuk Sebagai</label>
            <select name="role_akses" class="form-select text-dark" style="border-radius: 8px;" required>
                <option value="admin">🚨 Petugas / Administrator</option>
                <option value="mahasiswa" selected>🎓 Mahasiswa / Anggota</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Username / NIM</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan nama pengguna atau NIM" style="border-radius: 8px;" required>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Kata Sandi</label>
            <input type="password" name="password" class="form-control" placeholder="••••••" style="border-radius: 8px;" required>
        </div>

        <div class="form-check mb-4 small">
            <input class="form-check-input" type="checkbox" name="remember_me" id="remember_me">
            <label class="form-check-label text-secondary" for="remember_me">
                Ingat Akun Saya Berdasarkan Cookie
            </label>
        </div>

        <button type="submit" name="execute_login" class="btn btn-primary-custom w-100 py-2.5 text-white shadow-sm" style="border-radius: 8px;">
            AKSES MASUK
        </button>
    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>