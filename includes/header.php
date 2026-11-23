<?php
require_once __DIR__.'/auth.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user = currentUser();
$flash = takeFlash();
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';
$isAdmin = ($user['role'] ?? '') === 'admin';
$navigation = $isAdmin ? [
    ['admin/dashboard.php', 'Ringkasan', '/admin/dashboard.php'],
    ['admin/members/index.php', 'Anggota', '/admin/members/'],
    ['admin/books/index.php', 'Buku', '/admin/books/'],
    ['admin/categories/index.php', 'Kategori', '/admin/categories/'],
    ['admin/loans/index.php', 'Peminjaman', '/admin/loans/'],
    ['admin/returns/index.php', 'Pengembalian', '/admin/returns/'],
    ['admin/fines/index.php', 'Denda', '/admin/fines/'],
    ['admin/reports/index.php', 'Laporan', '/admin/reports/'],
] : [
    ['member/dashboard.php', 'Beranda', '/member/dashboard.php'],
    ['member/catalog.php', 'Katalog Buku', '/member/catalog.php'],
    ['member/borrow.php', 'Daftar Pinjam (' . array_sum($_SESSION['cart'] ?? []) . ')', '/member/borrow.php'],
    ['member/history.php', 'Riwayat Saya', '/member/history.php'],
    ['member/fines.php', 'Denda Saya', '/member/fines.php'],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · LIBRA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main-content">Lewati ke konten</a>
<nav class="navbar navbar-dark topbar" aria-label="Akun">
    <div class="container-fluid px-3 px-md-4 flex-nowrap gap-3">
        <a class="navbar-brand fw-bold" href="<?= e(url($isAdmin ? 'admin/dashboard.php' : 'member/dashboard.php')) ?>">LIBRA <span>Perpustakaan Sekolah</span></a>
        <div class="topbar-account d-flex align-items-center gap-3 text-white">
            <span class="user-name" title="<?= e($user['name'] ?? '') ?>"><?= e($user['name'] ?? '') ?></span>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrfField() ?><button class="btn btn-sm btn-outline-light">Keluar</button>
            </form>
        </div>
    </div>
</nav>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-label"><?= $isAdmin ? 'MENU UTAMA' : 'MENU ANGGOTA' ?></div>
        <nav aria-label="<?= $isAdmin ? 'Menu admin' : 'Menu anggota' ?>" class="sidebar-nav">
            <?php foreach ($navigation as [$path, $label, $match]):
                $isCurrent = str_contains($currentPath, $match) || ($path === 'member/catalog.php' && str_ends_with($currentPath, '/member/book-detail.php'));
            ?>
                <a href="<?= e(url($path)) ?>"<?= $isCurrent ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="main-content" id="main-content" tabindex="-1">
        <div class="mb-4"><div class="eyebrow">PERPUSTAKAAN SEKOLAH</div><h1 class="page-title"><?= e($pageTitle) ?></h1></div>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
