<?php
// Debug script to test request submission
require_once 'api/config.php';
require_once 'api/middleware.php';
require_once 'api/security.php';

echo "<h1>Debug Request Submission</h1>";

// Simulate the data that would be sent from the frontend
$testData = [
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john@example.com',
    'phone' => '1234567890',
    'address' => '123 Test Street',
    'service_type' => 'certificate',
    'sub_type' => 'barangay_clearance',
    'details' => 'Test request for debugging'
];

echo "<h2>Test Data:</h2>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";

// Try to create a request
try {
    require_once 'controllers/RequestController.php';
    $controller = new RequestController();

    echo "<h2>Creating Request...</h2>";
    $result = $controller->create($testData);

    echo "<h2>Success!</h2>";
    echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT) . "</pre>";

} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    echo "<h3>Stack Trace:</h3>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
