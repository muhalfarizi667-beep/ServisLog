<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitasi output HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format angka menjadi mata uang Rupiah.
 */
function format_rupiah(float|int|string|null $amount): string
{
    $num = (float) ($amount ?? 0);
    return 'Rp ' . number_format($num, 0, ',', '.');
}

/**
 * Format angka odometer dengan pemisah ribuan.
 */
function format_km(int|string|null $km): string
{
    return number_format((int) ($km ?? 0), 0, ',', '.') . ' km';
}

/**
 * Format tanggal Indonesia sederhana (dd Mmm yyyy).
 */
function format_date(?string $date): string
{
    if (empty($date)) {
        return '-';
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $d = date('d', $ts);
    $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    return "{$d} {$m} {$y}";
}

/**
 * Simpan flash message ke session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus flash message dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect ke halaman tertentu.
 */
function redirect_to(string $url): never
{
    header("Location: {$url}");
    exit;
}

/**
 * Daftar kategori servis yang valid.
 */
function service_categories(): array
{
    return [
        'Ganti Oli',
        'Servis Rutin',
        'Rem',
        'Kelistrikan',
        'Ban',
        'Tune-up',
        'Lainnya',
    ];
}

/**
 * Daftar pilihan ikon kendaraan.
 */
function vehicle_icons(): array
{
    return [
        'bi-scooter'        => 'Skuter / Matic',
        'bi-bicycle'        => 'Motor Sport / Touring',
        'bi-car-front-fill' => 'Mobil MPV / SUV',
        'bi-car-front'      => 'Mobil Sedan / Hatchback',
        'bi-truck'          => 'Pickup / Niaga',
    ];
}

/**
 * Hitung status reminder berdasarkan tanggal jatuh tempo & odometer.
 * Mengembalikan ['label' => ..., 'badge' => ..., 'key' => 'overdue'|'today'|'upcoming'|'completed'].
 */
function get_reminder_status(array $reminder): array
{
    if ((int) ($reminder['is_completed'] ?? 0) === 1) {
        return [
            'key'   => 'completed',
            'label' => 'Selesai',
            'badge' => 'bg-success-subtle text-success border border-success-subtle',
        ];
    }

    $today = date('Y-m-d');
    $dueDate = $reminder['due_date'] ?? null;
    $dueOdo = isset($reminder['due_odometer']) ? (int) $reminder['due_odometer'] : null;
    $lastOdo = isset($reminder['last_odometer']) ? (int) $reminder['last_odometer'] : 0;

    $isDateOverdue = ($dueDate !== null && $dueDate !== '' && $dueDate < $today);
    $isDateToday   = ($dueDate !== null && $dueDate !== '' && $dueDate === $today);
    $isOdoOverdue  = ($dueOdo !== null && $dueOdo > 0 && $lastOdo >= $dueOdo);

    if ($isDateOverdue || $isOdoOverdue) {
        return [
            'key'   => 'overdue',
            'label' => 'Terlewat / Overdue',
            'badge' => 'badge-overdue',
        ];
    }

    if ($isDateToday) {
        return [
            'key'   => 'today',
            'label' => 'Hari Ini',
            'badge' => 'badge-today',
        ];
    }

    return [
        'key'   => 'upcoming',
        'label' => 'Akan Datang',
        'badge' => 'badge-upcoming',
    ];
}
