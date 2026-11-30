<?php
require_once '../../../config/helpers.php';
requireLogin();
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_surat'])) {
    $id_surat = intval($_POST['id_surat']);
    if ((int)$_SESSION['admin'] === 1) {
        $stmt = $koneksi->prepare("DELETE FROM tbl_surat_keluar WHERE id_surat = ?");
        $stmt->bind_param("i", $id_surat);
    } else {
        $id_user = (int)$_SESSION['id_user'];
        $stmt = $koneksi->prepare("DELETE FROM tbl_surat_keluar WHERE id_surat = ? AND id_user = ?");
        $stmt->bind_param("ii", $id_surat, $id_user);
    }
    $stmt->execute() or die($stmt->error);
}

header("location:../jumlah_surat_keluar.php?info=hapus");
exit;
