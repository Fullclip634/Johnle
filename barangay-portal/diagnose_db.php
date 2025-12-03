<?php
/**
 * Database Diagnostic Script
 * Checks database connection and table existence
 */

require_once 'api/config.php';

echo "Database Diagnostic Report\n";
echo "=========================\n\n";

try {
    $pdo = Config::getConnection();
    echo "✓ Database connection successful\n\n";

    // Check if tables exist
    $tables = [
        'barangays',
        'residents',
        'officials',
        'requests',
        'announcements',
        'reports',
        'feedbacks',
        'environmental_data'
    ];

    echo "Checking tables:\n";
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $exists = $stmt->fetch();

        if ($exists) {
            echo "✓ Table '$table' exists\n";

            // Check record count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table");
            $stmt->execute();
            $count = $stmt->fetch()['count'];
            echo "  - Records: $count\n";
        } else {
            echo "✗ Table '$table' does not exist\n";
        }
    }

    echo "\nTesting sample queries:\n";

    // Test announcements query
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM announcements");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "✓ Announcements query successful ($count records)\n";
    } catch (Exception $e) {
        echo "✗ Announcements query failed: " . $e->getMessage() . "\n";
    }

    // Test officials query
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM officials");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "✓ Officials query successful ($count records)\n";
    } catch (Exception $e) {
        echo "✗ Officials query failed: " . $e->getMessage() . "\n";
    }

    // Test environmental query
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM environmental_data");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "✓ Environmental data query successful ($count records)\n";
    } catch (Exception $e) {
        echo "✗ Environmental data query failed: " . $e->getMessage() . "\n";
    }

} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
}

echo "\nDiagnostic completed.\n";
?>
