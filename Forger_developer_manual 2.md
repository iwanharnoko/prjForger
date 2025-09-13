### ## Tahapan Kerja & Milestone Test untuk Fase 2: Plugin "User"

#### **Tahap 1: Fondasi Plugin & Skema Database**
* **Aktivitas**:
    1.  Membuat struktur folder dasar untuk plugin "User" sesuai standar PSR-4.
    2.  Membuat file migrasi database untuk tabel `users` dengan semua kolom yang dibutuhkan (`id`, `username`, `email`, `password_hash`, `role_id`, `created_at`, `updated_at`).
    3.  Membuat *model* `User` yang merepresentasikan data dari tabel tersebut.
* **Milestone Test 1**:
    * **Tujuan**: Memastikan fondasi database sudah benar.
    * **Kriteria Lulus**: Skrip migrasi berhasil dijalankan untuk membuat tabel `users` dan juga berhasil di-*rollback* (dihapus) tanpa error.

---

#### **Tahap 2: Logika Inti - Registrasi & Autentikasi**
* **Aktivitas**:
    1.  Mengimplementasikan logika *hashing* dan verifikasi kata sandi.
    2.  Membangun fungsionalitas registrasi pengguna baru.
    3.  Mengimplementasikan logika login yang menghasilkan **JSON Web Token (JWT)** saat berhasil.
    4.  Membuat fungsionalitas logout (misalnya, dengan *block-listing token* jika diperlukan).
* **Milestone Test 2**:
    * **Tujuan**: Memvalidasi alur autentikasi *end-to-end*.
    * **Kriteria Lulus**:
        * Pengguna baru dapat mendaftar dengan sukses.
        * Pengguna yang terdaftar dapat login dan menerima JWT yang valid.
        * Upaya login dengan kredensial yang salah harus gagal dengan pesan error yang sesuai.

---

#### **Tahap 3: Manajemen Pengguna (CRUD)**
* **Aktivitas**:
    1.  Membuat *controller* `UserController` dengan metode yang mengikuti konvensi RESTful (`index`, `show`, `store`, `update`, `destroy`).
    2.  Membangun fungsionalitas untuk menampilkan daftar semua pengguna (`index`) dan detail satu pengguna (`show`).
    3.  Membangun fungsionalitas untuk memperbarui (`update`) dan menghapus (`destroy`) data pengguna.
* **Milestone Test 3**:
    * **Tujuan**: Memastikan semua operasi CRUD berfungsi seperti yang diharapkan.
    * **Kriteria Lulus**: Semua *endpoint* API untuk melihat, memperbarui, dan menghapus pengguna berfungsi dengan benar. Perlu diingat, pada tahap ini kita belum mengimplementasikan proteksi otorisasi; kita hanya memastikan logikanya berjalan.

---

#### **Tahap 4: Integrasi dengan Sistem Inti (Core)**
* **Aktivitas**:
    1.  Mendaftarkan semua *route* (endpoint) dari `UserController` ke `Router` inti secara dinamis dari dalam plugin.
    2.  Memastikan `UserController` memancarkan *event* `user.auth.success` melalui `EventDispatcher` setiap kali login berhasil.
    3.  Membuat *listener* sederhana (untuk tujuan pengujian) yang mendengarkan *event* tersebut dan mencatat log.
* **Milestone Test 4**:
    * **Tujuan**: Memastikan plugin terintegrasi penuh dan berkomunikasi dengan benar dengan sistem inti.
    * **Kriteria Lulus**:
        * Semua *endpoint* pengguna dapat diakses melalui URL yang benar.
        * Saat pengguna berhasil login, log dari *event listener* `user.auth.success` tercatat.


**Pembangunan Tahap 1: Fondasi Plugin & Skema Database**.

### \#\# 1. Kode Program

Sesuai dengan standar PSR-4 yang telah kita sepakati, kita perlu membuat struktur folder dan file yang benar terlebih dahulu.

#### **Struktur Folder & File Baru**

Pertama, buat struktur direktori berikut di dalam proyek Anda:

