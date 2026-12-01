<?php
/** Keluarkan buku dari daftar kurasi. */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$list = owned_list_or_403((int) ($_POST['list_id'] ?? 0), $me);

db()->prepare('DELETE FROM list_items WHERE list_id = ? AND book_id = ?')->execute([$list['id'], (int) ($_POST['book_id'] ?? 0)]);
touch_list((int) $list['id']);
flash('success', 'Buku dikeluarkan dari daftar.');
redirect('list.php?id=' . $list['id']);
