<?php
/** CREATE / UPDATE daftar kurasi. */
require __DIR__ . '/includes/init.php';
$me = require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$addBook = (int) ($_GET['add_book'] ?? $_POST['add_book'] ?? 0);
$list = ['title' => '', 'description' => '', 'is_public' => 1];

if ($id) {
    $st = db()->prepare('SELECT * FROM lists WHERE id = ? AND user_id = ?');
    $st->execute([$id, $me['id']]);
    $list = $st->fetch();
    if (!$list) not_found('Daftar tidak ditemukan.');
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $list['title'] = trim($_POST['title'] ?? '');
    $list['description'] = trim($_POST['description'] ?? '');
    $list['is_public'] = !empty($_POST['is_public']) ? 1 : 0;

    if (mb_strlen($list['title']) < 3 || mb_strlen($list['title']) > 150) $errors['title'] = 'Judul 3–150 karakter.';
    if (mb_strlen($list['description']) > 2000) $errors['description'] = 'Deskripsi maksimal 2000 karakter.';

    if (!$errors) {
        $desc = $list['description'] !== '' ? $list['description'] : null;
        if ($id) {
            db()->prepare('UPDATE lists SET title = ?, description = ?, is_public = ? WHERE id = ? AND user_id = ?')
                ->execute([$list['title'], $desc, $list['is_public'], $id, $me['id']]);
            flash('success', 'Daftar diperbarui.');
        } else {
            db()->prepare('INSERT INTO lists (user_id, title, description, is_public) VALUES (?, ?, ?, ?)')
                ->execute([$me['id'], $list['title'], $desc, $list['is_public']]);
            $id = (int) db()->lastInsertId();
            if ($addBook) {
                db()->prepare('INSERT IGNORE INTO list_items (list_id, book_id, position) SELECT ?, id, 1 FROM books WHERE id = ?')
                    ->execute([$id, $addBook]);
            }
            flash('success', 'Daftar dibuat. Tambahkan buku-buku pilihanmu!');
        }
        redirect('list.php?id=' . $id);
    }
}

$pageTitle = $id ? 'Edit daftar' : 'Daftar baru';
require __DIR__ . '/includes/header.php';
?>
<div class="form-page">
    <h1><?= $id ? 'Edit daftar' : 'Buat daftar kurasi' ?></h1>
    <form method="post" class="form panel">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="add_book" value="<?= $addBook ?>">
        <label>Judul daftar
            <input name="title" value="<?= e($list['title']) ?>" required maxlength="150" placeholder="mis. Novel yang bikin susah tidur">
            <?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif; ?>
        </label>
        <label>Deskripsi
            <textarea name="description" rows="4" maxlength="2000" placeholder="Ceritakan tema daftar ini"><?= e($list['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?><small class="error"><?= e($errors['description']) ?></small><?php endif; ?>
        </label>
        <label class="check"><input type="checkbox" name="is_public" value="1" <?= $list['is_public'] ? 'checked' : '' ?>> Publik (bisa dilihat semua orang)</label>
        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= url($id ? 'list.php?id=' . $id : 'lists.php?mine=1') ?>">Batal</a>
            <button class="btn" type="submit">Simpan</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