```
forger/
└── plugins/
    └── User/
        └── Database/
            └── Migrations/
                └── CreateUsersTable_20250908000000.php
```

  * **Penjelasan**:
      * `plugins/User/`: Direktori root untuk semua kode yang berkaitan dengan Plugin User.
      * `Database/Migrations/`: Lokasi standar untuk menyimpan semua file migrasi skema database plugin ini.
      * `CreateUsersTable_20250908.php`: File migrasi spesifik kita. Penambahan *timestamp* (YYYYMMDDHHMMSS) pada nama file adalah praktik terbaik untuk memastikan migrasi dijalankan dalam urutan yang benar.

#### **Isi File: `CreateUsersTable_20250908.php`**

Sekarang, isi file tersebut dengan kode PHP berikut:

```
<?php

namespace Forger\Plugins\User\Database\Migrations;

use PDO;

/**
 * Migration for creating the 'users' table.
 */
class CreateUsersTable_20250908
{
    /**
     * The database connection instance.
     * @var PDO
     */
    protected $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Run the migrations.
     * Creates the 'users' table.
     *
     * @return void
     */
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role_id INTEGER,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        ";
        $this->pdo->exec($sql);
        echo "Migration 'up' for 'users' table executed successfully.\n";
    }

    /**
     * Reverse the migrations.
     * Drops the 'users' table.
     *
     * @return void
     */
    public function down()
    {
        $sql = "DROP TABLE IF EXISTS users;";
        $this->pdo->exec($sql);
        echo "Migration 'down' for 'users' table executed successfully.\n";
    }
}
```

  * **Penjelasan Kode**:
      * **Namespace**: `Forger\Plugins\User\Database\Migrations` sesuai dengan struktur folder PSR-4.
      * **Constructor**: Menerima koneksi database (`PDO`) dari *Dependency Injection Container* kita, memastikan kelas ini tidak terikat pada cara koneksi dibuat.
      * **Method `up()`**: Berisi perintah SQL untuk **membuat** tabel `users`. Strukturnya sama persis dengan yang kita definisikan di `Forger_concept.md`, menggunakan tipe data yang sesuai untuk SQLite.
      * **Method `down()`**: Berisi perintah SQL untuk **menghapus** tabel `users`. Ini sangat penting untuk memungkinkan *rollback* dan merupakan kunci dari pengujian kita.

-----

### \#\# 2. Menjalankan Milestone Test 1

**Tujuan**: Memastikan skrip migrasi dapat membuat (`up`) dan menghapus (`down`) tabel `users` tanpa error.

Untuk menjalankan tes ini, kita tidak memerlukan *framework* yang rumit. Kita bisa membuat sebuah skrip PHP sederhana yang mem-bootstrap komponen inti aplikasi kita dan menjalankan migrasi secara manual.

#### **Langkah-langkah Eksekusi**

1.  **Buat Skrip Pengujian**: Buat sebuah file baru di direktori root proyek, misalnya `run_migration_test.php`.

2.  **Isi Skrip Pengujian**: Salin kode berikut ke dalam `run_migration_test.php`. Skrip ini akan menyimulasikan bagaimana aplikasi inti kita memuat dan menjalankan migrasi.

    ```
<?php

define('ROOT_PATH', __DIR__);

// Use Composer's autoloader
require_once __DIR__ . '/vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migration\CreateUsersTable20250908;

echo "--- Starting Milestone Test 1 ---\n";

try {
    // 1. Establish Database Connection (using our core component)
    $dbConnection = new SQLiteConnection(['path' => __DIR__ . '/database/forger.db']);
    $pdo = $dbConnection->connect();
    echo "Database connection successful.\n";

    // 2. Instantiate the Migration class
    $migration = new CreateUsersTable20250908($pdo);
    echo "Migration class instantiated.\n";

    // 3. Run the 'up' migration
    echo "\nRunning 'up' migration...\n";
    $migration->up();

    // 4. Run the 'down' migration (to test rollback)
    echo "\nRunning 'down' migration...\n";
    $migration->down();

    echo "\n--- Milestone Test 1 Completed Successfully ---\n";

} catch (Exception $e) {
    echo "\n--- ERROR DURING MIGRATION TEST ---\n";
    echo "Error: " . $e->getMessage() . "\n";
}
    ```

