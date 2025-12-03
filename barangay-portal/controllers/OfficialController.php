<?php
/**
 * Official Controller
 * Handles barangay officials directory
 */

require_once 'BaseController.php';

class OfficialController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'officials';
        $this->fillable = ['name', 'position', 'email', 'phone', 'image', 'barangay_id', 'display_order'];
        $this->required = ['name', 'position'];
    }

    /**
     * Get officials with barangay information
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT o.*, b.name as barangay_name
                    FROM officials o
                    JOIN barangays b ON o.barangay_id = b.id";

            $params = [];

            if (!empty($filters)) {
                $conditions = [];
                foreach ($filters as $key => $value) {
                    if ($key === 'barangay_id') {
                        $conditions[] = "o.{$key} = ?";
                    } elseif ($key === 'position') {
                        $conditions[] = "o.{$key} LIKE ?";
                        $params[] = '%' . $value . '%';
                        continue;
                    }
                    $params[] = $value;
                }
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY o.display_order ASC, o.created_at DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch officials: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get officials by barangay
     * @param int $barangayId
     * @return array
     */
    public function getByBarangay($barangayId) {
        return $this->getAll(['barangay_id' => $barangayId]);
    }

    /**
     * Get barangay captain
     * @param int $barangayId
     * @return array
     */
    public function getCaptain($barangayId = 1) {
        try {
            $sql = "SELECT o.*, b.name as barangay_name
                    FROM officials o
                    JOIN barangays b ON o.barangay_id = b.id
                    WHERE o.barangay_id = ? AND LOWER(o.position) LIKE '%captain%'
                    ORDER BY o.display_order ASC
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$barangayId]);

            $result = $stmt->fetch();
            if (!$result) {
                Middleware::sendError('Captain not found', 404);
            }

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch captain: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get barangay secretary
     * @param int $barangayId
     * @return array
     */
    public function getSecretary($barangayId = 1) {
        try {
            $sql = "SELECT o.*, b.name as barangay_name
                    FROM officials o
                    JOIN barangays b ON o.barangay_id = b.id
                    WHERE o.barangay_id = ? AND LOWER(o.position) LIKE '%secretary%'
                    ORDER BY o.display_order ASC
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$barangayId]);

            $result = $stmt->fetch();
            if (!$result) {
                Middleware::sendError('Secretary not found', 404);
            }

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch secretary: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get barangay treasurer
     * @param int $barangayId
     * @return array
     */
    public function getTreasurer($barangayId = 1) {
        try {
            $sql = "SELECT o.*, b.name as barangay_name
                    FROM officials o
                    JOIN barangays b ON o.barangay_id = b.id
                    WHERE o.barangay_id = ? AND LOWER(o.position) LIKE '%treasurer%'
                    ORDER BY o.display_order ASC
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$barangayId]);

            $result = $stmt->fetch();
            if (!$result) {
                Middleware::sendError('Treasurer not found', 404);
            }

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch treasurer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get barangay kagawads (councilors)
     * @param int $barangayId
     * @return array
     */
    public function getKagawads($barangayId = 1) {
        try {
            $sql = "SELECT o.*, b.name as barangay_name
                    FROM officials o
                    JOIN barangays b ON o.barangay_id = b.id
                    WHERE o.barangay_id = ? AND LOWER(o.position) LIKE '%kagawad%'
                    ORDER BY o.display_order ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$barangayId]);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch kagawads: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create official with image upload
     * @param array $data
     * @param array $files
     * @return array
     */
    public function createWithImage($data, $files = []) {
        try {
            // Handle image upload if provided
            if (!empty($files['image'])) {
                $data['image'] = $this->handleImageUpload($files['image']);
            }

            return $this->create($data);
        } catch (Exception $e) {
            Middleware::sendError('Failed to create official: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update official with image upload
     * @param int $id
     * @param array $data
     * @param array $files
     * @return array
     */
    public function updateWithImage($id, $data, $files = []) {
        try {
            // Handle image upload if provided
            if (!empty($files['image'])) {
                $data['image'] = $this->handleImageUpload($files['image']);
            }

            return $this->update($id, $data);
        } catch (Exception $e) {
            Middleware::sendError('Failed to update official: ' . $e->getMessage(), 500);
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
            $uploadPath = UPLOAD_DIR . 'officials/' . $filename;

            // Create directory if it doesn't exist
            $uploadDir = dirname($uploadPath);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                throw new Exception('Failed to move uploaded file');
            }

            return 'officials/' . $filename;
        } catch (Exception $e) {
            throw new Exception('Image upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Update display order
     * @param int $id
     * @param int $displayOrder
     * @return array
     */
    public function updateDisplayOrder($id, $displayOrder) {
        if (!is_numeric($displayOrder) || $displayOrder < 0) {
            Middleware::sendError('Invalid display order', 400);
        }

        return $this->update($id, ['display_order' => (int) $displayOrder]);
    }

    /**
     * Get officials statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        COUNT(*) as total_officials,
                        COUNT(DISTINCT barangay_id) as total_barangays,
                        SUM(CASE WHEN LOWER(position) LIKE '%captain%' THEN 1 ELSE 0 END) as captains,
                        SUM(CASE WHEN LOWER(position) LIKE '%secretary%' THEN 1 ELSE 0 END) as secretaries,
                        SUM(CASE WHEN LOWER(position) LIKE '%treasurer%' THEN 1 ELSE 0 END) as treasurers,
                        SUM(CASE WHEN LOWER(position) LIKE '%kagawad%' THEN 1 ELSE 0 END) as kagawads
                    FROM officials";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            return $stmt->fetch();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch statistics: ' . $e->getMessage(), 500);
        }
    }
}
?>
