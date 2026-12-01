<?php
/** DELETE catatan/ulasan (pemilik atau admin). */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();

$st = db()->prepare('SELECT id, user_id, book_id FROM reviews WHERE id = ?');
$st->execute([(int) ($_POST['id'] ?? 0)]);
$review = $st->fetch();
if (!$review) not_found('Ulasan tidak ditemukan.');

if ((int) $review['user_id'] !== (int) $me['id'] && $me['role'] !== 'admin') {
    http_response_code(403);
    exit('Kamu tidak berhak menghapus ulasan ini.');
}

db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([$review['id']]);
flash('success', 'Catatan dihapus.');
redirect_back('book.php?id=' . $review['book_id']);
