<?php

require 'vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
// --- TAMBAHKAN USE STATEMENT INI ---
use Forger\Core\EventDispatcher;
// ------------------------------------
use Forger\Plugins\User\Database\Migrations\CreateUsersTable20250908;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\User\Controllers\UserController;

echo "--- Memulai Milestone Test 3: Manajemen Pengguna (CRUD) ---\n\n";

// --- TAHAP PERSIAPAN (ARRANGE) ---
define('ROOT_PATH', __DIR__);
$pdo = (new SQLiteConnection(['path' => 'database/forger.db']))->connect();
$migration = new CreateUsersTable20250908($pdo);
$migration->down();
$migration->up();
    
$userRepository = new UserRepository($pdo);

// --- TAMBAHKAN INISIALISASI DISPATCHER ---
$dispatcher = new EventDispatcher();
// ------------------------------------------

// --- PERBARUI CARA MEMBUAT USER CONTROLLER ---
// Sekarang kita berikan DUA argumen: $userRepository dan $dispatcher
$userController = new UserController($userRepository, $dispatcher);
// --------------------------------------------

// Buat beberapa data awal untuk diuji
echo "[SETUP] Membuat data pengguna awal...\n";
$userId1 = $userController->store('budi', 'budi@test.com', 'pass123');
$userId2 = $userController->store('siti', 'siti@test.com', 'pass456');
echo "[SETUP] Pengguna 'budi' (ID: $userId1) dan 'siti' (ID: $userId2) dibuat.\n";

// --- SISA SKRIP TETAP SAMA ---

// --- TES 1: INDEX (Melihat Semua Pengguna) ---
echo "\n--- Menguji UserController::index() ---\n";
$users = $userController->index();
if (count($users) === 2) {
    echo "[LULUS] index() berhasil mengambil 2 pengguna.\n";
} else {
    echo "[GAGAL] index() seharusnya mengembalikan 2 pengguna, tetapi mendapat " . count($users) . ".\n";
}

// --- TES 2: SHOW (Melihat Satu Pengguna) ---
echo "\n--- Menguji UserController::show() ---\n";
$budi = $userController->show($userId1);
if ($budi && $budi['username'] === 'budi') {
    echo "[LULUS] show() berhasil menemukan pengguna 'budi'.\n";
} else {
    echo "[GAGAL] show() gagal menemukan atau data pengguna 'budi' tidak cocok.\n";
}

// --- TES 3: UPDATE (Memperbarui Pengguna) ---
echo "\n--- Menguji UserController::update() ---\n";
$updateResult = $userController->update($userId1, 'budi_hartono', 'budi.hartono@test.com');
$updatedBudi = $userController->show($userId1);
if ($updateResult && $updatedBudi['username'] === 'budi_hartono') {
    echo "[LULUS] update() berhasil mengubah username menjadi 'budi_hartono'.\n";
} else {
    echo "[GAGAL] update() gagal memperbarui data pengguna.\n";
}

// --- TES 4: DESTROY (Menghapus Pengguna) ---
echo "\n--- Menguji UserController::destroy() ---\n";
$deleteResult = $userController->destroy($userId2);
$remainingUsers = $userController->index();
$deletedSiti = $userController->show($userId2);
if ($deleteResult && count($remainingUsers) === 1 && !$deletedSiti) {
    echo "[LULUS] destroy() berhasil menghapus pengguna 'siti'.\n";
} else {
    echo "[GAGAL] destroy() gagal menghapus pengguna 'siti'.\n";
}

echo "\n--- Milestone Test 3 Selesai ---\n";