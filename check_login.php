<?php
$conn = mysqli_connect('localhost', 'root', '', 'db_perpustakaan');
if (!$conn) { die('DBERR:' . mysqli_connect_error() . PHP_EOL); }

$username = '60900124001';
$password = '4001';

$query = "SELECT * FROM anggota WHERE nim_nis = '$username' LIMIT 1";
$result = mysqli_query($conn, $query);
if ($result && mysqli_num_rows($result) === 1) {
    $member_data = mysqli_fetch_assoc($result);
    $password_db = isset($member_data['password']) ? $member_data['password'] : $member_data['nim_nis'];
    $accepted_passwords = [$password_db, substr($member_data['nim_nis'], -5), $member_data['nim_nis']];
    echo "FOUND\n";
    echo json_encode([
        'nim' => $member_data['nim_nis'],
        'password_db' => $password_db,
        'accepted' => in_array($password, $accepted_passwords, true),
        'password_input' => $password,
        'row' => $member_data,
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} else {
    echo "NOT_FOUND\n";
}
