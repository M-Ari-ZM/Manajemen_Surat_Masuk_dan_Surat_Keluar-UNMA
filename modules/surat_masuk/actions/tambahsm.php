<?php
require_once '../../../config/helpers.php';
requireLogin();
include_once '../../../config/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $no_agenda    = intval($_POST['no_agenda'] ?? 0);
    $isi          = trim($_POST['isi'] ?? '');
    $tgl_surat    = $_POST['tgl_surat'] ?? '';
    $tgl_diterima = date('Y-m-d');
    $no_surat     = trim($_POST['no_surat'] ?? '');
    $asal_surat   = trim($_POST['asal_surat'] ?? '');
    $keterangan   = trim($_POST['keterangan'] ?? '');
    $id_user      = (int)$_SESSION['id_user'];

    $cek = $koneksi->prepare("SELECT id_surat FROM tbl_surat_masuk WHERE no_agenda = ? OR no_surat = ? LIMIT 1");
    $cek->bind_param("is", $no_agenda, $no_surat);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo "<script>
                alert('Nomor Agenda atau Nomor Surat sudah digunakan!');
                window.location.href = '../jumlah_surat_masuk.php';
              </script>";
        exit();
    }

    $file_name = '';
    if (!empty($_FILES['file_surat']['name'])) {
        $up = validateAndUploadFile($_FILES['file_surat'], "../../../upload/surat_masuk/", ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], 10485760, 'sm_');
        if (!$up['ok']) {
            echo "<script>alert(" . json_encode($up['error']) . "); window.location.href = '../jumlah_surat_masuk.php';</script>";
            exit();
        }
        $file_name = $up['filename'];
    }

    $stmt = $koneksi->prepare("INSERT INTO tbl_surat_masuk (no_agenda, isi, tgl_surat, tgl_diterima, no_surat, asal_surat, keterangan, file, id_user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssi", $no_agenda, $isi, $tgl_surat, $tgl_diterima, $no_surat, $asal_surat, $keterangan, $file_name, $id_user);

    if ($stmt->execute()) {
        header("Location: ../jumlah_surat_masuk.php?info=simpan");
        exit();
    } else {
        die("Gagal menyimpan data: " . $stmt->error);
    }
}