3.  **Jalankan dari Terminal**: Buka terminal Anda di direktori root proyek `Forger` dan jalankan perintah:

    ```
    php run_migration_test.php
    ```

#### **Kriteria Lulus ✅**

Anda tahu tes ini berhasil jika output di terminal Anda terlihat persis seperti ini, **tanpa ada pesan error dari PHP atau PDO**:

```
--- Starting Milestone Test 1 ---
Database connection successful.
Migration class instantiated.

Running 'up' migration...
Migration 'up' for 'users' table executed successfully.

Running 'down' migration...
Migration 'down' for 'users' table executed successfully.

--- Milestone Test 1 Completed Successfully ---
```

  * **Verifikasi Manual (Opsional)**: Untuk keyakinan 100%, Anda bisa memberi komentar pada baris `$migration->down();`, jalankan skrip, lalu gunakan *tool* seperti `DB Browser for SQLite` untuk membuka file `forger/database/forger.db` dan melihat bahwa tabel `users` memang telah dibuat. Setelah itu, hapus komentar, jalankan lagi, dan pastikan tabelnya hilang.

-----
Milestone Test 1 sudah selesai dengan sukses

Tentu, mari kita lanjutkan. Setelah fondasi database siap, sekarang saatnya membangun pilar pertama dari fungsionalitas aplikasi kita: **Registrasi & Autentikasi Pengguna**.

Ini adalah tahap yang krusial karena menyangkut keamanan dan data pengguna. Kita akan mengimplementasikan logika untuk mendaftarkan pengguna baru dengan kata sandi yang di-*hash* secara aman, dan proses login yang menghasilkan JSON Web Token (JWT) untuk sesi yang *stateless*.

-----

## \#\# 1. Persiapan: Instalasi Pustaka JWT

Untuk membuat JWT, kita akan menggunakan pustaka standar industri yang paling populer, yaitu `firebase/php-jwt`.

Jalankan perintah Composer berikut di terminal Anda, dari dalam direktori proyek:

```
composer require firebase/php-jwt
```

Ini akan mengunduh dan menginstal pustaka yang kita butuhkan untuk membuat dan mengelola token JWT.

-----

## \#\# 2. Kode Program

Kita akan membuat dua kelas baru: sebuah `UserRepository` untuk menangani semua interaksi dengan tabel `users`, dan `UserController` untuk logika aplikasi.

### **A. `UserRepository.php` (Lapisan Data)**

Kelas ini bertanggung jawab penuh untuk berkomunikasi dengan database. Ini adalah implementasi dari *Repository Pattern* yang memisahkan logika data dari logika bisnis, sesuai dengan prinsip *Single Responsibility*.

Buat file baru di `Plugins/User/UserRepository.php`:

```php
<?php

namespace Forger\Plugins\User;

use PDO;

class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Find a user by their email address.
     * @param string $email
     * @return array|false
     */
    public function findByEmail(string $email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Save a new user to the database.
     * @param string $username
     * @param string $email
     * @param string $passwordHash
     * @return int The ID of the newly created user.
     */
    public function save(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)"
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
        ]);
        return (int)$this->pdo->lastInsertId();
    }
}
```

### **B. `UserController.php` (Lapisan Logika)**

Kelas ini akan menggunakan `UserRepository` untuk menjalankan logika registrasi dan login.

Buat file baru di `Plugins/User/Controllers/UserController.php`:

```php
<?php

namespace Forger\Plugins\User\Controllers;

use Forger\Plugins\User\UserRepository;
use Firebase\JWT\JWT;

class UserController
{
    private UserRepository $userRepository;
    private string $jwtSecretKey = 'KUNCI_RAHASIA_ANDA_YANG_SANGAT_KUAT'; // Ganti ini di production!

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Register a new user.
     * @param string $username
     * @param string $email
     * @param string $password
     * @return int The new user's ID.
     */
    public function store(string $username, string $email, string $password): int
    {
        // Hash the password securely
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        
        return $this->userRepository->save($username, $email, $passwordHash);
    }

    /**
     * Authenticate a user and return a JWT on success.
     * @param string $email
     * @param string $password
     * @return string|false The JWT string or false on failure.
     */
    public function login(string $email, string $password)
    {
        $user = $this->userRepository->findByEmail($email);

        // Verify user exists and password is correct
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Generate JWT
        $issuedAt = time();
        $expirationTime = $issuedAt + 3600; // JWT valid for 1 hour
        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'iss' => 'forger-app', // Issuer
            'sub' => $user['id'],   // Subject (User ID)
            'username' => $user['username'],
        ];

        return JWT::encode($payload, $this->jwtSecretKey, 'HS256');
    }
}
```

