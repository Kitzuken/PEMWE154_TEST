<?php
require __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('index.php');

$error = '';
$login = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');

if (is_post()) {
    verify_csrf();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    // Batasi percobaan login (5x gagal => tunggu 60 detik)
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
    if ($attempts['until'] > time()) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($attempts['until'] - time()) . ' detik.';
    } else {
        $st = db()->prepare('SELECT id, password, display_name FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([strtolower($login), $login]);
        $user = $st->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($_SESSION['login_attempts']);
            login_user($user);
            flash('success', 'Halo lagi, ' . $user['display_name'] . '!');
            if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//')) redirect($next);
            redirect('index.php');
        }
        $attempts['count']++;
        if ($attempts['count'] >= 5) {
            $attempts = ['count' => 0, 'until' => time() + 60];
        }
        $_SESSION['login_attempts'] = $attempts;
        $error = 'Username/email atau kata sandi salah.';
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <h1>Masuk</h1>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>Username atau email
            <input name="login" value="<?= e($login) ?>" required autofocus autocomplete="username">
        </label>
        <label>Kata sandi
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button class="btn btn-block" type="submit">Masuk</button>
    </form>
    <p class="muted center">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar gratis</a></p>
    <p class="hint">Akun demo: <code>rani</code> / <code>password123</code> · Admin: <code>admin</code> / <code>admin123</code></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
