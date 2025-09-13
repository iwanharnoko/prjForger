<?php

require 'vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\RBAC\Database\Migrations\CreateRbacTables_20250909;
use Forger\Plugins\RBAC\RoleRepository;
use Forger\Plugins\RBAC\Controllers\RoleController;

echo "--- Memulai Milestone Test 2 (Phase 3): Manajemen Peran (CRUD) ---\n\n";

// Define the root path
define('ROOT_PATH', __DIR__);

// --- TAHAP PERSIAPAN (ARRANGE) ---
$pdo = (new SQLiteConnection(['path' => 'database/forger.db']))->connect();
(new CreateRbacTables_20250909($pdo))->up(); // Gunakan nama file migrasi yang Anda buat

$roleRepository = new RoleRepository($pdo);
$roleController = new RoleController($roleRepository);

// --- TES 1: STORE (Membuat Peran) ---
echo "--- Menguji RoleController::store() ---\n";
$adminId = $roleController->store('Admin');
$memberId = $roleController->store('Member');
if ($adminId > 0 && $memberId > 0) {
    echo "[LULUS] store() berhasil membuat peran 'Admin' (ID: $adminId) dan 'Member' (ID: $memberId).\n";
} else {
    echo "[GAGAL] store() gagal membuat peran.\n"; exit;
}

// --- TES 2: INDEX (Melihat Semua Peran) ---
echo "\n--- Menguji RoleController::index() ---\n";
$roles = $roleController->index();
if (count($roles) === 2) {
    echo "[LULUS] index() berhasil mengambil 2 peran.\n";
} else {
    echo "[GAGAL] index() seharusnya mengembalikan 2 peran, tetapi mendapat " . count($roles) . ".\n"; exit;
}

// --- TES 3: SHOW (Melihat Satu Peran) ---
echo "\n--- Menguji RoleController::show() ---\n";
$adminRole = $roleController->show($adminId);
if ($adminRole && $adminRole['name'] === 'Admin') {
    echo "[LULUS] show() berhasil menemukan peran 'Admin'.\n";
} else {
    echo "[GAGAL] show() gagal menemukan atau data peran 'Admin' tidak cocok.\n"; exit;
}

// --- TES 4: UPDATE (Memperbarui Peran) ---
echo "\n--- Menguji RoleController::update() ---\n";
$updateResult = $roleController->update($adminId, 'Administrator');
$updatedAdmin = $roleController->show($adminId);
if ($updateResult && $updatedAdmin['name'] === 'Administrator') {
    echo "[LULUS] update() berhasil mengubah nama peran menjadi 'Administrator'.\n";
} else {
    echo "[GAGAL] update() gagal memperbarui data peran.\n"; exit;
}

// --- TES 5: DESTROY (Menghapus Peran) ---
echo "\n--- Menguji RoleController::destroy() ---\n";
$deleteResult = $roleController->destroy($memberId);
$remainingRoles = $roleController->index();
$deletedMember = $roleController->show($memberId);
if ($deleteResult && count($remainingRoles) === 1 && !$deletedMember) {
    echo "[LULUS] destroy() berhasil menghapus peran 'Member'.\n";
} else {
    echo "[GAGAL] destroy() gagal menghapus peran 'Member'.\n"; exit;
}

echo "\n--- Milestone Test 2 (Phase 3) Selesai ---\n";