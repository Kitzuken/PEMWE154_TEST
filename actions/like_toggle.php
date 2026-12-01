<?php
/** Suka / batal suka sebuah ulasan. Mendukung AJAX (respons JSON) maupun form biasa. */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$reviewId = (int) ($_POST['review_id'] ?? 0);

$st = db()->prepare('SELECT user_id FROM reviews WHERE id = ?');
$st->execute([$reviewId]);
$owner = $st->fetchColumn();
if ($owner === false) not_found('Ulasan tidak ditemukan.');
if ((int) $owner === (int) $me['id']) {
    wants_json() ? json_response(['error' => 'Tidak bisa menyukai ulasan sendiri.'], 422) : redirect_back();
}

$st = db()->prepare('DELETE FROM review_likes WHERE user_id = ? AND review_id = ?');
$st->execute([$me['id'], $reviewId]);
$liked = false;
if ($st->rowCount() === 0) {
    db()->prepare('INSERT INTO review_likes (user_id, review_id) VALUES (?, ?)')->execute([$me['id'], $reviewId]);
    $liked = true;
}

if (wants_json()) {
    $st = db()->prepare('SELECT COUNT(*) FROM review_likes WHERE review_id = ?');
    $st->execute([$reviewId]);
    json_response(['liked' => $liked, 'count' => (int) $st->fetchColumn()]);
}
redirect_back();
