<?php
/**
 * Feedback Controller
 * Handles community feedback and suggestions
 */

require_once 'BaseController.php';

class FeedbackController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'feedbacks';
        $this->fillable = ['type', 'content', 'rating', 'resident_id', 'barangay_id'];
        $this->required = ['type', 'content', 'rating', 'first_name', 'last_name', 'email'];
    }

    /**
     * Create feedback
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate input
            $this->validateFeedbackData($data);

            // Get or create resident
            $residentId = $this->getOrCreateResident($data);

            // Prepare feedback data
            $feedbackData = [
                'type' => $data['type'],
                'content' => $data['content'],
                'rating' => (int) $data['rating'],
                'resident_id' => $residentId,
                'barangay_id' => 1 // Default barangay
            ];

            // Create feedback
            $result = parent::create($feedbackData);

            // Send notification (optional)
            $this->sendFeedbackNotification($result);

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to create feedback: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get feedbacks with resident information
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT f.*, res.first_name, res.last_name, res.email,
                           b.name as barangay_name
                    FROM feedbacks f
                    JOIN residents res ON f.resident_id = res.id
                    JOIN barangays b ON f.barangay_id = b.id";

            $params = [];

            if (!empty($filters)) {
                $conditions = [];
                foreach ($filters as $key => $value) {
                    if ($key === 'type') {
                        $conditions[] = "f.{$key} = ?";
                    } elseif ($key === 'rating') {
                        $conditions[] = "f.{$key} = ?";
                    } elseif ($key === 'barangay_id') {
                        $conditions[] = "f.{$key} = ?";
                    } elseif ($key === 'limit') {
                        continue; // Handle limit separately
                    }
                    $params[] = $value;
                }
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY f.created_at DESC";

            if (isset($filters['limit'])) {
                $sql .= " LIMIT ?";
                $params[] = (int) $filters['limit'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch feedbacks: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get feedbacks by type
     * @param string $type
     * @return array
     */
    public function getByType($type) {
        $validTypes = ['suggestion', 'complaint', 'compliment', 'concern'];

        if (!in_array($type, $validTypes)) {
            Middleware::sendError('Invalid feedback type', 400);
        }

        return $this->getAll(['type' => $type]);
    }

    /**
     * Get feedbacks by rating
     * @param int $rating
     * @return array
     */
    public function getByRating($rating) {
        if (!is_numeric($rating) || $rating < 1 || $rating > 5) {
            Middleware::sendError('Invalid rating', 400);
        }

        return $this->getAll(['rating' => (int) $rating]);
    }

    /**
     * Get average rating
     * @return float
     */
    public function getAverageRating() {
        try {
            $stmt = $this->pdo->prepare("SELECT AVG(rating) as average_rating FROM feedbacks");
            $stmt->execute();

            $result = $stmt->fetch();
            return round((float) $result['average_rating'], 1);
        } catch (Exception $e) {
            Middleware::sendError('Failed to calculate average rating: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get feedback statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        COUNT(*) as total_feedbacks,
                        AVG(rating) as average_rating,
                        SUM(CASE WHEN type = 'suggestion' THEN 1 ELSE 0 END) as suggestions,
                        SUM(CASE WHEN type = 'complaint' THEN 1 ELSE 0 END) as complaints,
                        SUM(CASE WHEN type = 'compliment' THEN 1 ELSE 0 END) as compliments,
                        SUM(CASE WHEN type = 'concern' THEN 1 ELSE 0 END) as concerns,
                        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star_ratings,
                        SUM(CASE WHEN rating >= 4 THEN 1 ELSE 0 END) as positive_ratings
                    FROM feedbacks
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            $result = $stmt->fetch();
            $result['average_rating'] = round((float) $result['average_rating'], 1);

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch statistics: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Validate feedback data
     * @param array $data
     * @throws Exception
     */
    private function validateFeedbackData($data) {
        $validTypes = ['suggestion', 'complaint', 'compliment', 'concern'];

        if (!in_array($data['type'], $validTypes)) {
            throw new Exception('Invalid feedback type');
        }

        if (!isset($data['rating']) || !is_numeric($data['rating']) || $data['rating'] < 1 || $data['rating'] > 5) {
            throw new Exception('Rating must be between 1 and 5');
        }

        if (strlen($data['content']) < 10) {
            throw new Exception('Feedback content must be at least 10 characters long');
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
     * Send feedback notification
     * @param array $feedback
     */
    private function sendFeedbackNotification($feedback) {
        // This would integrate with an email service
        // For now, we'll just log it
        $logData = [
            'feedback_id' => $feedback['id'],
            'type' => $feedback['type'],
            'rating' => $feedback['rating'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $logFile = __DIR__ . '/../logs/feedbacks.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, json_encode($logData) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
?>
