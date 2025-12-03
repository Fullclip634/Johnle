<?php
/**
 * Request Controller
 * Handles service requests (certificates, permits, assistance)
 */

require_once 'BaseController.php';

class RequestController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'requests';
        $this->fillable = ['type', 'sub_type', 'details', 'status', 'resident_id', 'barangay_id'];
        $this->required = ['type', 'sub_type', 'details', 'first_name', 'last_name', 'email'];
    }

    /**
     * Create new service request
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate input
            $this->validateRequestData($data);

            // Get or create resident
            $residentId = $this->getOrCreateResident($data);

            // Prepare request data
            $requestData = [
                'type' => $data['service_type'],
                'sub_type' => $data['sub_type'],
                'details' => $data['details'],
                'status' => 'pending',
                'resident_id' => $residentId,
                'barangay_id' => 1 // Default barangay, can be made dynamic later
            ];

            // Create request
            $result = parent::create($requestData);

            // Send notification email (optional)
            $this->sendRequestNotification($result, $data);

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to create request: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get requests with resident information
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT r.*, res.first_name, res.last_name, res.email, res.phone,
                           b.name as barangay_name
                    FROM requests r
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
            Middleware::sendError('Failed to fetch requests: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update request status
     * @param int $id
     * @param string $status
     * @return array
     */
    public function updateStatus($id, $status) {
        $validStatuses = ['pending', 'processing', 'completed', 'rejected'];

        if (!in_array($status, $validStatuses)) {
            Middleware::sendError('Invalid status', 400);
        }

        return $this->update($id, ['status' => $status]);
    }

    /**
     * Get request statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        COUNT(*) as total_requests,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                    FROM requests
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            return $stmt->fetch();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch statistics: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Validate request data
     * @param array $data
     * @throws Exception
     */
    private function validateRequestData($data) {
        $validTypes = ['certificate', 'permit', 'assistance'];
        $validSubTypes = [
            'certificate' => ['barangay_clearance', 'residency', 'indigency'],
            'permit' => ['business', 'construction', 'event'],
            'assistance' => ['medical', 'educational', 'emergency']
        ];

        if (!in_array($data['service_type'], $validTypes)) {
            throw new Exception('Invalid service type');
        }

        if (!isset($validSubTypes[$data['service_type']]) ||
            !in_array($data['sub_type'], $validSubTypes[$data['service_type']])) {
            throw new Exception('Invalid service sub-type');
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
     * Send request notification
     * @param array $request
     * @param array $formData
     */
    private function sendRequestNotification($request, $formData) {
        // This would integrate with an email service
        // For now, we'll just log it
        $logData = [
            'request_id' => $request['id'],
            'email' => $formData['email'],
            'type' => $request['type'],
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $logFile = __DIR__ . '/../logs/notifications.log';
        $logDir = dirname($logFile);

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents($logFile, json_encode($logData) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
?>
