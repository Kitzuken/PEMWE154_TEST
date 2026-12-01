<?php
/** CREATE / UPDATE catatan baca + rating + ulasan (upsert: satu entri per user per buku). */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();

$bookId = (int) ($_POST['book_id'] ?? 0);
$status = $_POST['status'] ?? 'read';
$rating = parse_rating($_POST['rating'] ?? null);
$body = trim((string) ($_POST['body'] ?? ''));
$readDate = $_POST['read_date'] ?? '';
$favorite = !empty($_POST['is_favorite']) ? 1 : 0;

$st = db()->prepare('SELECT id FROM books WHERE id = ?');
$st->execute([$bookId]);
if (!$st->fetch()) not_found('Buku tidak ditemukan.');

if (!array_key_exists($status, STATUS_LABEL)) $status = 'read';
if (mb_strlen($body) > 5000) {
    flash('error', 'Ulasan maksimal 5000 karakter.');
    redirect_back('book.php?id=' . $bookId);
}

// Aturan bisnis: buku yang baru "ingin dibaca" tidak bisa dinilai / jadi favorit.
if ($status === 'want') {
    $rating = null;
    $favorite = 0;
    $readDate = null;
} elseif ($status === 'reading') {
    $readDate = null;
} else {
    $d = DateTime::createFromFormat('Y-m-d', (string) $readDate);
    $readDate = ($d && $d->format('Y-m-d') === $readDate && $readDate <= date('Y-m-d')) ? $readDate : date('Y-m-d');
}

// Maksimal 4 buku favorit
if ($favorite) {
    $st = db()->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND is_favorite = 1 AND book_id <> ?');
    $st->execute([$me['id'], $bookId]);
    if ((int) $st->fetchColumn() >= 4) {
        $favorite = 0;
        flash('info', 'Kamu sudah punya 4 buku favorit. Hapus salah satunya dulu dari profil.');
    }
}

$st = db()->prepare(
    'INSERT INTO reviews (user_id, book_id, status, rating, body, read_date, is_favorite)
     VALUES (:u, :b, :s, :r, :body, :d, :f)
     ON DUPLICATE KEY UPDATE status = VALUES(status), rating = VALUES(rating), body = VALUES(body),
                             read_date = VALUES(read_date), is_favorite = VALUES(is_favorite)'
);
$st->execute([
    'u' => $me['id'], 'b' => $bookId, 's' => $status, 'r' => $rating,
    'body' => $body !== '' ? $body : null, 'd' => $readDate, 'f' => $favorite,
]);

flash('success', 'Catatan bacaanmu tersimpan.');
redirect_back('book.php?id=' . $bookId);
