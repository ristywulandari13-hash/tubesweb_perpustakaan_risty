<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Makassar');

$db_host = "sql303.infinityfree.com";
$db_user = "if0_42357195";
$db_pass = "Nxc66Uqor6";
$db_name = "if0_42357195_db_perpustakaan";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("<div style='padding:20px; background:#ef4444; color:#fff; font-family:sans-serif;'><strong>Koneksi Database Gagal:</strong> " . mysqli_connect_error() . "</div>");
}


function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

function getTableColumns($conn, $tableName) {
    $columns = [];
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$tableName`");
    if ($result) {
        while ($column = mysqli_fetch_assoc($result)) {
            $columns[] = $column['Field'];
        }
    }
    return $columns;
}

function ensureStudentAccountsRange($conn, $targetNim = null) {
    $startNim = '60900124001';
    $endNim = '60900124124';

    if ($targetNim !== null) {
        $startNim = $targetNim;
        $endNim = $targetNim;
    }

    $columns = getTableColumns($conn, 'anggota');
    $hasPassword = in_array('password', $columns, true);
    $hasJurusan = in_array('jurusan', $columns, true);
    $hasKontak = in_array('kontak', $columns, true);

    for ($nimValue = (int)$startNim; $nimValue <= (int)$endNim; $nimValue++) {
        $nimNis = (string)$nimValue;
        $existingQuery = mysqli_query($conn, "SELECT id_anggota FROM anggota WHERE nim_nis = '$nimNis' LIMIT 1");
        if (mysqli_num_rows($existingQuery) > 0) {
            continue;
        }

        $nama = 'Mahasiswa ' . $nimNis;
        $passwordDefault = substr($nimNis, -5);
        $kontak = '0000000000';

        $insertParts = [];
        $insertValues = [];

        $insertParts[] = 'nim_nis';
        $insertValues[] = "'$nimNis'";
        $insertParts[] = 'nama';
        $insertValues[] = "'$nama'";

        if ($hasPassword) {
            $insertParts[] = 'password';
            $insertValues[] = "'$passwordDefault'";
        }
        if ($hasJurusan) {
            $insertParts[] = 'jurusan';
            $insertValues[] = "'Sistem Informasi'";
        }
        if ($hasKontak) {
            $insertParts[] = 'kontak';
            $insertValues[] = "'$kontak'";
        }

        $insertQuery = 'INSERT INTO anggota (' . implode(', ', $insertParts) . ') VALUES (' . implode(', ', $insertValues) . ')';
        if (!mysqli_query($conn, $insertQuery)) {
            error_log('Gagal membuat akun mahasiswa ' . $nimNis . ': ' . mysqli_error($conn));
        }
    }
}

ensureStudentAccountsRange($conn);

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function hitungTerlambat($tgl_batas, $tgl_real) {
    $selisih = strtotime($tgl_real) - strtotime($tgl_batas);
    $hari = ceil($selisih / (60 * 60 * 24));
    return ($hari > 0) ? $hari : 0;
}
?>