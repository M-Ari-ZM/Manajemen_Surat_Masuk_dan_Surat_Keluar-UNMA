<?php
require_once '../../../../config/helpers.php';
requireLogin();
include_once '../../../../config/koneksi.php';

require '../../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SESSION['admin'] != 1 && $_SESSION['admin'] != 2) {
    echo "<script>alert('Anda tidak memiliki akses!'); window.location.href='" . BASE_URL . "modules/auth/logout.php';</script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Akses langsung tidak diperbolehkan.";
    exit();
}

if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['errUpload'] = 'ERROR! File gagal diunggah.';
    header("Location: ../klasifikasi.php?info=gagal");
    exit();
}

$fileTmpPath = $_FILES['file_excel']['tmp_name'];
$fileName = $_FILES['file_excel']['name'];
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$id_user = $_SESSION['id_user'];

// Fungsi untuk insert data secara aman dengan prepared statement
function insertData($koneksi, $kode, $nama, $uraian, $id_user) {
    $kode   = trim((string)$kode);
    $nama   = trim((string)$nama);
    $uraian = trim((string)$uraian);
    $id_user = (int)$id_user;

    if ($kode !== '' && $nama !== '' && $uraian !== '') {
        $cek = $koneksi->prepare("SELECT id_klasifikasi FROM tbl_klasifikasi WHERE kode = ? LIMIT 1");
        $cek->bind_param("s", $kode);
        $cek->execute();
        if ($cek->get_result()->num_rows === 0) {
            $ins = $koneksi->prepare("INSERT INTO tbl_klasifikasi (kode, nama, uraian, id_user) VALUES (?, ?, ?, ?)");
            $ins->bind_param("sssi", $kode, $nama, $uraian, $id_user);
            $ins->execute();
        }
    }
}

if ($ext === 'csv') {
    $handle = fopen($fileTmpPath, 'r');
    $baris = 0;

    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $baris++;
        if ($baris == 1 && strtolower(trim($data[0])) == 'kode') continue;

        $kode   = $data[0] ?? '';
        $nama   = $data[1] ?? '';
        $uraian = $data[2] ?? '';

        insertData($koneksi, $kode, $nama, $uraian, $id_user);
    }

    fclose($handle);

} elseif ($ext === 'xlsx' || $ext === 'xls') {
    try {
        $spreadsheet = IOFactory::load($fileTmpPath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        foreach ($rows as $index => $row) {
            if ($index === 0 && strtolower(trim($row[0])) == 'kode') continue;

            $kode   = $row[0] ?? '';
            $nama   = $row[1] ?? '';
            $uraian = $row[2] ?? '';

            insertData($koneksi, $kode, $nama, $uraian, $id_user);
        }

    } catch (Exception $e) {
        $_SESSION['errUpload'] = 'ERROR saat membaca file Excel: ' . $e->getMessage();
        header("Location: ../klasifikasi.php?info=gagal");
        exit();
    }

} else {
    $_SESSION['errFormat'] = 'ERROR! Format file harus CSV atau XLSX.';
    header("Location: ../klasifikasi.php?info=gagal");
    exit();
}

$_SESSION['succUpload'] = 'SUKSES! Data berhasil diimport.';
header("Location: ../klasifikasi.php?info=simpan");
exit();
