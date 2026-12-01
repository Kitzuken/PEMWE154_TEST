<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$meId = $me['id'] ?? 0;
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT b.*, s.* FROM books b JOIN book_stats s ON s.book_id = b.id WHERE b.id = ?');
$st->execute([$id]);
$book = $st->fetch();
if (!$book) not_found('Buku tidak ditemukan.');

$st = db()->prepare('SELECT g.name, g.slug FROM genres g JOIN book_genres bg ON bg.genre_id = g.id WHERE bg.book_id = ? ORDER BY g.name');
$st->execute([$id]);
$genres = $st->fetchAll();

// Distribusi rating (0.5 – 5.0) untuk histogram
$st = db()->prepare('SELECT rating, COUNT(*) n FROM reviews WHERE book_id = ? AND rating IS NOT NULL GROUP BY rating');
$st->execute([$id]);
$dist = array_fill_keys(['0.5', '1.0', '1.5', '2.0', '2.5', '3.0', '3.5', '4.0', '4.5', '5.0'], 0);
foreach ($st->fetchAll() as $row) $dist[number_format((float) $row['rating'], 1)] = (int) $row['n'];
$maxDist = max(1, max($dist));

// Catatan milik saya
$mine = null;
$myLists = [];
if ($me) {
    $st = db()->prepare('SELECT * FROM reviews WHERE user_id = ? AND book_id = ?');
    $st->execute([$meId, $id]);
    $mine = $st->fetch() ?: null;

    $st = db()->prepare('SELECT l.id, l.title, EXISTS(SELECT 1 FROM list_items li WHERE li.list_id = l.id AND li.book_id = ?) AS has_book
                           FROM lists l WHERE l.user_id = ? ORDER BY l.updated_at DESC');
    $st->execute([$id, $meId]);
    $myLists = $st->fetchAll();
}

// Ulasan (urut: populer / terbaru)
$rsort = ($_GET['rsort'] ?? 'popular') === 'recent' ? 'recent' : 'popular';
$order = $rsort === 'recent' ? 'r.created_at DESC' : 'like_count DESC, r.created_at DESC';
$st = db()->prepare(review_select_sql() . " WHERE r.book_id = :book AND (r.body IS NOT NULL OR r.rating IS NOT NULL) ORDER BY $order");
$st->execute(['me' => $meId, 'book' => $id]);
$reviews = $st->fetchAll();

// Teman yang sudah mencatat buku ini
$friends = [];
if ($me) {
    $st = db()->prepare('SELECT u.username, u.display_name, r.rating, r.status FROM reviews r JOIN users u ON u.id = r.user_id
                          WHERE r.book_id = ? AND r.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)');
    $st->execute([$id, $meId]);
    $friends = $st->fetchAll();
}

// Daftar kurasi publik yang memuat buku ini
$st = db()->prepare('SELECT l.*, u.username, u.display_name, (SELECT COUNT(*) FROM list_items x WHERE x.list_id = l.id) item_count
                       FROM lists l JOIN users u ON u.id = l.user_id JOIN list_items li ON li.list_id = l.id
                      WHERE li.book_id = ? AND l.is_public = 1 ORDER BY l.created_at DESC LIMIT 4');
$st->execute([$id]);
$inLists = $st->fetchAll();
$listCovers = list_covers(array_column($inLists, 'id'));

$pageTitle = $book['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="book-detail">
    <div class="book-side">
        <?= cover($book, 'lg') ?>
        <div class="stat-row">
            <div><strong><?= (int) $book['read_count'] ?></strong><span>dibaca</span></div>
            <div><strong><?= (int) $book['reading_count'] ?></strong><span>sedang</span></div>
            <div><strong><?= (int) $book['want_count'] ?></strong><span>ingin</span></div>
        </div>
    </div>

    <div class="book-info">
        <h1 class="book-title"><?= e($book['title']) ?></h1>
        <p class="book-byline">
            <?php if ($book['year']): ?><?= (int) $book['year'] ?> ·<?php endif; ?>
            oleh <a href="<?= url('books.php?q=' . urlencode($book['author'])) ?>"><strong><?= e($book['author']) ?></strong></a>
        </p>
        <div class="tags">
            <?php foreach ($genres as $g): ?><a class="tag" href="<?= url('books.php?genre=' . urlencode($g['slug'])) ?>"><?= e($g['name']) ?></a><?php endforeach; ?>
            <?php if ($book['language']): ?><span class="tag tag-muted">Bahasa asli: <?= e($book['language']) ?></span><?php endif; ?>
        </div>
        <?php if ($book['synopsis']): ?><p class="synopsis"><?= nl2br(e($book['synopsis'])) ?></p><?php endif; ?>

        <?php if ($friends): ?>
            <div class="friends-strip">
                <span class="muted small">Teman yang mencatat:</span>
                <?php foreach ($friends as $f): ?>
                    <a href="<?= url('profile.php?u=' . urlencode($f['username'])) ?>" title="<?= e($f['display_name'] . ' — ' . status_label($f['status'])) ?>" class="friend-chip">
                        <?= avatar($f, 'xs') ?><?= $f['rating'] !== null ? stars((float) $f['rating']) : '<span class="muted small">' . e(status_label($f['status'])) . '</span>' ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="section">
            <div class="section-head">
                <h2>Ulasan (<?= count($reviews) ?>)</h2>
                <div class="seg">
                    <a class="<?= $rsort === 'popular' ? 'active' : '' ?>" href="?id=<?= $id ?>&rsort=popular">Terpopuler</a>
                    <a class="<?= $rsort === 'recent' ? 'active' : '' ?>" href="?id=<?= $id ?>&rsort=recent">Terbaru</a>
                </div>
            </div>
            <?php if (!$reviews): ?>
                <div class="empty-state">Belum ada ulasan. Jadilah yang pertama!</div>
            <?php else: ?>
                <div class="review-list"><?php foreach ($reviews as $r) echo review_card($r); ?></div>
            <?php endif; ?>
        </section>

        <?php if ($inLists): ?>
            <section class="section">
                <div class="section-head"><h2>Muncul di daftar kurasi</h2></div>
                <div class="list-grid"><?php foreach ($inLists as $l) echo list_card($l, $listCovers[$l['id']] ?? []); ?></div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="book-actions">
        <div class="panel rating-panel">
            <div class="avg">
                <span class="avg-num"><?= rating_fmt($book['avg_rating']) ?></span>
                <span class="muted small"><?= (int) $book['rating_count'] ?> penilaian</span>
            </div>
            <div class="histogram" aria-label="Distribusi rating">
                <?php foreach ($dist as $k => $n): ?>
                    <div class="bar" style="height: <?= max(3, round($n / $maxDist * 100)) ?>%" title="<?= $k ?>★ — <?= $n ?> orang"></div>
                <?php endforeach; ?>
            </div>
            <div class="hist-legend"><span>★</span><span>★★★★★</span></div>
        </div>

        <?php if (!$me): ?>
            <div class="panel center">
                <p><a href="<?= url('login.php?next=' . urlencode(current_path())) ?>">Masuk</a> untuk mencatat, menilai, atau mengulas buku ini.</p>
            </div>
        <?php else: ?>
            <form class="panel form log-form" method="post" action="<?= url('actions/review_save.php') ?>">
                <?= csrf_field() ?><?= return_field() ?>
                <input type="hidden" name="book_id" value="<?= $id ?>">
                <h3><?= $mine ? 'Catatanmu' : 'Catat buku ini' ?></h3>
                <div class="status-pick">
                    <?php foreach (STATUS_LABEL as $k => $label): ?>
                        <label class="chip"><input type="radio" name="status" value="<?= $k ?>" <?= ($mine['status'] ?? 'read') === $k ? 'checked' : '' ?>><span><?= $label ?></span></label>
                    <?php endforeach; ?>
                </div>
                <label>Rating
                    <div class="star-input" data-value="<?= e($mine['rating'] ?? '') ?>">
                        <input type="hidden" name="rating" value="<?= e($mine['rating'] ?? '') ?>">
                        <?php for ($i = 1; $i <= 5; $i++): ?><span class="star" data-i="<?= $i ?>">★</span><?php endfor; ?>
                        <button type="button" class="link-btn small star-clear">hapus</button>
                    </div>
                    <small class="muted">Klik sisi kiri bintang untuk setengah bintang.</small>
                </label>
                <label>Tanggal selesai dibaca
                    <input type="date" name="read_date" value="<?= e($mine['read_date'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>">
                </label>
                <label>Ulasan <span class="muted small">(opsional)</span>
                    <textarea name="body" rows="5" maxlength="5000" placeholder="Apa pendapatmu tentang buku ini?"><?= e($mine['body'] ?? '') ?></textarea>
                </label>
                <label class="check"><input type="checkbox" name="is_favorite" value="1" <?= !empty($mine['is_favorite']) ? 'checked' : '' ?>> Jadikan salah satu dari 4 buku favorit</label>
                <button class="btn btn-block" type="submit"><?= $mine ? 'Simpan perubahan' : 'Simpan' ?></button>
            </form>
            <?php if ($mine): ?>
                <form method="post" action="<?= url('actions/review_delete.php') ?>" data-confirm="Hapus catatanmu untuk buku ini?" class="center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e(url('book.php?id=' . $id)) ?>">
                    <input type="hidden" name="id" value="<?= (int) $mine['id'] ?>">
                    <button class="link-btn danger small">Hapus catatan</button>
                </form>
            <?php endif; ?>

            <div class="panel">
                <h3>Tambahkan ke daftar</h3>
                <?php if (!$myLists): ?>
                    <p class="small muted">Kamu belum punya daftar. <a href="<?= url('list_form.php?add_book=' . $id) ?>">Buat daftar baru</a> dengan buku ini.</p>
                <?php else: ?>
                    <form method="post" action="<?= url('actions/list_item_add.php') ?>" class="form">
                        <?= csrf_field() ?><?= return_field() ?>
                        <input type="hidden" name="book_id" value="<?= $id ?>">
                        <select name="list_id" required>
                            <?php foreach ($myLists as $l): ?>
                                <option value="<?= (int) $l['id'] ?>" <?= $l['has_book'] ? 'disabled' : '' ?>><?= e($l['title']) ?><?= $l['has_book'] ? ' ✓' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input name="note" maxlength="300" placeholder="Catatan singkat (opsional)">
                        <button class="btn btn-ghost btn-block" type="submit">Tambahkan</button>
                    </form>
                    <p class="small center"><a href="<?= url('list_form.php?add_book=' . $id) ?>">+ Daftar baru</a></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (is_admin()): ?>
            <p class="center small"><a href="<?= url('admin/book_form.php?id=' . $id) ?>">✎ Edit buku (admin)</a></p>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
