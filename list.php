<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT l.*, u.username, u.display_name FROM lists l JOIN users u ON u.id = l.user_id WHERE l.id = ?');
$st->execute([$id]);
$list = $st->fetch();
$isOwner = $list && $me && (int) $me['id'] === (int) $list['user_id'];
if (!$list || (!$list['is_public'] && !$isOwner && !is_admin())) not_found('Daftar tidak ditemukan atau bersifat privat.');

$st = db()->prepare('SELECT b.*, li.position, li.note, s.avg_rating
                       FROM list_items li JOIN books b ON b.id = li.book_id JOIN book_stats s ON s.book_id = b.id
                      WHERE li.list_id = ? ORDER BY li.position, li.added_at');
$st->execute([$id]);
$items = $st->fetchAll();

// Untuk form "tambah buku": buku yang belum ada di daftar
$available = [];
if ($isOwner) {
    $st = db()->prepare('SELECT id, title, author FROM books WHERE id NOT IN (SELECT book_id FROM list_items WHERE list_id = ?) ORDER BY title');
    $st->execute([$id]);
    $available = $st->fetchAll();
}

// Berapa buku di daftar ini yang sudah saya baca
$readCount = 0;
if ($me && $items) {
    $st = db()->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND status = 'read' AND book_id IN (SELECT book_id FROM list_items WHERE list_id = ?)");
    $st->execute([$me['id'], $id]);
    $readCount = (int) $st->fetchColumn();
}

$pageTitle = $list['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head with-action">
    <div>
        <p class="muted small">Daftar oleh <a href="<?= url('profile.php?u=' . urlencode($list['username'])) ?>"><?= e($list['display_name']) ?></a>
            · diperbarui <?= e(date_id($list['updated_at'])) ?> <?= !$list['is_public'] ? '· <span class="badge">Privat</span>' : '' ?></p>
        <h1><?= e($list['title']) ?></h1>
        <?php if ($list['description']): ?><p class="lead"><?= nl2br(e($list['description'])) ?></p><?php endif; ?>
    </div>
    <?php if ($isOwner || is_admin()): ?>
        <div class="actions">
            <?php if ($isOwner): ?><a class="btn btn-ghost" href="<?= url('list_form.php?id=' . $id) ?>">Edit</a><?php endif; ?>
            <form method="post" action="<?= url('actions/list_delete.php') ?>" class="inline" data-confirm="Hapus daftar ini beserta isinya?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-danger">Hapus</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php if ($me && $items): ?>
    <div class="progress-wrap">
        <div class="progress"><div style="width: <?= round($readCount / count($items) * 100) ?>%"></div></div>
        <span class="small muted">Kamu sudah membaca <?= $readCount ?> dari <?= count($items) ?> buku (<?= round($readCount / count($items) * 100) ?>%)</span>
    </div>
<?php endif; ?>

<?php if (!$items): ?>
    <div class="empty-state">Daftar ini masih kosong.</div>
<?php else: ?>
    <ol class="ranked-list">
        <?php foreach ($items as $i => $b): ?>
            <li>
                <span class="rank"><?= $i + 1 ?></span>
                <a href="<?= url('book.php?id=' . (int) $b['id']) ?>"><?= cover($b, 'sm') ?></a>
                <div class="ranked-body">
                    <a href="<?= url('book.php?id=' . (int) $b['id']) ?>" class="ranked-title"><?= e($b['title']) ?></a>
                    <span class="muted small"><?= e($b['author']) ?><?= $b['year'] ? ' · ' . (int) $b['year'] : '' ?><?= $b['avg_rating'] !== null ? ' · ★ ' . rating_fmt($b['avg_rating']) : '' ?></span>
                    <?php if ($b['note']): ?><p class="small note">“<?= e($b['note']) ?>”</p><?php endif; ?>
                </div>
                <?php if ($isOwner): ?>
                    <div class="ranked-actions">
                        <form method="post" action="<?= url('actions/list_item_move.php') ?>" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="list_id" value="<?= $id ?>"><input type="hidden" name="book_id" value="<?= (int) $b['id'] ?>">
                            <button name="dir" value="up" class="icon-btn" title="Naikkan" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
                            <button name="dir" value="down" class="icon-btn" title="Turunkan" <?= $i === count($items) - 1 ? 'disabled' : '' ?>>↓</button>
                        </form>
                        <form method="post" action="<?= url('actions/list_item_remove.php') ?>" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="list_id" value="<?= $id ?>"><input type="hidden" name="book_id" value="<?= (int) $b['id'] ?>">
                            <button class="icon-btn danger" title="Keluarkan dari daftar">×</button>
                        </form>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php if ($isOwner && $available): ?>
    <form method="post" action="<?= url('actions/list_item_add.php') ?>" class="panel form inline-form">
        <?= csrf_field() ?><?= return_field() ?>
        <input type="hidden" name="list_id" value="<?= $id ?>">
        <strong>Tambah buku</strong>
        <select name="book_id" required>
            <option value="">Pilih buku…</option>
            <?php foreach ($available as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['title'] . ' — ' . $b['author']) ?></option><?php endforeach; ?>
        </select>
        <input name="note" maxlength="300" placeholder="Catatan (opsional)">
        <button class="btn" type="submit">Tambah</button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
