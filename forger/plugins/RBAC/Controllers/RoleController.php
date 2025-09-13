<?php

namespace Forger\Plugins\RBAC\Controllers;

use Forger\Plugins\RBAC\RoleRepository;

class RoleController
{
    private RoleRepository $roleRepository;

    public function __construct(RoleRepository $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    /**
     * Menyimpan resource baru (peran).
     * @param string $name
     * @return int
     */
    public function store(string $name): int
    {
        return $this->roleRepository->save($name);
    }

    /**
     * Menampilkan daftar semua resource (peran).
     * @return array
     */
    public function index(): array
    {
        return $this->roleRepository->findAll();
    }

    /**
     * Menampilkan satu resource spesifik.
     * @param int $id
     * @return array|false
     */
    public function show(int $id)
    {
        return $this->roleRepository->findById($id);
    }

    /**
     * Memperbarui resource spesifik.
     * @param int $id
     * @param string $name
     * @return bool
     */
    public function update(int $id, string $name): bool
    {
        return $this->roleRepository->update($id, $name);
    }

    /**
     * Menghapus resource spesifik.
     * @param int $id
     * @return bool
     */
    public function destroy(int $id): bool
    {
        return $this->roleRepository->delete($id);
    }


    public function assignPermission(int $roleId, string $pluginKey, string $accessLevel): bool
    {
        return $this->roleRepository->assignPermission($roleId, $pluginKey, $accessLevel);
    }

    public function revokePermission(int $roleId, string $pluginKey, string $accessLevel): bool
    {
        return $this->roleRepository->revokePermission($roleId, $pluginKey, $accessLevel);
    }    
}