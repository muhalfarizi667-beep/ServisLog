<?php
$startDate     = trim((string) ($_GET['start_date'] ?? ''));
$endDate       = trim((string) ($_GET['end_date'] ?? ''));
$filterVehicle = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
$keyword       = trim((string) ($_GET['keyword'] ?? ''));

$vehicles = $pdo->query("SELECT id, name, plate_number FROM vehicles ORDER BY name ASC")->fetchAll();

// Query ringkasan akumulasi per kendaraan (dengan filter rentang waktu & kata kunci jika diisi)
$where = [];
$params = [];

if ($startDate !== '') {
    $where[] = 's.service_date >= :start_date';
    $params[':start_date'] = $startDate;
}
if ($endDate !== '') {
    $where[] = 's.service_date <= :end_date';
    $params[':end_date'] = $endDate;
}
if ($filterVehicle > 0) {
    $where[] = 's.vehicle_id = :vehicle_id';
    $params[':vehicle_id'] = $filterVehicle;
}
if ($keyword !== '') {
    $where[] = '(s.description LIKE :kw1 OR s.workshop LIKE :kw2 OR s.category LIKE :kw3 OR v.name LIKE :kw4)';
    $kwVal = "%{$keyword}%";
    $params[':kw1'] = $kwVal;
    $params[':kw2'] = $kwVal;
    $params[':kw3'] = $kwVal;
    $params[':kw4'] = $kwVal;
}

$sqlDetail = "SELECT s.*, v.name AS vehicle_name, v.type AS vehicle_type, v.plate_number
              FROM services s
              JOIN vehicles v ON v.id = s.vehicle_id";
if (!empty($where)) {
    $sqlDetail .= ' WHERE ' . implode(' AND ', $where);
}
$sqlDetail .= ' ORDER BY s.service_date DESC, s.id DESC';

$detailStmt = $pdo->prepare($sqlDetail);
$detailStmt->execute($params);
$records = $detailStmt->fetchAll();

$totalSpent = array_sum(array_column($records, 'cost'));
$totalCount = count($records);
$avgSpent   = $totalCount > 0 ? ($totalSpent / $totalCount) : 0;

// Akumulasi per kendaraan (keseluruhan atau sesuai rentang waktu)
$vehWhere = [];
$vehParams = [];
if ($startDate !== '') {
    $vehWhere[] = 's.service_date >= :v_start';
    $vehParams[':v_start'] = $startDate;
}
if ($endDate !== '') {
    $vehWhere[] = 's.service_date <= :v_end';
    $vehParams[':v_end'] = $endDate;
}
$joinCondition = 's.vehicle_id = v.id';
if (!empty($vehWhere)) {
    $joinCondition .= ' AND ' . implode(' AND ', $vehWhere);
}

$summaryStmt = $pdo->prepare(
    "SELECT v.id, v.name, v.type, v.plate_number,
            COUNT(s.id) AS total_services,
            COALESCE(SUM(s.cost), 0) AS total_cost
     FROM vehicles v
     LEFT JOIN services s ON {$joinCondition}
     GROUP BY v.id, v.name, v.type, v.plate_number
     ORDER BY total_cost DESC"
);
$summaryStmt->execute($vehParams);
$vehicleSummary = $summaryStmt->fetchAll();
$grandTotalSummary = max(1, array_sum(array_column($vehicleSummary, 'total_cost')));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Laporan &amp; Ringkasan Biaya</h4>
    <p class="text-muted mb-0 small">Analisis akumulasi pengeluaran per kendaraan dengan filter periode dan pencarian kata kunci.</p>
  </div>
  <button type="button" onclick="window.print()" class="btn btn-outline-dark rounded-3 d-print-none">
    <i class="bi bi-printer me-1"></i> Cetak Laporan
  </button>
</div>

