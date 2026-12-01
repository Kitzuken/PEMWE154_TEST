<?php
/** DELETE daftar kurasi (pemilik atau admin). Item ikut terhapus lewat ON DELETE CASCADE. */
require __DIR__ . '/../includes/init.php';
verify_csrf();
$me = require_login();
$list = owned_list_or_403((int) ($_POST['id'] ?? 0), $me, true);

db()->prepare('DELETE FROM lists WHERE id = ?')->execute([$list['id']]);
flash('success', 'Daftar “' . $list['title'] . '” dihapus.');
redirect('lists.php?mine=1');
