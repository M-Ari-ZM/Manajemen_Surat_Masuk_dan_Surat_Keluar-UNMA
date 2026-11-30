<?php
require_once '../../../config/helpers.php';
requireAdmin();
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $alamat    = trim($_POST['alamat'] ?? '');
    $website   = trim($_POST['website'] ?? '');
    $institusi = trim($_POST['institusi'] ?? '');
    $kepsek    = trim($_POST['kepsek'] ?? '');
    $nidn      = trim($_POST['nidn'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    $upload_logo = '';
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $up = validateAndUploadFile($_FILES['file'], '../../../upload/', ['jpg', 'jpeg', 'png'], 10 * 1024 * 1024, 'logo_');
        if (!$up['ok']) {
            echo "<script>alert(" . json_encode($up['error']) . "); window.location.href='instansi.php';</script>";
            exit;
        }
        $upload_logo = $up['filename'];
    }

    if ($upload_logo !== '') {
        $stmt = $koneksi->prepare("UPDATE tbl_instansi SET nama=?, alamat=?, website=?, institusi=?, kepsek=?, nidn=?, email=?, logo=? LIMIT 1");
        $stmt->bind_param("ssssssss", $nama, $alamat, $website, $institusi, $kepsek, $nidn, $email, $upload_logo);
    } else {
        $stmt = $koneksi->prepare("UPDATE tbl_instansi SET nama=?, alamat=?, website=?, institusi=?, kepsek=?, nidn=?, email=? LIMIT 1");
        $stmt->bind_param("sssssss", $nama, $alamat, $website, $institusi, $kepsek, $nidn, $email);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Data berhasil disimpan'); window.location.href='../../settings/index.php?tab=instansi&info=update';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan data.'); window.location.href='../../settings/index.php?tab=instansi';</script>";
    }
}
