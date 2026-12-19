<?php
/**
 * Router untuk PHP built-in server (php -S localhost:8001 router.php)
 * Mencegah akses langsung ke folder sensitif (data/, config/, includes/).
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($uriPath);

// Blokir path traversal dan folder internal
if (
    str_contains($decoded, '..') ||
    preg_match('#^/(data|config|includes)(/|$)#i', $decoded) ||
    preg_match('#/\.(?!well-known)#', $decoded) ||
    preg_match('#\.(sqlite|sqlite3|db|sql|log|ps1|sh)$#i', $decoded)
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('403 Forbidden - Akses tidak diizinkan.');
}

$filePath = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $decoded);

// Biarkan PHP built-in server melayani file statis dan file PHP yang ada
if ($decoded !== '/' && is_file($filePath)) {
    return false;
}

// Default ke index.php
if ($decoded === '/' || is_dir($filePath)) {
    $indexFile = rtrim($filePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.php';
    if (is_file($indexFile)) {
        require $indexFile;
        return true;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>404 Tidak Ditemukan</title>';
echo '<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f4f7f7;color:#0f172a}a{color:#0f766e}</style>';
echo '</head><body><div style="text-align:center"><h1>404</h1><p>Halaman tidak ditemukan.</p><a href="index.php">Kembali ke Dashboard</a></div></body></html>';
return true;
