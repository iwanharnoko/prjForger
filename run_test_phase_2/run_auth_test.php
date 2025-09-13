<?php

require 'vendor/autoload.php';

// Definisikan ROOT_PATH untuk konsistensi dengan aplikasi utama
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__)); // Asumsi skrip tes ada di dalam direktori 'forger'
}

// Menggunakan namespace sesuai struktur PSR-4
use Forger\Core\Config;
use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable20250908;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\User\Controllers\UserController;
use Forger\Core\EventDispatcher;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

echo "--- Memulai Milestone Test 2: Registrasi & Autentikasi ---\n\n";

// --- TAHAP PERSIAPAN (ARRANGE) ---
// 1. Inisialisasi Config
$config = new Config(__DIR__ . '/config/config.json');
echo "[SETUP] Konfigurasi berhasil dimuat.\n";

// 2. Gunakan koneksi database :memory: untuk isolasi tes
$pdo = (new SQLiteConnection(['path' => __DIR__ . '/database/forger.db']))->connect();
echo "[SETUP] Koneksi database 'forger.db' berhasil dibuat.\n";

// 3. Jalankan migrasi untuk membuat tabel 'users'
(new CreateUsersTable20250908($pdo))->up();
echo "[SETUP] Migrasi tabel 'users' berhasil dijalankan.\n";

// 4. Inisialisasi komponen yang akan diuji
$userRepository = new UserRepository($pdo);
$eventDispatcher = new EventDispatcher();
$userController = new UserController($userRepository, $eventDispatcher);
$jwtSecretKey = 'KUNCI_RAHASIA_YANG_HARUS_DIAMBIL_DARI_CONFIG';

// --- TES 1: REGISTRASI PENGGUNA BARU ---
echo "\n--- Menguji Fungsionalitas Registrasi ---\n";
$newUserId = $userController->store('arkitekforger', 'arsitek@forger.dev', 'passwordKuat123!');
if ($newUserId > 0) {
    echo "[LULUS] Pengguna berhasil didaftarkan dengan ID: $newUserId\n";
} else {
    echo "[GAGAL] Registrasi pengguna gagal.\n";
    exit;
}

// --- TES 2: LOGIN DENGAN KREDENSIAL BENAR ---
echo "\n--- Menguji Skenario Login Sukses ---\n";
$jwt = $userController->login('arsitek@forger.dev', 'passwordKuat123!');
if ($jwt) {
    echo "[LULUS] Login berhasil. JWT berhasil diterima.\n";
    try {
        $decoded = JWT::decode($jwt, new Key($jwtSecretKey, 'HS256'));
        echo "[VERIFIKASI] JWT valid. Payload:\n";
        print_r((array)$decoded);
    } catch (Exception $e) {
        echo "[GAGAL] Validasi JWT gagal: " . $e->getMessage() . "\n";
    }
} else {
    echo "[GAGAL] Login gagal padahal kredensial sudah benar.\n";
}

// --- TES 3: LOGIN DENGAN KREDENSIAL SALAH ---
echo "\n--- Menguji Skenario Login Gagal ---\n";
$failedJwt = $userController->login('arsitek@forger.dev', 'passwordSalah');
if (!$failedJwt) {
    echo "[LULUS] Login berhasil digagalkan dengan kredensial yang salah, sesuai ekspektasi.\n";
} else {
    echo "[GAGAL] Login justru berhasil dengan kredensial yang salah.\n";
}

echo "\n--- Milestone Test 2 Selesai ---\n";