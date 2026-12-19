<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../index.php?page=reminders');
}

$pdo = getPDO();
$action = $_POST['action'] ?? '';
$redirectPage = $_POST['redirect_page'] ?? 'reminders';
$allowedRedirects = ['dashboard', 'reminders'];
if (!in_array($redirectPage, $allowedRedirects, true)) {
    $redirectPage = 'reminders';
}

try {
    if ($action === 'create' || $action === 'update') {
        $vehicleId     = (int) ($_POST['vehicle_id'] ?? 0);
        $title         = trim((string) ($_POST['title'] ?? ''));
        $category      = trim((string) ($_POST['category'] ?? 'Servis Rutin'));
        $dueDate       = trim((string) ($_POST['due_date'] ?? ''));
        $dueOdometer   = trim((string) ($_POST['due_odometer'] ?? ''));
        $estimatedCost = max(0, (float) ($_POST['estimated_cost'] ?? 0));
        $notes         = trim((string) ($_POST['notes'] ?? ''));

        if (!in_array($category, service_categories(), true)) {
            $category = 'Servis Rutin';
        }

        if ($vehicleId <= 0 || $title === '' || ($dueDate === '' && $dueOdometer === '')) {
            set_flash('danger', 'Kendaraan, judul pengingat, serta minimal salah satu target (tanggal atau odometer) wajib diisi.');
            redirect_to("../index.php?page={$redirectPage}");
        }

        $dueDateVal = $dueDate !== '' ? $dueDate : null;
        $dueOdoVal  = $dueOdometer !== '' ? max(0, (int) $dueOdometer) : null;

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO reminders (vehicle_id, title, category, due_date, due_odometer, estimated_cost, notes)
                 VALUES (:vehicle_id, :title, :category, :due_date, :due_odometer, :estimated_cost, :notes)'
            );
            $stmt->execute([
                ':vehicle_id'     => $vehicleId,
                ':title'          => $title,
                ':category'       => $category,
                ':due_date'       => $dueDateVal,
                ':due_odometer'   => $dueOdoVal,
                ':estimated_cost' => $estimatedCost,
                ':notes'          => $notes !== '' ? $notes : null,
            ]);
            set_flash('success', 'Pengingat jadwal servis berhasil ditambahkan.');
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                set_flash('danger', 'ID pengingat tidak valid.');
                redirect_to("../index.php?page={$redirectPage}");
            }
            $stmt = $pdo->prepare(
                'UPDATE reminders
                 SET vehicle_id = :vehicle_id, title = :title, category = :category,
                     due_date = :due_date, due_odometer = :due_odometer,
                     estimated_cost = :estimated_cost, notes = :notes
                 WHERE id = :id'
            );
            $stmt->execute([
                ':vehicle_id'     => $vehicleId,
                ':title'          => $title,
                ':category'       => $category,
                ':due_date'       => $dueDateVal,
                ':due_odometer'   => $dueOdoVal,
                ':estimated_cost' => $estimatedCost,
                ':notes'          => $notes !== '' ? $notes : null,
                ':id'             => $id,
            ]);
            set_flash('success', 'Pengingat jadwal servis berhasil diperbarui.');
        }
    } elseif ($action === 'complete_to_service') {
        // Konversi reminder langsung menjadi entri riwayat servis
        $id          = (int) ($_POST['id'] ?? 0);
        $serviceDate = trim((string) ($_POST['service_date'] ?? date('Y-m-d')));
        $odometer    = max(0, (int) ($_POST['odometer'] ?? 0));
        $workshop    = trim((string) ($_POST['workshop'] ?? 'Bengkel Umum'));
        $cost        = max(0, (float) ($_POST['cost'] ?? 0));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($id <= 0) {
            set_flash('danger', 'ID pengingat tidak valid.');
            redirect_to("../index.php?page={$redirectPage}");
        }

        $pdo->beginTransaction();

        $remStmt = $pdo->prepare('SELECT * FROM reminders WHERE id = :id FOR UPDATE');
        $remStmt->execute([':id' => $id]);
        $reminder = $remStmt->fetch();

        if (!$reminder) {
            $pdo->rollBack();
            set_flash('danger', 'Pengingat tidak ditemukan.');
            redirect_to("../index.php?page={$redirectPage}");
        }

        $finalDesc = $description !== ''
            ? $description
            : ($reminder['title'] . (!empty($reminder['notes']) ? ' - ' . $reminder['notes'] : ''));

        // Masukkan ke riwayat servis
        $insertService = $pdo->prepare(
            'INSERT INTO services (vehicle_id, service_date, odometer, category, workshop, description, cost, status)
             VALUES (:vehicle_id, :service_date, :odometer, :category, :workshop, :description, :cost, :status)'
        );
        $insertService->execute([
            ':vehicle_id'   => $reminder['vehicle_id'],
            ':service_date' => $serviceDate !== '' ? $serviceDate : date('Y-m-d'),
            ':odometer'     => $odometer,
            ':category'     => $reminder['category'],
            ':workshop'     => $workshop !== '' ? $workshop : 'Bengkel Umum',
            ':description'  => $finalDesc,
            ':cost'         => $cost,
            ':status'       => 'Selesai',
        ]);

        // Tandai reminder selesai
        $updateRem = $pdo->prepare(
            'UPDATE reminders SET is_completed = 1, completed_at = NOW() WHERE id = :id'
        );
        $updateRem->execute([':id' => $id]);

        // Update odometer terakhir kendaraan
        if ($odometer > 0) {
            $updateVeh = $pdo->prepare(
                'UPDATE vehicles SET last_odometer = GREATEST(last_odometer, :odometer) WHERE id = :vehicle_id'
            );
            $updateVeh->execute([
                ':odometer'   => $odometer,
                ':vehicle_id' => $reminder['vehicle_id'],
            ]);
        }

        $pdo->commit();
        set_flash('success', "Pengingat \"{$reminder['title']}\" selesai dan otomatis dicatat ke Riwayat Servis!");
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('danger', 'ID pengingat tidak valid.');
            redirect_to("../index.php?page={$redirectPage}");
        }
        $stmt = $pdo->prepare('DELETE FROM reminders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Pengingat jadwal servis berhasil dihapus.');
    } else {
        set_flash('warning', 'Aksi pengingat tidak dikenali.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Terjadi kesalahan saat memproses pengingat: ' . $e->getMessage());
}

redirect_to("../index.php?page={$redirectPage}");
