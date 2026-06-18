<?php
require_once __DIR__ . '/db.php';

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function getCurrentUser() {
    startSession();
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function register($username, $email, $password) {
    $db = getDB();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hash]);
        return ['success' => true, 'id' => $db->lastInsertId()];
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'UNIQUE') !== false) {
            return ['success' => false, 'error' => 'Username atau email sudah dipakai'];
        }
        return ['success' => false, 'error' => 'Gagal membuat akun'];
    }
}

function login($emailOrUser, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$emailOrUser, $emailOrUser]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        startSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Email/username atau password salah'];
}

function logout() {
    startSession();
    session_destroy();
    header('Location: index.php');
    exit;
}

// Fire level calculation: 7 stages based on % of total goals progress
function getFireLevel($percentage) {
    if ($percentage < 5)  return 0; // no fire
    if ($percentage < 20) return 1; // tiny ember
    if ($percentage < 35) return 2; // small flame
    if ($percentage < 50) return 3; // growing fire
    if ($percentage < 65) return 4; // strong fire
    if ($percentage < 80) return 5; // blazing fire
    if ($percentage < 100) return 6; // inferno
    return 7; // legendary flame (complete)
}
?>
