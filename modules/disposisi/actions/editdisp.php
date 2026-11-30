<?php
require_once '../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_disposisi'])) {
    $id_disposisi  = intval($_POST['id_disposisi']);
    $tujuan        = trim($_POST['tujuan'] ?? '');
    $isi_disposisi = trim($_POST['isi_disposisi'] ?? '');
    $batas_waktu   = $_POST['batas_waktu'] ?? '';
    $catatan       = trim($_POST['catatan'] ?? '');
    $sifat         = trim($_POST['sifat'] ?? '');

    $stmt = $koneksi->prepare("UPDATE tbl_disposisi SET tujuan = ?, isi_disposisi = ?, batas_waktu = ?, catatan = ?, sifat = ? WHERE id_disposisi = ?");
    $stmt->bind_param("sssssi", $tujuan, $isi_disposisi, $batas_waktu, $catatan, $sifat, $id_disposisi);

    if ($stmt->execute()) {
        header("Location: ../disposisi.php?info=update");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
} else {
    echo "ID disposisi tidak ditemukan!";
}
