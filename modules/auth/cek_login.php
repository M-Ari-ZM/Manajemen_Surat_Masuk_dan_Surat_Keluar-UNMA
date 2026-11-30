<?php
session_start();
require_once "../../config/helpers.php";
include "../../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $koneksi->prepare("SELECT id_user, username, password, nama, nip, admin FROM tbl_user WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    if (verifyPasswordAndRehash($koneksi, (int)$user['id_user'], $password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['nip']     = $user['nip'];
        $_SESSION['admin']   = $user['admin'];
        $_SESSION['status']  = "login";

        header("Location: ../../index.php");
        exit();
    }
}

header("Location: login.php?info=gagal");
exit();
