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

    /**
     * Menyimpan pengguna baru ke database dengan peran yang ditentukan.
     * @param string $username
     * @param string $email
     * @param string $password
     * @param int|null $roleId // <-- PERBARUI: Tambahkan role_id
     * @return int The ID of the newly created user.
     */
    public function save(string $username, string $email, string $password, ?int $roleId = null): int
    {
        // Hash password di sini jika belum di-hash
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // PERBARUI: Tambahkan kolom role_id ke dalam query INSERT
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (username, email, password_hash, role_id) 
             VALUES (:username, :email, :password_hash, :role_id)"
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role_id' => $roleId, // <-- Bind nilai role_id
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
    public function findById(int $id): array|false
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