<?php
// Statistik Utama
$totalVehicles = (int) $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$totalServices = (int) $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
$totalCost     = (float) $pdo->query("SELECT COALESCE(SUM(cost), 0) FROM services")->fetchColumn();
$activeRemindersCount = (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE is_completed = 0")->fetchColumn();

// Hitung reminder overdue
$overdueCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM reminders r
     JOIN vehicles v ON v.id = r.vehicle_id
     WHERE r.is_completed = 0
       AND ((r.due_date IS NOT NULL AND r.due_date < CURDATE())
         OR (r.due_odometer IS NOT NULL AND r.due_odometer > 0 AND v.last_odometer >= r.due_odometer))"
)->fetchColumn();

// Data Pengeluaran per Bulan (6 bulan terakhir)
$monthlyStmt = $pdo->query(
    "SELECT DATE_FORMAT(service_date, '%Y-%m') AS ym,
            DATE_FORMAT(service_date, '%b %Y') AS label,
            COALESCE(SUM(cost), 0) AS total
     FROM services
     WHERE service_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym, label
     ORDER BY ym ASC"
);
$monthlyData = $monthlyStmt->fetchAll();

// Data Pengeluaran per Kendaraan
$vehicleCostStmt = $pdo->query(
    "SELECT v.name, v.type, COALESCE(SUM(s.cost), 0) AS total_cost, COUNT(s.id) AS service_count
     FROM vehicles v
     LEFT JOIN services s ON s.vehicle_id = v.id
     GROUP BY v.id, v.name, v.type
     ORDER BY total_cost DESC"
);
$vehicleCosts = $vehicleCostStmt->fetchAll();

// Pengingat Servis Terdekat (maks 5 aktif)
$upcomingRemindersStmt = $pdo->query(
    "SELECT r.*, v.name AS vehicle_name, v.type AS vehicle_type, v.plate_number, v.last_odometer
     FROM reminders r
     JOIN vehicles v ON v.id = r.vehicle_id
     WHERE r.is_completed = 0
     ORDER BY
       CASE WHEN r.due_date IS NULL THEN 1 ELSE 0 END,
       r.due_date ASC,
       r.id DESC
     LIMIT 5"
);
$upcomingReminders = $upcomingRemindersStmt->fetchAll();

// 5 Riwayat Servis Terbaru
$recentServicesStmt = $pdo->query(
    "SELECT s.*, v.name AS vehicle_name, v.type AS vehicle_type, v.plate_number
     FROM services s
     JOIN vehicles v ON v.id = s.vehicle_id
     ORDER BY s.service_date DESC, s.id DESC
     LIMIT 5"
);
$recentServices = $recentServicesStmt->fetchAll();
?>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small fw-semibold mb-1">Kendaraan di Garasi</div>
        <div class="fs-3 fw-bold text-dark font-mono"><?= $totalVehicles ?></div>
        <div class="small text-secondary mt-1">Unit terdaftar</div>
      </div>
      <div class="stat-icon stat-icon-navy">
        <i class="bi bi-car-front-fill"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small fw-semibold mb-1">Total Servis</div>
        <div class="fs-3 fw-bold text-dark font-mono"><?= $totalServices ?></div>
        <div class="small text-secondary mt-1">Catatan perawatan</div>
      </div>
      <div class="stat-icon stat-icon-amber">
        <i class="bi bi-tools"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small fw-semibold mb-1">Total Pengeluaran</div>
        <div class="fs-4 fw-bold text-success font-mono"><?= format_rupiah($totalCost) ?></div>
        <div class="small text-secondary mt-1">Akumulasi biaya servis</div>
      </div>
      <div class="stat-icon stat-icon-emerald">
        <i class="bi bi-wallet2"></i>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small fw-semibold mb-1">Pengingat Aktif</div>
        <div class="fs-3 fw-bold text-dark font-mono"><?= $activeRemindersCount ?></div>
        <div class="small mt-1">
          <?php if ($overdueCount > 0): ?>
            <span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle me-1"></i><?= $overdueCount ?> Terlewat</span>
          <?php else: ?>
            <span class="text-success">Semua jadwal aman</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="stat-icon stat-icon-red">
        <i class="bi bi-bell-fill"></i>
      </div>
    </div>
  </div>
</div>

