<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pengguna.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$plain    = $_POST['password'] ?? '';
$nama     = trim($_POST['nama'] ?? '');
$nip      = trim($_POST['nip'] ?? '');
$admin    = isset($_POST['admin']) ? intval($_POST['admin']) : 3;

if (!$username || !$plain || !$nama) {
    echo "Data tidak lengkap!";
    exit;
}

// Hanya Super Admin yang dapat membuat Super Admin lain
if ($admin === 1 && (int)$_SESSION['admin'] !== 1) {
    $admin = 2;
}

$password = password_hash($plain, PASSWORD_DEFAULT);
$stmt = $koneksi->prepare("INSERT INTO tbl_user (username, password, nama, nip, admin) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("ssssi", $username, $password, $nama, $nip, $admin);
$stmt->execute() or die($stmt->error);

header("Location: ../../../settings/index.php?tab=user&info=simpan");
exit;
