<?php
/** @var string|null $pageTitle */
$me = current_user();
$active = basename($_SERVER['SCRIPT_NAME'] ?? '');
$inAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($pageTitle) ? $pageTitle . ' · ' . APP_NAME : APP_NAME . ' — Catat, nilai, dan kurasi buku') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= $inAdmin ? 'is-admin' : '' ?>">
<header class="site-header">
    <div class="container nav">
        <a href="<?= url() ?>" class="logo"><span class="logo-mark">L</span>Lembar</a>
        <button class="nav-toggle" aria-label="Menu" data-toggle="#main-nav">☰</button>
        <nav id="main-nav" class="nav-links">
            <a href="<?= url('books.php') ?>" class="<?= $active === 'books.php' ? 'active' : '' ?>">Buku</a>
            <a href="<?= url('lists.php') ?>" class="<?= in_array($active, ['lists.php', 'list.php'], true) ? 'active' : '' ?>">Daftar Kurasi</a>
            <a href="<?= url('members.php') ?>" class="<?= $active === 'members.php' ? 'active' : '' ?>">Anggota</a>
            <form action="<?= url('books.php') ?>" class="nav-search" role="search">
                <input type="search" name="q" placeholder="Cari judul atau penulis…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari buku">
            </form>
            <?php if ($me): ?>
                <div class="dropdown">
                    <button class="dropdown-btn" data-toggle="#user-menu"><?= avatar($me, 'sm') ?> <?= e($me['username']) ?> ▾</button>
                    <div class="dropdown-menu" id="user-menu">
                        <a href="<?= url('profile.php?u=' . urlencode($me['username'])) ?>">Profil saya</a>
                        <a href="<?= url('profile.php?u=' . urlencode($me['username']) . '&tab=rak') ?>">Rak buku</a>
                        <a href="<?= url('lists.php?mine=1') ?>">Daftar saya</a>
                        <a href="<?= url('settings.php') ?>">Pengaturan</a>
                        <?php if ($me['role'] === 'admin'): ?>
                            <a href="<?= url('admin/index.php') ?>">Panel Admin</a>
                        <?php endif; ?>
                        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button type="submit">Keluar</button></form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="<?= $active === 'login.php' ? 'active' : '' ?>">Masuk</a>
                <a href="<?= url('register.php') ?>" class="btn btn-sm">Buat akun</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php if ($inAdmin): ?>
<div class="admin-bar">
    <div class="container">
        <strong>Panel Admin</strong>
        <a href="<?= url('admin/index.php') ?>">Dasbor</a>
        <a href="<?= url('admin/books.php') ?>">Buku</a>
        <a href="<?= url('admin/genres.php') ?>">Genre</a>
        <a href="<?= url('admin/users.php') ?>">Pengguna</a>
        <a href="<?= url('admin/report.php') ?>">Laporan</a>
    </div>
</div>
<?php endif; ?>
<main class="container main">
<?php foreach (get_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?><button class="flash-close" aria-label="Tutup">×</button></div>
<?php endforeach; ?>
