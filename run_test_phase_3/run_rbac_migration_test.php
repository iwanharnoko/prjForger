<?php

require 'vendor/autoload.php';

define('ROOT_PATH', __DIR__);
use Forger\Core\Database\SQLiteConnection;
use Forger\Plugins\RBAC\Database\Migrations\CreateRbacTables_20250909;

echo "--- Starting Milestone Test 1 (Phase 3) ---\n";

try {
    // 1. Establish an in-memory database connection for a clean test
    $pdo = (new SQLiteConnection(['path' => 'database/forger.db']))->connect();
    echo "Database connection successful.\n";

    // 2. Instantiate the Migration class
    $migration = new CreateRbacTables_20250909($pdo);
    echo "Migration class instantiated.\n";

    // 3. Run the 'up' migration
    echo "\nRunning 'up' migration...\n";
    $migration->up();

    // 4. Run the 'down' migration (to test rollback)
    echo "\nRunning 'down' migration...\n";
    $migration->down();

    echo "\n--- Milestone Test 1 (Phase 3) Completed Successfully ---\n";

} catch (Exception $e) {
    echo "\n--- ERROR DURING MIGRATION TEST ---\n";
    echo "Error: " . $e->getMessage() . "\n";
}