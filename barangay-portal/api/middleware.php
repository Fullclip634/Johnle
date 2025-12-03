<?php
/**
 * Request Middleware
 * Barangay Eco-Web Portal System
 */

require_once 'security.php';

class Middleware {
    /**
     * Authenticate request
     * @return bool
     */
    public static function authenticate() {
        // For now, we'll implement basic API key authentication
        // In a full implementation, this would include JWT or session-based auth

        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
        $expectedKey = getenv('API_KEY') ?: 'barangay-eco-api-key-2024'; // Change this in production

        if (!empty($apiKey) && $apiKey === $expectedKey) {
            return true;
        }

        // Check for session-based authentication (for admin panel)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            return true;
        }

        return false;
    }

    /**
     * Validate and sanitize input
     * @return array
     */
    public static function validateInput() {
        // Get JSON input for API requests
        $input = json_decode(file_get_contents('php://input'), true);

        // Fallback to POST data for form submissions
        if (!$input && !empty($_POST)) {
            $input = $_POST;
        }

        // Validate CSRF token for non-API requests
        if (!isset($_SERVER['HTTP_X_API_KEY']) && !Security::validateCSRFToken()) {
            self::sendError('Invalid CSRF token', 403);
        }

        // Rate limiting
        $clientIP = Security::getClientIP();
        if (Security::rateLimitCheck($clientIP)) {
            Security::logSecurityEvent('rate_limit_exceeded', ['ip' => $clientIP]);
            self::sendError('Rate limit exceeded', 429);
        }

        // Sanitize input
        return Security::sanitizeInput($input);
    }

    /**
     * Check if request requires authentication
     * @param string $method
     * @param string $endpoint
     * @return bool
     */
    public static function requiresAuth($method, $endpoint) {
        // Public endpoints that don't require authentication
        $publicEndpoints = [
            'GET' => ['announcements', 'officials', 'environmental'],
            'POST' => ['requests', 'reports', 'feedbacks']
        ];

        if (isset($publicEndpoints[$method])) {
            return !in_array($endpoint, $publicEndpoints[$method]);
        }

        // All other endpoints require authentication
        return true;
    }

    /**
     * Validate request method and content type
     */
    public static function validateRequest() {
        // Set CORS headers
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-CSRF-Token');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight OPTIONS request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        // Validate content type for POST/PUT requests
        if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT'])) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (strpos($contentType, 'application/json') === false &&
                strpos($contentType, 'multipart/form-data') === false) {
                self::sendError('Invalid content type', 400);
            }
        }
    }

    /**
     * Send JSON error response
     * @param string $message
     * @param int $code
     */
    public static function sendError($message, $code = 400) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message,
            'timestamp' => date('c')
        ]);
        exit;
    }

    /**
     * Send JSON success response
     * @param mixed $data
     * @param int $code
     */
    public static function sendSuccess($data = null, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('c')
        ]);
        exit;
    }

    /**
     * Log API request
     * @param string $method
     * @param string $endpoint
     * @param int $responseCode
     */
    public static function logRequest($method, $endpoint, $responseCode) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $method,
            'endpoint' => $endpoint,
            'ip' => Security::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'response_code' => $responseCode
        ];

        $logFile = __DIR__ . '/../logs/api.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, json_encode($logData) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
?>
