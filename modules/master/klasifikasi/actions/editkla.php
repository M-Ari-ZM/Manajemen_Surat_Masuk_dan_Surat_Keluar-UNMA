<?php
require_once '../../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_klasifikasi'])) {
    $id_klasifikasi = intval($_POST['id_klasifikasi']);
    $kode           = trim($_POST['kode'] ?? '');
    $nama           = trim($_POST['nama'] ?? '');
    $uraian         = trim($_POST['uraian'] ?? '');

    $stmt = $koneksi->prepare("UPDATE tbl_klasifikasi SET kode = ?, nama = ?, uraian = ? WHERE id_klasifikasi = ?");
    $stmt->bind_param("sssi", $kode, $nama, $uraian, $id_klasifikasi);

    if ($stmt->execute()) {
        header("Location: ../klasifikasi.php?info=update");
    } else {
        echo "Error: " . $stmt->error;
    }
}
