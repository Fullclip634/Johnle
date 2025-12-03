<?php
/**
 * API Test Script
 * Tests the Barangay Eco-Portal API endpoints
 */

echo "Testing Barangay Eco-Portal API...\n\n";

// Test announcements endpoint
echo "1. Testing announcements endpoint:\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/barangay-portal/api/announcements?recent=1&limit=5");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Status Code: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "Error Response: $response\n";
}
echo "\n";

// Test officials endpoint
echo "2. Testing officials endpoint:\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/barangay-portal/api/officials");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Status Code: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "Error Response: $response\n";
}
echo "\n";

// Test environmental endpoint
echo "3. Testing environmental endpoint:\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/barangay-portal/api/environmental");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Status Code: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "Error Response: $response\n";
}
echo "\n";

echo "API testing completed.\n";
?>
