<?php
/**
 * Security Utilities
 * Barangay Eco-Web Portal System
 */

class Security {
    /**
     * Sanitize input data
     * @param mixed $data
     * @return mixed
     */
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map('self::sanitizeString', $data);
        }
        return self::sanitizeString($data);
    }

    /**
     * Sanitize string input
     * @param string $string
     * @return string
     */
    public static function sanitizeString($string) {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email address
     * @param string $email
     * @return bool
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Generate CSRF token
     * @return string
     */
    public static function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token
     * @return bool
     */
    public static function validateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Rate limiting check
     * @param string $identifier
     * @param int $limit
     * @param int $window
     * @return bool
     */
    public static function rateLimitCheck($identifier, $limit = 100, $window = 3600) {
        $cacheFile = sys_get_temp_dir() . '/rate_limit_' . md5($identifier) . '.cache';

        $currentTime = time();
        $cacheData = [];

        // Read existing cache
        if (file_exists($cacheFile)) {
            $cacheData = json_decode(file_get_contents($cacheFile), true) ?: [];
        }

        // Clean old entries
        $cacheData = array_filter($cacheData, function($timestamp) use ($currentTime, $window) {
            return ($currentTime - $timestamp) < $window;
        });

        // Check rate limit
        if (count($cacheData) >= $limit) {
            return true; // Rate limit exceeded
        }

        // Add current request
        $cacheData[] = $currentTime;

        // Save cache
        file_put_contents($cacheFile, json_encode($cacheData));

        return false; // Within limit
    }

    /**
     * Get client IP address
     * @return string
     */
    public static function getClientIP() {
        $ipHeaders = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($ipHeaders as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                // Handle comma-separated IPs (like X-Forwarded-For)
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                // Validate IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Generate random string
     * @param int $length
     * @return string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Hash password
     * @param string $password
     * @return string
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }

    /**
     * Verify password
     * @param string $password
     * @param string $hash
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Validate file upload
     * @param array $file
     * @throws Exception
     */
    public static function validateFileUpload($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new Exception('File too large');
                case UPLOAD_ERR_PARTIAL:
                    throw new Exception('File upload incomplete');
                case UPLOAD_ERR_NO_FILE:
                    throw new Exception('No file uploaded');
                default:
                    throw new Exception('Upload error');
            }
        }

        // Check file size
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds limit');
        }

        // Get file extension and MIME type
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        // Validate file type
        $allowedTypes = ALLOWED_FILE_TYPES;
        $allowedMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        if (!in_array($fileExtension, $allowedTypes) ||
            !isset($allowedMimes[$fileExtension]) ||
            $mimeType !== $allowedMimes[$fileExtension]) {
            throw new Exception('Invalid file type');
        }
    }

    /**
     * Log security event
     * @param string $event
     * @param array $data
     */
    public static function logSecurityEvent($event, $data = []) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'ip' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'data' => $data
        ];

        $logFile = __DIR__ . '/../logs/security.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, json_encode($logData) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * Check if request is from local development
     * @return bool
     */
    public static function isDevelopment() {
        $localIPs = ['127.0.0.1', '::1', 'localhost'];
        $clientIP = self::getClientIP();

        return in_array($clientIP, $localIPs) || strpos($clientIP, '192.168.') === 0;
    }

    /**
     * Generate secure filename
     * @param string $originalName
     * @return string
     */
    public static function generateSecureFilename($originalName) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        return self::generateRandomString(16) . '_' . time() . '.' . $extension;
    }
}
?>
