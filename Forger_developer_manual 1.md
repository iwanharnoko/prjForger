Berikut adalah panduan developer manual yang rinci untuk membangun dan menguji setiap komponen dalam Fase 1 Proyek Forger.

Setiap langkah akan mencakup **Aksi** yang harus dilakukan, **Kode** yang perlu ditulis, dan **Milestone Test** untuk memvalidasi hasilnya.

-----

## Prasyarat

Pastikan Anda memiliki **PHP** (versi 8.0 atau lebih baru) dan **Composer** terinstal di sistem Anda.

-----

## Langkah 1: Inisialisasi Proyek & DI Container

Tujuan dari langkah ini adalah untuk menyiapkan struktur proyek, menginstal *Dependency Injection (DI) Container*, dan memastikan *autoloader* berfungsi.

### Aksi

1.  Buat direktori root proyek bernama `forger/`.
2.  Di dalam `forger/`, buat struktur folder awal: `core/`, `config/`, dan `public/`.
3.  Buka terminal di dalam direktori `forger/` dan jalankan `composer require php-di/php-di` untuk menginstal DI container. Perintah ini akan otomatis membuat file `composer.json`, `composer.lock`, dan folder `vendor/`.
4.  Buka file `composer.json` yang baru dibuat dan tambahkan blok `autoload` PSR-4.
5.  Buat file titik masuk (entry point) aplikasi di `public/index.php`.

### Kode

**`forger/composer.json`**

```json
{
    "require": {
        "php-di/php-di": "^7.0"
    },
    "autoload": {
        "psr-4": {
            "Forger\\Core\\": "core/",
            "Forger\\Plugins\\": "plugins/"
        }
    }
}
```

*Setelah mengedit, jalankan `composer dump-autoload` di terminal.*

**`forger/public/index.php`** (Versi Awal)

```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use DI\ContainerBuilder;

$containerBuilder = new ContainerBuilder();
$container = $containerBuilder->build();

echo "<h1>Forger Project: Fase 1</h1>";
echo "<p>DI Container (PHP-DI) berhasil diinisialisasi.</p>";
```

### Milestone Test 1: Validasi Inisialisasi

  - **Cara Tes**: Buka terminal di folder `forger/`, jalankan server PHP bawaan dengan `php -S localhost:8000 -t public`. Buka `http://localhost:8000` di browser.
  - **Hasil yang Diharapkan**: Halaman menampilkan teks "DI Container (PHP-DI) berhasil diinisialisasi." tanpa ada error.

-----

## Langkah 2: Layanan Konfigurasi

Tujuan langkah ini adalah membuat layanan untuk memuat konfigurasi dari file `JSON`, membuatnya tersedia untuk seluruh aplikasi.

### Aksi

1.  Buat file konfigurasi di `config/config.json`.
2.  Buat kelas `Config` di `core/Config.php`.
3.  Perbarui `public/index.php` untuk mendaftarkan dan menggunakan layanan `Config`.

### Kode

**`forger/config/config.json`**

```json
{
    "database": {
        "driver": "sqlite",
        "path": "database/forger.db"
    },
    "app": {
        "name": "Forger Project"
    }
}
```

**`forger/core/Config.php`**

```php
<?php

namespace Forger\Core;

class Config
{
    private array $config = [];

    public function __construct(string $configFilePath)
    {
        if (!file_exists($configFilePath)) {
            throw new \Exception("File konfigurasi tidak ditemukan: {$configFilePath}");
        }
        $this->config = json_decode(file_get_contents($configFilePath), true);
    }
    
    public function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $value = $this->config;
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        return $value;
    }
}
```

**`forger/public/index.php`** (Pembaruan)

```php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use DI\ContainerBuilder;
use Forger\Core\Config;

define('ROOT_PATH', dirname(__DIR__));

$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions([
    Config::class => \DI\create()->constructor(ROOT_PATH . '/config/config.json'),
]);
$container = $containerBuilder->build();

$config = $container->get(Config::class);

echo "<h1>Forger Project: Fase 1</h1>";
echo "<p>Nama Aplikasi dari Config: <strong>" . $config->get('app.name') . "</strong></p>";
echo "<p>Driver Database dari Config: <strong>" . $config->get('database.driver') . "</strong></p>";
```

### Milestone Test 2: Validasi Layanan Konfigurasi

  - **Cara Tes**: Muat ulang (refresh) halaman `http://localhost:8000` di browser.
  - **Hasil yang Diharapkan**: Halaman menampilkan nama aplikasi dan driver database yang diambil dari file `config.json`.

