<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getPDO();

$allowedPages = ['dashboard', 'vehicles', 'services', 'reminders', 'reports'];
$activePage = $_GET['page'] ?? 'dashboard';
if (!in_array($activePage, $allowedPages, true)) {
    $activePage = 'dashboard';
}

require __DIR__ . '/includes/header.php';
require __DIR__ . "/pages/{$activePage}.php";
require __DIR__ . '/includes/footer.php';
