<?php
/** Fungsi-fungsi bantu yang dipakai di seluruh aplikasi. */

/** Escape output HTML (mencegah XSS). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Membuat URL relatif terhadap root aplikasi. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^(https?:)?/#', $path) ? $path : url($path)));
    exit;
}

/** Kembali ke halaman asal (field "return" pada form), hanya path internal yang diizinkan. */
function redirect_back(string $fallback = 'index.php'): never
{
    $to = $_POST['return'] ?? $_GET['return'] ?? '';
    if (is_string($to) && $to !== '' && $to[0] === '/' && !str_starts_with($to, '//')) {
        redirect($to);
    }
    redirect($fallback);
}

function current_path(): string
{
    return $_SERVER['REQUEST_URI'] ?? url();
}

// ---- Flash message (pesan sekali tampil, disimpan di session)
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- CSRF protection
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Hentikan request POST yang tidak membawa token CSRF yang valid. */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan kembali dan coba lagi.');
    }
}

function return_field(): string
{
    return '<input type="hidden" name="return" value="' . e(current_path()) . '">';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function not_found(string $msg = 'Halaman tidak ditemukan.'): never
{
    http_response_code(404);
    $pageTitle = 'Tidak ditemukan';
    require __DIR__ . '/header.php';
    echo '<div class="empty-state big"><h1>404</h1><p>' . e($msg) . '</p><a class="btn" href="' . url() . '">Kembali ke beranda</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

// ---- Tampilan

/** Bintang rating, mis. 3.5 => ★★★½ */
function stars(?float $rating): string
{
    if ($rating === null) {
        return '';
    }
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5;
    return '<span class="stars" title="' . e(number_format($rating, 1)) . ' / 5">'
        . str_repeat('★', $full) . ($half ? '½' : '') . '</span>';
}

function rating_fmt($r): string
{
    return $r === null ? '–' : number_format((float) $r, 1);
}

/** Warna stabil dari sebuah string (untuk sampul & avatar otomatis). */
function hue_of(string $s): int
{
    return hexdec(substr(md5($s), 0, 4)) % 360;
}

/** Sampul buku: gambar jika ada, jika tidak dibuat otomatis dengan CSS. */
function cover(array $book, string $size = 'md'): string
{
    $title = $book['title'] ?? '';
    $author = $book['author'] ?? '';
    $cls = 'cover cover-' . $size;
    if (!empty($book['cover_url'])) {
        $src = preg_match('#^https?://#', $book['cover_url']) ? $book['cover_url'] : url($book['cover_url']);
        return '<div class="' . $cls . '"><img src="' . e($src) . '" alt="Sampul ' . e($title) . '" loading="lazy"></div>';
    }
    $h = hue_of($title . $author);
    $style = sprintf('--h:%d;', $h);
    return '<div class="' . $cls . ' cover-gen" style="' . $style . '" role="img" aria-label="Sampul ' . e($title) . '">'
        . '<span class="cover-title">' . e($title) . '</span><span class="cover-author">' . e($author) . '</span></div>';
}

function avatar(array $user, string $size = 'md'): string
{
    $name = $user['display_name'] ?? $user['username'] ?? '?';
    $parts = preg_split('/\s+/', trim($name));
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    return '<span class="avatar avatar-' . $size . '" style="--h:' . hue_of($user['username'] ?? $name) . '">' . e($initials) . '</span>';
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 86400 * 30) return floor($diff / 86400) . ' hari lalu';
    return date_id($datetime);
}

function date_id(?string $date, bool $withYear = true): string
{
    if (!$date) return '';
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ($withYear ? ' ' . date('Y', $t) : '');
}

const STATUS_LABEL = ['read' => 'Sudah dibaca', 'reading' => 'Sedang dibaca', 'want' => 'Ingin dibaca'];

function status_label(string $s): string
{
    return STATUS_LABEL[$s] ?? $s;
}

/** Navigasi halaman (pagination). */
function pagination(int $page, int $totalPages, array $params = []): string
{
    if ($totalPages <= 1) return '';
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $params['page'] = $i;
        $cls = $i === $page ? ' class="active"' : '';
        $html .= '<a' . $cls . ' href="?' . e(http_build_query($params)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/** Validasi rating: kosong => null, selain itu harus 0.5–5.0 kelipatan 0.5. */
function parse_rating($raw): ?float
{
    if ($raw === null || $raw === '' || $raw === '0') return null;
    $r = (float) $raw;
    if ($r < 0.5 || $r > 5 || fmod($r * 2, 1.0) != 0.0) return null;
    return $r;
}
