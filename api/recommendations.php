<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../algorithm/BusRecommendation.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized', 'data' => null]);
    exit();
}

$database = new Database();
$db = $database->getConnection();
$engine = new BusRecommendation($db);

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 5;
$limit = max(1, min(20, $limit));

try {
    $recommendations = $engine->recommendForUser((int) $_SESSION['user_id'], $limit);
    echo json_encode([
        'success' => true,
        'message' => 'Recommendations generated',
        'data' => $recommendations,
    ]);
} catch (Throwable $e) {
    error_log('Recommendation API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to generate recommendations', 'data' => null]);
}
