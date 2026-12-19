<?php
/**
 * Fungsi bantu umum: escaping, CSRF, flash message, format Rupiah/tanggal,
 * status stok & kedaluwarsa, opsi dropdown, dan ikon SVG offline.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, error, warning, info
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function formatRupiah(int|float $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

function parseRupiah(string $raw): int
{
    $digits = preg_replace('/[^\d]/', '', $raw);
    return $digits === '' || $digits === null ? 0 : (int) $digits;
}

function formatTanggalIndo(?string $dateStr): string
{
    if (!$dateStr || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $dateStr, $m)) {
        return '-';
    }
    static $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
    ];
    return ltrim($m[3], '0') . ' ' . ($bulan[$m[2]] ?? $m[2]) . ' ' . $m[1];
}

function getBentukOptions(): array
{
    return [
        'Tablet', 'Kapsul', 'Sirup', 'Salep', 'Krim',
        'Tetes', 'Injeksi', 'Inhaler', 'Puyer/Serbuk', 'Lainnya',
    ];
}

function getSatuanOptions(): array
{
    return [
        'Strip', 'Box', 'Botol', 'Tube', 'Pcs',
        'Sachet', 'Ampul', 'Vial',
    ];
}

function getGolonganOptions(): array
{
    return [
        'Obat Bebas',
        'Obat Bebas Terbatas',
        'Obat Keras',
        'Herbal/Jamu',
        'Suplemen/Vitamin',
    ];
}

function getJenisRuanganOptions(): array
{
    return [
        'Gudang Farmasi',
        'Apotek Rawat Jalan',
        'Apotek Rawat Inap',
        'IGD',
        'ICU',
        'Poli / Klinik',
        'Ruang Operasi',
        'Depo Farmasi',
        'Lainnya',
    ];
}

function getJenisRuanganBadgeClass(string $jenis): string
{
    return match ($jenis) {
        'Gudang Farmasi'     => 'room-gudang',
        'Apotek Rawat Jalan' => 'room-apotek',
        'Apotek Rawat Inap'  => 'room-apotek',
        'IGD'                => 'room-igd',
        'ICU'                => 'room-icu',
        'Ruang Operasi'      => 'room-ok',
        'Poli / Klinik'      => 'room-poli',
        'Depo Farmasi'       => 'room-depo',
        default              => 'room-lain',
    };
}

function getStatusStok(int $stok, int $stokMinimum): array
{
    if ($stok <= 0) {
        return ['key' => 'habis', 'label' => 'Habis', 'class' => 'badge-danger'];
    }
    if ($stok <= $stokMinimum) {
        return ['key' => 'menipis', 'label' => 'Menipis', 'class' => 'badge-warning'];
    }
    return ['key' => 'tersedia', 'label' => 'Tersedia', 'class' => 'badge-success'];
}

function getStatusKedaluwarsa(?string $tanggalExp): array
{
    if (!$tanggalExp) {
        return ['key' => 'aman', 'label' => '-', 'class' => '', 'days' => null];
    }

    $today = new DateTimeImmutable('today');
    $exp = DateTimeImmutable::createFromFormat('Y-m-d', substr($tanggalExp, 0, 10));
    if (!$exp) {
        return ['key' => 'aman', 'label' => '-', 'class' => '', 'days' => null];
    }

    $diff = (int) $today->diff($exp)->format('%r%a');

    if ($diff < 0) {
        return [
            'key'   => 'expired',
            'label' => 'Kedaluwarsa',
            'class' => 'badge-expired',
            'days'  => $diff,
        ];
    }
    if ($diff <= 30) {
        return [
            'key'   => 'segera',
            'label' => $diff === 0 ? 'Hari ini' : $diff . ' hari lagi',
            'class' => 'badge-warning',
            'days'  => $diff,
        ];
    }
    return [
        'key'   => 'aman',
        'label' => 'Aman',
        'class' => '',
        'days'  => $diff,
    ];
}

function getGolonganBadgeClass(string $golongan): string
{
    return match ($golongan) {
        'Obat Bebas'          => 'gol-bebas',
        'Obat Bebas Terbatas' => 'gol-terbatas',
        'Obat Keras'          => 'gol-keras',
        'Herbal/Jamu'         => 'gol-herbal',
        'Suplemen/Vitamin'    => 'gol-vitamin',
        default               => 'gol-bebas',
    };
}

function buildQueryUrl(string $base, array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        }
    }
    $query = http_build_query($params);
    return $query !== '' ? $base . '?' . $query : $base;
}

function icon(string $name, int $size = 18): string
{
    $paths = [
        'pill' => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'table' => '<path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        'print' => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'menu' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'close' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'package' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/><path d="m7.5 4.27 9 5.15"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'filter' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'sort' => '<path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/>',
        'hospital' => '<path d="M12 6v4"/><path d="M14 14h-4"/><path d="M14 18h-4"/><path d="M14 8h-4"/><path d="M18 12h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2h2"/><path d="M18 22V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v18"/>',
        'door' => '<path d="M13 4h3a2 2 0 0 1 2 2v14"/><path d="M2 20h3"/><path d="M13 20h9"/><path d="M10 12v.01"/><path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z"/>',
    ];

    $d = $paths[$name] ?? '';
    return sprintf(
        '<svg class="icon" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
        $size,
        $size,
        $d
    );
}
