<?php
require_once '../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_sk'])) {
    $id_sk     = intval($_POST['id_sk']);
    $perihal   = trim($_POST['perihal'] ?? '');
    $no_sk     = trim($_POST['no_sk'] ?? '');
    $tgl_sk    = $_POST['tgl_sk'] ?? '';
    $sumber_sk = trim($_POST['sumber_sk'] ?? '');

    $folder = '../../../upload/surat_keluar/';
    $file_name = '';

    $sel = $koneksi->prepare("SELECT file FROM sk WHERE id_sk = ?");
    $sel->bind_param("i", $id_sk);
    $sel->execute();
    $row = $sel->get_result()->fetch_assoc();
    $old_file = $row['file'] ?? '';

    if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
        $up = validateAndUploadFile($_FILES['file_surat'], $folder, ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], 10 * 1024 * 1024, 'sk_');
        if (!$up['ok']) {
            die($up['error']);
        }
        if ($old_file !== '' && file_exists($folder . $old_file)) {
            unlink($folder . $old_file);
        }
        $file_name = $up['filename'];
    }

    if ($file_name !== '') {
        $stmt = $koneksi->prepare("UPDATE sk SET perihal = ?, no_sk = ?, tgl_sk = ?, sumber_sk = ?, file = ? WHERE id_sk = ?");
        $stmt->bind_param("sssssi", $perihal, $no_sk, $tgl_sk, $sumber_sk, $file_name, $id_sk);
    } else {
        $stmt = $koneksi->prepare("UPDATE sk SET perihal = ?, no_sk = ?, tgl_sk = ?, sumber_sk = ? WHERE id_sk = ?");
        $stmt->bind_param("ssssi", $perihal, $no_sk, $tgl_sk, $sumber_sk, $id_sk);
    }

    if ($stmt->execute()) {
        header("location:../rektorat.php?info=update");
        exit;
    } else {
        die("Gagal update: " . $stmt->error);
    }
}
