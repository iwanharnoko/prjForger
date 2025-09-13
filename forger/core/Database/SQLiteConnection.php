<?php

namespace Forger\Core\Database;

use Forger\Core\Database\ConnectionInterface;

class SQLiteConnection implements ConnectionInterface
{
    private ?\PDO $pdo = null; // Inisialisasi sebagai null
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function connect(): \PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        // --- LOGIKA YANG DIPERBAIKI ---
        $dbPath = $this->config['path'];
        
        // Jangan proses path jika ini adalah database in-memory
        if ($dbPath !== ':memory:') {
            // Cek apakah path yang diberikan adalah path absolut (dimulai dengan / atau \)
            // Ini akan berfungsi di Linux dan Windows
            if (substr($dbPath, 0, 1) !== '/' && substr($dbPath, 1, 2) !== ':\\') {
                // Jika path-nya relatif, gabungkan dengan ROOT_PATH
                $dbPath = ROOT_PATH . DIRECTORY_SEPARATOR . $dbPath;
            }
            // Jika path-nya sudah absolut, gunakan langsung
        }
        // --- AKHIR LOGIKA YANG DIPERBAIKI ---

        $this->pdo = new \PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        return $this->pdo;
    }
    
    public function getConnection(): \PDO
    {
        return $this->connect();
    }
}