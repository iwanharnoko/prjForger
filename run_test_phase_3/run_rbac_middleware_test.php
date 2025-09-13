<?php

require 'vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\RBAC\Database\Migrations\CreateRbacTables_20250909;
use Forger\Plugins\RBAC\RoleRepository;
use Forger\Plugins\RBAC\Middleware\RBACMiddleware;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\RBAC\Middleware\MockAuthService;

echo "--- Memulai Milestone Test 3 (Phase 3): Implementasi Middleware ---\n";

// --- TAHAP PERSIAPAN (ARRANGE) ---

// 1. Koneksi ke database file
$pdo = (new SQLiteConnection(['path' => __DIR__ . '/database/forger.db']))->connect();

// 2. Inisialisasi migrasi
$migration = new CreateRbacTables_20250909($pdo);

// 3. Terapkan pola Teardown-Setup
echo "[SETUP] Membersihkan database (menjalankan migrasi 'down')...\n";
$migration->down(); // <-- HAPUS tabel lama dari eksekusi sebelumnya

echo "[SETUP] Menyiapkan database (menjalankan migrasi 'up')...\n";
$migration->up();   // <-- BUAT ULANG tabel yang bersih dan kosong

// Dari sini, sisa skrip berjalan seperti biasa
$roleRepository = new RoleRepository($pdo);
$userRepository = new UserRepository($pdo);
$authService = new MockAuthService();
$middleware = new RBACMiddleware($roleRepository, $userRepository, $authService);

// Buat data uji
$adminId = $roleRepository->save('Admin');
$memberId = $roleRepository->save('Member');
$pdo->exec("INSERT INTO role_permissions (role_id, plugin_key, access_level) VALUES ($adminId, 'user', 'delete')");
echo "[SETUP] Data uji dibuat.\n\n";

// --- TES SKENARIO 1: AKSES DIIZINKAN (ADMIN) ---
echo "--- Menguji Skenario 1: Admin mencoba mengakses fitur 'user.delete' ---\n";
try {
    $middleware->handle($adminId, 'user', 'delete');
    echo "[LULUS] Middleware mengizinkan akses untuk Admin sesuai harapan.\n";
} catch (Exception $e) {
    echo "[GAGAL] Middleware seharusnya mengizinkan akses untuk Admin.\n";
    exit;
}

// --- TES SKENARIO 2: AKSES DITOLAK (MEMBER) ---
echo "\n--- Menguji Skenario 2: Member mencoba mengakses fitur 'user.delete' ---\n";
try {
    $middleware->handle($memberId, 'user', 'delete');
    echo "[GAGAL] Middleware seharusnya memblokir akses untuk Member.\n";
    exit;
} catch (Exception $e) {
    echo "[LULUS] Middleware memblokir akses untuk Member sesuai harapan.\n";
}

echo "\n--- Milestone Test 3 (Phase 3) Selesai ---\n";