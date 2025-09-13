<?php

namespace Forger\Plugins\User\Database\Migrations;

use PDO;

/**
 * Migration for creating the 'users' table.
 */
class CreateUsersTable_20250908
{
    /**
     * The database connection instance.
     * @var PDO
     */
    protected $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Run the migrations.
     * Creates the 'users' table.
     *
     * @return void
     */
    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role_id INTEGER,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        ";
        $this->pdo->exec($sql);
        echo "Migration 'up' for 'users' table executed successfully.\n";
    }

    /**
     * Reverse the migrations.
     * Drops the 'users' table.
     *
     * @return void
     */
    public function down()
    {
        $sql = "DROP TABLE IF EXISTS users;";
        $this->pdo->exec($sql);
        echo "Migration 'down' for 'users' table executed successfully.\n";
    }
}