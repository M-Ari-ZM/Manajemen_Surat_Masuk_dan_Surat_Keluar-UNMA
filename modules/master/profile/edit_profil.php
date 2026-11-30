<?php
require_once '../../../config/helpers.php';
requireLogin();
require_once '../../../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: profil.php");
    exit();
}

$id_user  = (int)$_SESSION['id_user'];
$username = trim($_POST['username'] ?? '');
$nama     = trim($_POST['nama'] ?? '');
$nip      = trim($_POST['nip'] ?? '');
$passLama = $_POST['password_lama'] ?? '';
$passBaru = $_POST['password_baru'] ?? '';

$stmt = $koneksi->prepare("SELECT password FROM tbl_user WHERE id_user = ? LIMIT 1");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if ($data && (password_verify($passLama, $data['password']) || (strlen($data['password']) === 32 && hash_equals($data['password'], md5($passLama))))) {
    if ($passBaru !== '') {
        $hashBaru = password_hash($passBaru, PASSWORD_DEFAULT);
        $upd = $koneksi->prepare("UPDATE tbl_user SET username = ?, nama = ?, nip = ?, password = ? WHERE id_user = ?");
        $upd->bind_param("ssssi", $username, $nama, $nip, $hashBaru, $id_user);
    } else {
        $upd = $koneksi->prepare("UPDATE tbl_user SET username = ?, nama = ?, nip = ? WHERE id_user = ?");
        $upd->bind_param("sssi", $username, $nama, $nip, $id_user);
    }
    $upd->execute();
    session_destroy();
    echo "<script>
        alert('Profil berhasil diupdate. Silakan login ulang.');
        window.location='../../auth/login.php';
    </script>";
} else {
    echo "<script>
        alert('Password lama tidak cocok.');
        window.location='profil.php';
    </script>";
}
