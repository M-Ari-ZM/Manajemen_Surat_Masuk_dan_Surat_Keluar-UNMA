<?php
require_once '../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_sk'])) {
    $id_sk = intval($_POST['id_sk']);
    $stmt = $koneksi->prepare("DELETE FROM sk WHERE id_sk = ?");
    $stmt->bind_param("i", $id_sk);
    $stmt->execute() or die($stmt->error);
}

header("location:../rektorat.php?info=hapus");
exit;
