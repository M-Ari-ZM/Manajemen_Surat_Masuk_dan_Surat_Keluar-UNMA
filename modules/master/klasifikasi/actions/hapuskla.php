<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_klasifikasi'])) {
    $id_klasifikasi = intval($_POST['id_klasifikasi']);
    $stmt = $koneksi->prepare("DELETE FROM tbl_klasifikasi WHERE id_klasifikasi = ?");
    $stmt->bind_param("i", $id_klasifikasi);
    $stmt->execute() or die($stmt->error);
}

header("location:../klasifikasi.php?info=hapus");
exit;
