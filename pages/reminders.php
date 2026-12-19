<?php
$tab = $_GET['tab'] ?? 'active';
if (!in_array($tab, ['active', 'completed'], true)) {
    $tab = 'active';
}

$vehicles = $pdo->query("SELECT id, name, plate_number, type, last_odometer FROM vehicles ORDER BY name ASC")->fetchAll();
$categories = service_categories();

$isCompletedVal = $tab === 'completed' ? 1 : 0;
$stmt = $pdo->prepare(
    "SELECT r.*, v.name AS vehicle_name, v.type AS vehicle_type, v.plate_number, v.last_odometer
     FROM reminders r
     JOIN vehicles v ON v.id = r.vehicle_id
     WHERE r.is_completed = :is_completed
     ORDER BY
       CASE WHEN r.due_date IS NULL THEN 1 ELSE 0 END,
       r.due_date ASC,
       r.id DESC"
);
$stmt->execute([':is_completed' => $isCompletedVal]);
$reminders = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Pengingat Jadwal Servis</h4>
    <p class="text-muted mb-0 small">Atur jadwal servis berikutnya berdasarkan tanggal maupun target jarak tempuh (odometer).</p>
  </div>
  <button type="button" class="btn btn-amber rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addReminderModal" <?= empty($vehicles) ? 'disabled' : '' ?>>
    <i class="bi bi-bell-plus me-1"></i> Tambah Pengingat
  </button>
</div>

<!-- Tab Navigasi -->
<ul class="nav nav-pills mb-4 gap-2">
  <li class="nav-item">
    <a class="nav-link rounded-3 <?= $tab === 'active' ? 'active bg-dark text-white' : 'bg-white text-dark border' ?>" href="index.php?page=reminders&tab=active">
      <i class="bi bi-clock-fill me-1 text-warning"></i>Jadwal Aktif
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link rounded-3 <?= $tab === 'completed' ? 'active bg-dark text-white' : 'bg-white text-dark border' ?>" href="index.php?page=reminders&tab=completed">
      <i class="bi bi-check-circle-fill me-1 text-success"></i>Sudah Selesai
    </a>
  </li>
</ul>

<?php if (empty($reminders)): ?>
  <div class="sl-card p-5 text-center">
    <i class="bi bi-calendar-check fs-1 text-muted d-block mb-3"></i>
    <h5 class="fw-bold"><?= $tab === 'active' ? 'Belum Ada Pengingat Aktif' : 'Belum Ada Pengingat yang Selesai' ?></h5>
    <p class="text-muted mb-0">
      <?= $tab === 'active' ? 'Tambahkan pengingat agar Anda tidak terlewat jadwal ganti oli atau servis berkala.' : 'Pengingat yang sudah Anda selesaikan akan muncul di sini.' ?>
    </p>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($reminders as $rem):
      $st = get_reminder_status($rem);
      $cardBorder = $st['key'] === 'overdue'
          ? 'reminder-item-overdue'
          : ($st['key'] === 'today'
              ? 'reminder-item-today'
              : ($st['key'] === 'upcoming' ? 'reminder-item-upcoming' : ''));
    ?>
      <div class="col-12 col-lg-6">
        <div class="sl-card p-4 h-100 d-flex flex-column <?= $cardBorder ?>">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <span class="badge bg-light text-dark border mb-2"><?= e($rem['category']) ?></span>
              <h5 class="fw-bold mb-1 text-dark"><?= e($rem['title']) ?></h5>
              <div class="small text-secondary">
                <span class="fw-semibold"><?= e($rem['vehicle_name']) ?></span>
                <span class="plate-badge ms-1" style="font-size:0.7rem;padding:0.12rem 0.45rem;"><?= e($rem['plate_number']) ?></span>
              </div>
            </div>
            <span class="badge rounded-pill <?= $st['badge'] ?>"><?= e($st['label']) ?></span>
          </div>

          <div class="row g-2 my-2 p-2.5 px-3 rounded-3 bg-white border small">
            <div class="col-6">
              <div class="text-muted">Target Tanggal</div>
              <div class="fw-semibold text-dark">
                <i class="bi bi-calendar3 me-1 text-primary"></i>
                <?= !empty($rem['due_date']) ? format_date($rem['due_date']) : 'Tidak ditentukan' ?>
              </div>
            </div>
            <div class="col-6">
              <div class="text-muted">Target Odometer</div>
              <div class="fw-semibold text-dark font-mono">
                <i class="bi bi-speedometer2 me-1 text-warning"></i>
                <?= !empty($rem['due_odometer']) ? format_km($rem['due_odometer']) : '-' ?>
              </div>
              <div class="text-muted" style="font-size:0.72rem;">Saat ini: <?= format_km($rem['last_odometer']) ?></div>
            </div>
          </div>

          <?php if (!empty($rem['notes'])): ?>
            <p class="small text-muted mb-2"><i class="bi bi-info-circle me-1"></i><?= e($rem['notes']) ?></p>
          <?php endif; ?>

          <div class="mt-auto pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
              Estimasi Biaya: <strong class="text-dark font-mono"><?= format_rupiah($rem['estimated_cost']) ?></strong>
            </div>

            <div class="d-flex gap-2">
              <?php if ((int) $rem['is_completed'] === 0): ?>
                <button type="button"
                        class="btn btn-sm btn-success rounded-3"
                        data-bs-toggle="modal"
                        data-bs-target="#completeReminderModal"
                        data-id="<?= (int) $rem['id'] ?>"
                        data-title="<?= e($rem['title']) ?>"
                        data-vehicle="<?= e($rem['vehicle_name']) ?> (<?= e($rem['plate_number']) ?>)"
                        data-odometer="<?= (int) ($rem['due_odometer'] ?: $rem['last_odometer']) ?>"
                        data-cost="<?= (float) $rem['estimated_cost'] ?>"
                        data-redirect="reminders">
                  <i class="bi bi-check2-all me-1"></i>Selesai &amp; Catat Servis
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-3 edit-reminder-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#editReminderModal"
                        data-id="<?= (int) $rem['id'] ?>"
                        data-vehicle="<?= (int) $rem['vehicle_id'] ?>"
                        data-title="<?= e($rem['title']) ?>"
                        data-category="<?= e($rem['category']) ?>"
                        data-duedate="<?= e($rem['due_date'] ?? '') ?>"
                        data-dueodo="<?= e($rem['due_odometer'] ?? '') ?>"
                        data-cost="<?= (float) $rem['estimated_cost'] ?>"
                        data-notes="<?= e($rem['notes'] ?? '') ?>">
                  <i class="bi bi-pencil-square"></i>
                </button>
              <?php else: ?>
                <span class="small text-success fw-semibold">
                  <i class="bi bi-check-all me-1"></i>Dicatat <?= format_date($rem['completed_at']) ?>
                </span>
              <?php endif; ?>

              <button type="button"
                      class="btn btn-sm btn-outline-danger rounded-3"
                      data-bs-toggle="modal"
                      data-bs-target="#deleteConfirmModal"
                      data-action="actions/reminder_action.php"
                      data-id="<?= (int) $rem['id'] ?>"
                      data-name="pengingat <?= e($rem['title']) ?>"
                      data-redirect="reminders">
                <i class="bi bi-trash3"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Modal Tambah Pengingat -->
