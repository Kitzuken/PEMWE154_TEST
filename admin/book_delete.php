<?php
/** DELETE buku. Ulasan, genre, dan item daftar terkait ikut terhapus (ON DELETE CASCADE). */
require __DIR__ . '/../includes/init.php';
verify_csrf();
require_admin();

$st = db()->prepare('SELECT title, cover_url FROM books WHERE id = ?');
$st->execute([(int) ($_POST['id'] ?? 0)]);
$book = $st->fetch();
if (!$book) not_found('Buku tidak ditemukan.');

db()->prepare('DELETE FROM books WHERE id = ?')->execute([(int) $_POST['id']]);

// Hapus file sampul hasil upload (bukan URL eksternal)
if ($book['cover_url'] && str_starts_with($book['cover_url'], 'uploads/covers/')) {
    @unlink(__DIR__ . '/../uploads/covers/' . basename($book['cover_url']));
}
flash('success', 'Buku “' . $book['title'] . '” dihapus.');
redirect_back('admin/books.php');
