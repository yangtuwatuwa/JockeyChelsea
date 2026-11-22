<?php
require_once __DIR__.'/session.php'; require_once __DIR__.'/../config/database.php'; require_once __DIR__.'/functions.php'; require_once __DIR__.'/csrf.php';
set_exception_handler(static function (Throwable $error): void {
    error_log($error->getMessage());
    http_response_code(500);
    exit('Terjadi kesalahan saat memproses halaman. Silakan coba kembali.');
});
function requireLogin(): void
{
    if (empty($_SESSION['user'])) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }

    if (($_SESSION['user']['role'] ?? '') === 'anggota') {
        $stmt = db()->prepare("SELECT role,status FROM users WHERE id=?");
        $stmt->execute([(int)($_SESSION['user']['id'] ?? 0)]);
        $account = $stmt->fetch();

        if (!$account || $account['role'] !== 'anggota' || $account['status'] !== 'aktif') {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('warning', 'Akun anggota tidak aktif atau tidak lagi terdaftar. Silakan hubungi petugas perpustakaan.');
            redirect('login.php');
        }
    }
}
function requireRole(string $role): void { requireLogin(); if($_SESSION['user']['role']!==$role){http_response_code(403);exit('Anda tidak memiliki akses ke halaman ini.');} }
function currentUser(): array { return $_SESSION['user']??[]; }
