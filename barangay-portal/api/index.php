<?php
/**
 * Barangay Eco-Portal API
 * Main API entry point with routing
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';
require_once 'middleware.php';
require_once 'security.php';

// Apply middleware
Middleware::handleCors();
Middleware::rateLimit();

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];

// Remove query string from URI
$path = parse_url($requestUri, PHP_URL_PATH);

// Remove API base path
$path = str_replace('/api/v1', '', $path);
$path = str_replace('/api', '', $path);

// Split path into segments
$pathSegments = array_filter(explode('/', trim($path, '/')));

// Route to appropriate controller
try {
    switch ($pathSegments[0] ?? '') {
        case 'requests':
            require_once '../controllers/RequestController.php';
            $controller = new RequestController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (isset($data['status'])) {
                        $result = $controller->updateStatus($pathSegments[1], $data['status']);
                    } else {
                        $result = $controller->update($pathSegments[1], $data);
                    }
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        case 'announcements':
            require_once '../controllers/AnnouncementController.php';
            $controller = new AnnouncementController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->update($pathSegments[1], $data);
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        case 'officials':
            require_once '../controllers/OfficialController.php';
            $controller = new OfficialController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->update($pathSegments[1], $data);
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        case 'reports':
            require_once '../controllers/ReportController.php';
            $controller = new ReportController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (isset($data['status'])) {
                        $result = $controller->updateStatus($pathSegments[1], $data['status']);
                    } else {
                        $result = $controller->update($pathSegments[1], $data);
                    }
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        case 'feedbacks':
            require_once '../controllers/FeedbackController.php';
            $controller = new FeedbackController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->update($pathSegments[1], $data);
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        case 'environmental':
            require_once '../controllers/EnvironmentalController.php';
            $controller = new EnvironmentalController();

            switch ($method) {
                case 'GET':
                    if (isset($pathSegments[1])) {
                        $result = $controller->getById($pathSegments[1]);
                    } else {
                        $filters = $_GET;
                        $result = $controller->getAll($filters);
                    }
                    break;

                case 'POST':
                    $data = json_decode(file_get_contents('php://input'), true);
                    if (!$data) {
                        $data = $_POST;
                    }
                    $result = $controller->create($data);
                    break;

                case 'PUT':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for update', 400);
                    }
                    $data = json_decode(file_get_contents('php://input'), true);
                    $result = $controller->update($pathSegments[1], $data);
                    break;

                case 'DELETE':
                    if (!isset($pathSegments[1])) {
                        Middleware::sendError('ID required for deletion', 400);
                    }
                    $result = $controller->delete($pathSegments[1]);
                    break;

                default:
                    Middleware::sendError('Method not allowed', 405);
            }
            break;

        default:
            Middleware::sendError('Endpoint not found', 404);
    }

    // Return successful response
    Middleware::sendSuccess($result);

} catch (Exception $e) {
    Middleware::sendError('Internal server error: ' . $e->getMessage(), 500);
}
?>
