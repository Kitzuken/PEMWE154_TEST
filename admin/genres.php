<?php
/** CRUD genre dalam satu halaman. */
require __DIR__ . '/../includes/init.php';
require_admin();

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'genre';
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if (in_array($action, ['create', 'update'], true)) {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            flash('error', 'Nama genre 2–60 karakter.');
            redirect('admin/genres.php');
        }
        $slug = slugify($name);
        $st = db()->prepare('SELECT id FROM genres WHERE slug = ? AND id <> ?');
        $st->execute([$slug, $id]);
        if ($st->fetch()) {
            flash('error', 'Genre “' . $name . '” sudah ada.');
            redirect('admin/genres.php');
        }
        if ($action === 'create') {
            db()->prepare('INSERT INTO genres (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
            flash('success', 'Genre ditambahkan.');
        } else {
            db()->prepare('UPDATE genres SET name = ?, slug = ? WHERE id = ?')->execute([$name, $slug, $id]);
            flash('success', 'Genre diperbarui.');
        }
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM genres WHERE id = ?')->execute([$id]);
        flash('success', 'Genre dihapus.');
    }
    redirect('admin/genres.php');
}

$genres = db()->query('SELECT g.*, COUNT(bg.book_id) n FROM genres g LEFT JOIN book_genres bg ON bg.genre_id = g.id GROUP BY g.id, g.name, g.slug ORDER BY g.name')->fetchAll();

$pageTitle = 'Kelola genre';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Kelola genre</h1></div>
<form method="post" class="panel form inline-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <strong>Genre baru</strong>
    <input name="name" required maxlength="60" placeholder="mis. Puisi">
    <button class="btn">Tambah</button>
</form>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Nama</th><th>Slug</th><th>Jumlah buku</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($genres as $g): ?>
        <tr>
            <td>
                <form method="post" class="inline-edit">
                    <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                    <input name="name" value="<?= e($g['name']) ?>" maxlength="60" required>
                    <button class="btn btn-sm btn-ghost">Simpan</button>
                </form>
            </td>
            <td class="muted small"><?= e($g['slug']) ?></td>
            <td><a href="<?= url('books.php?genre=' . urlencode($g['slug'])) ?>"><?= (int) $g['n'] ?></a></td>
            <td>
                <form method="post" class="inline" data-confirm="Hapus genre “<?= e($g['name']) ?>”? Buku tidak ikut terhapus.">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                    <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
