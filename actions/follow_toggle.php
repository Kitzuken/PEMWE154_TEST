<?php
/** Ikuti / berhenti mengikuti pengguna lain. */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$targetId = (int) ($_POST['user_id'] ?? 0);

$st = db()->prepare('SELECT username, display_name FROM users WHERE id = ?');
$st->execute([$targetId]);
$target = $st->fetch();
if (!$target) not_found('Pengguna tidak ditemukan.');
if ($targetId === (int) $me['id']) redirect_back();

$st = db()->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?');
$st->execute([$me['id'], $targetId]);
if ($st->rowCount() === 0) {
    db()->prepare('INSERT INTO follows (follower_id, following_id) VALUES (?, ?)')->execute([$me['id'], $targetId]);
    flash('success', 'Kamu sekarang mengikuti ' . $target['display_name'] . '.');
} else {
    flash('info', 'Berhenti mengikuti ' . $target['display_name'] . '.');
}
redirect_back('profile.php?u=' . urlencode($target['username']));
