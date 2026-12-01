<?php
/** READ: daftar buku untuk admin (dengan pencarian & pagination). */
require __DIR__ . '/../includes/init.php';
require_admin();

$q = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE b.title LIKE :q1 OR b.author LIKE :q2';
    $params = ['q1' => "%$q%", 'q2' => "%$q%"];
}
$st = db()->prepare("SELECT COUNT(*) FROM books b $where");
$st->execute($params);
$total = (int) $st->fetchColumn();
$offset = ($page - 1) * $perPage;

$st = db()->prepare("SELECT b.*, s.log_count, s.avg_rating,
        (SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ') FROM book_genres bg JOIN genres g ON g.id = bg.genre_id WHERE bg.book_id = b.id) AS genre_names
     FROM books b JOIN book_stats s ON s.book_id = b.id $where ORDER BY b.created_at DESC, b.id DESC LIMIT $perPage OFFSET $offset");
$st->execute($params);
$books = $st->fetchAll();

$pageTitle = 'Kelola buku';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head with-action">
    <div><h1>Kelola buku</h1><p class="muted"><?= $total ?> buku</p></div>
    <a class="btn" href="<?= url('admin/book_form.php') ?>">+ Tambah buku</a>
</div>
<form class="filters"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau penulis"><button class="btn">Cari</button></form>
<div class="table-wrap">
<table class="table">
    <thead><tr><th></th><th>Judul</th><th>Penulis</th><th>Tahun</th><th>Genre</th><th>Catatan</th><th>Rating</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($books as $b): ?>
        <tr>
            <td><?= cover($b, 'xs') ?></td>
            <td><a href="<?= url('book.php?id=' . $b['id']) ?>"><?= e($b['title']) ?></a></td>
            <td><?= e($b['author']) ?></td>
            <td><?= e($b['year']) ?></td>
            <td class="small"><?= e($b['genre_names']) ?></td>
            <td><?= (int) $b['log_count'] ?></td>
            <td><?= rating_fmt($b['avg_rating']) ?></td>
            <td class="nowrap">
                <a class="btn btn-sm btn-ghost" href="<?= url('admin/book_form.php?id=' . $b['id']) ?>">Edit</a>
                <form method="post" action="<?= url('admin/book_delete.php') ?>" class="inline" data-confirm="Hapus “<?= e($b['title']) ?>”? Semua ulasan buku ini juga akan terhapus.">
                    <?= csrf_field() ?><?= return_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?= pagination($page, (int) ceil($total / $perPage), array_filter(['q' => $q])) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
