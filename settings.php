<?php
/** UPDATE profil, ganti kata sandi, dan DELETE akun sendiri. */
require __DIR__ . '/includes/init.php';
$me = require_login();
$errors = [];
$form = $me;

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $form['display_name'] = trim($_POST['display_name'] ?? '');
        $form['email'] = trim($_POST['email'] ?? '');
        $form['bio'] = trim($_POST['bio'] ?? '');
        if (mb_strlen($form['display_name']) < 2 || mb_strlen($form['display_name']) > 80) $errors['display_name'] = 'Nama tampilan 2–80 karakter.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid.';
        if (mb_strlen($form['bio']) > 300) $errors['bio'] = 'Bio maksimal 300 karakter.';
        if (!$errors) {
            $st = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
            $st->execute([$form['email'], $me['id']]);
            if ($st->fetch()) $errors['email'] = 'Email sudah dipakai akun lain.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET display_name = ?, email = ?, bio = ? WHERE id = ?')
                ->execute([$form['display_name'], $form['email'], $form['bio'] !== '' ? $form['bio'] : null, $me['id']]);
            flash('success', 'Profil diperbarui.');
            redirect('settings.php');
        }
    }

    if ($action === 'password' || $action === 'delete') {
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$me['id']]);
        $hash = $st->fetchColumn();
        $current = $_POST['current_password'] ?? '';

        if (!password_verify($current, $hash)) {
            $errors[$action] = 'Kata sandi saat ini salah.';
        } elseif ($action === 'password') {
            $new = $_POST['new_password'] ?? '';
            if (strlen($new) < 8) {
                $errors['password'] = 'Kata sandi baru minimal 8 karakter.';
            } elseif ($new !== ($_POST['new_password_confirm'] ?? '')) {
                $errors['password'] = 'Konfirmasi kata sandi baru tidak sama.';
            } else {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
                session_regenerate_id(true);
                flash('success', 'Kata sandi berhasil diganti.');
                redirect('settings.php');
            }
        } else { // delete
            if ($me['role'] === 'admin') {
                $admins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
                if ($admins <= 1) $errors['delete'] = 'Kamu admin terakhir. Jadikan pengguna lain admin terlebih dahulu.';
            }
            if (!$errors) {
                db()->prepare('DELETE FROM users WHERE id = ?')->execute([$me['id']]);
                logout_user();
                flash('info', 'Akunmu telah dihapus. Terima kasih sudah membaca bersama Lembar.');
                redirect('index.php');
            }
        }
    }
}

$pageTitle = 'Pengaturan';
require __DIR__ . '/includes/header.php';
?>
<div class="form-page">
    <h1>Pengaturan akun</h1>

    <form method="post" class="form panel">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h3>Profil</h3>
        <label>Username <input value="<?= e($me['username']) ?>" disabled><small class="muted">Username tidak bisa diubah.</small></label>
        <label>Nama tampilan
            <input name="display_name" value="<?= e($form['display_name']) ?>" required maxlength="80">
            <?php if (isset($errors['display_name'])): ?><small class="error"><?= e($errors['display_name']) ?></small><?php endif; ?>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($form['email']) ?>" required>
            <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?>
        </label>
        <label>Bio
            <textarea name="bio" rows="3" maxlength="300"><?= e($form['bio']) ?></textarea>
            <?php if (isset($errors['bio'])): ?><small class="error"><?= e($errors['bio']) ?></small><?php endif; ?>
        </label>
        <div class="form-actions"><button class="btn">Simpan profil</button></div>
    </form>

    <form method="post" class="form panel">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Ganti kata sandi</h3>
        <?php if (isset($errors['password'])): ?><div class="flash flash-error"><?= e($errors['password']) ?></div><?php endif; ?>
        <label>Kata sandi saat ini <input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>Kata sandi baru <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
        <label>Ulangi kata sandi baru <input type="password" name="new_password_confirm" required autocomplete="new-password"></label>
        <div class="form-actions"><button class="btn">Ganti kata sandi</button></div>
    </form>

    <form method="post" class="form panel danger-zone" data-confirm="Yakin hapus akun? Semua catatan, ulasan, dan daftarmu akan hilang permanen.">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <h3>Hapus akun</h3>
        <p class="small muted">Semua catatan baca, ulasan, like, dan daftar kurasimu akan dihapus permanen.</p>
        <?php if (isset($errors['delete'])): ?><div class="flash flash-error"><?= e($errors['delete']) ?></div><?php endif; ?>
        <label>Masukkan kata sandi untuk konfirmasi <input type="password" name="current_password" required></label>
        <div class="form-actions"><button class="btn btn-danger">Hapus akun saya</button></div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
