<?php
require_once '../../../config/helpers.php';
requireLogin();
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tujuan'])) {
    $tujuan        = trim($_POST['tujuan']);
    $isi_disposisi = trim($_POST['isi_disposisi'] ?? '');
    $batas_waktu   = $_POST['batas_waktu'] ?? '';
    $catatan       = trim($_POST['catatan'] ?? '');
    $sifat         = trim($_POST['sifat'] ?? '');
    $id_surat      = intval($_POST['id_surat'] ?? 0);
    $id_user       = (int)$_SESSION['id_user'];

    $stmt = $koneksi->prepare("INSERT INTO tbl_disposisi (tujuan, isi_disposisi, batas_waktu, catatan, sifat, id_surat, id_user) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssii", $tujuan, $isi_disposisi, $batas_waktu, $catatan, $sifat, $id_surat, $id_user);

    if ($stmt->execute()) {
        header("Location: ../disposisi.php?info=simpan");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