-----

## \#\# 3. Menjalankan Milestone Test 2

Kita akan membuat skrip tes baru untuk memvalidasi alur registrasi dan login secara *end-to-end*.

Buat file baru di root proyek Anda bernama `run_auth_test.php`:

```php
<?php

require 'vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable_20250908;
use Forger\Plugins\User\UserRepository;
use Forger\Plugins\User\Controllers\UserController;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

echo "--- Starting Milestone Test 2 ---\n\n";

// --- ARRANGE ---
// 1. Setup in-memory database connection
$pdo = (new SQLiteConnection(['path' => ':memory:']))->connect();
echo "[SETUP] In-memory database connected.\n";

// 2. Run migration to create 'users' table
(new CreateUsersTable_20250908($pdo))->up();
echo "[SETUP] 'users' table migrated.\n";

// 3. Instantiate our classes
$userRepository = new UserRepository($pdo);
$userController = new UserController($userRepository);
$jwtSecretKey = 'KUNCI_RAHASIA_ANDA_YANG_SANGAT_KUAT'; // Harus sama dengan di UserController

// --- TEST REGISTRATION ---
echo "\n--- Testing User Registration ---\n";
$newUserId = $userController->store('iwantester', 'iwan@test.com', 'password123');
if ($newUserId > 0) {
    echo "[SUCCESS] User registered with ID: $newUserId\n";
} else {
    echo "[FAILURE] User registration failed.\n";
    exit;
}

// --- TEST LOGIN SUCCESS ---
echo "\n--- Testing Login (Success Case) ---\n";
$jwt = $userController->login('iwan@test.com', 'password123');
if ($jwt) {
    echo "[SUCCESS] Login successful. JWT received.\n";
    try {
        $decoded = JWT::decode($jwt, new Key($jwtSecretKey, 'HS256'));
        echo "[VERIFIED] JWT is valid. Payload:\n";
        print_r($decoded);
    } catch (Exception $e) {
        echo "[FAILURE] JWT validation failed: " . $e->getMessage() . "\n";
    }
} else {
    echo "[FAILURE] Login failed with correct credentials.\n";
}

// --- TEST LOGIN FAILURE ---
echo "\n--- Testing Login (Failure Case) ---\n";
$failedJwt = $userController->login('iwan@test.com', 'wrongpassword');
if (!$failedJwt) {
    echo "[SUCCESS] Login correctly failed with wrong credentials.\n";
} else {
    echo "[FAILURE] Login succeeded with wrong credentials.\n";
}

echo "\n--- Milestone Test 2 Completed ---\n";

```

Jalankan skrip tes dari terminal:

```sh
php run_auth_test.php
```

### **Kriteria Lulus ✅**

Tes dianggap berhasil jika output di terminal Anda menampilkan serangkaian pesan `[SUCCESS]` dan `[VERIFIED]`, dan diakhiri dengan `Milestone Test 2 Completed`. Anda juga akan melihat detail *payload* dari JWT yang berhasil di-decode.

Tentu, mari kita lanjutkan ke **Tahap 3**.

Setelah pilar autentikasi kita berdiri kokoh, sekarang saatnya membangun fungsionalitas penuh untuk mengelola pengguna. Tahap ini adalah tentang melengkapi siklus hidup data pengguna dengan mengimplementasikan operasi **CRUD (Create, Read, Update, Delete)**.

Kita akan memperluas `UserController` dan `UserRepository` untuk menangani semua aksi ini, sesuai dengan konvensi RESTful yang telah kita sepakati dalam basis pengetahuan.

### \#\# Analisis Arsitektur & Peran

