<?php
require __DIR__ . '/includes/init.php';
$me = current_user();
$q = trim($_GET['q'] ?? '');

$params = ['me' => $me['id'] ?? 0];
$where = '';
if ($q !== '') {
    $where = 'WHERE u.username LIKE :q1 OR u.display_name LIKE :q2';
    $params['q1'] = $params['q2'] = '%' . $q . '%';
}
$st = db()->prepare("SELECT u.id, u.username, u.display_name, u.bio,
        (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id AND r.status = 'read') AS read_count,
        (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id AND r.body IS NOT NULL) AS review_count,
        (SELECT COUNT(*) FROM follows f WHERE f.following_id = u.id) AS followers,
        EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = :me AND f.following_id = u.id) AS is_following
     FROM users u $where
     ORDER BY read_count DESC, u.created_at");
$st->execute($params);
$members = $st->fetchAll();

$pageTitle = 'Anggota';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head with-action">
    <div><h1>Anggota</h1><p class="muted">Temukan pembaca dengan selera yang mirip, lalu ikuti aktivitas mereka.</p></div>
    <form class="tabs-search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau username…"></form>
</div>
<div class="member-grid">
    <?php foreach ($members as $m): ?>
        <div class="member-card">
            <a href="<?= url('profile.php?u=' . urlencode($m['username'])) ?>" class="member-link">
                <?= avatar($m, 'lg') ?>
                <strong><?= e($m['display_name']) ?></strong>
                <span class="muted small">@<?= e($m['username']) ?></span>
            </a>
            <p class="small muted member-stats"><?= (int) $m['read_count'] ?> dibaca · <?= (int) $m['review_count'] ?> ulasan · <?= (int) $m['followers'] ?> pengikut</p>
            <?php if ($me && (int) $me['id'] !== (int) $m['id']): ?>
                <form method="post" action="<?= url('actions/follow_toggle.php') ?>">
                    <?= csrf_field() ?><?= return_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>">
                    <button class="btn btn-sm <?= $m['is_following'] ? 'btn-ghost' : '' ?>"><?= $m['is_following'] ? 'Mengikuti ✓' : 'Ikuti' ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
