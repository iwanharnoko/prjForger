<?php

namespace Forger\Core;

use Forger\Core\Database\ConnectionInterface;
use Forger\Core\Database\SQLiteConnection;

class Database
{
    private Config $config;
    private ?ConnectionInterface $connection = null;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function getConnection(): ConnectionInterface
    {
        if ($this->connection === null) {
            $driver = $this->config->get('database.driver');
            
            switch ($driver) {
                case 'sqlite':
                    $dbConfig = $this->config->get('database');
                    $this->connection = new SQLiteConnection($dbConfig);
                    break;
                // case 'mysql':
                //     $this->connection = new MySQLConnection(...);
                //     break;
                default:
                    throw new \Exception("Driver database '{$driver}' tidak didukung.");
            }
        }
        
        return $this->connection;
    }
}