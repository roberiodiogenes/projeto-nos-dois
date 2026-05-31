<?php
// api/couple.php — Endpoints REST para dados do casal
require_once __DIR__ . '/../includes/config.php';
startSession();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = getDB();
$couple = getCurrentCouple();

if (!$couple) {
    http_response_code(403);
    echo json_encode(['error' => 'No couple found']);
    exit;
}

$action = $_GET['action'] ?? '';
$coupleId = $couple['id'];

switch ($action) {

    case 'stats':
        $stats = [];
        foreach (['timeline_events' => 'events', 'photos' => 'photos', 'letters' => 'letters', 'vouchers' => 'vouchers', 'time_capsules' => 'capsules', 'albums' => 'albums'] as $table => $key) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM $table WHERE couple_id = ?");
            $stmt->execute([$coupleId]);
            $stats[$key] = (int)$stmt->fetchColumn();
        }

        if ($couple['relationship_start']) {
            $stats['days_together'] = (new DateTime())->diff(new DateTime($couple['relationship_start']))->days;
        } else {
            $stats['days_together'] = 0;
        }

        echo json_encode(['success' => true, 'stats' => $stats]);
        break;

    case 'timeline':
        $limit = min((int)($_GET['limit'] ?? 10), 50);
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $stmt = $db->prepare("SELECT te.*, u.name as author_name FROM timeline_events te
            JOIN users u ON te.created_by = u.id
            WHERE te.couple_id = ? ORDER BY te.event_date DESC LIMIT ? OFFSET ?");
        $stmt->execute([$coupleId, $limit, $offset]);
        $events = $stmt->fetchAll();
        echo json_encode(['success' => true, 'events' => $events]);
        break;

    case 'upcoming_capsules':
        $stmt = $db->prepare("SELECT id, title, unlock_date FROM time_capsules
            WHERE couple_id = ? AND is_locked = 1 AND is_opened = 0
            ORDER BY unlock_date ASC LIMIT 5");
        $stmt->execute([$coupleId]);
        echo json_encode(['success' => true, 'capsules' => $stmt->fetchAll()]);
        break;

    case 'unread_letters':
        $stmt = $db->prepare("SELECT COUNT(*) FROM letters
            WHERE couple_id = ? AND recipient_id = ? AND is_read = 0
            AND (letter_type = 'open' OR (open_date IS NOT NULL AND open_date <= NOW()) OR open_date IS NULL)");
        $stmt->execute([$coupleId, $_SESSION['user_id']]);
        echo json_encode(['success' => true, 'count' => (int)$stmt->fetchColumn()]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}
