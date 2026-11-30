<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kode'], $_POST['nama'], $_POST['uraian'])) {
    $kode    = trim($_POST['kode']);
    $nama    = trim($_POST['nama']);
    $uraian  = trim($_POST['uraian']);
    $id_user = (int)$_SESSION['id_user'];

    $stmt = $koneksi->prepare("INSERT INTO tbl_klasifikasi (kode, nama, uraian, id_user) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $kode, $nama, $uraian, $id_user);

    if ($stmt->execute()) {
        header("Location: ../klasifikasi.php?info=simpan");
    } else {
        echo "Error: " . $stmt->error;
    }
}
