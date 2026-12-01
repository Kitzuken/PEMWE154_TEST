<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$meId = $me['id'] ?? 0;

$st = db()->prepare('SELECT id, username, display_name, bio, role, created_at FROM users WHERE username = ?');
$st->execute([$_GET['u'] ?? '']);
$user = $st->fetch();
if (!$user) not_found('Pengguna tidak ditemukan.');
$uid = (int) $user['id'];
$isMe = $uid === (int) $meId;

$tabs = ['ulasan' => 'Ulasan', 'rak' => 'Rak buku', 'daftar' => 'Daftar', 'statistik' => 'Statistik', 'jaringan' => 'Jaringan'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'ulasan';

// Ringkasan
$st = db()->prepare("SELECT
    SUM(status = 'read') AS read_count,
    SUM(status = 'read' AND YEAR(COALESCE(read_date, created_at)) = YEAR(CURDATE())) AS read_this_year,
    SUM(status = 'reading') AS reading_count,
    SUM(status = 'want') AS want_count,
    SUM(body IS NOT NULL) AS review_count,
    ROUND(AVG(rating), 2) AS avg_given
  FROM reviews WHERE user_id = ?");
$st->execute([$uid]);
$sum = $st->fetch();

$st = db()->prepare('SELECT (SELECT COUNT(*) FROM follows WHERE following_id = :a) AS followers,
                            (SELECT COUNT(*) FROM follows WHERE follower_id = :b) AS following,
                            (SELECT COUNT(*) FROM lists WHERE user_id = :c AND (is_public = 1 OR :d = 1)) AS lists,
                            EXISTS(SELECT 1 FROM follows WHERE follower_id = :me AND following_id = :e) AS is_following');
$st->execute(['a' => $uid, 'b' => $uid, 'c' => $uid, 'd' => $isMe ? 1 : 0, 'me' => $meId, 'e' => $uid]);
$net = $st->fetch();

$st = db()->prepare('SELECT b.* FROM reviews r JOIN books b ON b.id = r.book_id WHERE r.user_id = ? AND r.is_favorite = 1 ORDER BY r.rating DESC, r.updated_at DESC LIMIT 4');
$st->execute([$uid]);
$favorites = $st->fetchAll();

$pageTitle = $user['display_name'];
require __DIR__ . '/includes/header.php';
?>
<section class="profile-head">
    <?= avatar($user, 'xl') ?>
    <div class="profile-id">
        <h1><?= e($user['display_name']) ?> <?php if ($user['role'] === 'admin'): ?><span class="badge">Admin</span><?php endif; ?></h1>
        <p class="muted">@<?= e($user['username']) ?> · bergabung <?= e(date_id($user['created_at'])) ?></p>
        <?php if ($user['bio']): ?><p><?= e($user['bio']) ?></p><?php endif; ?>
        <?php if ($isMe): ?>
            <a class="btn btn-sm btn-ghost" href="<?= url('settings.php') ?>">Edit profil</a>
        <?php elseif ($me): ?>
            <form method="post" action="<?= url('actions/follow_toggle.php') ?>" class="inline">
                <?= csrf_field() ?><?= return_field() ?><input type="hidden" name="user_id" value="<?= $uid ?>">
                <button class="btn btn-sm <?= $net['is_following'] ? 'btn-ghost' : '' ?>"><?= $net['is_following'] ? 'Mengikuti ✓' : 'Ikuti' ?></button>
            </form>
        <?php endif; ?>
    </div>
    <div class="profile-stats">
        <div><strong><?= (int) $sum['read_count'] ?></strong><span>Buku</span></div>
        <div><strong><?= (int) $sum['read_this_year'] ?></strong><span>Tahun ini</span></div>
        <div><strong><?= (int) $net['lists'] ?></strong><span>Daftar</span></div>
        <div><strong><?= (int) $net['following'] ?></strong><span>Mengikuti</span></div>
        <div><strong><?= (int) $net['followers'] ?></strong><span>Pengikut</span></div>
    </div>
</section>

<?php if ($favorites || $isMe): ?>
<section class="section">
    <div class="section-head"><h2>Buku favorit</h2></div>
    <?php if ($favorites): ?>
        <div class="fav-row"><?php foreach ($favorites as $b) echo book_tile($b, false); ?></div>
    <?php else: ?>
        <p class="muted small">Tandai hingga 4 buku sebagai favorit dari halaman buku.</p>
    <?php endif; ?>
</section>
<?php endif; ?>

<nav class="tabs">
    <?php foreach ($tabs as $k => $label): ?>
        <a class="<?= $tab === $k ? 'active' : '' ?>" href="?u=<?= urlencode($user['username']) ?>&tab=<?= $k ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'ulasan'):
    $st = db()->prepare(review_select_sql(true) . ' WHERE r.user_id = :uid AND (r.body IS NOT NULL OR r.rating IS NOT NULL) ORDER BY r.created_at DESC LIMIT 50');
    $st->execute(['me' => $meId, 'uid' => $uid]);
    $reviews = $st->fetchAll(); ?>
    <?php if (!$reviews): ?><div class="empty-state">Belum ada ulasan.</div><?php endif; ?>
    <div class="review-list"><?php foreach ($reviews as $r) echo review_card($r, true); ?></div>

<?php elseif ($tab === 'rak'):
    $status = array_key_exists($_GET['status'] ?? '', STATUS_LABEL) ? $_GET['status'] : 'read';
    $st = db()->prepare('SELECT b.*, r.rating, r.read_date, r.status, r.is_favorite FROM reviews r JOIN books b ON b.id = r.book_id
                          WHERE r.user_id = ? AND r.status = ? ORDER BY COALESCE(r.read_date, DATE(r.created_at)) DESC, r.id DESC');
    $st->execute([$uid, $status]);
    $shelf = $st->fetchAll(); ?>
    <div class="seg seg-lg">
        <?php foreach (STATUS_LABEL as $k => $label): ?>
            <a class="<?= $status === $k ? 'active' : '' ?>" href="?u=<?= urlencode($user['username']) ?>&tab=rak&status=<?= $k ?>"><?= $label ?> (<?= (int) $sum[$k === 'read' ? 'read_count' : ($k === 'reading' ? 'reading_count' : 'want_count')] ?>)</a>
        <?php endforeach; ?>
    </div>
    <?php if (!$shelf): ?>
        <div class="empty-state">Rak ini masih kosong.</div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($shelf as $b): ?>
                <div class="shelf-item">
                    <?= book_tile($b, false) ?>
                    <div class="shelf-meta">
                        <?= $b['rating'] !== null ? stars((float) $b['rating']) : '' ?>
                        <?= $b['is_favorite'] ? '<span class="fav">♥</span>' : '' ?>
                        <?php if ($b['read_date']): ?><span class="muted small"><?= e(date_id($b['read_date'])) ?></span><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'daftar'):
    $st = db()->prepare('SELECT l.*, u.username, u.display_name, COUNT(li.book_id) AS item_count
                           FROM lists l JOIN users u ON u.id = l.user_id LEFT JOIN list_items li ON li.list_id = l.id
                          WHERE l.user_id = ? AND (l.is_public = 1 OR ? = 1)
                          GROUP BY l.id, u.username, u.display_name ORDER BY l.updated_at DESC');
    $st->execute([$uid, $isMe ? 1 : 0]);
    $lists = $st->fetchAll();
    $covers = list_covers(array_column($lists, 'id')); ?>
    <?php if ($isMe): ?><p><a class="btn btn-sm" href="<?= url('list_form.php') ?>">+ Buat daftar</a></p><?php endif; ?>
    <?php if (!$lists): ?><div class="empty-state">Belum ada daftar.</div><?php endif; ?>
    <div class="list-grid"><?php foreach ($lists as $l) echo list_card($l, $covers[$l['id']] ?? []); ?></div>

<?php elseif ($tab === 'statistik'):
    // Distribusi rating yang diberikan
    $st = db()->prepare('SELECT rating, COUNT(*) n FROM reviews WHERE user_id = ? AND rating IS NOT NULL GROUP BY rating');
    $st->execute([$uid]);
    $dist = array_fill_keys(['0.5', '1.0', '1.5', '2.0', '2.5', '3.0', '3.5', '4.0', '4.5', '5.0'], 0);
    foreach ($st->fetchAll() as $row) $dist[number_format((float) $row['rating'], 1)] = (int) $row['n'];
    $maxDist = max(1, max($dist));

    // Genre terbanyak dibaca
    $st = db()->prepare("SELECT g.name, COUNT(*) n FROM reviews r JOIN book_genres bg ON bg.book_id = r.book_id JOIN genres g ON g.id = bg.genre_id
                          WHERE r.user_id = ? AND r.status = 'read' GROUP BY g.id, g.name ORDER BY n DESC LIMIT 6");
    $st->execute([$uid]);
    $topGenres = $st->fetchAll();
    $maxGenre = max(1, (int) ($topGenres[0]['n'] ?? 1));

    // Penulis terbanyak dibaca
    $st = db()->prepare("SELECT b.author, COUNT(*) n, ROUND(AVG(r.rating),1) avg_r FROM reviews r JOIN books b ON b.id = r.book_id
                          WHERE r.user_id = ? AND r.status = 'read' GROUP BY b.author ORDER BY n DESC, avg_r DESC LIMIT 5");
    $st->execute([$uid]);
    $topAuthors = $st->fetchAll();

    // Buku selesai per bulan (12 bulan terakhir)
    $st = db()->prepare("SELECT DATE_FORMAT(read_date, '%Y-%m') ym, COUNT(*) n FROM reviews
                          WHERE user_id = ? AND status = 'read' AND read_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 11 MONTH)
                          GROUP BY ym");
    $st->execute([$uid]);
    $perMonth = array_column($st->fetchAll(), 'n', 'ym');
    $months = [];
    for ($i = 11; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime("first day of -$i month"));
        $months[$ym] = (int) ($perMonth[$ym] ?? 0);
    }
    $maxMonth = max(1, max($months));
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; ?>
    <div class="stats-grid">
        <div class="panel stat-big"><strong><?= (int) $sum['read_count'] ?></strong><span>buku selesai dibaca</span></div>
        <div class="panel stat-big"><strong><?= rating_fmt($sum['avg_given']) ?></strong><span>rata-rata rating diberikan</span></div>
        <div class="panel stat-big"><strong><?= (int) $sum['review_count'] ?></strong><span>ulasan ditulis</span></div>
        <div class="panel stat-big"><strong><?= (int) $sum['want_count'] ?></strong><span>buku di antrean baca</span></div>
    </div>
    <div class="stats-grid two">
        <div class="panel">
            <h3>Buku selesai per bulan</h3>
            <div class="col-chart">
                <?php foreach ($months as $ym => $n): ?>
                    <div class="col"><span class="col-val"><?= $n ?: '' ?></span><div class="col-bar" style="height: <?= round($n / $maxMonth * 100) ?>%"></div><span class="col-label"><?= $bulan[(int) substr($ym, 5)] ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="panel">
            <h3>Sebaran rating</h3>
            <div class="col-chart">
                <?php foreach ($dist as $k => $n): ?>
                    <div class="col"><span class="col-val"><?= $n ?: '' ?></span><div class="col-bar alt" style="height: <?= round($n / $maxDist * 100) ?>%"></div><span class="col-label"><?= rtrim(rtrim($k, '0'), '.') ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="panel">
            <h3>Genre favorit</h3>
            <?php if (!$topGenres): ?><p class="muted small">Belum ada data.</p><?php endif; ?>
            <?php foreach ($topGenres as $g): ?>
                <div class="hbar"><span><?= e($g['name']) ?></span><div class="hbar-track"><div style="width: <?= round($g['n'] / $maxGenre * 100) ?>%"></div></div><span class="muted small"><?= (int) $g['n'] ?></span></div>
            <?php endforeach; ?>
        </div>
        <div class="panel">
            <h3>Penulis paling sering dibaca</h3>
            <?php if (!$topAuthors): ?><p class="muted small">Belum ada data.</p><?php endif; ?>
            <ol class="simple-list">
                <?php foreach ($topAuthors as $a): ?>
                    <li><a href="<?= url('books.php?q=' . urlencode($a['author'])) ?>"><?= e($a['author']) ?></a> <span class="muted small"><?= (int) $a['n'] ?> buku<?= $a['avg_r'] ? ' · ★ ' . e($a['avg_r']) : '' ?></span></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

<?php elseif ($tab === 'jaringan'):
    $q = 'SELECT u.username, u.display_name FROM follows f JOIN users u ON u.id = f.%s WHERE f.%s = ? ORDER BY f.created_at DESC';
    $st = db()->prepare(sprintf($q, 'following_id', 'follower_id'));
    $st->execute([$uid]);
    $following = $st->fetchAll();
    $st = db()->prepare(sprintf($q, 'follower_id', 'following_id'));
    $st->execute([$uid]);
    $followers = $st->fetchAll(); ?>
    <div class="stats-grid two">
        <?php foreach (['Mengikuti' => $following, 'Pengikut' => $followers] as $label => $people): ?>
            <div class="panel">
                <h3><?= $label ?> (<?= count($people) ?>)</h3>
                <?php if (!$people): ?><p class="muted small">Belum ada.</p><?php endif; ?>
                <ul class="people">
                    <?php foreach ($people as $p): ?>
                        <li><a href="<?= url('profile.php?u=' . urlencode($p['username'])) ?>"><?= avatar($p, 'sm') ?> <?= e($p['display_name']) ?> <span class="muted small">@<?= e($p['username']) ?></span></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
