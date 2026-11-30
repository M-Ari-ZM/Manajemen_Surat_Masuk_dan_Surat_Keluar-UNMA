<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_user'])) {
    $id_user = intval($_POST['id_user']);
    $stmt = $koneksi->prepare("DELETE FROM tbl_user WHERE id_user = ? AND admin != 1");
    $stmt->bind_param("i", $id_user);
    $stmt->execute() or die($stmt->error);
}

header("location:../../../settings/index.php?tab=user&info=hapus");
exit;
