<?php
/*
 * inc/python.php
 * Penghubung PHP -> perkhidmatan pengiraan Python (Flask).
 * PHP menghantar JSON melalui HTTP POST dan menerima JSON (Jadual 3.8).
 */
require_once __DIR__ . '/../config.php';

class RalatPython extends Exception {}

/*
 * Hantar $data ke laluan $endpoint (contoh '/ahp/pemberat') dan pulangkan jawapan.
 * Jika perkhidmatan Python tidak berjalan, RalatPython dilontar supaya halaman
 * boleh memaparkan mesej yang jelas kepada pengguna.
 */
function panggil_python(string $endpoint, array $data): array
{
    $ch = curl_init(PYTHON_URL . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $jawapan = curl_exec($ch);
    $kod = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($jawapan === false) {
        throw new RalatPython('Perkhidmatan pengiraan tidak dapat dihubungi. Pastikan "python app.py" sedang berjalan.');
    }
    $hasil = json_decode($jawapan, true);
    if ($kod !== 200 || !is_array($hasil)) {
        throw new RalatPython('Pengiraan gagal: ' . ($hasil['ralat'] ?? 'jawapan tidak sah daripada perkhidmatan pengiraan.'));
    }
    return $hasil;
}
