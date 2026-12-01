<?php
/** Autentikasi & otorisasi berbasis session. */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, username, email, display_name, bio, role, created_at FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['user_id']); // akun sudah dihapus
            }
        }
    }
    return $user;
}

function user_id(): ?int
{
    return current_user()['id'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Simpan user ke session setelah login/registrasi. */
function login_user(array $user): void
{
    session_regenerate_id(true); // cegah session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['login_at'] = time();
}

function logout_user(): void
{
    $_SESSION = [];                 // hapus semua data login
    session_regenerate_id(true);    // ganti ID session & hapus session lama di server
}

/** Wajib login; jika belum, arahkan ke halaman login lalu kembali ke halaman ini. */
function require_login(): array
{
    if (!is_logged_in()) {
        flash('info', 'Silakan masuk terlebih dahulu.');
        $next = is_post() ? ($_POST['return'] ?? '') : current_path();
        redirect('login.php?next=' . urlencode((string) $next));
    }
    return current_user();
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('403 — Halaman ini khusus admin.');
    }
    return $u;
}
