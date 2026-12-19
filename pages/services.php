<?php
$filterVehicle  = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
$filterCategory = trim((string) ($_GET['category'] ?? ''));
$filterStatus   = trim((string) ($_GET['status'] ?? ''));

$vehicles = $pdo->query("SELECT id, name, plate_number, type, last_odometer FROM vehicles ORDER BY name ASC")->fetchAll();
$categories = service_categories();

$where = [];
$params = [];

if ($filterVehicle > 0) {
    $where[] = 's.vehicle_id = :vehicle_id';
    $params[':vehicle_id'] = $filterVehicle;
}
if ($filterCategory !== '' && in_array($filterCategory, $categories, true)) {
    $where[] = 's.category = :category';
    $params[':category'] = $filterCategory;
}
if ($filterStatus !== '' && in_array($filterStatus, ['Selesai', 'Sedang Dikerjakan'], true)) {
    $where[] = 's.status = :status';
    $params[':status'] = $filterStatus;
}

$sql = "SELECT s.*, v.name AS vehicle_name, v.type AS vehicle_type, v.plate_number
        FROM services s
        JOIN vehicles v ON v.id = s.vehicle_id";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.service_date DESC, s.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

$totalFilteredCost = array_sum(array_column($services, 'cost'));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Riwayat Servis &amp; Perawatan</h4>
    <p class="text-muted mb-0 small">Catat dan pantau seluruh pekerjaan bengkel, penggantian suku cadang, serta biayanya.</p>
  </div>
  <button type="button" class="btn btn-amber rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addServiceModal" <?= empty($vehicles) ? 'disabled' : '' ?>>
    <i class="bi bi-plus-circle me-1"></i> Tambah Catatan Servis
  </button>
</div>

<!-- Filter Bar -->
<div class="sl-card p-3 mb-4">
  <form method="GET" action="index.php" class="row g-2 align-items-end">
    <input type="hidden" name="page" value="services">
    <div class="col-12 col-md-4">
      <label class="form-label small fw-semibold text-muted mb-1">Filter Kendaraan</label>
      <select name="vehicle_id" class="form-select">
        <option value="0">Semua Kendaraan</option>
        <?php foreach ($vehicles as $v): ?>
          <option value="<?= (int) $v['id'] ?>" <?= $filterVehicle === (int) $v['id'] ? 'selected' : '' ?>>
            <?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold text-muted mb-1">Kategori Servis</label>
      <select name="category" class="form-select">
        <option value="">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold text-muted mb-1">Status</label>
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <option value="Selesai" <?= $filterStatus === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
        <option value="Sedang Dikerjakan" <?= $filterStatus === 'Sedang Dikerjakan' ? 'selected' : '' ?>>Sedang Dikerjakan</option>
      </select>
    </div>
    <div class="col-12 col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-dark rounded-3 flex-grow-1">
        <i class="bi bi-funnel me-1"></i>Terapkan
      </button>
      <a href="index.php?page=services" class="btn btn-outline-secondary rounded-3" title="Reset Filter">
        <i class="bi bi-arrow-counterclockwise"></i>
      </a>
    </div>
  </form>
</div>

<!-- Tabel Riwayat -->
<div class="sl-card overflow-hidden">
  <div class="px-4 py-3 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span class="small fw-semibold text-secondary">Menampilkan <strong><?= count($services) ?></strong> catatan servis</span>
    <span class="small text-secondary">Total Biaya Terfilter: <strong class="text-success font-mono"><?= format_rupiah($totalFilteredCost) ?></strong></span>
  </div>

  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kendaraan</th>
          <th>Odometer</th>
          <th>Kategori</th>
          <th>Bengkel &amp; Pekerjaan</th>
          <th>Biaya</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($services)): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-5">
              <i class="bi bi-inbox fs-2 d-block mb-2"></i>
              Tidak ada catatan servis yang sesuai dengan filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($services as $s): ?>
            <tr>
              <td class="text-nowrap small fw-semibold"><?= format_date($s['service_date']) ?></td>
              <td>
                <div class="fw-bold text-dark"><?= e($s['vehicle_name']) ?></div>
                <div class="d-flex align-items-center gap-1 mt-1">
                  <span class="badge <?= $s['vehicle_type'] === 'Mobil' ? 'badge-mobil' : 'badge-motor' ?> rounded-pill" style="font-size:0.68rem;">
                    <?= e($s['vehicle_type']) ?>
                  </span>
                  <span class="small text-muted font-mono"><?= e($s['plate_number']) ?></span>
                </div>
              </td>
              <td class="font-mono small text-nowrap"><?= format_km($s['odometer']) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($s['category']) ?></span></td>
              <td style="min-width: 240px;">
                <div class="fw-semibold text-dark small"><i class="bi bi-shop me-1 text-warning"></i><?= e($s['workshop']) ?></div>
                <div class="small text-muted mt-1"><?= e($s['description']) ?></div>
              </td>
              <td class="font-mono fw-bold text-dark text-nowrap"><?= format_rupiah($s['cost']) ?></td>
              <td>
                <span class="badge rounded-pill <?= $s['status'] === 'Selesai' ? 'badge-selesai' : 'badge-proses' ?>">
                  <?= e($s['status']) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-3 edit-service-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#editServiceModal"
                        data-id="<?= (int) $s['id'] ?>"
                        data-vehicle="<?= (int) $s['vehicle_id'] ?>"
                        data-date="<?= e($s['service_date']) ?>"
                        data-odometer="<?= (int) $s['odometer'] ?>"
                        data-category="<?= e($s['category']) ?>"
                        data-workshop="<?= e($s['workshop']) ?>"
                        data-description="<?= e($s['description']) ?>"
                        data-cost="<?= (float) $s['cost'] ?>"
                        data-status="<?= e($s['status']) ?>">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-danger rounded-3"
                        data-bs-toggle="modal"
                        data-bs-target="#deleteConfirmModal"
                        data-action="actions/service_action.php"
                        data-id="<?= (int) $s['id'] ?>"
                        data-name="servis <?= e($s['category']) ?> (<?= e($s['vehicle_name']) ?>)">
                  <i class="bi bi-trash3"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Servis -->
