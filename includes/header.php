<?php
$pageTitles = [
    'dashboard' => 'Dashboard Garasi',
    'vehicles'  => 'Kendaraan Saya',
    'services'  => 'Riwayat Servis',
    'reminders' => 'Pengingat Servis',
    'reports'   => 'Laporan & Ringkasan Biaya',
];
$currentTitle = $pageTitles[$activePage] ?? 'ServisLog (GarasiKu)';
$flash = get_flash();

// Hitung reminder aktif untuk badge sidebar
$activeReminderCount = (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE is_completed = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($currentTitle) ?> &mdash; ServisLog (GarasiKu)</title>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
  <!-- Desktop Sidebar -->
  <aside class="app-sidebar d-none d-lg-flex">
    <div class="sidebar-brand">
      <div class="brand-logo">
        <i class="bi bi-wrench-adjustable-circle-fill"></i>
      </div>
      <div>
        <div class="brand-title">ServisLog</div>
        <div class="brand-subtitle">GarasiKu Manager</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-label">Menu Utama</div>
      <a href="index.php?page=dashboard" class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </a>
      <a href="index.php?page=vehicles" class="sidebar-link <?= $activePage === 'vehicles' ? 'active' : '' ?>">
        <i class="bi bi-car-front-fill"></i>
        <span>Kendaraan Saya</span>
      </a>
      <a href="index.php?page=services" class="sidebar-link <?= $activePage === 'services' ? 'active' : '' ?>">
        <i class="bi bi-tools"></i>
        <span>Riwayat Servis</span>
      </a>
      <a href="index.php?page=reminders" class="sidebar-link <?= $activePage === 'reminders' ? 'active' : '' ?>">
        <i class="bi bi-bell-fill"></i>
        <span class="flex-grow-1">Pengingat Servis</span>
        <?php if ($activeReminderCount > 0): ?>
          <span class="badge rounded-pill text-bg-warning text-dark"><?= $activeReminderCount ?></span>
        <?php endif; ?>
      </a>
      <a href="index.php?page=reports" class="sidebar-link <?= $activePage === 'reports' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line-fill"></i>
        <span>Laporan Biaya</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-shield-check text-warning"></i>
        <span>Dockerized Garasi Digital</span>
      </div>
      <div class="text-secondary mt-1" style="font-size:0.72rem;">PHP 8.2 + MySQL 8.0</div>
    </div>
  </aside>

  <!-- Mobile Sidebar Offcanvas -->
  <div class="offcanvas offcanvas-start mobile-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
      <div class="d-flex align-items-center gap-2">
        <div class="brand-logo" style="width:36px;height:36px;font-size:1.05rem;">
          <i class="bi bi-wrench-adjustable-circle-fill"></i>
        </div>
        <div>
          <h5 class="offcanvas-title text-white fw-bold mb-0" id="mobileSidebarLabel">ServisLog</h5>
          <small class="text-secondary">GarasiKu Manager</small>
        </div>
      </div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-3 d-flex flex-column gap-2">
      <a href="index.php?page=dashboard" class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
      </a>
      <a href="index.php?page=vehicles" class="sidebar-link <?= $activePage === 'vehicles' ? 'active' : '' ?>">
        <i class="bi bi-car-front-fill"></i><span>Kendaraan Saya</span>
      </a>
      <a href="index.php?page=services" class="sidebar-link <?= $activePage === 'services' ? 'active' : '' ?>">
        <i class="bi bi-tools"></i><span>Riwayat Servis</span>
      </a>
      <a href="index.php?page=reminders" class="sidebar-link <?= $activePage === 'reminders' ? 'active' : '' ?>">
        <i class="bi bi-bell-fill"></i><span class="flex-grow-1">Pengingat Servis</span>
        <?php if ($activeReminderCount > 0): ?>
          <span class="badge rounded-pill text-bg-warning text-dark"><?= $activeReminderCount ?></span>
        <?php endif; ?>
      </a>
      <a href="index.php?page=reports" class="sidebar-link <?= $activePage === 'reports' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line-fill"></i><span>Laporan Biaya</span>
      </a>
    </div>
  </div>

  <!-- Main Workspace -->
  <div class="app-main">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <h1 class="h5 fw-bold mb-0 text-dark"><?= e($currentTitle) ?></h1>
          <small class="text-muted d-none d-sm-inline">Manajemen Perawatan &amp; Biaya Kendaraan Pribadi</small>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="index.php?page=services" class="btn btn-sm btn-amber px-3 py-2 rounded-3">
          <i class="bi bi-plus-lg me-1"></i> Catat Servis
        </a>
      </div>
    </header>

    <main class="app-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show auto-dismiss-alert shadow-sm border-0 rounded-3 d-flex align-items-center gap-2" role="alert">
          <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?> fs-5"></i>
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
