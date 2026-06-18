<?php
require_once '../includes/auth.php';
startSession();
if (!isLoggedIn()) { http_response_code(401); exit; }

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    $_SESSION['focus_goal'] = $id;
}
echo json_encode(['ok' => true, 'focus' => $id]);
