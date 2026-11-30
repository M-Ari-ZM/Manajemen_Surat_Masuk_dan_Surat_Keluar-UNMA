<?php
require_once '../../config/helpers.php';
requireAdmin();
include '../../config/koneksi.php';

if (isset($_POST['ubah_password_admin'])) {
    $id_user = intval($_POST['id_user_password'] ?? 0);
    $plain = $_POST['password_baru_admin'] ?? '';

    if ($id_user <= 0 || $plain === '') {
        echo "<script>alert('Data tidak valid!'); window.location='../master/user/pengguna.php';</script>";
        exit();
    }

    $password_baru = password_hash($plain, PASSWORD_DEFAULT);
    $stmt = $koneksi->prepare("UPDATE tbl_user SET password = ? WHERE id_user = ?");
    $stmt->bind_param("si", $password_baru, $id_user);

    if ($stmt->execute()) {
        echo "<script>alert('Password berhasil diubah!'); window.location='../settings/index.php?tab=user&info=update';</script>";
    } else {
        echo "<script>alert('Gagal mengubah password!'); window.location='../settings/index.php?tab=user';</script>";
    }
}
