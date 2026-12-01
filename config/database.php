<?php
/**
 * Konfigurasi koneksi database.
 * Untuk XAMPP biasanya: host=localhost, user=root, password kosong.
 * Saat hosting, isi lewat environment variable (DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT)
 * atau ubah langsung nilai default di bawah.
 */
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'lembar');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Kosongkan agar dideteksi otomatis. Isi manual (mis. '/lembar') jika link/CSS tidak termuat.
define('APP_BASE_URL', getenv('APP_BASE_URL') !== false ? getenv('APP_BASE_URL') : '');
define('APP_NAME', 'Lembar');
