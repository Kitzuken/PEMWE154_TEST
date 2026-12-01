<?php
require __DIR__ . '/includes/init.php';

$q = trim($_GET['q'] ?? '');
$genre = $_GET['genre'] ?? '';
$lang = $_GET['lang'] ?? '';
$sort = $_GET['sort'] ?? 'popular';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;

$sorts = [
    'popular' => 's.log_count DESC, b.title',
    'rating'  => 's.avg_rating IS NULL, s.avg_rating DESC, s.rating_count DESC',
    'newest'  => 'b.year DESC, b.title',
    'oldest'  => 'b.year ASC, b.title',
    'title'   => 'b.title ASC',
    'added'   => 'b.created_at DESC, b.id DESC',
];
$orderBy = $sorts[$sort] ?? $sorts['popular'];

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(b.title LIKE :q1 OR b.author LIKE :q2)';
    $params['q1'] = $params['q2'] = '%' . $q . '%';
}
if ($genre !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM book_genres bg JOIN genres g ON g.id = bg.genre_id WHERE bg.book_id = b.id AND g.slug = :genre)';
    $params['genre'] = $genre;
}
if ($lang !== '') {
    $where[] = 'b.language = :lang';
    $params['lang'] = $lang;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT COUNT(*) FROM books b $whereSql");
$st->execute($params);
$total = (int) $st->fetchColumn();
$totalPages = (int) ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

$st = db()->prepare("SELECT b.*, s.avg_rating, s.rating_count, s.log_count
                       FROM books b JOIN book_stats s ON s.book_id = b.id
                       $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$st->execute($params);
$books = $st->fetchAll();

$genres = db()->query('SELECT g.name, g.slug, COUNT(bg.book_id) n FROM genres g LEFT JOIN book_genres bg ON bg.genre_id = g.id GROUP BY g.id, g.name, g.slug ORDER BY g.name')->fetchAll();
$langs = db()->query('SELECT DISTINCT language FROM books WHERE language IS NOT NULL ORDER BY language')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Jelajahi buku';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Jelajahi buku</h1>
    <p class="muted"><?= $total ?> buku<?= $q !== '' ? ' untuk pencarian “' . e($q) . '”' : '' ?></p>
</div>

<form class="filters" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Judul atau penulis">
    <select name="genre">
        <option value="">Semua genre</option>
        <?php foreach ($genres as $g): ?>
            <option value="<?= e($g['slug']) ?>" <?= $genre === $g['slug'] ? 'selected' : '' ?>><?= e($g['name']) ?> (<?= (int) $g['n'] ?>)</option>
        <?php endforeach; ?>
    </select>
    <select name="lang">
        <option value="">Semua bahasa asli</option>
        <?php foreach ($langs as $l): ?>
            <option <?= $lang === $l ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort">
        <?php foreach (['popular' => 'Terpopuler', 'rating' => 'Rating tertinggi', 'newest' => 'Terbit terbaru', 'oldest' => 'Terbit terlama', 'title' => 'Judul A–Z', 'added' => 'Baru ditambahkan'] as $k => $label): ?>
            <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Terapkan</button>
    <?php if ($q !== '' || $genre !== '' || $lang !== ''): ?><a class="btn btn-ghost" href="<?= url('books.php') ?>">Reset</a><?php endif; ?>
</form>

<?php if (!$books): ?>
    <div class="empty-state">Tidak ada buku yang cocok. Coba kata kunci lain.</div>
<?php else: ?>
    <div class="book-grid">
        <?php foreach ($books as $b) echo book_tile($b); ?>
    </div>
    <?= pagination($page, $totalPages, array_filter(['q' => $q, 'genre' => $genre, 'lang' => $lang, 'sort' => $sort])) ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
