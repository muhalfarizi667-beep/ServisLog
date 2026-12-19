<?php
$stmt = $pdo->query(
    "SELECT v.*,
            COUNT(s.id) AS service_count,
            COALESCE(SUM(s.cost), 0) AS total_spent
     FROM vehicles v
     LEFT JOIN services s ON s.vehicle_id = v.id
     GROUP BY v.id
     ORDER BY v.created_at DESC"
);
$vehicles = $stmt->fetchAll();
$icons = vehicle_icons();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Garasi Kendaraan</h4>
    <p class="text-muted mb-0 small">Kelola daftar mobil dan motor pribadi Anda beserta odometer terkini.</p>
  </div>
  <button type="button" class="btn btn-amber rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
    <i class="bi bi-plus-circle me-1"></i> Tambah Kendaraan
  </button>
</div>

<?php if (empty($vehicles)): ?>
  <div class="sl-card p-5 text-center">
    <i class="bi bi-car-front fs-1 text-muted d-block mb-3"></i>
    <h5 class="fw-bold">Garasi Masih Kosong</h5>
    <p class="text-muted">Tambahkan kendaraan pertama Anda untuk mulai mencatat riwayat servis.</p>
    <button type="button" class="btn btn-amber rounded-3" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
      <i class="bi bi-plus-lg me-1"></i>Tambah Kendaraan
    </button>
  </div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($vehicles as $v): ?>
      <div class="col-12 col-md-6 col-xl-4">
        <div class="vehicle-card d-flex flex-column">
          <div class="vehicle-card-header d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <div class="vehicle-avatar">
                <i class="bi <?= e($v['icon_style']) ?>"></i>
              </div>
              <div>
                <h6 class="fw-bold mb-1 text-white"><?= e($v['name']) ?></h6>
                <span class="plate-badge"><?= e($v['plate_number']) ?></span>
              </div>
            </div>
            <span class="badge rounded-pill <?= $v['type'] === 'Mobil' ? 'badge-mobil' : 'badge-motor' ?>">
              <?= e($v['type']) ?>
            </span>
          </div>

          <div class="p-4 flex-grow-1">
            <div class="row g-2 small mb-3">
              <div class="col-6">
                <div class="text-muted">Tahun</div>
                <div class="fw-semibold text-dark"><?= e($v['year']) ?></div>
              </div>
              <div class="col-6">
                <div class="text-muted">Warna</div>
                <div class="fw-semibold text-dark"><?= e($v['color']) ?></div>
              </div>
              <div class="col-6 mt-2">
                <div class="text-muted">Odometer Terakhir</div>
                <div class="fw-bold text-primary font-mono"><?= format_km($v['last_odometer']) ?></div>
              </div>
              <div class="col-6 mt-2">
                <div class="text-muted">Total Servis</div>
                <div class="fw-semibold text-dark"><?= (int) $v['service_count'] ?> kali</div>
              </div>
            </div>

            <div class="p-2.5 px-3 rounded-3 bg-light border d-flex justify-content-between align-items-center mb-2">
              <span class="small text-muted">Total Biaya Perawatan</span>
              <span class="fw-bold text-success font-mono"><?= format_rupiah($v['total_spent']) ?></span>
            </div>

            <?php if (!empty($v['notes'])): ?>
              <p class="small text-muted mb-0 mt-2"><i class="bi bi-sticky me-1"></i><?= e($v['notes']) ?></p>
            <?php endif; ?>
          </div>

          <div class="px-4 py-3 bg-light border-top d-flex justify-content-between align-items-center gap-2">
            <a href="index.php?page=services&vehicle_id=<?= (int) $v['id'] ?>" class="btn btn-sm btn-outline-dark rounded-3">
              <i class="bi bi-clock-history me-1"></i>Riwayat
            </a>
            <div class="d-flex gap-2">
              <button type="button"
                      class="btn btn-sm btn-outline-primary rounded-3 edit-vehicle-btn"
                      data-bs-toggle="modal"
                      data-bs-target="#editVehicleModal"
                      data-id="<?= (int) $v['id'] ?>"
                      data-name="<?= e($v['name']) ?>"
                      data-type="<?= e($v['type']) ?>"
                      data-plate="<?= e($v['plate_number']) ?>"
                      data-year="<?= (int) $v['year'] ?>"
                      data-odometer="<?= (int) $v['last_odometer'] ?>"
                      data-color="<?= e($v['color']) ?>"
                      data-icon="<?= e($v['icon_style']) ?>"
                      data-notes="<?= e($v['notes'] ?? '') ?>">
                <i class="bi bi-pencil-square"></i> Edit
              </button>
              <button type="button"
                      class="btn btn-sm btn-outline-danger rounded-3"
                      data-bs-toggle="modal"
                      data-bs-target="#deleteConfirmModal"
                      data-action="actions/vehicle_action.php"
                      data-id="<?= (int) $v['id'] ?>"
                      data-name="<?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)">
                <i class="bi bi-trash3"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Modal Tambah Kendaraan -->