<div class="modal fade" id="addReminderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-bell-plus text-warning me-2"></i>Tambah Pengingat Servis</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/reminder_action.php">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="redirect_page" value="reminders">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kendaraan</label>
              <select name="vehicle_id" class="form-select" required>
                <?php foreach ($vehicles as $v): ?>
                  <option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kategori Servis</label>
              <select name="category" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Judul Pengingat</label>
              <input type="text" name="title" class="form-control" placeholder="Contoh: Ganti Oli Mesin Berikutnya" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Target Tanggal</label>
              <input type="date" name="due_date" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Target Odometer (km)</label>
              <input type="number" name="due_odometer" class="form-control" min="0" placeholder="Contoh: 15000">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Estimasi Biaya (Rp)</label>
              <input type="number" name="estimated_cost" class="form-control" min="0" step="1000" value="0">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Catatan (Opsional)</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan untuk bengkel atau jenis oli"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-amber rounded-3 px-4">Simpan Pengingat</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Pengingat -->
<div class="modal fade" id="editReminderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Pengingat Servis</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/reminder_action.php">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="editRemId">
        <input type="hidden" name="redirect_page" value="reminders">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kendaraan</label>
              <select name="vehicle_id" id="editRemVehicle" class="form-select" required>
                <?php foreach ($vehicles as $v): ?>
                  <option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?> (<?= e($v['plate_number']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Kategori Servis</label>
              <select name="category" id="editRemCategory" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Judul Pengingat</label>
              <input type="text" name="title" id="editRemTitle" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Target Tanggal</label>
              <input type="date" name="due_date" id="editRemDate" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Target Odometer (km)</label>
              <input type="number" name="due_odometer" id="editRemOdo" class="form-control" min="0">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold small">Estimasi Biaya (Rp)</label>
              <input type="number" name="estimated_cost" id="editRemCost" class="form-control" min="0" step="1000">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Catatan</label>
              <textarea name="notes" id="editRemNotes" class="form-control" rows="2"></textarea>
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
  document.querySelectorAll('.edit-reminder-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('editRemId').value = btn.dataset.id;
      document.getElementById('editRemVehicle').value = btn.dataset.vehicle;
      document.getElementById('editRemTitle').value = btn.dataset.title;
      document.getElementById('editRemCategory').value = btn.dataset.category;
      document.getElementById('editRemDate').value = btn.dataset.duedate;
      document.getElementById('editRemOdo').value = btn.dataset.dueodo;
      document.getElementById('editRemCost').value = btn.dataset.cost;
      document.getElementById('editRemNotes').value = btn.dataset.notes;
    });
  });
});
</script>
