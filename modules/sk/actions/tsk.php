<?php
require_once '../../../config/helpers.php';
requireRole([1, 2]);
include_once '../../../config/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $perihal   = trim($_POST['perihal'] ?? '');
    $no_sk     = trim($_POST['no_sk'] ?? '');
    $tgl_sk    = $_POST['tgl_sk'] ?? '';
    $sumber_sk = trim($_POST['sumber_sk'] ?? '');

    if ($perihal === '' || $no_sk === '' || $tgl_sk === '' || $sumber_sk === '') {
        die("Semua field harus diisi.");
    }

    $cek = $koneksi->prepare("SELECT id_sk FROM sk WHERE no_sk = ? LIMIT 1");
    $cek->bind_param("s", $no_sk);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo "<script>
                alert('Nomor SK sudah digunakan!');
                window.location.href = '../rektorat.php';
              </script>";
        exit();
    }

    $file_name = '';
    if (!empty($_FILES['file_surat']['name'])) {
        $up = validateAndUploadFile($_FILES['file_surat'], "../../../upload/surat_keluar/", ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], 10485760, 'sk_');
        if (!$up['ok']) {
            die($up['error']);
        }
        $file_name = $up['filename'];
    }

    $stmt = $koneksi->prepare("INSERT INTO sk (perihal, no_sk, tgl_sk, sumber_sk, file) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $perihal, $no_sk, $tgl_sk, $sumber_sk, $file_name);

    if ($stmt->execute()) {
        header("Location: ../rektorat.php?info=simpan");
        exit();
    } else {
        die("Gagal menyimpan data: " . $stmt->error);
    }
}
