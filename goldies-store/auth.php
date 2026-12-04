<?php
session_start();

header("Content-Type: application/json");
require_once 'koneksi.php';
if (!function_exists('kirimJSON')) {
    function kirimJSON($status, $pesan, $data = null, $kode = 200) {
        http_response_code($kode);
        echo json_encode([
            "status" => $status,
            "pesan" => $pesan,
            "data" => $data
        ]);
        exit;
    }
}

$aksi = $_GET['aksi'] ?? '';

if ($aksi == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {

    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        kirimJSON(false, "Format JSON tidak valid", null, 400);
    }

    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if ($username === '' || $password === '') {
        kirimJSON(false, "Username dan password wajib diisi", null, 400);
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, username, password_hash FROM admin WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if ($admin && password_verify($password, $admin['password_hash'])) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        kirimJSON(true, "Login berhasil", [
            "username" => $admin['username']
        ]);

    } else {
        kirimJSON(false, "Username atau password salah", null, 401);
    }

} else {
    kirimJSON(false, "Endpoint tidak ditemukan", null, 404);
}
?>