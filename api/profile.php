<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
header('Content-Type: application/json');
startSession();

if (!isLoggedIn()) { echo json_encode(['success'=>false,'error'=>'Belum login']); exit; }

$db     = getDB();
$userId = $_SESSION['user_id'];

/* ── GET: return current profile ── */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = getCurrentUser();
    echo json_encode([
        'success'      => true,
        'display_name' => $user['display_name'] ?? '',
        'username'     => $user['username'],
        'email'        => $user['email'],
        'avatar'       => $user['avatar'] ?? '',
    ]);
    exit;
}

/* ── POST: update profile ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'error'=>'Method salah']); exit; }

$action = $_POST['action'] ?? '';

/* ─── Update display_name ─── */
if ($action === 'update_name') {
    $name = trim($_POST['display_name'] ?? '');
    if (strlen($name) < 1) { echo json_encode(['success'=>false,'error'=>'Nama tidak boleh kosong']); exit; }
    if (strlen($name) > 50){ echo json_encode(['success'=>false,'error'=>'Nama maksimal 50 karakter']); exit; }

    $db->prepare("UPDATE users SET display_name=? WHERE id=?")->execute([$name, $userId]);
    $_SESSION['display_name'] = $name;
    echo json_encode(['success'=>true,'display_name'=>$name]);
    exit;
}

/* ─── Upload avatar ─── */
if ($action === 'upload_avatar') {
    if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success'=>false,'error'=>'File tidak diterima']); exit;
    }

    $file     = $_FILES['avatar'];
    $maxBytes = 3 * 1024 * 1024; // 3 MB
    if ($file['size'] > $maxBytes) { echo json_encode(['success'=>false,'error'=>'Ukuran file maksimal 3 MB']); exit; }

    // Validate mime type by reading magic bytes (safer than trusting the browser)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mime     = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    if (!isset($allowed[$mime])) { echo json_encode(['success'=>false,'error'=>'Format harus JPG, PNG, GIF, atau WebP']); exit; }

    $ext      = $allowed[$mime];
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
    $dest     = AVATAR_DIR . $filename;

    // Delete old avatar if exists
    $old = $db->prepare("SELECT avatar FROM users WHERE id=?");
    $old->execute([$userId]);
    $oldRow = $old->fetch();
    if (!empty($oldRow['avatar'])) {
        $oldPath = AVATAR_DIR . $oldRow['avatar'];
        if (file_exists($oldPath)) @unlink($oldPath);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        echo json_encode(['success'=>false,'error'=>'Gagal menyimpan file']); exit;
    }

    $db->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$filename, $userId]);
    echo json_encode(['success'=>true,'avatar'=>$filename,'url'=>'data/avatars/'.$filename]);
    exit;
}

/* ─── Remove avatar ─── */
if ($action === 'remove_avatar') {
    $row = $db->prepare("SELECT avatar FROM users WHERE id=?");
    $row->execute([$userId]);
    $r = $row->fetch();
    if (!empty($r['avatar'])) {
        $path = AVATAR_DIR . $r['avatar'];
        if (file_exists($path)) @unlink($path);
    }
    $db->prepare("UPDATE users SET avatar=NULL WHERE id=?")->execute([$userId]);
    echo json_encode(['success'=>true]);
    exit;
}

echo json_encode(['success'=>false,'error'=>'Aksi tidak dikenali']);
