<?php
/* log_keluar.php : tamatkan sesi (F02) */
require_once __DIR__ . '/inc/auth.php';
$_SESSION = [];
session_destroy();
session_start();
set_mesej('info', 'Anda telah log keluar.');
pindah('log_masuk.php');
