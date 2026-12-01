<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$meId = $me['id'] ?? 0;

// Buku populer: paling banyak dicatat dalam 90 hari terakhir (fallback: sepanjang waktu)
$popular = db()->query(
    "SELECT b.*, s.avg_rating, COUNT(r.id) AS recent
       FROM books b
       JOIN book_stats s ON s.book_id = b.id
       LEFT JOIN reviews r ON r.book_id = b.id AND r.created_at >= NOW() - INTERVAL 90 DAY
      GROUP BY b.id, s.avg_rating, s.log_count
      ORDER BY recent DESC, s.log_count DESC
      LIMIT 12"
)->fetchAll();

// Aktivitas dari pengguna yang diikuti
$feed = [];
if ($me) {
    $st = db()->prepare(review_select_sql(true) . '
        WHERE r.user_id IN (SELECT following_id FROM follows WHERE follower_id = :uid)
        ORDER BY r.created_at DESC LIMIT 8');
    $st->execute(['me' => $meId, 'uid' => $meId]);
    $feed = $st->fetchAll();
}

// Ulasan terbaru yang punya isi teks
$st = db()->prepare(review_select_sql(true) . "
    WHERE r.body IS NOT NULL AND r.status = 'read'
    ORDER BY r.created_at DESC LIMIT 6");
$st->execute(['me' => $meId]);
$recentReviews = $st->fetchAll();

// Daftar kurasi populer
$lists = db()->query(
    "SELECT l.*, u.username, u.display_name, COUNT(li.book_id) AS item_count
       FROM lists l JOIN users u ON u.id = l.user_id
       LEFT JOIN list_items li ON li.list_id = l.id
      WHERE l.is_public = 1
      GROUP BY l.id, u.username, u.display_name
      ORDER BY item_count DESC, l.created_at DESC LIMIT 4"
)->fetchAll();
$listCovers = list_covers(array_column($lists, 'id'));

$totals = db()->query(
    'SELECT (SELECT COUNT(*) FROM books) books, (SELECT COUNT(*) FROM reviews) logs, (SELECT COUNT(*) FROM users) users'
)->fetch();

require __DIR__ . '/includes/header.php';
?>
<?php if (!$me): ?>
<section class="hero">
    <h1>Catat setiap buku yang kamu baca.<br><span class="accent">Simpan yang ingin kamu baca.</span><br>Ceritakan pada teman.</h1>
    <p>Lembar adalah buku harian membaca: beri bintang, tulis ulasan, susun daftar kurasi, dan ikuti selera pembaca lain.</p>
    <div class="hero-cta">
        <a href="<?= url('register.php') ?>" class="btn btn-lg">Mulai sekarang, gratis</a>
        <a href="<?= url('books.php') ?>" class="btn btn-ghost btn-lg">Jelajahi buku</a>
    </div>
    <p class="muted small"><?= (int) $totals['books'] ?> buku · <?= (int) $totals['logs'] ?> catatan baca · <?= (int) $totals['users'] ?> pembaca</p>
</section>
<?php else: ?>
<section class="welcome">
    <h1>Selamat datang kembali, <?= e($me['display_name']) ?>.</h1>
    <p class="muted">Ini yang sedang dibaca teman-temanmu.</p>
</section>
<?php endif; ?>

<section class="section">
    <div class="section-head"><h2>Populer di Lembar</h2><a href="<?= url('books.php?sort=popular') ?>">Lihat semua →</a></div>
    <div class="book-row">
        <?php foreach ($popular as $b) echo book_tile($b); ?>
    </div>
</section>

<?php if ($me): ?>
<section class="section">
    <div class="section-head"><h2>Aktivitas teman</h2><a href="<?= url('members.php') ?>">Cari pembaca lain →</a></div>
    <?php if (!$feed): ?>
        <div class="empty-state">Kamu belum mengikuti siapa pun. <a href="<?= url('members.php') ?>">Temukan pembaca</a> untuk mengisi linimasa ini.</div>
    <?php else: ?>
        <div class="review-list"><?php foreach ($feed as $r) echo review_card($r, true); ?></div>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="two-col">
    <section class="section">
        <div class="section-head"><h2>Ulasan terbaru</h2></div>
        <div class="review-list"><?php foreach ($recentReviews as $r) echo review_card($r, true); ?></div>
    </section>
    <aside class="section">
        <div class="section-head"><h2>Daftar kurasi</h2><a href="<?= url('lists.php') ?>">Semua →</a></div>
        <?php foreach ($lists as $l): ?>
            <?= list_card($l, $listCovers[$l['id']] ?? []) ?>
        <?php endforeach; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
