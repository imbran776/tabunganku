<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
header('Content-Type: application/json');
startSession();

if (!isLoggedIn()) { echo json_encode(['success'=>false,'error'=>'Not logged in']); exit; }
$db = getDB();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $goalId = intval($_POST['goal_id'] ?? 0) ?: null;
    $date = $_POST['date'] ?? date('Y-m-d');

    if (!in_array($type, ['income','expense']) || $amount <= 0) {
        echo json_encode(['success'=>false,'error'=>'Data tidak valid']); exit;
    }

    // Validate date
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

    // Validate goal belongs to user
    if ($goalId) {
        $g = $db->prepare("SELECT id FROM goals WHERE id=? AND user_id=?");
        $g->execute([$goalId, $userId]);
        if (!$g->fetch()) $goalId = null;
    }

    try {
        $stmt = $db->prepare("INSERT INTO transactions (user_id, goal_id, type, amount, note, date) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$userId, $goalId, $type, $amount, $note, $date]);
        $txId = $db->lastInsertId();

        // Update goal current_amount
        if ($goalId) {
            if ($type === 'income') {
                $db->prepare("UPDATE goals SET current_amount = current_amount + ? WHERE id=? AND user_id=?")
                   ->execute([$amount, $goalId, $userId]);
            } else {
                $db->prepare("UPDATE goals SET current_amount = MAX(0, current_amount - ?) WHERE id=? AND user_id=?")
                   ->execute([$amount, $goalId, $userId]);
            }
            // Get updated goal
            $updGoal = $db->prepare("SELECT current_amount, target_amount FROM goals WHERE id=?");
            $updGoal->execute([$goalId]);
            $goal = $updGoal->fetch();
            $pct = $goal['target_amount'] > 0 ? min(100, round(($goal['current_amount']/$goal['target_amount'])*100,1)) : 0;
            echo json_encode(['success'=>true,'id'=>$txId,'goal_progress'=>$pct]);
        } else {
            echo json_encode(['success'=>true,'id'=>$txId]);
        }
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'error'=>'Gagal menyimpan: '.$e->getMessage()]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    if ($action === 'delete') {
        $id = intval($_GET['id']);
        // Get transaction first to reverse goal amount
        $tx = $db->prepare("SELECT * FROM transactions WHERE id=? AND user_id=?");
        $tx->execute([$id, $userId]);
        $txData = $tx->fetch();
        if ($txData) {
            if ($txData['goal_id']) {
                $reversal = $txData['type'] === 'income' ? -$txData['amount'] : $txData['amount'];
                $db->prepare("UPDATE goals SET current_amount = MAX(0, current_amount + ?) WHERE id=? AND user_id=?")
                   ->execute([$reversal, $txData['goal_id'], $userId]);
            }
            $db->prepare("DELETE FROM transactions WHERE id=? AND user_id=?")->execute([$id, $userId]);
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'error'=>'Transaksi tidak ditemukan']);
        }
        exit;
    }
    echo json_encode(['success'=>false,'error'=>'Unknown action']);
}
?>
