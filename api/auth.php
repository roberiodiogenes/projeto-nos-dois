<?php
require_once __DIR__ . '/../includes/config.php';
startSession();

$action = $_GET['action'] ?? '';

if ($action === 'logout') {
    session_destroy();
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Action not found']);