<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-warning me-2"></i>Tambah Kendaraan Baru</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/vehicle_action.php">
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label fw-semibold small">Nama / Model Kendaraan</label>
              <input type="text" name="name" class="form-control" placeholder="Contoh: Honda Vario 160 / Toyota Avanza" required>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-semibold small">Jenis Kendaraan</label>
              <select name="type" class="form-select" required>
                <option value="Motor">Motor</option>
                <option value="Mobil">Mobil</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Nomor Polisi</label>
              <input type="text" name="plate_number" class="form-control text-uppercase font-mono" placeholder="B 1234 XYZ" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Tahun Pembuatan</label>
              <input type="number" name="year" class="form-control" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= date('Y') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Odometer Terakhir (km)</label>
              <input type="number" name="last_odometer" class="form-control" min="0" value="0" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Warna</label>
              <input type="text" name="color" class="form-control" placeholder="Contoh: Matte Black / Silver" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Ikon Ilustrasi</label>
              <select name="icon_style" class="form-select">
                <?php foreach ($icons as $iconClass => $iconLabel): ?>
                  <option value="<?= e($iconClass) ?>"><?= e($iconLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Catatan Tambahan (Opsional)</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="Jenis BBM, ukuran ban, atau catatan khusus lainnya"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-amber rounded-3 px-4">Simpan Kendaraan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Kendaraan -->
<div class="modal fade" id="editVehicleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Data Kendaraan</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/vehicle_action.php">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="editVehId">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label fw-semibold small">Nama / Model Kendaraan</label>
              <input type="text" name="name" id="editVehName" class="form-control" required>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-semibold small">Jenis Kendaraan</label>
              <select name="type" id="editVehType" class="form-select" required>
                <option value="Motor">Motor</option>
                <option value="Mobil">Mobil</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Nomor Polisi</label>
              <input type="text" name="plate_number" id="editVehPlate" class="form-control text-uppercase font-mono" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Tahun Pembuatan</label>
              <input type="number" name="year" id="editVehYear" class="form-control" min="1950" max="<?= (int) date('Y') + 1 ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Odometer Terakhir (km)</label>
              <input type="number" name="last_odometer" id="editVehOdometer" class="form-control" min="0" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Warna</label>
              <input type="text" name="color" id="editVehColor" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Ikon Ilustrasi</label>
              <select name="icon_style" id="editVehIcon" class="form-select">
                <?php foreach ($icons as $iconClass => $iconLabel): ?>
                  <option value="<?= e($iconClass) ?>"><?= e($iconLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Catatan Tambahan</label>
              <textarea name="notes" id="editVehNotes" class="form-control" rows="2"></textarea>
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
  document.querySelectorAll('.edit-vehicle-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('editVehId').value = btn.dataset.id;
      document.getElementById('editVehName').value = btn.dataset.name;
      document.getElementById('editVehType').value = btn.dataset.type;
      document.getElementById('editVehPlate').value = btn.dataset.plate;
      document.getElementById('editVehYear').value = btn.dataset.year;
      document.getElementById('editVehOdometer').value = btn.dataset.odometer;
      document.getElementById('editVehColor').value = btn.dataset.color;
      document.getElementById('editVehIcon').value = btn.dataset.icon;
      document.getElementById('editVehNotes').value = btn.dataset.notes;
    });
  });
});
</script>
