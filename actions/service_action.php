<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../index.php?page=services');
}

$pdo = getPDO();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create' || $action === 'update') {
        $vehicleId   = (int) ($_POST['vehicle_id'] ?? 0);
        $serviceDate = trim((string) ($_POST['service_date'] ?? ''));
        $odometer    = max(0, (int) ($_POST['odometer'] ?? 0));
        $category    = trim((string) ($_POST['category'] ?? 'Servis Rutin'));
        $workshop    = trim((string) ($_POST['workshop'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $cost        = max(0, (float) ($_POST['cost'] ?? 0));
        $status      = ($_POST['status'] ?? '') === 'Sedang Dikerjakan' ? 'Sedang Dikerjakan' : 'Selesai';

        if (!in_array($category, service_categories(), true)) {
            $category = 'Lainnya';
        }

        if ($vehicleId <= 0 || $serviceDate === '' || $workshop === '' || $description === '') {
            set_flash('danger', 'Kendaraan, tanggal servis, bengkel, dan deskripsi pekerjaan wajib diisi.');
            redirect_to('../index.php?page=services');
        }

        $pdo->beginTransaction();

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO services (vehicle_id, service_date, odometer, category, workshop, description, cost, status)
                 VALUES (:vehicle_id, :service_date, :odometer, :category, :workshop, :description, :cost, :status)'
            );
            $stmt->execute([
                ':vehicle_id'   => $vehicleId,
                ':service_date' => $serviceDate,
                ':odometer'     => $odometer,
                ':category'     => $category,
                ':workshop'     => $workshop,
                ':description'  => $description,
                ':cost'         => $cost,
                ':status'       => $status,
            ]);
            set_flash('success', 'Catatan servis baru berhasil disimpan.');
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $pdo->rollBack();
                set_flash('danger', 'ID riwayat servis tidak valid.');
                redirect_to('../index.php?page=services');
            }
            $stmt = $pdo->prepare(
                'UPDATE services
                 SET vehicle_id = :vehicle_id, service_date = :service_date, odometer = :odometer,
                     category = :category, workshop = :workshop, description = :description,
                     cost = :cost, status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':vehicle_id'   => $vehicleId,
                ':service_date' => $serviceDate,
                ':odometer'     => $odometer,
                ':category'     => $category,
                ':workshop'     => $workshop,
                ':description'  => $description,
                ':cost'         => $cost,
                ':status'       => $status,
                ':id'           => $id,
            ]);
            set_flash('success', 'Catatan servis berhasil diperbarui.');
        }

        // Sinkronkan odometer terakhir kendaraan jika odometer servis lebih tinggi
        $syncStmt = $pdo->prepare(
            'UPDATE vehicles SET last_odometer = GREATEST(last_odometer, :odometer) WHERE id = :vehicle_id'
        );
        $syncStmt->execute([
            ':odometer'   => $odometer,
            ':vehicle_id' => $vehicleId,
        ]);

        $pdo->commit();
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('danger', 'ID riwayat servis tidak valid.');
            redirect_to('../index.php?page=services');
        }
        $stmt = $pdo->prepare('DELETE FROM services WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Catatan servis berhasil dihapus.');
    } else {
        set_flash('warning', 'Aksi servis tidak dikenali.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal memproses data servis: ' . $e->getMessage());
}

redirect_to('../index.php?page=services');
