<?php
/** Kelola pengguna: ubah peran dan hapus akun. */
require __DIR__ . '/../includes/init.php';
$me = require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id === (int) $me['id']) {
        flash('error', 'Tidak bisa mengubah/menghapus akunmu sendiri dari sini.');
    } elseif ($action === 'role') {
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
        flash('success', 'Peran pengguna diperbarui.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('success', 'Pengguna dihapus.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
$params = [];
$where = '';
if ($q !== '') {
    $where = 'WHERE u.username LIKE :q1 OR u.display_name LIKE :q2 OR u.email LIKE :q3';
    $params = ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
}
$st = db()->prepare("SELECT u.*, (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id) logs,
                            (SELECT COUNT(*) FROM lists l WHERE l.user_id = u.id) lists
                       FROM users u $where ORDER BY u.created_at DESC");
$st->execute($params);
$users = $st->fetchAll();

$pageTitle = 'Kelola pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Kelola pengguna</h1><p class="muted"><?= count($users) ?> pengguna</p></div>
<form class="filters"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari username, nama, email"><button class="btn">Cari</button></form>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Pengguna</th><th>Email</th><th>Bergabung</th><th>Catatan</th><th>Daftar</th><th>Peran</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><a href="<?= url('profile.php?u=' . urlencode($u['username'])) ?>"><?= avatar($u, 'xs') ?> <?= e($u['display_name']) ?></a><br><span class="muted small">@<?= e($u['username']) ?></span></td>
            <td class="small"><?= e($u['email']) ?></td>
            <td class="small"><?= e(date_id($u['created_at'])) ?></td>
            <td><?= (int) $u['logs'] ?></td>
            <td><?= (int) $u['lists'] ?></td>
            <td>
                <?php if ((int) $u['id'] === (int) $me['id']): ?>
                    <span class="badge">admin (kamu)</span>
                <?php else: ?>
                    <form method="post" class="inline">
                        <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <select name="role" onchange="this.form.submit()">
                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>user</option>
                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                        </select>
                    </form>
                <?php endif; ?>
            </td>
            <td>
                <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                    <form method="post" class="inline" data-confirm="Hapus pengguna @<?= e($u['username']) ?> beserta seluruh datanya?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
