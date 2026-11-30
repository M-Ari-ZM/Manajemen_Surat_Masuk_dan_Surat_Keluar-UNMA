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
