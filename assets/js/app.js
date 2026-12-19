/**
 * ServisLog (GarasiKu) - Interaksi Frontend
 */
document.addEventListener('DOMContentLoaded', () => {
  // Auto-dismiss alert toast setelah 5 detik
  const autoAlerts = document.querySelectorAll('.auto-dismiss-alert');
  autoAlerts.forEach((alertEl) => {
    setTimeout(() => {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
      bsAlert.close();
    }, 5000);
  });

  // Handler Modal Konfirmasi Hapus Universal
  const deleteModal = document.getElementById('deleteConfirmModal');
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', (event) => {
      const button = event.relatedTarget;
      if (!button) return;

      const actionUrl = button.getAttribute('data-action');
      const itemId = button.getAttribute('data-id');
      const itemName = button.getAttribute('data-name') || 'item ini';
      const redirectPage = button.getAttribute('data-redirect') || '';

      const form = deleteModal.querySelector('#deleteConfirmForm');
      const idInput = deleteModal.querySelector('#deleteItemId');
      const redirectInput = deleteModal.querySelector('#deleteRedirectPage');
      const messageEl = deleteModal.querySelector('#deleteConfirmMessage');

      if (form && actionUrl) form.setAttribute('action', actionUrl);
      if (idInput) idInput.value = itemId || '';
      if (redirectInput) redirectInput.value = redirectPage;
      if (messageEl) {
        messageEl.innerHTML = `Apakah Anda yakin ingin menghapus <strong>${escapeHtml(itemName)}</strong>? Tindakan ini tidak dapat dibatalkan.`;
      }
    });
  }

  // Handler Modal Selesai & Catat Servis (dari Reminder)
  const completeModal = document.getElementById('completeReminderModal');
  if (completeModal) {
    completeModal.addEventListener('show.bs.modal', (event) => {
      const button = event.relatedTarget;
      if (!button) return;

      document.getElementById('completeRemId').value = button.getAttribute('data-id') || '';
      document.getElementById('completeRemTitle').textContent = button.getAttribute('data-title') || '';
      document.getElementById('completeRemVehicle').textContent = button.getAttribute('data-vehicle') || '';
      document.getElementById('completeRemOdometer').value = button.getAttribute('data-odometer') || '0';
      document.getElementById('completeRemCost').value = button.getAttribute('data-cost') || '0';
      document.getElementById('completeRemDesc').value = button.getAttribute('data-title') || '';
      document.getElementById('completeRemRedirect').value = button.getAttribute('data-redirect') || 'reminders';
    });
  }
});

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}
