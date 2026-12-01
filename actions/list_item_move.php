<?php
/** Ubah urutan buku dalam daftar (naik/turun satu posisi). */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$list = owned_list_or_403((int) ($_POST['list_id'] ?? 0), $me);
$bookId = (int) ($_POST['book_id'] ?? 0);
$dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;

// Ambil urutan saat ini, normalisasi menjadi 1..n, lalu tukar posisi
$st = db()->prepare('SELECT book_id FROM list_items WHERE list_id = ? ORDER BY position, added_at');
$st->execute([$list['id']]);
$order = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
$i = array_search($bookId, $order, true);
$j = $i === false ? false : $i + $dir;

if ($i !== false && $j >= 0 && $j < count($order)) {
    [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
    $pdo = db();
    $pdo->beginTransaction();
    $up = $pdo->prepare('UPDATE list_items SET position = ? WHERE list_id = ? AND book_id = ?');
    foreach ($order as $pos => $bid) $up->execute([$pos + 1, $list['id'], $bid]);
    $pdo->commit();
    touch_list((int) $list['id']);
}
redirect('list.php?id=' . $list['id']);
