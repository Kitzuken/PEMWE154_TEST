<?php
/** Laporan aktivitas per periode: tampilan cetak + ekspor CSV. */
require __DIR__ . '/../includes/init.php';
require_admin();

$valid = fn($d) => ($x = DateTime::createFromFormat('Y-m-d', (string) $d)) && $x->format('Y-m-d') === $d;
$from = $valid($_GET['from'] ?? '') ? $_GET['from'] : date('Y-01-01');
$to = $valid($_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
if ($from > $to) [$from, $to] = [$to, $from];
$range = ['f' => $from . ' 00:00:00', 't' => $to . ' 23:59:59'];

function q_all(string $sql, array $params): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

$summary = q_all("SELECT
    (SELECT COUNT(*) FROM users WHERE created_at BETWEEN :f1 AND :t1) new_users,
    (SELECT COUNT(*) FROM reviews WHERE created_at BETWEEN :f2 AND :t2) logs,
    (SELECT COUNT(*) FROM reviews WHERE status = 'read' AND created_at BETWEEN :f3 AND :t3) finished,
    (SELECT COUNT(*) FROM reviews WHERE body IS NOT NULL AND created_at BETWEEN :f4 AND :t4) reviews,
    (SELECT COUNT(*) FROM review_likes WHERE created_at BETWEEN :f5 AND :t5) likes,
    (SELECT COUNT(*) FROM lists WHERE created_at BETWEEN :f6 AND :t6) lists",
    array_merge(...array_map(fn($i) => ['f' . $i => $range['f'], 't' . $i => $range['t']], range(1, 6)))
)[0];

$topBooks = q_all('SELECT b.title, b.author, COUNT(r.id) logs, COUNT(r.rating) ratings, ROUND(AVG(r.rating), 2) avg_rating
                     FROM reviews r JOIN books b ON b.id = r.book_id
                    WHERE r.created_at BETWEEN :f AND :t
                    GROUP BY b.id, b.title, b.author ORDER BY logs DESC, avg_rating DESC LIMIT 10', $range);

$topUsers = q_all("SELECT u.username, u.display_name, COUNT(r.id) logs, SUM(r.status = 'read') finished, SUM(r.body IS NOT NULL) reviews
                     FROM reviews r JOIN users u ON u.id = r.user_id
                    WHERE r.created_at BETWEEN :f AND :t
                    GROUP BY u.id, u.username, u.display_name ORDER BY logs DESC LIMIT 10", $range);

$byGenre = q_all("SELECT g.name, COUNT(*) n FROM reviews r JOIN book_genres bg ON bg.book_id = r.book_id JOIN genres g ON g.id = bg.genre_id
                   WHERE r.status = 'read' AND r.created_at BETWEEN :f AND :t GROUP BY g.id, g.name ORDER BY n DESC", $range);

$byMonth = q_all("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) logs, SUM(status = 'read') finished
                    FROM reviews WHERE created_at BETWEEN :f AND :t GROUP BY ym ORDER BY ym", $range);

// ---- Ekspor CSV
if (isset($_GET['export'])) {
    $sets = [
        'buku'     => [['Judul', 'Penulis', 'Jumlah catatan', 'Jumlah rating', 'Rata-rata rating'], $topBooks],
        'pengguna' => [['Username', 'Nama', 'Catatan', 'Selesai dibaca', 'Ulasan'], $topUsers],
        'genre'    => [['Genre', 'Buku selesai dibaca'], $byGenre],
        'bulanan'  => [['Bulan', 'Catatan baru', 'Selesai dibaca'], $byMonth],
    ];
    $key = array_key_exists($_GET['export'], $sets) ? $_GET['export'] : 'buku';
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"laporan-lembar-{$key}-{$from}_{$to}.csv\"");
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    fputcsv($out, $sets[$key][0], ';');
    foreach ($sets[$key][1] as $row) fputcsv($out, array_values($row), ';');
    exit;
}

$maxGenre = max(1, (int) ($byGenre[0]['n'] ?? 1));
$qs = fn($extra) => '?' . http_build_query(['from' => $from, 'to' => $to] + $extra);

$pageTitle = 'Laporan';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head with-action">
    <div>
        <h1>Laporan aktivitas</h1>
        <p class="muted">Periode <?= e(date_id($from)) ?> – <?= e(date_id($to)) ?> · dibuat <?= e(date_id(date('Y-m-d'))) ?> <?= date('H:i') ?> WIB</p>
    </div>
    <button class="btn no-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<form class="filters no-print">
    <label class="small">Dari <input type="date" name="from" value="<?= e($from) ?>"></label>
    <label class="small">Sampai <input type="date" name="to" value="<?= e($to) ?>"></label>
    <button class="btn">Tampilkan</button>
    <span class="muted small">Unduh CSV:</span>
    <?php foreach (['buku' => 'Buku', 'pengguna' => 'Pengguna', 'genre' => 'Genre', 'bulanan' => 'Bulanan'] as $k => $l): ?>
        <a class="btn btn-sm btn-ghost" href="<?= e($qs(['export' => $k])) ?>"><?= $l ?></a>
    <?php endforeach; ?>
</form>

<div class="stats-grid">
    <div class="panel stat-big"><strong><?= (int) $summary['new_users'] ?></strong><span>pengguna baru</span></div>
    <div class="panel stat-big"><strong><?= (int) $summary['logs'] ?></strong><span>catatan baca</span></div>
    <div class="panel stat-big"><strong><?= (int) $summary['finished'] ?></strong><span>buku selesai dibaca</span></div>
    <div class="panel stat-big"><strong><?= (int) $summary['reviews'] ?></strong><span>ulasan tertulis</span></div>
    <div class="panel stat-big"><strong><?= (int) $summary['likes'] ?></strong><span>like</span></div>
    <div class="panel stat-big"><strong><?= (int) $summary['lists'] ?></strong><span>daftar baru</span></div>
</div>

<div class="stats-grid two">
    <div class="panel">
        <h3>10 buku teraktif</h3>
        <table class="table"><thead><tr><th>#</th><th>Judul</th><th>Catatan</th><th>Rating</th></tr></thead><tbody>
            <?php foreach ($topBooks as $i => $b): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($b['title']) ?><br><span class="muted small"><?= e($b['author']) ?></span></td><td><?= (int) $b['logs'] ?></td><td><?= rating_fmt($b['avg_rating']) ?> <span class="muted small">(<?= (int) $b['ratings'] ?>)</span></td></tr>
            <?php endforeach; ?>
            <?php if (!$topBooks): ?><tr><td colspan="4" class="muted">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
    <div class="panel">
        <h3>10 pengguna teraktif</h3>
        <table class="table"><thead><tr><th>#</th><th>Pengguna</th><th>Catatan</th><th>Selesai</th><th>Ulasan</th></tr></thead><tbody>
            <?php foreach ($topUsers as $i => $u): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($u['display_name']) ?><br><span class="muted small">@<?= e($u['username']) ?></span></td><td><?= (int) $u['logs'] ?></td><td><?= (int) $u['finished'] ?></td><td><?= (int) $u['reviews'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$topUsers): ?><tr><td colspan="5" class="muted">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
    <div class="panel">
        <h3>Buku selesai dibaca per genre</h3>
        <?php foreach ($byGenre as $g): ?>
            <div class="hbar"><span><?= e($g['name']) ?></span><div class="hbar-track"><div style="width: <?= round($g['n'] / $maxGenre * 100) ?>%"></div></div><span class="small"><?= (int) $g['n'] ?></span></div>
        <?php endforeach; ?>
        <?php if (!$byGenre): ?><p class="muted small">Tidak ada data.</p><?php endif; ?>
    </div>
    <div class="panel">
        <h3>Aktivitas bulanan</h3>
        <table class="table"><thead><tr><th>Bulan</th><th>Catatan baru</th><th>Selesai dibaca</th></tr></thead><tbody>
            <?php foreach ($byMonth as $m): ?>
                <tr><td><?= e(substr(date_id($m['ym'] . '-01'), 2)) /* "1 Jan 2026" -> "Jan 2026" */ ?></td><td><?= (int) $m['logs'] ?></td><td><?= (int) $m['finished'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$byMonth): ?><tr><td colspan="3" class="muted">Tidak ada data.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
