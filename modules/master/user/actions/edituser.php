<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user  = intval($_POST['id_user'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $admin    = isset($_POST['admin']) ? intval($_POST['admin']) : 3;

    if (!$id_user || !$username || !$nama) {
        echo "Data tidak lengkap!";
        exit;
    }

    // Cegah edit akun Super Admin
    $cek = $koneksi->prepare("SELECT admin FROM tbl_user WHERE id_user = ?");
    $cek->bind_param("i", $id_user);
    $cek->execute();
    $target = $cek->get_result()->fetch_assoc();
    if ($target && (int)$target['admin'] === 1) {
        header("Location: ../../../settings/index.php?tab=user&info=noaction");
        exit;
    }

    if ($admin === 1 && (int)$_SESSION['admin'] !== 1) {
        $admin = 2;
    }

    $stmt = $koneksi->prepare("UPDATE tbl_user SET username = ?, nama = ?, admin = ? WHERE id_user = ?");
    $stmt->bind_param("ssii", $username, $nama, $admin, $id_user);

    if ($stmt->execute()) {
        header("Location: ../../../settings/index.php?tab=user&info=update");
        exit;
    } else {
        echo "Gagal update: " . $stmt->error;
    }
} else {
    echo "Metode tidak diperbolehkan.";
}
