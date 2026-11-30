<?php
require_once '../../../config/helpers.php';
requireLogin();
include_once '../../../config/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $no_agenda  = intval($_POST['no_agenda'] ?? 0);
    $no_surat   = trim($_POST['no_surat'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $tujuan     = trim($_POST['tujuan'] ?? '');
    $tgl_surat  = $_POST['tgl_surat'] ?? '';
    $tgl_catat  = date('Y-m-d');
    $isi        = trim($_POST['isi'] ?? '');
    $id_user    = (int)$_SESSION['id_user'];

    $cek = $koneksi->prepare("SELECT id_surat FROM tbl_surat_keluar WHERE no_agenda = ? OR no_surat = ? LIMIT 1");
    $cek->bind_param("is", $no_agenda, $no_surat);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo "<script>
                alert('Nomor Agenda atau Nomor Surat sudah digunakan!');
                window.location.href = '../jumlah_surat_keluar.php';
              </script>";
        exit();
    }

    $file_name = '';
    if (!empty($_FILES['file_surat']['name'])) {
        $up = validateAndUploadFile($_FILES['file_surat'], "../../../upload/surat_keluar/", ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], 10485760, 'sk_');
        if (!$up['ok']) {
            echo "<script>alert(" . json_encode($up['error']) . "); window.location.href = '../jumlah_surat_keluar.php';</script>";
            exit();
        }
        $file_name = $up['filename'];
    }

    $stmt = $koneksi->prepare("INSERT INTO tbl_surat_keluar (no_agenda, no_surat, keterangan, tujuan, tgl_surat, tgl_catat, isi, file, id_user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssssi", $no_agenda, $no_surat, $keterangan, $tujuan, $tgl_surat, $tgl_catat, $isi, $file_name, $id_user);

    if ($stmt->execute()) {
        header("Location: ../jumlah_surat_keluar.php?info=simpan");
        exit();
    } else {
        die("Gagal menyimpan data: " . $stmt->error);
    }
}
