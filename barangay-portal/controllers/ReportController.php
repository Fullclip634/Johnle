<?php
/**
 * Report Controller
 * Handles community issue reporting
 */

require_once 'BaseController.php';

class ReportController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'reports';
        $this->fillable = ['type', 'description', 'location', 'status', 'image_url', 'resident_id', 'barangay_id'];
        $this->required = ['type', 'description', 'location'];
    }

    /**
     * Create issue report with image upload
     * @param array $data
     * @param array $files
     * @return array
     */
    public function create($data, $files = []) {
        try {
            // Validate input
            $this->validateReportData($data);

            // Get or create resident
            $residentId = $this->getOrCreateResident($data);

            // Handle image upload if provided
            if (!empty($files['image'])) {
                $data['image_url'] = $this->handleImageUpload($files['image']);
            }

            // Prepare report data
            $reportData = [
                'type' => $data['type'],
                'description' => $data['description'],
                'location' => $data['location'],
                'status' => 'pending',
                'resident_id' => $residentId,
                'barangay_id' => 1, // Default barangay
                'image_url' => $data['image_url'] ?? null
            ];

            // Create report
            $result = parent::create($reportData);

            // Send notification (optional)
            $this->sendReportNotification($result);

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to create report: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get reports with resident information
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT r.*, res.first_name, res.last_name, res.email,
                           b.name as barangay_name
                    FROM reports r
                    JOIN residents res ON r.resident_id = res.id
                    JOIN barangays b ON r.barangay_id = b.id";

            $params = [];

            if (!empty($filters)) {
                $conditions = [];
                foreach ($filters as $key => $value) {
                    if ($key === 'status') {
                        $conditions[] = "r.{$key} = ?";
                    } elseif ($key === 'type') {
                        $conditions[] = "r.{$key} = ?";
                    } elseif ($key === 'barangay_id') {
                        $conditions[] = "r.{$key} = ?";
                    }
                    $params[] = $value;
                }
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY r.created_at DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch reports: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update report status
     * @param int $id
     * @param string $status
     * @return array
     */
    public function updateStatus($id, $status) {
        $validStatuses = ['pending', 'investigating', 'resolved'];

        if (!in_array($status, $validStatuses)) {
            Middleware::sendError('Invalid status', 400);
        }

        return $this->update($id, ['status' => $status]);
    }

    /**
     * Get reports by type
     * @param string $type
     * @return array
     */
    public function getByType($type) {
        $validTypes = ['pollution', 'waste', 'illegal_dumping', 'noise', 'infrastructure', 'safety', 'other'];

        if (!in_array($type, $validTypes)) {
            Middleware::sendError('Invalid report type', 400);
        }

        return $this->getAll(['type' => $type]);
    }

    /**
     * Get pending reports
     * @return array
     */
    public function getPending() {
        return $this->getAll(['status' => 'pending']);
    }

    /**
     * Get resolved reports
     * @return array
     */
    public function getResolved() {
        return $this->getAll(['status' => 'resolved']);
    }

    /**
     * Handle image upload
     * @param array $file
     * @return string
     */
    private function handleImageUpload($file) {
        try {
            Security::validateFileUpload($file);

            $filename = Security::generateRandomString(16) . '_' . time() . '.' . strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $uploadPath = UPLOAD_DIR . 'reports/' . $filename;

            // Create directory if it doesn't exist
            $uploadDir = dirname($uploadPath);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                throw new Exception('Failed to move uploaded file');
            }

            return 'reports/' . $filename;
        } catch (Exception $e) {
            throw new Exception('Image upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Validate report data
     * @param array $data
     * @throws Exception
     */
    private function validateReportData($data) {
        $validTypes = ['pollution', 'waste', 'illegal_dumping', 'noise', 'infrastructure', 'safety', 'other'];

        if (!in_array($data['type'], $validTypes)) {
            throw new Exception('Invalid report type');
        }

        if (strlen($data['description']) < 10) {
            throw new Exception('Description must be at least 10 characters long');
        }

        if (!Security::validateEmail($data['email'])) {
            throw new Exception('Invalid email address');
        }
    }

    /**
     * Get or create resident
     * @param array $data
     * @return int
     */
    private function getOrCreateResident($data) {
        try {
            // Check if resident exists
            $stmt = $this->pdo->prepare("SELECT id FROM residents WHERE email = ?");
            $stmt->execute([$data['email']]);
            $resident = $stmt->fetch();

            if ($resident) {
                return $resident['id'];
            }

            // Create new resident
            $stmt = $this->pdo->prepare("
                INSERT INTO residents (first_name, last_name, email, phone, address, barangay_id)
                VALUES (?, ?, ?, ?, ?, 1)
            ");

            $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $data['phone'] ?? null,
                $data['address'] ?? 'To be updated'
            ]);

            return $this->pdo->lastInsertId();
        } catch (Exception $e) {
            throw new Exception('Failed to create resident: ' . $e->getMessage());
        }
    }

    /**
     * Send report notification
     * @param array $report
     */
    private function sendReportNotification($report) {
        // This would integrate with an email service
        // For now, we'll just log it
        $logData = [
            'report_id' => $report['id'],
            'type' => $report['type'],
            'status' => $report['status'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $logFile = __DIR__ . '/../logs/reports.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, json_encode($logData) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * Get report statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        COUNT(*) as total_reports,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating,
                        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                        SUM(CASE WHEN type = 'pollution' THEN 1 ELSE 0 END) as pollution_reports,
                        SUM(CASE WHEN type = 'waste' THEN 1 ELSE 0 END) as waste_reports
                    FROM reports
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            return $stmt->fetch();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch statistics: ' . $e->getMessage(), 500);
        }
    }
}
?>
