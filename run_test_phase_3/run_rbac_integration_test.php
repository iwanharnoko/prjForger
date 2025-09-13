<?php
require 'vendor/autoload.php';

// --- Gunakan semua komponen yang relevan ---
use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable_20250908;
use Forger\Plugins\RBAC\Database\Migrations\CreateRbacTables_20250909;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\RBAC\RoleRepository;
use Forger\Plugins\RBAC\Controllers\RoleController;
use Forger\Plugins\RBAC\Middleware\RBACMiddleware;
use Forger\Plugins\RBAC\Middleware\AuthServiceInterface;

echo "--- Memulai Milestone Test 4 (Phase 3): Integrasi Penuh ---\n";

// --- TAHAP PERSIAPAN (ARRANGE) ---

// 1. Mock/Simulasi AuthService
class MockAuthService implements AuthServiceInterface {
    private ?int $userId = null;
    public function setCurrentUserId(?int $userId) { $this->userId = $userId; }
    public function getCurrentUserId(): ?int { return $this->userId; }
}

// 2. Siapkan Database & Migrasi
$pdo = (new SQLiteConnection(['path' => __DIR__ . '/database/forger.db']))->connect();
$userMigration = new CreateUsersTable_20250908($pdo);
$rbacMigration = new CreateRbacTables_20250909($pdo);

// Terapkan Pola Teardown-Setup
echo "[SETUP] Membersihkan database...\n";
$rbacMigration->down();
$userMigration->down();
echo "[SETUP] Menyiapkan database...\n";
$userMigration->up();
$rbacMigration->up();

// 3. Inisialisasi semua komponen
$userRepository = new UserRepository($pdo);
$roleRepository = new RoleRepository($pdo);
$roleController = new RoleController($roleRepository);
$authService = new MockAuthService();
// Berikan 3 argumen yang dibutuhkan
$middleware = new RBACMiddleware($roleRepository, $userRepository, $authService);

// 4. Seeding Data
$adminRoleId = $roleController->store('Admin'); // ID: 1
$editorRoleId = $roleController->store('Editor'); // ID: 2
// Pastikan UserRepository::save bisa menerima role_id
$userRepository->save('admin_user', 'admin@test.com', 'pass', $adminRoleId); // User ID: 1
$userRepository->save('editor_user', 'editor@test.com', 'pass', $editorRoleId); // User ID: 2
$roleController->assignPermission($adminRoleId, 'user', 'delete');
$roleController->assignPermission($editorRoleId, 'user', 'read');

echo "[SETUP] Data uji dibuat: Admin(role:$adminRoleId) bisa 'user.delete', Editor(role:$editorRoleId) bisa 'user.read'.\n\n";

// --- FUNGSI UNTUK MENJALANKAN TES ---
function run_test($testName, $currentUser, $permission, $shouldSucceed) {
    global $authService, $middleware;
    echo "--- $testName ---\n";
    $authService->setCurrentUserId($currentUser); // Simulasikan login
    try {
        $middleware->handle($currentUser, $permission[0], $permission[1]);
        if ($shouldSucceed) {
            echo "[LULUS] Akses diizinkan sesuai harapan.\n";
        } else {
            echo "[GAGAL] Akses seharusnya ditolak, tapi malah diizinkan.\n";
        }
    } catch (Exception $e) {
        if (!$shouldSucceed && $e->getCode() === 403) {
            echo "[LULUS] Akses ditolak dengan benar (Forbidden).\n";
        } else {
            echo "[GAGAL] Terjadi error yang tidak diharapkan: " . $e->getMessage() . "\n";
        }
    }
}

// --- TES SKENARIO ---
$adminUserId = 1;
$editorUserId = 2;

run_test("Skenario 1: Editor mencoba membaca data pengguna", $editorUserId, ['user', 'read'], true);
run_test("Skenario 2: Editor mencoba menghapus pengguna", $editorUserId, ['user', 'delete'], false);
run_test("Skenario 3: Admin mencoba menghapus pengguna", $adminUserId, ['user', 'delete'], true);
run_test("Skenario 4: Admin mencoba membaca data pengguna (tidak punya izin)", $adminUserId, ['user', 'read'], false);

echo "\n--- Milestone Test 4 (Phase 3) Selesai ---\n";