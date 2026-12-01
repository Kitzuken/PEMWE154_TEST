<?php
require __DIR__ . '/../includes/init.php';
require_admin();

$t = db()->query("SELECT
    (SELECT COUNT(*) FROM users) users,
    (SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 30 DAY) users_30,
    (SELECT COUNT(*) FROM books) books,
    (SELECT COUNT(*) FROM reviews) logs,
    (SELECT COUNT(*) FROM reviews WHERE created_at >= NOW() - INTERVAL 30 DAY) logs_30,
    (SELECT COUNT(*) FROM reviews WHERE body IS NOT NULL) reviews,
    (SELECT COUNT(*) FROM lists) lists,
    (SELECT COUNT(*) FROM review_likes) likes")->fetch();

$topBooks = db()->query('SELECT b.id, b.title, b.author, s.log_count, s.avg_rating FROM books b JOIN book_stats s ON s.book_id = b.id ORDER BY s.log_count DESC, s.avg_rating DESC LIMIT 5')->fetchAll();
$activeUsers = db()->query("SELECT u.username, u.display_name, COUNT(r.id) n FROM users u JOIN reviews r ON r.user_id = u.id
                             WHERE r.created_at >= NOW() - INTERVAL 90 DAY GROUP BY u.id, u.username, u.display_name ORDER BY n DESC LIMIT 5")->fetchAll();
$newUsers = db()->query('SELECT username, display_name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5')->fetchAll();
$noLogs = db()->query('SELECT b.id, b.title, b.author FROM books b JOIN book_stats s ON s.book_id = b.id WHERE s.log_count = 0 ORDER BY b.created_at DESC LIMIT 5')->fetchAll();

$pageTitle = 'Dasbor Admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Dasbor</h1><p class="muted">Ringkasan aktivitas Lembar.</p></div>
<div class="stats-grid">
    <div class="panel stat-big"><strong><?= (int) $t['users'] ?></strong><span>pengguna (+<?= (int) $t['users_30'] ?> 30 hari)</span></div>
    <div class="panel stat-big"><strong><?= (int) $t['books'] ?></strong><span>buku di katalog</span></div>
    <div class="panel stat-big"><strong><?= (int) $t['logs'] ?></strong><span>catatan baca (+<?= (int) $t['logs_30'] ?> 30 hari)</span></div>
    <div class="panel stat-big"><strong><?= (int) $t['reviews'] ?></strong><span>ulasan tertulis</span></div>
    <div class="panel stat-big"><strong><?= (int) $t['lists'] ?></strong><span>daftar kurasi</span></div>
    <div class="panel stat-big"><strong><?= (int) $t['likes'] ?></strong><span>like ulasan</span></div>
</div>
<div class="stats-grid two">
    <div class="panel">
        <h3>Buku paling banyak dicatat</h3>
        <table class="table"><tr><th>Judul</th><th>Catatan</th><th>Rating</th></tr>
            <?php foreach ($topBooks as $b): ?>
                <tr><td><a href="<?= url('book.php?id=' . $b['id']) ?>"><?= e($b['title']) ?></a><br><span class="muted small"><?= e($b['author']) ?></span></td><td><?= (int) $b['log_count'] ?></td><td><?= rating_fmt($b['avg_rating']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="panel">
        <h3>Pengguna paling aktif (90 hari)</h3>
        <table class="table"><tr><th>Pengguna</th><th>Catatan</th></tr>
            <?php foreach ($activeUsers as $u): ?>
                <tr><td><a href="<?= url('profile.php?u=' . urlencode($u['username'])) ?>"><?= e($u['display_name']) ?></a></td><td><?= (int) $u['n'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$activeUsers): ?><tr><td colspan="2" class="muted">Belum ada aktivitas.</td></tr><?php endif; ?>
        </table>
    </div>
    <div class="panel">
        <h3>Pendaftar terbaru</h3>
        <table class="table"><tr><th>Pengguna</th><th>Bergabung</th></tr>
            <?php foreach ($newUsers as $u): ?>
                <tr><td><a href="<?= url('profile.php?u=' . urlencode($u['username'])) ?>"><?= e($u['display_name']) ?></a><br><span class="muted small"><?= e($u['email']) ?></span></td><td><?= e(date_id($u['created_at'])) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="panel">
        <h3>Buku yang belum pernah dicatat</h3>
        <?php if (!$noLogs): ?><p class="muted small">Semua buku sudah punya pembaca. 🎉</p><?php endif; ?>
        <ul class="simple-list"><?php foreach ($noLogs as $b): ?><li><a href="<?= url('book.php?id=' . $b['id']) ?>"><?= e($b['title']) ?></a> <span class="muted small"><?= e($b['author']) ?></span></li><?php endforeach; ?></ul>
        <p><a class="btn btn-sm" href="<?= url('admin/book_form.php') ?>">+ Tambah buku</a> <a class="btn btn-sm btn-ghost" href="<?= url('admin/report.php') ?>">Lihat laporan</a></p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