1.  **Pemisahan Tanggung Jawab (SoC)**: Kita akan melanjutkan praktik pemisahan antara lapisan data dan lapisan logika. Semua *query* SQL baru (SELECT, UPDATE, DELETE) akan ditempatkan secara eksklusif di dalam `UserRepository`. `UserController` tidak akan pernah berisi kode SQL; ia hanya akan memanggil metode dari *repository*.
2.  **Konsistensi Konvensi**: Metode-metode di `UserController` akan dinamai sesuai standar RESTful (`index`, `show`, `update`, `destroy`) untuk memastikan prediktabilitas dan kemudahan integrasi dengan `Router` di tahap selanjutnya.
3.  **Fokus pada Logika**: Pada tahap ini, kita belum mengimplementasikan otorisasi (misalnya, hanya admin yang boleh menghapus pengguna). Fokus kita murni untuk memastikan logika CRUD berfungsi dengan benar. Lapisan keamanan otorisasi akan kita tambahkan nanti saat plugin RBAC sudah siap.

Mari kita mulai dengan memodifikasi lapisan data terlebih dahulu.

-----

### \#\# 1. Kode Program

Kita akan memodifikasi dua file yang sudah ada (`UserRepository.php` dan `UserController.php`) untuk menambahkan fungsionalitas baru.

#### **A. Memperbarui `UserRepository.php` (Lapisan Data)**

Buka file `forger/plugins/User/UserRepository.php` dan tambahkan metode-metode baru berikut untuk menangani operasi pembacaan, pembaruan, dan penghapusan data.

```php
<?php

namespace Forger\Plugins\User;

use PDO;

class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    
    // --- Metode dari Tahap 2 (Tidak Berubah) ---

    public function findByEmail(string $email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function save(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)"
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // --- METODE BARU UNTUK TAHAP 3 ---

    /**
     * Mengambil semua pengguna dari database.
     * @return array
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query("SELECT id, username, email, created_at FROM users");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mencari pengguna berdasarkan ID mereka.
     * @param int $id
     * @return array|false
     */
    public function findById(int $id)
    {
        $stmt = $this->pdo->prepare("SELECT id, username, email, created_at FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Memperbarui data pengguna.
     * @param int $id ID pengguna yang akan diupdate.
     * @param string $username Username baru.
     * @param string $email Email baru.
     * @return bool True jika berhasil, false jika gagal.
     */
    public function update(int $id, string $username, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET username = :username, email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id"
        );
        return $stmt->execute([
            ':id' => $id,
            ':username' => $username,
            ':email' => $email
        ]);
    }

    /**
     * Menghapus pengguna dari database.
     * @param int $id ID pengguna yang akan dihapus.
     * @return bool True jika berhasil, false jika gagal.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
```

#### **B. Memperbarui `UserController.php` (Lapisan Logika)**

Sekarang, buka `forger/plugins/User/Controllers/UserController.php` dan tambahkan metode-metode CRUD yang sesuai.

```php
<?php

namespace Forger\Plugins\User\Controllers;

use Forger\Plugins\User\UserRepository;
use Firebase\JWT\JWT;

class UserController
{
    private UserRepository $userRepository;
    private string $jwtSecretKey = 'KUNCI_RAHASIA_YANG_HARUS_DIAMBIL_DARI_CONFIG';

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    // --- Metode dari Tahap 2 (Tidak Berubah) ---
    
    public function store(string $username, string $email, string $password): int
    {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        return $this->userRepository->save($username, $email, $passwordHash);
    }

    public function login(string $email, string $password)
    {
        $user = $this->userRepository->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        $payload = [
            'iat'  => time(),
            'exp'  => time() + 3600,
            'iss'  => 'forger-app',
            'sub'  => $user['id'],
            'name' => $user['username'],
        ];
        return JWT::encode($payload, $this->jwtSecretKey, 'HS256');
    }

    // --- METODE BARU UNTUK TAHAP 3 ---

    /**
     * Menampilkan daftar semua resource (pengguna).
     * @return array
     */
    public function index(): array
    {
        return $this->userRepository->findAll();
    }

    /**
     * Menampilkan satu resource spesifik.
     * @param int $id
     * @return array|false
     */
    public function show(int $id)
    {
        return $this->userRepository->findById($id);
    }

    /**
     * Memperbarui resource spesifik di database.
     * @param int $id
     * @param string $username
     * @param string $email
     * @return bool
     */
    public function update(int $id, string $username, string $email): bool
    {
        return $this->userRepository->update($id, $username, $email);
    }

    /**
     * Menghapus resource spesifik.
     * @param int $id
     * @return bool
     */
    public function destroy(int $id): bool
    {
        return $this->userRepository->delete($id);
    }
}
```

