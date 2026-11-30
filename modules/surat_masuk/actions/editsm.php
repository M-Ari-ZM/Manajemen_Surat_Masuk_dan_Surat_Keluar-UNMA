<?php
require_once '../../../config/helpers.php';
requireLogin();
include_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_surat'])) {
    $id_surat   = intval($_POST['id_surat']);
    $no_agenda  = intval($_POST['no_agenda'] ?? 0);
    $no_surat   = trim($_POST['no_surat'] ?? '');
    $isi        = trim($_POST['isi'] ?? '');
    $asal_surat = trim($_POST['asal_surat'] ?? '');
    $tgl_surat  = $_POST['tgl_surat'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    // Cek kepemilikan atau Super Admin
    $own = $koneksi->prepare("SELECT id_user FROM tbl_surat_masuk WHERE id_surat = ? LIMIT 1");
    $own->bind_param("i", $id_surat);
    $own->execute();
    $rowOwn = $own->get_result()->fetch_assoc();
    if (!$rowOwn || ((int)$rowOwn['id_user'] !== (int)$_SESSION['id_user'] && (int)$_SESSION['admin'] !== 1)) {
        die("Akses ditolak!");
    }

    $cek = $koneksi->prepare("SELECT id_surat FROM tbl_surat_masuk WHERE (no_agenda = ? OR no_surat = ?) AND id_surat != ? LIMIT 1");
    $cek->bind_param("isi", $no_agenda, $no_surat, $id_surat);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo "<script>alert('Nomor Agenda atau Nomor Surat sudah digunakan!');window.history.back();</script>";
        exit;
    }

    $fileName = '';
    if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
        $up = validateAndUploadFile($_FILES['file_surat'], '../../../upload/surat_masuk/', ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], 10485760, 'sm_');
        if (!$up['ok']) {
            echo "<script>alert(" . json_encode($up['error']) . ");window.history.back();</script>";
            exit;
        }
        $fileName = $up['filename'];
    }

    if ($fileName !== '') {
        $stmt = $koneksi->prepare("UPDATE tbl_surat_masuk SET no_agenda = ?, no_surat = ?, isi = ?, asal_surat = ?, tgl_surat = ?, keterangan = ?, file = ? WHERE id_surat = ?");
        $stmt->bind_param("issssssi", $no_agenda, $no_surat, $isi, $asal_surat, $tgl_surat, $keterangan, $fileName, $id_surat);
    } else {
        $stmt = $koneksi->prepare("UPDATE tbl_surat_masuk SET no_agenda = ?, no_surat = ?, isi = ?, asal_surat = ?, tgl_surat = ?, keterangan = ? WHERE id_surat = ?");
        $stmt->bind_param("isssssi", $no_agenda, $no_surat, $isi, $asal_surat, $tgl_surat, $keterangan, $id_surat);
    }

    $stmt->execute() or die($stmt->error);
    header("location:../jumlah_surat_masuk.php?info=update");
    exit;
}
