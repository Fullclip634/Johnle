<?php
/**
 * Announcement Controller
 * Handles community announcements
 */

require_once 'BaseController.php';

class AnnouncementController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'announcements';
        $this->fillable = ['title', 'content', 'type', 'priority', 'image_url', 'barangay_id'];
        $this->required = ['title', 'content'];
    }

    /**
     * Get announcements with optional filtering
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT a.*, b.name as barangay_name
                    FROM announcements a
                    JOIN barangays b ON a.barangay_id = b.id";

            $params = [];

            if (!empty($filters)) {
                $conditions = [];
                foreach ($filters as $key => $value) {
                    if ($key === 'type') {
                        $conditions[] = "a.{$key} = ?";
                    } elseif ($key === 'priority') {
                        $conditions[] = "a.{$key} = ?";
                    } elseif ($key === 'barangay_id') {
                        $conditions[] = "a.{$key} = ?";
                    }
                    $params[] = $value;
                }
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY a.priority DESC, a.created_at DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch announcements: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get recent announcements (last 30 days)
     * @param int $limit
     * @return array
     */
    public function getRecent($limit = 10) {
        try {
            $sql = "SELECT a.*, b.name as barangay_name
                    FROM announcements a
                    JOIN barangays b ON a.barangay_id = b.id
                    WHERE a.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ORDER BY a.priority DESC, a.created_at DESC
                    LIMIT ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$limit]);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch recent announcements: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get announcements by priority
     * @param string $priority
     * @return array
     */
    public function getByPriority($priority) {
        $validPriorities = ['low', 'medium', 'high'];

        if (!in_array($priority, $validPriorities)) {
            Middleware::sendError('Invalid priority level', 400);
        }

        return $this->getAll(['priority' => $priority]);
    }

    /**
     * Get emergency announcements
     * @return array
     */
    public function getEmergency() {
        return $this->getAll(['type' => 'emergency']);
    }

    /**
     * Get eco alerts
     * @return array
     */
    public function getEcoAlerts() {
        return $this->getAll(['type' => 'eco_alert']);
    }

    /**
     * Create announcement with image upload
     * @param array $data
     * @param array $files
     * @return array
     */
    public function createWithImage($data, $files = []) {
        try {
            // Handle image upload if provided
            if (!empty($files['image'])) {
                $data['image_url'] = $this->handleImageUpload($files['image']);
            }

            return $this->create($data);
        } catch (Exception $e) {
            Middleware::sendError('Failed to create announcement: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update announcement with image upload
     * @param int $id
     * @param array $data
     * @param array $files
     * @return array
     */
    public function updateWithImage($id, $data, $files = []) {
        try {
            // Handle image upload if provided
            if (!empty($files['image'])) {
                $data['image_url'] = $this->handleImageUpload($files['image']);
            }

            return $this->update($id, $data);
        } catch (Exception $e) {
            Middleware::sendError('Failed to update announcement: ' . $e->getMessage(), 500);
        }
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
            $uploadPath = UPLOAD_DIR . 'announcements/' . $filename;

            // Create directory if it doesn't exist
            $uploadDir = dirname($uploadPath);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                throw new Exception('Failed to move uploaded file');
            }

            return 'announcements/' . $filename;
        } catch (Exception $e) {
            throw new Exception('Image upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Get announcement statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        COUNT(*) as total_announcements,
                        SUM(CASE WHEN type = 'general' THEN 1 ELSE 0 END) as general,
                        SUM(CASE WHEN type = 'emergency' THEN 1 ELSE 0 END) as emergency,
                        SUM(CASE WHEN type = 'eco_alert' THEN 1 ELSE 0 END) as eco_alerts,
                        SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high_priority
                    FROM announcements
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
