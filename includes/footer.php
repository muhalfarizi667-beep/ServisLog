    </main>

    <footer class="px-4 py-3 border-top bg-white text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?= date('Y') ?> <strong>ServisLog (GarasiKu)</strong> &mdash; Personal Vehicle Maintenance Tracker</span>
      <span class="font-mono text-secondary" style="font-size:0.78rem;">Containerized PHP 8.2 &bull; MySQL 8.0</span>
    </footer>
  </div>
</div>

<!-- Modal Konfirmasi Hapus Universal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-danger">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus Data
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form id="deleteConfirmForm" method="POST" action="">
        <div class="modal-body">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="deleteItemId" value="">
          <input type="hidden" name="redirect_page" id="deleteRedirectPage" value="">
          <p id="deleteConfirmMessage" class="mb-0 text-secondary">Apakah Anda yakin ingin menghapus data ini?</p>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger rounded-3 px-4">
            <i class="bi bi-trash3 me-1"></i>Ya, Hapus
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Selesai & Catat Servis (Konversi Reminder ke Riwayat Servis) -->
<div class="modal fade" id="completeReminderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow rounded-4">
      <div class="modal-header bg-dark text-white rounded-top-4">
        <h5 class="modal-title fw-bold">
          <i class="bi bi-check2-circle text-warning me-2"></i>Selesai &amp; Catat Servis
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST" action="actions/reminder_action.php">
        <div class="modal-body">
          <input type="hidden" name="action" value="complete_to_service">
          <input type="hidden" name="id" id="completeRemId" value="">
          <input type="hidden" name="redirect_page" id="completeRemRedirect" value="reminders">

          <div class="p-3 rounded-3 bg-light border mb-3">
            <div class="small text-muted">Kendaraan</div>
            <div class="fw-bold text-dark" id="completeRemVehicle">-</div>
            <div class="small text-muted mt-2">Agenda Pengingat</div>
            <div class="fw-semibold text-primary" id="completeRemTitle">-</div>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Tanggal Servis</label>
              <input type="date" name="service_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Odometer Aktual (km)</label>
              <input type="number" name="odometer" id="completeRemOdometer" class="form-control" min="0" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Bengkel / Tempat Servis</label>
              <input type="text" name="workshop" class="form-control" placeholder="Contoh: AHASS / Auto2000" value="Bengkel Resmi" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Biaya Aktual (Rp)</label>
              <input type="number" name="cost" id="completeRemCost" class="form-control" min="0" step="1000" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Catatan Pekerjaan / Suku Cadang</label>
              <textarea name="description" id="completeRemDesc" class="form-control" rows="2" required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success rounded-3 px-4">
            <i class="bi bi-check-lg me-1"></i>Simpan ke Riwayat Servis
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap 5.3 JS & Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