-----

### \#\# 2. Menjalankan Milestone Test 3

Kita akan membuat skrip tes baru untuk memvalidasi keempat operasi CRUD ini secara berurutan.

**Tujuan**: Memastikan semua operasi (melihat daftar, melihat detail, memperbarui, dan menghapus) pengguna berfungsi dengan benar.

#### **Langkah-langkah Eksekusi**

1.  **Buat Skrip Pengujian**: Buat file baru di direktori root proyek bernama `run_crud_test.php`.

2.  **Isi Skrip**: Salin kode di bawah ini. Skrip ini akan membuat beberapa data awal, lalu menguji setiap fungsi CRUD satu per satu.

    ```php
    <?php

    require 'vendor/autoload.php';

    use Forger\Core\Database\SQLiteConnection;
    use Forger\Plugins\User\Database\Migrations\CreateUsersTable_20250908;
    use Forger\Plugins\User\UserRepository;
    use Forger\Plugins\User\Controllers\UserController;

    echo "--- Memulai Milestone Test 3: Manajemen Pengguna (CRUD) ---\n\n";

    // --- TAHAP PERSIAPAN (ARRANGE) ---
    $pdo = (new SQLiteConnection(['path' => ':memory:']))->connect();
    (new CreateUsersTable_20250908($pdo))->up();

    $userRepository = new UserRepository($pdo);
    $userController = new UserController($userRepository);

    // Buat beberapa data awal untuk diuji
    echo "[SETUP] Membuat data pengguna awal...\n";
    $userId1 = $userController->store('budi', 'budi@test.com', 'pass123');
    $userId2 = $userController->store('siti', 'siti@test.com', 'pass456');
    echo "[SETUP] Pengguna 'budi' (ID: $userId1) dan 'siti' (ID: $userId2) dibuat.\n";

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
    ```

3.  **Jalankan dari Terminal**:

    ```sh
    php run_crud_test.php
    ```

#### **Kriteria Lulus ✅**

Tes dianggap **berhasil** jika semua tahapan pengujian menampilkan pesan `[LULUS]` di terminal Anda, dari `index()` hingga `destroy()`.

-----

### \#\# Rekapitulasi & Langkah Berikutnya

Dengan selesainya tes ini, kita telah berhasil membangun fungsionalitas CRUD yang lengkap untuk Plugin User. Logika untuk mengelola data pengguna kini sudah solid dan teruji.

Langkah kita selanjutnya adalah **Tahap 4: Integrasi dengan Sistem Inti (Core)**. Di tahap tersebut, kita akan melakukan dua hal penting:

1.  Mendaftarkan semua *route* (endpoint) dari `UserController` ke `Router` inti.
2.  Memastikan `UserController` memancarkan *event* `user.auth.success` saat login berhasil.

Ini akan menjadi langkah pertama di mana plugin kita benar-benar "berbicara" dan terhubung dengan sistem inti Forger. Siap untuk melanjutkan?

Tentu, mari kita masuki tahap terakhir dan yang paling fundamental dari fase ini: **Integrasi dengan Sistem Inti**.

Pada tahap-tahap sebelumnya, kita telah membangun dan menguji Plugin User dalam sebuah lingkungan yang terisolasi. Sekarang, saatnya kita menyambungkan "kabel-kabelnya" ke mesin utama Forger. Ini adalah momen di mana plugin kita berhenti menjadi sekumpulan file dan berubah menjadi fitur yang hidup dan dapat diakses oleh aplikasi.

### \#\# Analisis Arsitektur: Jembatan Menuju Inti

Kita akan membangun dua jembatan utama dari plugin kita ke sistem inti:

