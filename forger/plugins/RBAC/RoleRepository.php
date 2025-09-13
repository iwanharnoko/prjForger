<?php

namespace Forger\Plugins\RBAC;

use PDO;

class RoleRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Menyimpan peran baru ke database.
     * @param string $name Nama peran.
     * @return int ID dari peran yang baru dibuat.
     */
    public function save(string $name): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO roles (name) VALUES (:name)");
        $stmt->execute([':name' => $name]);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Mengambil semua peran dari database.
     * @return array
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM roles ORDER BY id");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mencari peran berdasarkan ID.
     * @param int $id
     * @return array|false
     */
    public function findById(int $id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Memperbarui nama peran.
     * @param int $id ID peran yang akan diupdate.
     * @param string $name Nama peran baru.
     * @return bool True jika berhasil, false jika gagal.
     */
    public function update(int $id, string $name): bool
    {
        $stmt = $this->pdo->prepare("UPDATE roles SET name = :name WHERE id = :id");
        return $stmt->execute([':id' => $id, ':name' => $name]);
    }

    /**
     * Menghapus peran dari database.
     * @param int $id ID peran yang akan dihapus.
     * @return bool True jika berhasil, false jika gagal.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM roles WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Memeriksa apakah sebuah peran memiliki izin spesifik.
     * @param int $roleId ID peran.
     * @param string $pluginKey Kunci plugin (e.g., 'user').
     * @param string $accessLevel Tingkat akses (e.g., 'delete').
     * @return bool True jika memiliki izin, false jika tidak.
     */
    public function hasPermission(int $roleId, string $pluginKey, string $accessLevel): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM role_permissions 
             WHERE role_id = :role_id 
             AND plugin_key = :plugin_key 
             AND access_level = :access_level"
        );
        $stmt->execute([
            ':role_id' => $roleId,
            ':plugin_key' => $pluginKey,
            ':access_level' => $accessLevel,
        ]);

        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Menetapkan sebuah izin ke sebuah peran.
     * Menggunakan 'INSERT OR IGNORE' agar tidak error jika izin sudah ada.
     * @param int $roleId
     * @param string $pluginKey
     * @param string $accessLevel
     * @return bool
     */
    public function assignPermission(int $roleId, string $pluginKey, string $accessLevel): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT OR IGNORE INTO role_permissions (role_id, plugin_key, access_level) 
             VALUES (:role_id, :plugin_key, :access_level)"
        );
        return $stmt->execute([
            ':role_id' => $roleId,
            ':plugin_key' => $pluginKey,
            ':access_level' => $accessLevel,
        ]);
    }

    /**
     * Mencabut sebuah izin dari sebuah peran.
     * @param int $roleId
     * @param string $pluginKey
     * @param string $accessLevel
     * @return bool
     */
    public function revokePermission(int $roleId, string $pluginKey, string $accessLevel): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM role_permissions 
             WHERE role_id = :role_id AND plugin_key = :plugin_key AND access_level = :access_level"
        );
        return $stmt->execute([
            ':role_id' => $roleId,
            ':plugin_key' => $pluginKey,
            ':access_level' => $accessLevel,
        ]);
    }    
}