<div class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-tools text-warning me-2"></i>Catat Riwayat Servis</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/service_action.php">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kendaraan</label>
              <select name="vehicle_id" id="addSrvVehicle" class="form-select" required>
                <?php foreach ($vehicles as $v): ?>
                  <option value="<?= (int) $v['id'] ?>" data-odo="<?= (int) $v['last_odometer'] ?>">
                    <?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Tanggal Servis</label>
              <input type="date" name="service_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Odometer (km)</label>
              <input type="number" name="odometer" id="addSrvOdo" class="form-control" min="0" value="<?= !empty($vehicles) ? (int) $vehicles[0]['last_odometer'] : 0 ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Kategori Servis</label>
              <select name="category" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-semibold small">Bengkel / Tempat Servis</label>
              <input type="text" name="workshop" class="form-control" placeholder="Contoh: AHASS / Auto2000 / Bengkel Jaya" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Status</label>
              <select name="status" class="form-select" required>
                <option value="Selesai">Selesai</option>
                <option value="Sedang Dikerjakan">Sedang Dikerjakan</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Biaya Servis (Rp)</label>
              <input type="number" name="cost" class="form-control" min="0" step="1000" placeholder="150000" required>
            </div>
            <div class="col-md-8">
              <label class="form-label fw-semibold small">Deskripsi Pekerjaan / Suku Cadang</label>
              <textarea name="description" class="form-control" rows="2" placeholder="Detail pekerjaan, oli, atau sparepart yang diganti..." required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-amber rounded-3 px-4">Simpan Catatan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Servis -->
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Riwayat Servis</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/service_action.php">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="editSrvId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kendaraan</label>
              <select name="vehicle_id" id="editSrvVehicle" class="form-select" required>
                <?php foreach ($vehicles as $v): ?>
                  <option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Tanggal Servis</label>
              <input type="date" name="service_date" id="editSrvDate" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Odometer (km)</label>
              <input type="number" name="odometer" id="editSrvOdo" class="form-control" min="0" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Kategori Servis</label>
              <select name="category" id="editSrvCategory" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-semibold small">Bengkel / Tempat Servis</label>
              <input type="text" name="workshop" id="editSrvWorkshop" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold small">Status</label>
              <select name="status" id="editSrvStatus" class="form-select" required>
                <option value="Selesai">Selesai</option>
                <option value="Sedang Dikerjakan">Sedang Dikerjakan</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Biaya Servis (Rp)</label>
              <input type="number" name="cost" id="editSrvCost" class="form-control" min="0" step="1000" required>
            </div>
            <div class="col-md-8">
              <label class="form-label fw-semibold small">Deskripsi Pekerjaan / Suku Cadang</label>
              <textarea name="description" id="editSrvDesc" class="form-control" rows="2" required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary rounded-3 px-4">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Auto-isi odometer saat memilih kendaraan di form tambah servis
  const addVehSelect = document.getElementById('addSrvVehicle');
  const addOdoInput = document.getElementById('addSrvOdo');
  if (addVehSelect && addOdoInput) {
    addVehSelect.addEventListener('change', () => {
      const selected = addVehSelect.options[addVehSelect.selectedIndex];
      if (selected && selected.dataset.odo) {
        addOdoInput.value = selected.dataset.odo;
      }
    });
  }

  document.querySelectorAll('.edit-service-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('editSrvId').value = btn.dataset.id;
      document.getElementById('editSrvVehicle').value = btn.dataset.vehicle;
      document.getElementById('editSrvDate').value = btn.dataset.date;
      document.getElementById('editSrvOdo').value = btn.dataset.odometer;
      document.getElementById('editSrvCategory').value = btn.dataset.category;
      document.getElementById('editSrvWorkshop').value = btn.dataset.workshop;
      document.getElementById('editSrvDesc').value = btn.dataset.description;
      document.getElementById('editSrvCost').value = btn.dataset.cost;
      document.getElementById('editSrvStatus').value = btn.dataset.status;
    });
  });
});
</script>
