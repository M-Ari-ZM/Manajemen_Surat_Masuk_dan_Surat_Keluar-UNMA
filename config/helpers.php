<?php
/**
 * Helper functions untuk aplikasi Manajemen Surat UNMA
 */

if (!defined('BASE_URL')) {
    define('BASE_URL', '/unma/');
}

if (!function_exists('requireLogin')) {
    /**
     * Memastikan user sudah login; jika belum, redirect ke halaman login.
     * Harus dipanggil sebelum ada output HTML.
     */
    function requireLogin(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['nama']) || empty($_SESSION['admin'])) {
            header('Location: ' . BASE_URL . 'modules/auth/login.php?info=login');
            exit();
        }
    }
}

if (!function_exists('requireAdmin')) {
    /**
     * Memastikan user adalah Super Admin (admin == 1).
     */
    function requireAdmin(): void {
        requireLogin();
        if ((int)$_SESSION['admin'] !== 1) {
            echo '<script>alert("ERROR! Anda tidak memiliki hak akses untuk membuka halaman ini"); window.location.href="' . BASE_URL . 'index.php";</script>';
            exit();
        }
    }
}

if (!function_exists('requireRole')) {
    /**
     * Memastikan user memiliki salah satu role yang diizinkan (misal [1, 2]).
     */
    function requireRole(array $allowedRoles): void {
        requireLogin();
        if (!in_array((int)$_SESSION['admin'], $allowedRoles, true)) {
            echo '<script>alert("Akses ditolak! Anda tidak memiliki izin."); window.location.href="' . BASE_URL . 'index.php";</script>';
            exit();
        }
    }
}

if (!function_exists('e')) {
    /**
     * Escape output HTML untuk mencegah XSS.
     */
    function e($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('verifyPasswordAndRehash')) {
    /**
     * Memverifikasi password (mendukung password_hash modern & legacy md5)
     * serta otomatis meng-upgrade hash md5 ke password_hash() saat login berhasil.
     */
    function verifyPasswordAndRehash(mysqli $koneksi, int $idUser, string $plainPassword, string $storedHash): bool {
        if (password_verify($plainPassword, $storedHash)) {
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare("UPDATE tbl_user SET password = ? WHERE id_user = ?");
                $stmt->bind_param("si", $newHash, $idUser);
                $stmt->execute();
            }
            return true;
        }
        if (strlen($storedHash) === 32 && hash_equals($storedHash, md5($plainPassword))) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("UPDATE tbl_user SET password = ? WHERE id_user = ?");
            $stmt->bind_param("si", $newHash, $idUser);
            $stmt->execute();
            return true;
        }
        return false;
    }
}

if (!function_exists('validateAndUploadFile')) {
    /**
     * Validasi ekstensi, ukuran, dan upload file secara aman.
     *
     * @return array{ok: bool, filename: string, error: string}
     */
    function validateAndUploadFile(
        array $file,
        string $targetDir,
        array $allowedExt = ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'],
        int $maxBytes = 10485760,
        string $prefix = 'file_'
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'filename' => '', 'error' => 'File gagal diupload.'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Format file tidak diperbolehkan. Hanya: ' . implode(', ', $allowedExt)];
        }
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'filename' => '', 'error' => 'Ukuran file melebihi batas maksimal 10 MB.'];
        }
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $newName = uniqid($prefix, true) . '.' . $ext;
        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'filename' => '', 'error' => 'Gagal memindahkan file ke direktori tujuan.'];
        }
        return ['ok' => true, 'filename' => $newName, 'error' => ''];
    }
}

if (!function_exists('indoDate')) {
    /**
     * Mengubah format tanggal Y-m-d menjadi format teks Indonesia (contoh: 27 November 2026)
     *
     * @param string $date format Y-m-d
     * @return string
     */
    function indoDate($date) {
        if (empty($date) || $date == '0000-00-00') {
            return '-';
        }
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April',
            'Mei', 'Juni', 'Juli', 'Agustus',
            'September', 'Oktober', 'November', 'Desember'
        );
        $pecah = explode('-', $date);
        if (count($pecah) !== 3) {
            return $date;
        }
        $bulanIdx = (int)$pecah[1];
        if (!isset($bulan[$bulanIdx])) {
            return $date;
        }
        return (int)$pecah[2] . ' ' . $bulan[$bulanIdx] . ' ' . $pecah[0];
    }
}
