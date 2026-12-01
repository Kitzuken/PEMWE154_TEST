<?php
/** CREATE / UPDATE buku (termasuk upload sampul & pilihan genre). */
require __DIR__ . '/../includes/init.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$book = ['title' => '', 'author' => '', 'year' => '', 'language' => '', 'synopsis' => '', 'cover_url' => ''];
$selected = [];

if ($id) {
    $st = db()->prepare('SELECT * FROM books WHERE id = ?');
    $st->execute([$id]);
    $book = $st->fetch();
    if (!$book) not_found('Buku tidak ditemukan.');
    $st = db()->prepare('SELECT genre_id FROM book_genres WHERE book_id = ?');
    $st->execute([$id]);
    $selected = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
$genres = db()->query('SELECT id, name FROM genres ORDER BY name')->fetchAll();
$validGenreIds = array_map('intval', array_column($genres, 'id'));

$errors = [];
if (is_post()) {
    verify_csrf();
    foreach (['title', 'author', 'year', 'language', 'synopsis', 'cover_url'] as $f) {
        $book[$f] = trim((string) ($_POST[$f] ?? ''));
    }
    $selected = array_values(array_intersect(array_map('intval', (array) ($_POST['genres'] ?? [])), $validGenreIds));

    if ($book['title'] === '' || mb_strlen($book['title']) > 200) $errors['title'] = 'Judul wajib diisi (maks. 200 karakter).';
    if ($book['author'] === '' || mb_strlen($book['author']) > 150) $errors['author'] = 'Penulis wajib diisi (maks. 150 karakter).';
    if ($book['year'] !== '' && (!ctype_digit($book['year']) || (int) $book['year'] < 1000 || (int) $book['year'] > (int) date('Y') + 1)) {
        $errors['year'] = 'Tahun terbit tidak valid.';
    }
    if ($book['cover_url'] !== '' && !preg_match('#^(https?://|uploads/covers/)#', $book['cover_url'])) {
        $errors['cover_url'] = 'URL sampul harus diawali http:// atau https://';
    }
    if (!$selected) $errors['genres'] = 'Pilih minimal satu genre.';

    // Upload sampul (opsional) — menimpa URL jika ada file
    if (!$errors && !empty($_FILES['cover_file']['name'])) {
        $file = $_FILES['cover_file'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['cover_file'] = 'Upload gagal (kode ' . $file['error'] . ').';
        } elseif (!isset($allowed[$mime])) {
            $errors['cover_file'] = 'Format sampul harus JPG, PNG, atau WEBP.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors['cover_file'] = 'Ukuran sampul maksimal 2 MB.';
        } else {
            $name = 'uploads/covers/' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $name)) {
                $book['cover_url'] = $name;
            } else {
                $errors['cover_file'] = 'Gagal menyimpan file. Pastikan folder uploads/covers bisa ditulis.';
            }
        }
    }

    if (!$errors) {
        $data = [
            $book['title'], $book['author'], $book['year'] !== '' ? (int) $book['year'] : null,
            $book['language'] !== '' ? $book['language'] : null, $book['synopsis'] !== '' ? $book['synopsis'] : null,
            $book['cover_url'] !== '' ? $book['cover_url'] : null,
        ];
        $pdo = db();
        $pdo->beginTransaction();
        if ($id) {
            $pdo->prepare('UPDATE books SET title = ?, author = ?, year = ?, language = ?, synopsis = ?, cover_url = ? WHERE id = ?')
                ->execute([...$data, $id]);
            $pdo->prepare('DELETE FROM book_genres WHERE book_id = ?')->execute([$id]);
        } else {
            $pdo->prepare('INSERT INTO books (title, author, year, language, synopsis, cover_url) VALUES (?, ?, ?, ?, ?, ?)')->execute($data);
            $id = (int) $pdo->lastInsertId();
        }
        $ins = $pdo->prepare('INSERT INTO book_genres (book_id, genre_id) VALUES (?, ?)');
        foreach ($selected as $gid) $ins->execute([$id, $gid]);
        $pdo->commit();

        flash('success', 'Buku “' . $book['title'] . '” disimpan.');
        redirect('admin/books.php');
    }
}

$pageTitle = $id ? 'Edit buku' : 'Tambah buku';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-page wide">
    <h1><?= $id ? 'Edit buku' : 'Tambah buku' ?></h1>
    <form method="post" enctype="multipart/form-data" class="form panel book-form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="book-form-grid">
            <div>
                <label>Judul
                    <input name="title" value="<?= e($book['title']) ?>" required maxlength="200">
                    <?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif; ?>
                </label>
                <label>Penulis
                    <input name="author" value="<?= e($book['author']) ?>" required maxlength="150">
                    <?php if (isset($errors['author'])): ?><small class="error"><?= e($errors['author']) ?></small><?php endif; ?>
                </label>
                <div class="row">
                    <label>Tahun terbit
                        <input name="year" value="<?= e($book['year']) ?>" inputmode="numeric" maxlength="4">
                        <?php if (isset($errors['year'])): ?><small class="error"><?= e($errors['year']) ?></small><?php endif; ?>
                    </label>
                    <label>Bahasa asli
                        <input name="language" value="<?= e($book['language']) ?>" maxlength="40" placeholder="Indonesia">
                    </label>
                </div>
                <label>Sinopsis
                    <textarea name="synopsis" rows="5"><?= e($book['synopsis']) ?></textarea>
                </label>
                <fieldset>
                    <legend>Genre</legend>
                    <div class="check-grid">
                        <?php foreach ($genres as $g): ?>
                            <label class="check"><input type="checkbox" name="genres[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $selected, true) ? 'checked' : '' ?>> <?= e($g['name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['genres'])): ?><small class="error"><?= e($errors['genres']) ?></small><?php endif; ?>
                </fieldset>
            </div>
            <div>
                <p class="small muted">Pratinjau sampul</p>
                <?= cover($book + ['title' => 'Judul', 'author' => 'Penulis'], 'lg') ?>
                <label>URL sampul
                    <input name="cover_url" value="<?= e($book['cover_url']) ?>" placeholder="https://…">
                    <?php if (isset($errors['cover_url'])): ?><small class="error"><?= e($errors['cover_url']) ?></small><?php endif; ?>
                </label>
                <label>atau unggah gambar (JPG/PNG/WEBP, maks. 2 MB)
                    <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp">
                    <?php if (isset($errors['cover_file'])): ?><small class="error"><?= e($errors['cover_file']) ?></small><?php endif; ?>
                </label>
                <p class="small muted">Kosongkan keduanya untuk sampul otomatis.</p>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= url('admin/books.php') ?>">Batal</a>
            <button class="btn">Simpan buku</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
