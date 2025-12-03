<?php
/**
 * Database Configuration
 * Barangay Eco-Web Portal System
 */

class Config {
    // Database credentials - Update these with your actual database details
    private static $host = 'localhost';
    private static $db_name = 'barangay_eco_portal';
    private static $username = 'root'; // Change this to your MySQL username
    private static $password = ''; // Change this to your MySQL password
    private static $charset = 'utf8mb4';

    // PDO options
    private static $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    /**
     * Get database connection
     * @return PDO
     * @throws Exception
     */
    public static function getConnection() {
        try {
            $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$db_name . ";charset=" . self::$charset;
            return new PDO($dsn, self::$username, self::$password, self::$options);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Get database configuration for reference
     * @return array
     */
    public static function getConfig() {
        return [
            'host' => self::$host,
            'database' => self::$db_name,
            'charset' => self::$charset
        ];
    }

    /**
     * Test database connection
     * @return bool
     */
    public static function testConnection() {
        try {
            self::getConnection();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

// Environment settings
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', APP_ENV === 'development');

// Error reporting based on environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('Asia/Manila');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS in production

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');

// Create upload directory if it doesn't exist
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// API settings
define('API_VERSION', 'v1');
define('API_BASE_URL', '/api/' . API_VERSION);

// Security settings
define('CSRF_TOKEN_LENGTH', 32);
define('RATE_LIMIT_REQUESTS', 100); // requests per hour
define('RATE_LIMIT_WINDOW', 3600); // 1 hour in seconds
?>
