<?php

require 'vendor/autoload.php';

// --- Gunakan komponen inti dan plugin kita ---
use Forger\Core\Router;
use Forger\Core\EventDispatcher;
use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable20250908;
use Forger\Plugins\User\Plugin as UserPlugin;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\User\Controllers\UserController;

echo "--- Memulai Milestone Test 4: Integrasi Sistem Inti ---\n\n";

// --- TAHAP 1: SIMULASI INISIALISASI CORE & DATABASE ---
echo "[SETUP] Menginisialisasi komponen inti (Router, EventDispatcher)...\n";
$router = new Router();
$dispatcher = new EventDispatcher();

echo "[SETUP] Menyiapkan database FILE dan menjalankan migrasi...\n";
// --- BARIS YANG DIPERBAIKI ---
// Menggunakan __DIR__ untuk memastikan path selalu benar relatif terhadap lokasi proyek.
$dbPath = __DIR__ . '/database/forger.db';
$pdo = (new SQLiteConnection(['path' => $dbPath]))->connect();
// ----------------------------

(new CreateUsersTable20250908($pdo))->up();

// Buat dependensi yang dibutuhkan oleh UserController
$userRepository = new UserRepository($pdo);
// Kita membuat instance controller secara manual untuk tes ini
$userController = new UserController($userRepository, $dispatcher);

// --- TAHAP 2: SIMULASI PEMUATAN PLUGIN ---
echo "[SETUP] Memuat Plugin 'User' dan mendaftarkan rute...\n";
$userPlugin = new UserPlugin();
$userPlugin->boot($router, $dispatcher); // Plugin mendaftarkan rutenya ke core router

// --- TES KRITERIA 1: RUTE BERHASIL TERDAFTAR ---
echo "\n--- Menguji Pendaftaran Rute ---\n";
// Simulasikan permintaan ke salah satu rute yang didaftarkan
$routeHandler = $router->match('GET', '/users');
if ($routeHandler && is_array($routeHandler) && $routeHandler[1] === 'index') {
    echo "[LULUS] Rute 'GET /users' berhasil terdaftar dan terpetakan ke UserController::index.\n";
} else {
    echo "[GAGAL] Rute 'GET /users' gagal didaftarkan.\n";
}

// --- TES KRITERIA 2: EVENT BERHASIL DIPANCARKAN ---
echo "\n--- Menguji Pemancaran Event saat Login ---\n";

// Buat listener sederhana untuk menangkap event
$dispatcher->listen('user.auth.success', function ($payload) {
    echo "[LISTENER] Event 'user.auth.success' diterima! Pengguna: " . $payload['user']['username'] . "\n";
});

// Buat pengguna untuk proses login
$userController->store('tester_event', 'event@test.com', 'passEvent123');
echo "[AKSI] Mencoba login dengan pengguna 'tester_event'...\n";

// Jalankan metode login yang seharusnya memancarkan event
$jwt = $userController->login('event@test.com', 'passEvent123');

if ($jwt) {
    echo "[LULUS] Login berhasil dan JWT diterima.\n";
} else {
    echo "[GAGAL] Login gagal.\n";
}

echo "\n--- Milestone Test 4 Selesai ---\n";