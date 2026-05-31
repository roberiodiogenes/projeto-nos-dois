<?php
// admin/includes/admin-config.php
require_once __DIR__ . '/../../includes/config.php';

function requireAdmin(): void {
    startSession();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/index.php?msg=auth');
        exit;
    }
}

function getCurrentAdmin(): ?array {
    startSession();
    if (!isset($_SESSION['admin_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE id=? AND is_active=1");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch() ?: null;
}

function adminLog(string $action, string $detail = ''): void {
    // Futuramente: logar ações admin no BD
}
