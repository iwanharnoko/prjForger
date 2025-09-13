<?php

namespace Forger\Plugins\User\Controllers;

use Forger\Plugins\User\UserRepository;
use Forger\Core\EventDispatcher; // <-- TAMBAHAN DARI TAHAP 4
use Firebase\JWT\JWT;

class UserController
{
    private UserRepository $userRepository;
    private EventDispatcher $eventDispatcher; // <-- TAMBAHAN DARI TAHAP 4
    private string $jwtSecretKey = 'KUNCI_RAHASIA_YANG_HARUS_DIAMBIL_DARI_CONFIG';

    /**
     * Constructor diperbarui untuk menerima EventDispatcher
     */
    public function __construct(UserRepository $userRepository, EventDispatcher $eventDispatcher)
    {
        $this->userRepository = $userRepository;
        $this->eventDispatcher = $eventDispatcher; // <-- TAMBAHAN DARI TAHAP 4
    }
    
    /**
     * Mendaftarkan pengguna baru (dari Tahap 2 & 3).
     */
    public function store(string $username, string $email, string $password): int
    {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        return $this->userRepository->save($username, $email, $passwordHash);
    }

    /**
     * Mengautentikasi pengguna dan memancarkan event (diperbarui di Tahap 4).
     */
    public function login(string $email, string $password)
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        
        // <-- TAMBAHAN DARI TAHAP 4: Memancarkan event saat login berhasil
        $this->eventDispatcher->dispatch('user.auth.success', ['user' => $user]);

        $payload = [
            'iat'  => time(),
            'exp'  => time() + 3600,
            'iss'  => 'forger-app',
            'sub'  => $user['id'],
            'name' => $user['username'],
        ];
        return JWT::encode($payload, $this->jwtSecretKey, 'HS256');
    }

    /**
     * Menampilkan daftar semua pengguna (dari Tahap 3).
     */
    public function index(): array
    {
        return $this->userRepository->findAll();
    }

    /**
     * Menampilkan satu pengguna spesifik (dari Tahap 3).
     */
    public function show(int $id)
    {
        return $this->userRepository->findById($id);
    }

    /**
     * Memperbarui pengguna spesifik (dari Tahap 3).
     */
    public function update(int $id, string $username, string $email): bool
    {
        return $this->userRepository->update($id, $username, $email);
    }

    /**
     * Menghapus pengguna spesifik (dari Tahap 3).
     */
    public function destroy(int $id): bool
    {
        return $this->userRepository->delete($id);
    }
}