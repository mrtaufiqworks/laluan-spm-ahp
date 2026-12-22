<?php
/*
 * inc/auth.php
 * Sesi log masuk, kawalan peranan (pelajar / admin) dan token CSRF (B02).
 */
require_once __DIR__ . '/fungsi.php';

// Mulakan sesi dengan tetapan kuki yang lebih selamat.
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,     // JavaScript tidak boleh membaca kuki sesi
        'cookie_samesite' => 'Lax',
    ]);
}

/* Adakah pengguna sudah log masuk? */
function sudah_log_masuk(): bool
{
    return isset($_SESSION['id_pengguna']);
}

/*
 * Wajibkan log masuk dan peranan tertentu.
 * Pelajar tidak boleh membuka halaman admin dan sebaliknya.
 */
function perlu_peranan(string $peranan): void
{
    if (!sudah_log_masuk()) {
        set_mesej('info', 'Sila log masuk terlebih dahulu.');
        pindah('log_masuk.php');
    }
    if ($_SESSION['peranan'] !== $peranan) {
        http_response_code(403);
        exit('Akses tidak dibenarkan bagi peranan anda.');
    }
}

/* ---- Token CSRF: memastikan borang dihantar dari halaman sistem ini sendiri ---- */
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/* Medan tersembunyi yang perlu diletakkan dalam setiap borang POST. */
function medan_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

/* Panggil di awal setiap pemprosesan POST. */
function semak_csrf(): void
{
    if (!hash_equals(token_csrf(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Token borang tidak sah. Sila muat semula halaman dan cuba lagi.');
    }
}
