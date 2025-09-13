<?php

namespace Forger\Plugins\RBAC\Database\Migrations;

use PDO;

/**
 * Migration for creating the 'roles' and 'role_permissions' tables.
 */
class CreateRbacTables_20250909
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
     * Creates the 'roles' and 'role_permissions' tables.
     *
     * @return void
     */
    public function up()
    {
        // 1. Create the 'roles' table
        $sqlRoles = "
        CREATE TABLE IF NOT EXISTS roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE
        );
        ";
        $this->pdo->exec($sqlRoles);
        echo "Migration 'up' for 'roles' table executed successfully.\n";

        // 2. Create the 'role_permissions' table
        $sqlPermissions = "
        CREATE TABLE IF NOT EXISTS role_permissions (
            role_id INTEGER NOT NULL,
            plugin_key TEXT NOT NULL,
            access_level TEXT NOT NULL,
            PRIMARY KEY (role_id, plugin_key, access_level),
            FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
        );
        ";
        $this->pdo->exec($sqlPermissions);
        echo "Migration 'up' for 'role_permissions' table executed successfully.\n";
    }

    /**
     * Reverse the migrations.
     * Drops the 'roles' and 'role_permissions' tables.
     *
     * @return void
     */
    public function down()
    {
        // Drop in reverse order of creation due to foreign key constraints
        $this->pdo->exec("DROP TABLE IF EXISTS role_permissions;");
        echo "Migration 'down' for 'role_permissions' table executed successfully.\n";
        
        $this->pdo->exec("DROP TABLE IF EXISTS roles;");
        echo "Migration 'down' for 'roles' table executed successfully.\n";
    }
}