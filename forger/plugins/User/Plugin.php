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