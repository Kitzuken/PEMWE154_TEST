<?php
/** Komponen tampilan yang dipakai berulang. */

/** Kartu buku (sampul + judul + rating rata-rata). */
function book_tile(array $b, bool $showMeta = true): string
{
    $html = '<a class="book-tile" href="' . url('book.php?id=' . (int) $b['id']) . '" title="' . e($b['title'] . ' — ' . $b['author']) . '">'
        . cover($b);
    if ($showMeta) {
        $html .= '<span class="tile-title">' . e($b['title']) . '</span>'
            . '<span class="tile-meta">' . e($b['author']);
        if (isset($b['avg_rating']) && $b['avg_rating'] !== null) {
            $html .= ' · <span class="accent">★ ' . rating_fmt($b['avg_rating']) . '</span>';
        }
        $html .= '</span>';
    }
    return $html . '</a>';
}

/**
 * Kartu ulasan. $r wajib punya: id, user_id, username, display_name, status, rating, body,
 * created_at, like_count, liked (0/1). Jika $withBook, juga title, author, book_id, cover_url.
 */
function review_card(array $r, bool $withBook = false): string
{
    $me = current_user();
    ob_start(); ?>
    <article class="review-card<?= $withBook ? ' with-book' : '' ?>" id="review-<?= (int) $r['id'] ?>">
        <?php if ($withBook): ?>
            <a href="<?= url('book.php?id=' . (int) $r['book_id']) ?>"><?= cover(['title' => $r['title'], 'author' => $r['author'], 'cover_url' => $r['cover_url'] ?? null], 'sm') ?></a>
        <?php endif; ?>
        <div class="review-main">
            <header class="review-head">
                <?php if ($withBook): ?>
                    <a class="review-book" href="<?= url('book.php?id=' . (int) $r['book_id']) ?>"><?= e($r['title']) ?></a>
                <?php endif; ?>
                <a class="review-user" href="<?= url('profile.php?u=' . urlencode($r['username'])) ?>">
                    <?= avatar($r, 'xs') ?> <?= e($r['display_name']) ?>
                </a>
                <?= stars($r['rating'] !== null ? (float) $r['rating'] : null) ?>
                <?php if ($r['status'] !== 'read'): ?><span class="badge badge-<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span><?php endif; ?>
                <?php if (!empty($r['is_favorite'])): ?><span class="fav" title="Favorit">♥</span><?php endif; ?>
                <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
            </header>
            <?php if (!empty($r['body'])): ?>
                <p class="review-body"><?= nl2br(e($r['body'])) ?></p>
            <?php endif; ?>
            <footer class="review-foot">
                <?php if ($me && (int) $me['id'] !== (int) $r['user_id']): ?>
                    <form method="post" action="<?= url('actions/like_toggle.php') ?>" class="inline" data-ajax="like">
                        <?= csrf_field() ?><?= return_field() ?>
                        <input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>">
                        <button class="like-btn<?= !empty($r['liked']) ? ' liked' : '' ?>" type="submit">
                            <span class="like-icon">♥</span> <span class="like-count"><?= (int) $r['like_count'] ?></span> suka
                        </button>
                    </form>
                <?php else: ?>
                    <span class="muted small">♥ <?= (int) $r['like_count'] ?> suka</span>
                <?php endif; ?>
                <?php if ($me && ((int) $me['id'] === (int) $r['user_id'] || $me['role'] === 'admin')): ?>
                    <form method="post" action="<?= url('actions/review_delete.php') ?>" class="inline" data-confirm="Hapus catatan/ulasan ini?">
                        <?= csrf_field() ?><?= return_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="link-btn danger small" type="submit">Hapus</button>
                    </form>
                <?php endif; ?>
            </footer>
        </div>
    </article>
    <?php return (string) ob_get_clean();
}

/** Potongan SQL standar untuk mengambil ulasan beserta pemilik, jumlah like, dan status like user saat ini. */
function review_select_sql(bool $withBook = false): string
{
    return 'SELECT r.*, u.username, u.display_name,
              (SELECT COUNT(*) FROM review_likes l WHERE l.review_id = r.id) AS like_count,
              EXISTS(SELECT 1 FROM review_likes l2 WHERE l2.review_id = r.id AND l2.user_id = :me) AS liked'
        . ($withBook ? ', b.title, b.author, b.cover_url' : '') . '
            FROM reviews r
            JOIN users u ON u.id = r.user_id'
        . ($withBook ? ' JOIN books b ON b.id = r.book_id' : '');
}

/** Ambil hingga 5 sampul pertama untuk setiap daftar: [list_id => [buku, ...]]. */
function list_covers(array $listIds): array
{
    if (!$listIds) return [];
    $in = implode(',', array_map('intval', $listIds));
    $rows = db()->query(
        "SELECT li.list_id, b.id, b.title, b.author, b.cover_url
           FROM list_items li JOIN books b ON b.id = li.book_id
          WHERE li.list_id IN ($in)
          ORDER BY li.list_id, li.position"
    )->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        if (count($out[$r['list_id']] ?? []) < 5) $out[$r['list_id']][] = $r;
    }
    return $out;
}

/** Kartu daftar kurasi dengan tumpukan sampul. */
function list_card(array $l, array $covers): string
{
    $html = '<a class="list-card" href="' . url('list.php?id=' . (int) $l['id']) . '"><div class="cover-stack">';
    foreach ($covers as $c) $html .= cover($c, 'sm');
    if (!$covers) $html .= '<div class="cover cover-sm cover-empty">Kosong</div>';
    $html .= '</div><div class="list-card-body"><h3>' . e($l['title']) . '</h3>'
        . '<p class="muted small">oleh ' . e($l['display_name']) . ' · ' . (int) $l['item_count'] . ' buku'
        . (empty($l['is_public']) ? ' · <span class="badge">Privat</span>' : '') . '</p>';
    if (!empty($l['description'])) {
        $desc = mb_strimwidth($l['description'], 0, 120, '…');
        $html .= '<p class="small">' . e($desc) . '</p>';
    }
    return $html . '</div></a>';
}

/** Pastikan daftar milik user (atau admin bila $allowAdmin). Mengembalikan baris daftar. */
function owned_list_or_403(int $listId, array $me, bool $allowAdmin = false): array
{
    $st = db()->prepare('SELECT * FROM lists WHERE id = ?');
    $st->execute([$listId]);
    $list = $st->fetch();
    if (!$list) not_found('Daftar tidak ditemukan.');
    if ((int) $list['user_id'] !== (int) $me['id'] && !($allowAdmin && $me['role'] === 'admin')) {
        http_response_code(403);
        exit('Kamu tidak berhak mengubah daftar ini.');
    }
    return $list;
}

function touch_list(int $listId): void
{
    db()->prepare('UPDATE lists SET updated_at = NOW() WHERE id = ?')->execute([$listId]);
}
