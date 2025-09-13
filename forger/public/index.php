<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Semua 'use' statement tetap sama...
use DI\ContainerBuilder;
use Forger\Core\Config;
use Forger\Core\Database;
use Forger\Core\Router;
use Forger\Core\EventDispatcher;
use Forger\Core\PluginLoader; // Tambahkan ini

define('ROOT_PATH', dirname(__DIR__));

$containerBuilder = new ContainerBuilder();

$containerBuilder->addDefinitions([
    // ...definisi lain tetap sama
    Config::class => \DI\create()->constructor(ROOT_PATH . '/config/config.json'),
    Database::class => \DI\autowire(),
    Router::class => \DI\autowire(),
    EventDispatcher::class => \DI\autowire(),
    PluginLoader::class => \DI\autowire(), // Daftarkan PluginLoader
]);

$container = $containerBuilder->build();
$eventDispatcher = $container->get(EventDispatcher::class);

// Daftarkan listener untuk event dari PluginLoader
$eventDispatcher->listen('plugin.load.after', function ($pluginCount) {
    echo "<p><em>Event 'plugin.load.after' terpanggil: {$pluginCount} plugin selesai dimuat.</em></p>";
});

// --- Inisialisasi Aplikasi Inti ---
$eventDispatcher->dispatch('core.bootstrap.after', 'Aplikasi siap.');

// --- Muat Semua Plugin ---
$pluginLoader = $container->get(PluginLoader::class);
$pluginLoader->loadPlugins();

// --- Definisi Rute Aplikasi (tetap sama) ---
$router = $container->get(Router::class);
// ... kode router->get('/') dan router->get('/about') tidak perlu diubah ...
$router->get('/', function () use ($container) {
    $config = $container->get(Config::class);
    $dbManager = $container->get(Database::class);
    try {
        $connection = $dbManager->getConnection()->connect();
        $version = $connection->query('SELECT SQLITE_VERSION()')->fetchColumn();
        $dbStatus = "Berhasil terkoneksi! Versi SQLite: " . $version;
    } catch (\Exception $e) {
        $dbStatus = "Gagal terkoneksi: " . $e->getMessage();
    }
    echo "<h1>" . $config->get('app.name') . "</h1>";
    echo "<p>Selamat datang di halaman utama!</p>";
    echo "<p>Status Database: <strong>" . $dbStatus . "</strong></p>";
});
$router->get('/about', function () {
    echo "<h1>Halaman About</h1>";
});

// --- Jalankan Router ---
$router->dispatch();