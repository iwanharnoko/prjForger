<?php

namespace Forger\Core\Database;

interface ConnectionInterface
{
    /**
     * Membuka koneksi ke database.
     *
     * @return \PDO
     */
    public function connect(): \PDO;

    /**
     * Mengembalikan instance koneksi (PDO).
     *
     * @return \PDO
     */
    public function getConnection(): \PDO;
}