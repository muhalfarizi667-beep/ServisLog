<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../index.php?page=vehicles');
}

$pdo = getPDO();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create' || $action === 'update') {
        $name         = trim((string) ($_POST['name'] ?? ''));
        $type         = ($_POST['type'] ?? '') === 'Mobil' ? 'Mobil' : 'Motor';
        $plateNumber  = strtoupper(trim((string) ($_POST['plate_number'] ?? '')));
        $year         = (int) ($_POST['year'] ?? date('Y'));
        $lastOdometer = max(0, (int) ($_POST['last_odometer'] ?? 0));
        $color        = trim((string) ($_POST['color'] ?? ''));
        $iconStyle    = trim((string) ($_POST['icon_style'] ?? ''));
        $notes        = trim((string) ($_POST['notes'] ?? ''));

        $validIcons = array_keys(vehicle_icons());
        if (!in_array($iconStyle, $validIcons, true)) {
            $iconStyle = $type === 'Mobil' ? 'bi-car-front-fill' : 'bi-scooter';
        }

        if ($name === '' || $plateNumber === '' || $color === '') {
            set_flash('danger', 'Nama kendaraan, nomor polisi, dan warna wajib diisi.');
            redirect_to('../index.php?page=vehicles');
        }

        if ($year < 1950 || $year > ((int) date('Y') + 1)) {
            set_flash('danger', 'Tahun pembuatan kendaraan tidak valid.');
            redirect_to('../index.php?page=vehicles');
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (name, type, plate_number, year, last_odometer, color, icon_style, notes)
                 VALUES (:name, :type, :plate_number, :year, :last_odometer, :color, :icon_style, :notes)'
            );
            $stmt->execute([
                ':name'          => $name,
                ':type'          => $type,
                ':plate_number'  => $plateNumber,
                ':year'          => $year,
                ':last_odometer' => $lastOdometer,
                ':color'         => $color,
                ':icon_style'    => $iconStyle,
                ':notes'         => $notes !== '' ? $notes : null,
            ]);
            set_flash('success', "Kendaraan \"{$name}\" berhasil ditambahkan ke garasi.");
        } else {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                set_flash('danger', 'ID kendaraan tidak valid.');
                redirect_to('../index.php?page=vehicles');
            }
            $stmt = $pdo->prepare(
                'UPDATE vehicles
                 SET name = :name, type = :type, plate_number = :plate_number, year = :year,
                     last_odometer = :last_odometer, color = :color, icon_style = :icon_style, notes = :notes
                 WHERE id = :id'
            );
            $stmt->execute([
                ':name'          => $name,
                ':type'          => $type,
                ':plate_number'  => $plateNumber,
                ':year'          => $year,
                ':last_odometer' => $lastOdometer,
                ':color'         => $color,
                ':icon_style'    => $iconStyle,
                ':notes'         => $notes !== '' ? $notes : null,
                ':id'            => $id,
            ]);
            set_flash('success', "Data kendaraan \"{$name}\" berhasil diperbarui.");
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('danger', 'ID kendaraan tidak valid.');
            redirect_to('../index.php?page=vehicles');
        }
        $stmt = $pdo->prepare('DELETE FROM vehicles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Kendaraan beserta riwayat servis terkait berhasil dihapus.');
    } else {
        set_flash('warning', 'Aksi kendaraan tidak dikenali.');
    }
} catch (PDOException $e) {
    if ((int) $e->getCode() === 23000) {
        set_flash('danger', 'Nomor polisi sudah terdaftar pada kendaraan lain.');
    } else {
        set_flash('danger', 'Terjadi kesalahan database: ' . $e->getMessage());
    }
}

redirect_to('../index.php?page=vehicles');
