<?php
/**
 * Environmental Controller
 * Handles environmental monitoring data
 */

require_once 'BaseController.php';

class EnvironmentalController extends BaseController {
    public function __construct() {
        parent::__construct();
        $this->table = 'environmental_data';
        $this->fillable = ['type', 'value', 'unit', 'location', 'measurement_date', 'barangay_id'];
        $this->required = ['type', 'value', 'unit'];
    }

    /**
     * Get environmental data with filters
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT ed.*, b.name as barangay_name
                    FROM environmental_data ed
                    JOIN barangays b ON ed.barangay_id = b.id";

            $params = [];
            $conditions = [];

            if (!empty($filters)) {
                foreach ($filters as $key => $value) {
                    if ($key === 'type') {
                        $conditions[] = "ed.{$key} = ?";
                    } elseif ($key === 'barangay_id') {
                        $conditions[] = "ed.{$key} = ?";
                    } elseif ($key === 'date_from') {
                        $conditions[] = "ed.measurement_date >= ?";
                    } elseif ($key === 'date_to') {
                        $conditions[] = "ed.measurement_date <= ?";
                    } elseif ($key === 'limit') {
                        continue; // Handle limit separately
                    }
                    $params[] = $value;
                }
            }

            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY ed.measurement_date DESC, ed.created_at DESC";

            if (isset($filters['limit'])) {
                $sql .= " LIMIT ?";
                $params[] = (int) $filters['limit'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch environmental data: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get latest environmental data for dashboard
     * @return array
     */
    public function getLatest() {
        try {
            $sql = "SELECT ed.type, ed.value, ed.unit, ed.location, ed.measurement_date, b.name as barangay_name
                    FROM environmental_data ed
                    JOIN barangays b ON ed.barangay_id = b.id
                    WHERE ed.measurement_date = (
                        SELECT MAX(measurement_date)
                        FROM environmental_data ed2
                        WHERE ed2.type = ed.type AND ed2.barangay_id = ed.barangay_id
                    )
                    ORDER BY ed.type";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            $results = $stmt->fetchAll();

            // Format for frontend
            $formatted = [];
            foreach ($results as $row) {
                $formatted[$row['type']] = [
                    'value' => (float) $row['value'],
                    'unit' => $row['unit'],
                    'location' => $row['location'],
                    'measurement_date' => $row['measurement_date'],
                    'barangay_name' => $row['barangay_name']
                ];
            }

            return $formatted;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch latest environmental data: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get environmental alerts based on thresholds
     * @return array
     */
    public function getAlerts() {
        try {
            $latest = $this->getLatest();
            $alerts = [];

            // Define thresholds for alerts
            $thresholds = [
                'air_quality' => ['max' => 100, 'level' => 'warning'],
                'water_quality' => ['min' => 6.5, 'max' => 8.5, 'level' => 'warning'],
                'waste_collection' => ['max' => 1500, 'level' => 'warning'] // kg threshold
            ];

            foreach ($latest as $type => $data) {
                if (isset($thresholds[$type])) {
                    $threshold = $thresholds[$type];
                    $value = $data['value'];

                    $alertTriggered = false;
                    if (isset($threshold['max']) && $value > $threshold['max']) {
                        $alertTriggered = true;
                    } elseif (isset($threshold['min']) && $value < $threshold['min']) {
                        $alertTriggered = true;
                    }

                    if ($alertTriggered) {
                        $alerts[] = [
                            'type' => $type,
                            'level' => $threshold['level'],
                            'message' => $this->getAlertMessage($type, $value, $data['unit']),
                            'value' => $value,
                            'unit' => $data['unit'],
                            'location' => $data['location'],
                            'timestamp' => date('c')
                        ];
                    }
                }
            }

            return $alerts;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch environmental alerts: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get environmental statistics
     * @return array
     */
    public function getStats() {
        try {
            $sql = "SELECT
                        type,
                        COUNT(*) as total_readings,
                        AVG(value) as average_value,
                        MIN(value) as min_value,
                        MAX(value) as max_value,
                        MAX(measurement_date) as latest_date
                    FROM environmental_data
                    WHERE measurement_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY type";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();

            $results = $stmt->fetchAll();

            // Format results
            $stats = [];
            foreach ($results as $row) {
                $stats[$row['type']] = [
                    'total_readings' => (int) $row['total_readings'],
                    'average_value' => round((float) $row['average_value'], 2),
                    'min_value' => (float) $row['min_value'],
                    'max_value' => (float) $row['max_value'],
                    'latest_date' => $row['latest_date']
                ];
            }

            return $stats;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch environmental statistics: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get air quality data
     * @return array
     */
    public function getAirQuality() {
        return $this->getAll(['type' => 'air_quality', 'limit' => 10]);
    }

    /**
     * Get waste collection data
     * @return array
     */
    public function getWasteCollection() {
        return $this->getAll(['type' => 'waste_collection', 'limit' => 10]);
    }

    /**
     * Get water quality data
     * @return array
     */
    public function getWaterQuality() {
        return $this->getAll(['type' => 'water_quality', 'limit' => 10]);
    }

    /**
     * Generate alert message based on type and value
     * @param string $type
     * @param float $value
     * @param string $unit
     * @return string
     */
    private function getAlertMessage($type, $value, $unit) {
        $messages = [
            'air_quality' => "Air quality index has reached {$value} {$unit}. Consider limiting outdoor activities.",
            'water_quality' => "Water quality reading is {$value} {$unit}. This may indicate water contamination.",
            'waste_collection' => "Waste collection has exceeded {$value} {$unit}. Immediate attention required."
        ];

        return $messages[$type] ?? "Environmental alert: {$type} reading is {$value} {$unit}";
    }

    /**
     * Create environmental reading with validation
     * @param array $data
     * @return array
     */
    public function create($data) {
        // Validate environmental data
        $this->validateEnvironmentalData($data);

        // Set default barangay if not provided
        if (!isset($data['barangay_id'])) {
            $data['barangay_id'] = 1;
        }

        // Set measurement date if not provided
        if (!isset($data['measurement_date'])) {
            $data['measurement_date'] = date('Y-m-d');
        }

        return parent::create($data);
    }

    /**
     * Validate environmental data
     * @param array $data
     * @throws Exception
     */
    private function validateEnvironmentalData($data) {
        $validTypes = ['air_quality', 'waste_collection', 'water_quality'];

        if (!in_array($data['type'], $validTypes)) {
            throw new Exception('Invalid environmental data type');
        }

        if (!is_numeric($data['value'])) {
            throw new Exception('Value must be numeric');
        }

        // Type-specific validation
        switch ($data['type']) {
            case 'air_quality':
                if ($data['value'] < 0 || $data['value'] > 500) {
                    throw new Exception('Air quality index must be between 0 and 500');
                }
                break;
            case 'waste_collection':
                if ($data['value'] < 0) {
                    throw new Exception('Waste collection value cannot be negative');
                }
                break;
            case 'water_quality':
                if ($data['value'] < 0 || $data['value'] > 14) {
                    throw new Exception('Water quality pH must be between 0 and 14');
                }
                break;
        }
    }
}
?>