<!-- Filter Pencarian & Rentang Waktu -->
<div class="sl-card p-3 mb-4 d-print-none">
  <form method="GET" action="index.php" class="row g-2 align-items-end">
    <input type="hidden" name="page" value="reports">
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
      <input type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
      <input type="date" name="end_date" class="form-control" value="<?= e($endDate) ?>">
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label small fw-semibold text-muted mb-1">Kendaraan</label>
      <select name="vehicle_id" class="form-select">
        <option value="0">Semua Kendaraan</option>
        <?php foreach ($vehicles as $v): ?>
          <option value="<?= (int) $v['id'] ?>" <?= $filterVehicle === (int) $v['id'] ? 'selected' : '' ?>>
            <?= e($v['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label small fw-semibold text-muted mb-1">Kata Kunci (Bengkel / Pekerjaan)</label>
      <input type="text" name="keyword" class="form-control" placeholder="Cari oli, AHASS, ban..." value="<?= e($keyword) ?>">
    </div>
    <div class="col-12 col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-amber rounded-3 flex-grow-1">
        <i class="bi bi-search me-1"></i>Cari
      </button>
      <a href="index.php?page=reports" class="btn btn-outline-secondary rounded-3" title="Reset">
        <i class="bi bi-arrow-counterclockwise"></i>
      </a>
    </div>
  </form>
</div>

<!-- Ringkasan Statistik Hasil Filter -->
<div class="row g-3 mb-4">
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="text-muted small fw-semibold">Total Pengeluaran (Terfilter)</div>
      <div class="fs-3 fw-bold text-success font-mono mt-1"><?= format_rupiah($totalSpent) ?></div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="text-muted small fw-semibold">Jumlah Transaksi Servis</div>
      <div class="fs-3 fw-bold text-dark font-mono mt-1"><?= $totalCount ?> kali</div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="text-muted small fw-semibold">Rata-rata Biaya per Servis</div>
      <div class="fs-3 fw-bold text-primary font-mono mt-1"><?= format_rupiah($avgSpent) ?></div>
    </div>
  </div>
</div>

<!-- Akumulasi Pengeluaran per Kendaraan -->
<div class="sl-card p-4 mb-4">
  <h5 class="fw-bold mb-1">Akumulasi Pengeluaran per Kendaraan</h5>
  <small class="text-muted d-block mb-3">Proporsi biaya perawatan masing-masing unit<?= ($startDate || $endDate) ? ' pada rentang tanggal terpilih' : '' ?>.</small>

  <div class="table-responsive">
    <table class="table table-borderless align-middle mb-0">
      <thead>
        <tr>
          <th>Kendaraan</th>
          <th>Jenis</th>
          <th class="text-center">Frekuensi</th>
          <th style="width:30%;">Proporsi Biaya</th>
          <th class="text-end">Total Biaya</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicleSummary as $vs):
          $pct = round(((float) $vs['total_cost'] / $grandTotalSummary) * 100, 1);
        ?>
          <tr class="border-top">
            <td>
              <div class="fw-bold text-dark"><?= e($vs['name']) ?></div>
              <small class="text-muted font-mono"><?= e($vs['plate_number']) ?></small>
            </td>
            <td>
              <span class="badge rounded-pill <?= $vs['type'] === 'Mobil' ? 'badge-mobil' : 'badge-motor' ?>"><?= e($vs['type']) ?></span>
            </td>
            <td class="text-center font-mono"><?= (int) $vs['total_services'] ?>x</td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height: 8px;">
                  <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pct ?>%"></div>
                </div>
                <span class="small font-mono text-muted" style="width:45px;"><?= $pct ?>%</span>
              </div>
            </td>
            <td class="text-end fw-bold font-mono text-dark"><?= format_rupiah($vs['total_cost']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Detail Riwayat Terfilter -->
<div class="sl-card overflow-hidden">
  <div class="px-4 py-3 border-bottom bg-light">
    <h6 class="fw-bold mb-0">Rincian Transaksi Perawatan (<?= $totalCount ?> data)</h6>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kendaraan</th>
          <th>Kategori</th>
          <th>Bengkel</th>
          <th>Deskripsi</th>
          <th class="text-end">Biaya</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi perawatan yang cocok.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($records as $r): ?>
            <tr>
              <td class="text-nowrap small"><?= format_date($r['service_date']) ?></td>
              <td>
                <div class="fw-semibold text-dark"><?= e($r['vehicle_name']) ?></div>
                <small class="text-muted font-mono"><?= e($r['plate_number']) ?></small>
              </td>
              <td><span class="badge bg-light text-dark border"><?= e($r['category']) ?></span></td>
              <td class="small fw-semibold"><?= e($r['workshop']) ?></td>
              <td class="small text-muted"><?= e($r['description']) ?></td>
              <td class="text-end font-mono fw-bold text-nowrap"><?= format_rupiah($r['cost']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
