<?php

define('ROOT_PATH', __DIR__);

// Use Composer's autoloader
require_once __DIR__ . '/vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable20250908;

echo "--- Starting Milestone Test 2 ---\n";

try {
    // Database connection
    $dbConnection = new SQLiteConnection(['path' => 'database/forger.db']);
    $pdo = $dbConnection->connect();
    echo "Database connection successful.\n";

    // Instantiate migration class
    $migration = new CreateUsersTable20250908($pdo);
    echo "Migration class instantiated.\n";

    // Run 'up' migration
    echo "Running 'up' migration...\n";
    $migration->up();
    echo "Migration 'up' for 'users' table executed successfully.\n";

    // Check if the 'users' table exists
    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
    if ($stmt->fetch()) {
        echo "Table 'users' created successfully.\n";
    } else {
        throw new Exception("Table 'users' was not created.");
    }
    $stmt->closeCursor();

    // Run 'down' migration
    echo "Running 'down' migration...\n";
    $migration->down();
    echo "Migration 'down' for 'users' table executed successfully.\n";

    // Check if the 'users' table still exists
    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
    if (!$stmt->fetch()) {
        echo "Table 'users' dropped successfully.\n";
    } else {
        throw new Exception("Table 'users' was not dropped.");
    }
    $stmt->closeCursor();

    echo "--- Milestone Test 2 Completed Successfully ---\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}