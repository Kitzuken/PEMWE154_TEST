<?php
require __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('index.php');

$errors = [];
$old = ['username' => '', 'email' => '', 'display_name' => ''];

if (is_post()) {
    verify_csrf();
    $old['username'] = strtolower(trim($_POST['username'] ?? ''));
    $old['email'] = trim($_POST['email'] ?? '');
    $old['display_name'] = trim($_POST['display_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (!preg_match('/^[a-z0-9_]{3,30}$/', $old['username'])) {
        $errors['username'] = 'Username 3–30 karakter: huruf kecil, angka, atau garis bawah.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    }
    if (mb_strlen($old['display_name']) < 2 || mb_strlen($old['display_name']) > 80) {
        $errors['display_name'] = 'Nama tampilan 2–80 karakter.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
    }

    // Cek keunikan (tetap dijalankan agar semua kesalahan tampil sekaligus)
    if (!isset($errors['username']) || !isset($errors['email'])) {
        $st = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $st->execute([$old['username'], $old['email']]);
        foreach ($st->fetchAll() as $row) {
            if ($row['username'] === $old['username']) $errors['username'] = 'Username sudah dipakai.';
            if (strcasecmp($row['email'], $old['email']) === 0) $errors['email'] = 'Email sudah terdaftar.';
        }
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO users (username, email, password, display_name) VALUES (?, ?, ?, ?)');
        $st->execute([$old['username'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['display_name']]);
        login_user(['id' => db()->lastInsertId()]);
        flash('success', 'Selamat datang di Lembar, ' . $old['display_name'] . '! Mulai dengan mencatat buku yang pernah kamu baca.');
        redirect('books.php');
    }
}

$pageTitle = 'Buat akun';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <h1>Buat akun</h1>
    <p class="muted">Catat buku yang kamu baca, beri nilai, dan bagikan daftar kurasimu.</p>
    <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <label>Username
            <input name="username" value="<?= e($old['username']) ?>" required pattern="[a-z0-9_]{3,30}" autocomplete="username">
            <?php if (isset($errors['username'])): ?><small class="error"><?= e($errors['username']) ?></small><?php endif; ?>
        </label>
        <label>Nama tampilan
            <input name="display_name" value="<?= e($old['display_name']) ?>" required maxlength="80">
            <?php if (isset($errors['display_name'])): ?><small class="error"><?= e($errors['display_name']) ?></small><?php endif; ?>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
            <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?>
        </label>
        <label>Kata sandi
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
            <?php if (isset($errors['password'])): ?><small class="error"><?= e($errors['password']) ?></small><?php endif; ?>
        </label>
        <label>Ulangi kata sandi
            <input type="password" name="password_confirm" required autocomplete="new-password">
            <?php if (isset($errors['password_confirm'])): ?><small class="error"><?= e($errors['password_confirm']) ?></small><?php endif; ?>
        </label>
        <button class="btn btn-block" type="submit">Daftar</button>
    </form>
    <p class="muted center">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
