<?php

namespace Forger\Plugins\RBAC\Middleware;

use Forger\Plugins\RBAC\RoleRepository;
use Forger\Plugins\User\UserRepository; // <-- Tambahkan
use Exception;

class RBACMiddleware
{
    private RoleRepository $roleRepository;
    private UserRepository $userRepository; // <-- Tambahkan
    private AuthServiceInterface $authService; // <-- Tambahkan

    public function __construct(
        RoleRepository $roleRepository,
        UserRepository $userRepository,
        AuthServiceInterface $authService
    ) {
        $this->roleRepository = $roleRepository;
        $this->userRepository = $userRepository; // <-- Simpan
        $this->authService = $authService;       // <-- Simpan
    }

    /**
     * Menangani permintaan masuk dan memeriksa otorisasi.
     *
     * @param int $currentUserRoleId ID peran dari pengguna saat ini.
     * @param string $requiredPluginKey Kunci plugin yang dibutuhkan.
     * @param string $requiredAccessLevel Tingkat akses yang dibutuhkan.
     * @return void
     * @throws Exception Jika otorisasi gagal.
     */
    public function handle(int $currentUserRoleId, string $requiredPluginKey, string $requiredAccessLevel)
    {
        $hasPermission = $this->roleRepository->hasPermission(
            $currentUserRoleId,
            $requiredPluginKey,
            $requiredAccessLevel
        );

        if (!$hasPermission) {
            // Di aplikasi nyata, ini akan mengirim response HTTP 403 Forbidden.
            // Untuk tes, kita melempar Exception.
            http_response_code(403);
            throw new Exception("Forbidden: You don't have the required permission.", 403);
        }
        
        // Jika lolos, tidak melakukan apa-apa (permintaan diizinkan lanjut).
    }
}