<!-- Grafik & Pengingat Terdekat -->
<div class="row g-4 mb-4">
  <div class="col-12 col-xl-7">
    <div class="sl-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="fw-bold mb-0">Pengeluaran Servis Bulanan</h5>
          <small class="text-muted">Tren biaya perawatan 6 bulan terakhir</small>
        </div>
        <a href="index.php?page=reports" class="btn btn-sm btn-outline-secondary rounded-3">Lihat Laporan</a>
      </div>
      <div style="height: 270px;">
        <canvas id="monthlyExpenseChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="sl-card p-4 h-100 d-flex flex-column">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="fw-bold mb-0">Pengingat Servis Terdekat</h5>
          <small class="text-muted">Jadwal yang perlu segera ditindaklanjuti</small>
        </div>
        <a href="index.php?page=reminders" class="btn btn-sm btn-outline-primary rounded-3">Kelola</a>
      </div>

      <?php if (empty($upcomingReminders)): ?>
        <div class="text-center text-muted my-auto py-4">
          <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
          Tidak ada pengingat servis yang tertunda.
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-2 flex-grow-1">
          <?php foreach ($upcomingReminders as $rem):
            $st = get_reminder_status($rem);
            $rowClass = $st['key'] === 'overdue' ? 'reminder-item-overdue' : ($st['key'] === 'today' ? 'reminder-item-today' : 'reminder-item-upcoming');
          ?>
            <div class="p-3 rounded-3 border <?= $rowClass ?>">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-bold text-dark"><?= e($rem['title']) ?></div>
                  <div class="small text-secondary mt-1">
                    <span class="fw-semibold"><?= e($rem['vehicle_name']) ?></span>
                    <span class="mx-1">&bull;</span>
                    <?php if (!empty($rem['due_date'])): ?>
                      <span><i class="bi bi-calendar-event me-1"></i><?= format_date($rem['due_date']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($rem['due_odometer'])): ?>
                      <span class="ms-2 font-mono"><i class="bi bi-speedometer me-1"></i><?= format_km($rem['due_odometer']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <span class="badge rounded-pill <?= $st['badge'] ?>"><?= e($st['label']) ?></span>
              </div>
              <div class="mt-2 d-flex justify-content-between align-items-center">
                <span class="small text-muted">Est: <strong class="text-dark"><?= format_rupiah($rem['estimated_cost']) ?></strong></span>
                <button type="button"
                        class="btn btn-sm btn-success rounded-3 py-1 px-2"
                        data-bs-toggle="modal"
                        data-bs-target="#completeReminderModal"
                        data-id="<?= (int) $rem['id'] ?>"
                        data-title="<?= e($rem['title']) ?>"
                        data-vehicle="<?= e($rem['vehicle_name']) ?> (<?= e($rem['plate_number']) ?>)"
                        data-odometer="<?= (int) ($rem['due_odometer'] ?: $rem['last_odometer']) ?>"
                        data-cost="<?= (float) $rem['estimated_cost'] ?>"
                        data-redirect="dashboard">
                  <i class="bi bi-check2-all me-1"></i>Selesai &amp; Catat Servis
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Distribusi Biaya per Kendaraan & Aktivitas Terbaru -->
<div class="row g-4">
  <div class="col-12 col-lg-5">
    <div class="sl-card p-4 h-100">
      <h5 class="fw-bold mb-1">Biaya per Kendaraan</h5>
      <small class="text-muted d-block mb-3">Perbandingan total pengeluaran tiap unit</small>
      <div style="height: 240px;">
        <canvas id="vehicleExpenseChart"></canvas>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-7">
    <div class="sl-card overflow-hidden h-100">
      <div class="p-4 pb-3 d-flex justify-content-between align-items-center">
        <div>
          <h5 class="fw-bold mb-0">Riwayat Servis Terbaru</h5>
          <small class="text-muted">5 catatan perawatan terakhir</small>
        </div>
        <a href="index.php?page=services" class="btn btn-sm btn-outline-secondary rounded-3">Semua Riwayat</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Kendaraan</th>
              <th>Kategori</th>
              <th>Biaya</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentServices)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada catatan servis.</td></tr>
            <?php else: ?>
              <?php foreach ($recentServices as $srv): ?>
                <tr>
                  <td class="text-nowrap small"><?= format_date($srv['service_date']) ?></td>
                  <td>
                    <div class="fw-semibold text-dark"><?= e($srv['vehicle_name']) ?></div>
                    <span class="badge <?= $srv['vehicle_type'] === 'Mobil' ? 'badge-mobil' : 'badge-motor' ?> rounded-pill" style="font-size:0.7rem;">
                      <?= e($srv['vehicle_type']) ?>
                    </span>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= e($srv['category']) ?></span></td>
                  <td class="font-mono fw-semibold text-nowrap"><?= format_rupiah($srv['cost']) ?></td>
                  <td>
                    <span class="badge rounded-pill <?= $srv['status'] === 'Selesai' ? 'badge-selesai' : 'badge-proses' ?>">
                      <?= e($srv['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const monthlyLabels = <?= json_encode(array_column($monthlyData, 'label'), JSON_UNESCAPED_UNICODE) ?>;
  const monthlyTotals = <?= json_encode(array_map('floatval', array_column($monthlyData, 'total'))) ?>;

  const monthlyCtx = document.getElementById('monthlyExpenseChart');
  if (monthlyCtx) {
    new Chart(monthlyCtx, {
      type: 'bar',
      data: {
        labels: monthlyLabels.length ? monthlyLabels : ['Belum ada data'],
        datasets: [{
          label: 'Total Biaya (Rp)',
          data: monthlyTotals.length ? monthlyTotals : [0],
          backgroundColor: '#f59e0b',
          borderRadius: 8,
          maxBarThickness: 42
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => 'Rp ' + Number(ctx.raw).toLocaleString('id-ID')
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
            }
          }
        }
      }
    });
  }

  const vehLabels = <?= json_encode(array_column($vehicleCosts, 'name'), JSON_UNESCAPED_UNICODE) ?>;
  const vehTotals = <?= json_encode(array_map('floatval', array_column($vehicleCosts, 'total_cost'))) ?>;

  const vehCtx = document.getElementById('vehicleExpenseChart');
  if (vehCtx) {
    new Chart(vehCtx, {
      type: 'doughnut',
      data: {
        labels: vehLabels.length ? vehLabels : ['Belum ada kendaraan'],
        datasets: [{
          data: vehTotals.length ? vehTotals : [1],
          backgroundColor: ['#0f172a', '#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#8b5cf6'],
          borderWidth: 2,
          borderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: (ctx) => ctx.label + ': Rp ' + Number(ctx.raw).toLocaleString('id-ID')
            }
          }
        }
      }
    });
  }
});
</script>
