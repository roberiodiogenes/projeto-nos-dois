<?php
require_once __DIR__ . '/includes/admin-config.php';
startSession();
unset($_SESSION['admin_id']);
header('Location: ' . BASE_URL . '/admin/index.php');
exit;
