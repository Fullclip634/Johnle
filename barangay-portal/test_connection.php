<?php
require_once 'api/config.php';

try {
    $pdo = Config::getConnection();
    echo "Database connection successful!\n";

    // Test a simple query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM announcements");
    $result = $stmt->fetch();
    echo "Announcements table has " . $result['count'] . " records\n";

} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
}
?>
