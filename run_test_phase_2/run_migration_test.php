<?php

define('ROOT_PATH', __DIR__);

// Use Composer's autoloader
require_once __DIR__ . '/vendor/autoload.php';

use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\User\Database\Migrations\CreateUsersTable20250908;

echo "--- Starting Milestone Test 1 ---\n";

try {
    // 1. Establish Database Connection (using our core component)
    $dbConnection = new SQLiteConnection(['path' => __DIR__ . '/database/forger.db']);
    $pdo = $dbConnection->connect();
    echo "Database connection successful.\n";

    // 2. Instantiate the Migration class
    $migration = new CreateUsersTable20250908($pdo);
    echo "Migration class instantiated.\n";

    // 3. Run the 'up' migration
    echo "\nRunning 'up' migration...\n";
    $migration->up();

    // 4. Run the 'down' migration (to test rollback)
    echo "\nRunning 'down' migration...\n";
    $migration->down();

    echo "\n--- Milestone Test 1 Completed Successfully ---\n";

} catch (Exception $e) {
    echo "\n--- ERROR DURING MIGRATION TEST ---\n";
    echo "Error: " . $e->getMessage() . "\n";
}