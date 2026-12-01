<?php
/** Tambah buku ke daftar kurasi. */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$list = owned_list_or_403((int) ($_POST['list_id'] ?? 0), $me);
$bookId = (int) ($_POST['book_id'] ?? 0);
$note = trim((string) ($_POST['note'] ?? ''));

$st = db()->prepare('SELECT title FROM books WHERE id = ?');
$st->execute([$bookId]);
$title = $st->fetchColumn();
if ($title === false) not_found('Buku tidak ditemukan.');

$st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM list_items WHERE list_id = ?');
$st->execute([$list['id']]);
$pos = (int) $st->fetchColumn();

$st = db()->prepare('INSERT IGNORE INTO list_items (list_id, book_id, position, note) VALUES (?, ?, ?, ?)');
$st->execute([$list['id'], $bookId, $pos, $note !== '' ? mb_substr($note, 0, 300) : null]);

if ($st->rowCount()) {
    touch_list((int) $list['id']);
    flash('success', '“' . $title . '” ditambahkan ke “' . $list['title'] . '”.');
} else {
    flash('info', 'Buku ini sudah ada di daftar tersebut.');
}
redirect_back('list.php?id=' . $list['id']);