1.  **Pendaftaran Rute Dinamis**: Plugin "User" akan secara proaktif memberitahu `Router` inti tentang semua *endpoint* (URL) yang bisa ditanganinya. Inti aplikasi tidak perlu tahu apa saja isi plugin "User"; plugin itu sendiri yang bertanggung jawab untuk mendaftarkan kemampuannya. Ini adalah kunci dari arsitektur *pluggable* kita.
2.  **Komunikasi Berbasis Peristiwa (*Event-Driven*)**: Saat sebuah aksi penting terjadi (seperti login), `UserController` tidak akan memanggil komponen lain secara langsung. Sebaliknya, ia akan "mengumumkan" sebuah peristiwa (`user.auth.success`) melalui `EventDispatcher`. Siapa pun yang tertarik dengan peristiwa ini (plugin lain, logger, dll.) dapat "mendengarkan" dan bereaksi. Ini menciptakan sistem yang sangat **decoupled** (tidak saling terikat erat) dan mudah dikembangkan di masa depan.

Mari kita wujudkan arsitektur ini dalam kode.

-----

### \#\# 1. Kode Program

Kita akan membuat satu file baru yang berfungsi sebagai titik masuk (*entry point*) plugin dan memodifikasi `UserController` kita.

#### **A. Titik Masuk Plugin: `Plugin.php`**

Setiap plugin dalam ekosistem Forger harus memiliki file `Plugin.php` yang akan dieksekusi oleh `PluginLoader` inti. File ini bertanggung jawab untuk semua proses inisialisasi dan pendaftaran.

  * **Lokasi File Baru**: `forger/plugins/User/Plugin.php`

<!-- end list -->

```php
<?php

namespace Forger\Plugins\User;

use Forger\Core\Router;
use Forger\Core\EventDispatcher;
use Forger\Plugins\User\Controllers\UserController;
use Forger\Plugins\User\UserRepository;

/**
 * Kelas entri utama untuk Plugin User.
 * Bertanggung jawab untuk mendaftarkan semua layanan, rute, dan event listener.
 */
class Plugin
{
    /**
     * Metode boot akan dipanggil oleh PluginLoader inti.
     *
     * @param Router $router Instance Router dari core.
     * @param EventDispatcher $dispatcher Instance EventDispatcher dari core.
     */
    public function boot(Router $router, EventDispatcher $dispatcher)
    {
        // 1. Daftarkan Rute (Endpoints) ke Router Inti
        // Kita memetakan setiap URL & Metode HTTP ke metode yang sesuai di UserController.
        
        // Rute untuk Autentikasi
        // Catatan: Ini adalah contoh, kita akan menyimulasikannya di tes.
        // $router->add('POST', '/login', [UserController::class, 'login']); 
        
        // Rute untuk CRUD Pengguna
        $router->add('GET', '/users', [UserController::class, 'index']);
        $router->add('GET', '/users/{id}', [UserController::class, 'show']);
        $router->add('POST', '/users', [UserController::class, 'store']);
        $router->add('PUT', '/users/{id}', [UserController::class, 'update']);
        $router->add('DELETE', '/users/{id}', [UserController::class, 'destroy']);
    }
}
```

#### **B. Memodifikasi `UserController.php`**

Kita perlu memodifikasi `UserController` agar ia menerima `EventDispatcher` dan menggunakannya saat proses login.

  * **Lokasi File**: `forger/plugins/User/Controllers/UserController.php`

<!-- end list -->