-----

## Langkah 3: Abstraksi Database (DAL)

Tujuan langkah ini adalah membuat lapisan abstraksi agar aplikasi dapat berinteraksi dengan database tanpa terikat pada satu jenis database tertentu.

### Aksi

1.  Buat direktori baru: `core/Database/` dan `database/`.
2.  Buat *interface* koneksi di `core/Database/ConnectionInterface.php`.
3.  Buat implementasi koneksi untuk SQLite di `core/Database/SQLiteConnection.php`.
4.  Buat kelas manajer database di `core/Database.php`.
5.  Perbarui `public/index.php` untuk mendaftarkan dan menguji koneksi database.
6.  Perbaiki masalah izin akses file.

### Kode

**(File `ConnectionInterface.php`, `SQLiteConnection.php`, dan `Database.php` dibuat persis seperti pada respons-respons sebelumnya)**

**`forger/public/index.php`** (Pembaruan)

```php
<?php
// ... (use statements untuk Config, ContainerBuilder)
use Forger\Core\Database;

// ... (definisi ROOT_PATH, ContainerBuilder, addDefinitions untuk Config)
$containerBuilder->addDefinitions([
    Config::class => \DI\create()->constructor(ROOT_PATH . '/config/config.json'),
    Database::class => \DI\autowire(),
]);
$container = $containerBuilder->build();

$config = $container->get(Config::class);
$dbManager = $container->get(Database::class);

try {
    $connection = $dbManager->getConnection()->connect();
    $version = $connection->query('SELECT SQLITE_VERSION()')->fetchColumn();
    $dbStatus = "Berhasil terkoneksi! Versi SQLite: " . $version;
} catch (\Exception $e) {
    $dbStatus = "Gagal terkoneksi: " . $e->getMessage();
}

echo "<h1>Forger Project: Fase 1</h1>";
echo "<p>Nama Aplikasi dari Config: <strong>" . $config->get('app.name') . "</strong></p>";
echo "<p>Status Database: <strong>" . $dbStatus . "</strong></p>";
```

### Milestone Test 3: Validasi Koneksi Database

1.  **Tes Kegagalan (Permission Error)**
      - **Cara Tes**: Refresh browser.
      - **Hasil yang Diharapkan**: Muncul error `Gagal terkoneksi: unable to open database file`.
2.  **Aksi Perbaikan**
      - **Cara Tes**: Buka terminal di folder `forger/`, jalankan `chmod 777 database/`.
3.  **Tes Keberhasilan**
      - **Cara Tes**: Refresh browser lagi.
      - **Hasil yang Diharapkan**: Halaman menampilkan pesan sukses "Berhasil terkoneksi\!" beserta versi SQLite.

-----

## Langkah 4, 5, dan 6: Router, Event Dispatcher, & Plugin Loader

Untuk langkah-langkah selanjutnya, prosesnya serupa:

1.  **Buat File Class**: Buat file `.php` untuk `Router`, `EventDispatcher`, dan `PluginLoader` di dalam direktori `forger/core/` dengan kode yang telah disediakan pada percakapan kita sebelumnya.
2.  **Buat Direktori Tambahan**: Untuk `PluginLoader`, buat direktori `plugins/ExamplePlugin/`.
3.  **Perbarui `public/index.php`**: Lakukan pembaruan secara bertahap pada `public/index.php` untuk setiap komponen baru. Daftarkan layanan di DI Container, lalu tambahkan logika untuk menggunakannya.

### Milestone Test Gabungan Final

Setelah mengimplementasikan ketiga komponen tersebut dan menggunakan versi final dari `public/index.php` dari percakapan kita:

  - **Cara Tes**:
    1.  Akses `http://localhost:8000/`.
    2.  Akses `http://localhost:8000/about`.
    3.  Akses `http://localhost:8000/halaman-salah`.
  - **Hasil yang Diharapkan**:
    1.  Halaman utama menampilkan semua pesan: status DB, pesan dari *event* `core.bootstrap.after`, pesan deteksi plugin, dan pesan dari *event* `plugin.load.after`.
    2.  Halaman `/about` menampilkan kontennya dengan benar.
    3.  Halaman yang salah menampilkan pesan "404 Not Found".

Setelah semua milestone test ini berhasil, fondasi aplikasi Fase 1 Anda telah selesai dibangun dan tervalidasi.