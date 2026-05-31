<?php
require_once __DIR__ . '/../includes/config.php';
startSession();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$data  = json_decode(file_get_contents('php://input'), true);
$theme = $data['theme'] ?? '';

$allowed = ['classic', 'masculine', 'feminine'];
if (!in_array($theme, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'Invalid theme']);
    exit;
}

// Salvar preferência INDIVIDUAL do usuário logado
if (isset($_SESSION['user_id'])) {
    try {
        $db = getDB();
        $db->prepare("UPDATE users SET preferred_theme = ? WHERE id = ?")
           ->execute([$theme, $_SESSION['user_id']]);
        echo json_encode(['success' => true, 'theme' => $theme]);
    } catch (Exception $e) {
        // Coluna ainda não existe (antes de rodar a migration) — fallback na sessão
        $_SESSION['user_theme'] = $theme;
        echo json_encode(['success' => true, 'theme' => $theme, 'notice' => 'session_only']);
    }
    exit;
}

// Usuário não logado: apenas sessão
$_SESSION['user_theme'] = $theme;
echo json_encode(['success' => true, 'theme' => $theme]);
