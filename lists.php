<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$mine = !empty($_GET['mine']) && $me;
$q = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($mine) {
    $where[] = 'l.user_id = :uid';
    $params['uid'] = $me['id'];
} else {
    $where[] = 'l.is_public = 1';
}
if ($q !== '') {
    $where[] = '(l.title LIKE :q1 OR l.description LIKE :q2)';
    $params['q1'] = $params['q2'] = '%' . $q . '%';
}

$st = db()->prepare('SELECT l.*, u.username, u.display_name, COUNT(li.book_id) AS item_count
                       FROM lists l JOIN users u ON u.id = l.user_id
                       LEFT JOIN list_items li ON li.list_id = l.id
                      WHERE ' . implode(' AND ', $where) . '
                      GROUP BY l.id, u.username, u.display_name
                      ORDER BY l.updated_at DESC');
$st->execute($params);
$lists = $st->fetchAll();
$covers = list_covers(array_column($lists, 'id'));

$pageTitle = $mine ? 'Daftar saya' : 'Daftar kurasi';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head with-action">
    <div>
        <h1><?= $mine ? 'Daftar saya' : 'Daftar kurasi' ?></h1>
        <p class="muted">Kumpulan buku pilihan yang disusun para pembaca.</p>
    </div>
    <?php if ($me): ?><a class="btn" href="<?= url('list_form.php') ?>">+ Buat daftar</a><?php endif; ?>
</div>

<div class="tabs">
    <a href="<?= url('lists.php') ?>" class="<?= !$mine ? 'active' : '' ?>">Semua daftar publik</a>
    <?php if ($me): ?><a href="<?= url('lists.php?mine=1') ?>" class="<?= $mine ? 'active' : '' ?>">Daftar saya</a><?php endif; ?>
    <form class="tabs-search"><?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari daftar…"></form>
</div>

<?php if (!$lists): ?>
    <div class="empty-state"><?= $mine ? 'Kamu belum membuat daftar. <a href="' . url('list_form.php') . '">Buat yang pertama</a>.' : 'Belum ada daftar yang cocok.' ?></div>
<?php else: ?>
    <div class="list-grid">
        <?php foreach ($lists as $l) echo list_card($l, $covers[$l['id']] ?? []); ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
