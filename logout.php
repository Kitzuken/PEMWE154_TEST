<?php
require __DIR__ . '/includes/init.php';
verify_csrf();           // logout hanya lewat POST + token CSRF
logout_user();
flash('info', 'Kamu sudah keluar. Sampai jumpa!');
redirect('index.php');