```php
<?php

namespace Forger\Plugins\User\Controllers;

use Forger\Plugins\User\UserRepository;
use Forger\Core\EventDispatcher; // <-- TAMBAHKAN USE STATEMENT
use Firebase\JWT\JWT;

class UserController
{
    private UserRepository $userRepository;
    private EventDispatcher $eventDispatcher; // <-- TAMBAHKAN PROPERTI BARU
    private string $jwtSecretKey = 'KUNCI_RAHASIA_YANG_HARUS_DIAMBIL_DARI_CONFIG';

    // Perbarui Constructor untuk menerima EventDispatcher
    public function __construct(UserRepository $userRepository, EventDispatcher $eventDispatcher)
    {
        $this->userRepository = $userRepository;
        $this->eventDispatcher = $eventDispatcher; // <-- SIMPAN DEPENDENCY
    }

    // ... (metode store, index, show, update, destroy tidak berubah) ...
    public function store(string $username, string $email, string $password): int { /* ... */ }
    public function index(): array { /* ... */ }
    public function show(int $id) { /* ... */ }
    public function update(int $id, string $username, string $email): bool { /* ... */ }
    public function destroy(int $id): bool { /* ... */ }

    /**
     * Mengautentikasi pengguna dan mengembalikan JWT jika berhasil.
     */
    public function login(string $email, string $password)
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // --- BAGIAN BARU: MEMANCARKAN EVENT ---
        // Umumkan ke seluruh sistem bahwa autentikasi berhasil.
        // Kirim data pengguna sebagai payload event.
        $this->eventDispatcher->dispatch('user.auth.success', ['user' => $user]);
        // ------------------------------------

        $payload = [
            'iat'  => time(), 'exp'  => time() + 3600,
            'iss'  => 'forger-app', 'sub'  => $user['id'],
            'name' => $user['username'],
        ];

        return JWT::encode($payload, $this->jwtSecretKey, 'HS256');
    }
}
```

-----

### \#\# 2. Menjalankan Milestone Test 4

Untuk pengujian ini, kita akan membuat skrip yang menyimulasikan bagaimana aplikasi inti (`core`) memuat dan berinteraksi dengan plugin kita.

**Tujuan**: Memvalidasi dua hal: (1) Rute dari plugin berhasil terdaftar di `Router` inti, dan (2) *Event* `user.auth.success` berhasil dipancarkan dan ditangkap oleh *listener* saat login.

#### **Langkah-langkah Eksekusi**

1.  **Buat Skrip Pengujian**: Buat file baru di direktori root bernama `run_integration_test.php`.

2.  **Isi Skrip**: Salin kode di bawah. Skrip ini akan menyimulasikan seluruh alur: inisialisasi *core*, pemuatan plugin, dan eksekusi.

    ```php
    <?php

    require 'vendor/autoload.php';

    // --- Gunakan komponen inti dan plugin kita ---
    use Forger\Core\Router;
    use Forger\Core\EventDispatcher;
    use Forger\Core\Database\SQLiteConnection;
    use Forger\Plugins\User\Database\Migrations\CreateUsersTable_20250908;
    use Forger\Plugins\User\Plugin as UserPlugin;
    use Forger\Plugins\User\UserRepository;
    use Forger\Plugins\User\Controllers\UserController;

    echo "--- Memulai Milestone Test 4: Integrasi Sistem Inti ---\n\n";

    // --- TAHAP 1: SIMULASI INISIALISASI CORE & DATABASE ---
    echo "[SETUP] Menginisialisasi komponen inti (Router, EventDispatcher)...\n";
    $router = new Router();
    $dispatcher = new EventDispatcher();

    echo "[SETUP] Menyiapkan database in-memory dan menjalankan migrasi...\n";
    $pdo = (new SQLiteConnection(['path' => ':memory:']))->connect();
    (new CreateUsersTable_20250908($pdo))->up();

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
    ```

3.  **Jalankan dari Terminal**:

    ```sh
    php run_integration_test.php
    ```

#### **Kriteria Lulus ✅**

Tes dianggap **berhasil** jika output di terminal Anda mengandung dua pesan kunci:

1.  Pesan `[LULUS] Rute 'GET /users' berhasil terdaftar...` yang membuktikan `Router` mengenali *endpoint* dari plugin.
2.  Pesan dari *listener* `[LISTENER] Event 'user.auth.success' diterima!...` yang membuktikan bahwa `EventDispatcher` berhasil menangkap pengumuman dari `UserController`.

-----

### \#\# Kesimpulan Fase 2

Selamat\! Dengan selesainya Milestone Test 4, kita telah berhasil membangun dan **mengintegrasikan sepenuhnya** fungsionalitas dasar Plugin User. Kita telah melalui perjalanan dari skema database, logika inti, CRUD, hingga menyambungkannya secara elegan dengan sistem inti.

Plugin "User" kita sekarang siap untuk digunakan oleh komponen lain dan diekspos ke dunia luar.
