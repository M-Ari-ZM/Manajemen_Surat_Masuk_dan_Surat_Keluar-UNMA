<?php
require_once '../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_disposisi'])) {
    $id_disposisi = intval($_POST['id_disposisi']);
    $stmt = $koneksi->prepare("DELETE FROM tbl_disposisi WHERE id_disposisi = ?");
    $stmt->bind_param("i", $id_disposisi);
    $stmt->execute() or die($stmt->error);
}

header("location:../disposisi.php?info=hapus");
exit;
