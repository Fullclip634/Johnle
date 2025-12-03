<?php
/**
 * Database Setup Script
 * Executes the SQL schema to set up the barangay portal database
 */

require_once 'api/config.php';

try {
    // Get config values
    $config = Config::getConfig();

    // Connect to MySQL (without specifying database)
    $pdo = new PDO("mysql:host=" . $config['host'] . ";charset=" . $config['charset'],
                   'root', // Using default XAMPP credentials
                   '',     // Empty password for XAMPP
                   [
                       PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                       PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                       PDO::ATTR_EMULATE_PREPARES => false,
                   ]);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . $config['database'] . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created successfully.\n";

    // Select the database
    $pdo->exec("USE " . $config['database']);

    // Read and execute SQL file
    $sql = file_get_contents('database_schema.sql');

    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            $pdo->exec($statement);
            echo "Executed: " . substr($statement, 0, 50) . "...\n";
        }
    }

    echo "Database setup completed successfully!\n";

} catch (PDOException $e) {
    echo "Database setup failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
