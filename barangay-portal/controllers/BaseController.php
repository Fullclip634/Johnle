<?php
/**
 * Base Controller
 * Provides common CRUD operations for all controllers
 */

require_once '../api/config.php';
require_once '../api/security.php';
require_once '../api/middleware.php';

abstract class BaseController {
    protected $pdo;
    protected $table;
    protected $fillable = [];
    protected $required = [];

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        try {
            $this->pdo = Config::getConnection();
        } catch (Exception $e) {
            Middleware::sendError('Database connection failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get all records with optional filters
     * @param array $filters
     * @return array
     */
    public function getAll($filters = []) {
        try {
            $sql = "SELECT * FROM {$this->table}";

            $params = [];
            $conditions = [];

            if (!empty($filters)) {
                foreach ($filters as $key => $value) {
                    if ($key === 'limit') {
                        continue; // Handle limit separately
                    }
                    $conditions[] = "{$key} = ?";
                    $params[] = $value;
                }
            }

            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY created_at DESC";

            if (isset($filters['limit'])) {
                $sql .= " LIMIT ?";
                $params[] = (int) $filters['limit'];
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch records: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get single record by ID
     * @param int $id
     * @return array
     */
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);

            $result = $stmt->fetch();
            if (!$result) {
                Middleware::sendError('Record not found', 404);
            }

            return $result;
        } catch (Exception $e) {
            Middleware::sendError('Failed to fetch record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create new record
     * @param array $data
     * @return array
     */
    public function create($data) {
        try {
            // Validate required fields
            $this->validateRequired($data);

            // Sanitize input
            $data = Security::sanitizeInput($data);

            // Filter fillable fields
            $filteredData = array_intersect_key($data, array_flip($this->fillable));

            // Add timestamps
            $filteredData['created_at'] = date('Y-m-d H:i:s');
            $filteredData['updated_at'] = date('Y-m-d H:i:s');

            // Build SQL
            $columns = array_keys($filteredData);
            $placeholders = str_repeat('?,', count($columns) - 1) . '?';

            $sql = "INSERT INTO {$this->table} (" . implode(',', $columns) . ") VALUES ({$placeholders})";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($filteredData));

            $id = $this->pdo->lastInsertId();

            // Return created record
            return $this->getById($id);
        } catch (Exception $e) {
            Middleware::sendError('Failed to create record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update existing record
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        try {
            // Sanitize input
            $data = Security::sanitizeInput($data);

            // Filter fillable fields
            $filteredData = array_intersect_key($data, array_flip($this->fillable));

            // Add update timestamp
            $filteredData['updated_at'] = date('Y-m-d H:i:s');

            if (empty($filteredData)) {
                Middleware::sendError('No valid fields to update', 400);
            }

            // Build SQL
            $setParts = [];
            $params = [];
            foreach ($filteredData as $column => $value) {
                $setParts[] = "{$column} = ?";
                $params[] = $value;
            }
            $params[] = $id;

            $sql = "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE id = ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                Middleware::sendError('Record not found or no changes made', 404);
            }

            // Return updated record
            return $this->getById($id);
        } catch (Exception $e) {
            Middleware::sendError('Failed to update record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete record by ID
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                Middleware::sendError('Record not found', 404);
            }

            return true;
        } catch (Exception $e) {
            Middleware::sendError('Failed to delete record: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Search records by query
     * @param string $query
     * @param array $fields
     * @return array
     */
    public function search($query, $fields = ['title', 'content', 'description']) {
        try {
            $conditions = [];
            $params = [];

            foreach ($fields as $field) {
                $conditions[] = "{$field} LIKE ?";
                $params[] = "%{$query}%";
            }

            $sql = "SELECT * FROM {$this->table} WHERE " . implode(' OR ', $conditions) . " ORDER BY created_at DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            Middleware::sendError('Search failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Validate required fields
     * @param array $data
     * @throws Exception
     */
    protected function validateRequired($data) {
        $missing = [];
        foreach ($this->required as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
    }

    /**
     * Get records count
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        try {
            $sql = "SELECT COUNT(*) as count FROM {$this->table}";

            $params = [];
            if (!empty($filters)) {
                $conditions = [];
                foreach ($filters as $key => $value) {
                    $conditions[] = "{$key} = ?";
                    $params[] = $value;
                }
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $result = $stmt->fetch();
            return (int) $result['count'];
        } catch (Exception $e) {
            Middleware::sendError('Failed to count records: ' . $e->getMessage(), 500);
        }
    }
}
?>
