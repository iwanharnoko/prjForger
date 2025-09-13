<?php

require 'vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\RBAC\Database\Migrations\CreateRbacTables_20250909;
use Forger\Plugins\RBAC\RoleRepository;
use Forger\Plugins\RBAC\Middleware\RBACMiddleware;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\RBAC\Middleware\MockAuthService;

echo "--- Memulai Milestone Test 3 (Phase 3): Implementasi Middleware ---\n";

// Define the root path
define('ROOT_PATH', __DIR__);

// --- TAHAP PERSIAPAN (ARRANGE) ---
$pdo = (new SQLiteConnection(['path' => ':memory:']))->connect();
(new CreateRbacTables_20250909($pdo))->up();

$roleRepository = new RoleRepository($pdo);
$userRepository = new UserRepository($pdo);
$authService = new MockAuthService();
$middleware = new RBACMiddleware($roleRepository, $userRepository, $authService);

// Buat data uji: Peran Admin (ID:1) dan Member (ID:2)
$adminId = $roleRepository->save('Admin');
$memberId = $roleRepository->save('Member');

// Berikan izin 'user.delete' HANYA kepada Admin
$pdo->exec("INSERT INTO role_permissions (role_id, plugin_key, access_level) VALUES ($adminId, 'user', 'delete')");

echo "[SETUP] Data uji dibuat: Peran 'Admin' (ID:$adminId) memiliki izin 'user.delete', 'Member' (ID:$memberId) tidak.\n\n";

// --- TES SKENARIO 1: AKSES DIIZINKAN (ADMIN) ---
echo "--- Menguji Skenario 1: Admin mencoba mengakses fitur 'user.delete' ---\n";
try {
    // Simulasi: Middleware memeriksa pengguna Admin (ID 1) untuk izin 'user.delete'
    $middleware->handle($adminId, 'user', 'delete');
    echo "[LULUS] Middleware mengizinkan akses untuk Admin sesuai harapan.\n";
} catch (Exception $e) {
    echo "[GAGAL] Middleware seharusnya mengizinkan akses untuk Admin, tetapi malah memblokir.\n";
    exit;
}

// --- TES SKENARIO 2: AKSES DITOLAK (MEMBER) ---
echo "\n--- Menguji Skenario 2: Member mencoba mengakses fitur 'user.delete' ---\n";
try {
    // Simulasi: Middleware memeriksa pengguna Member (ID 2) untuk izin 'user.delete'
    $middleware->handle($memberId, 'user', 'delete');
    // Jika kode sampai di sini, berarti tes gagal karena tidak ada Exception.
    echo "[GAGAL] Middleware seharusnya memblokir akses untuk Member, tetapi malah mengizinkan.\n";
    exit;
} catch (Exception $e) {
    // Exception diharapkan terjadi di sini.
    if ($e->getMessage() === "Forbidden: You don't have the required permission.") {
        echo "[LULUS] Middleware memblokir akses untuk Member sesuai harapan.\n";
    } else {
        echo "[GAGAL] Middleware memblokir Member, tetapi dengan pesan error yang salah.\n";
        exit;
    }
}

echo "\n--- Milestone Test 3 (Phase 3) Selesai ---\n";