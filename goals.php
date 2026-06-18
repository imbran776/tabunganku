<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/flame.php';
requireLogin();
$db = getDB();
$userId = $_SESSION['user_id'];

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    header('Content-Type: application/json');
    
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $target = floatval($_POST['target_amount'] ?? 0);
        $emoji = $_POST['emoji'] ?? '🎯';
        $color = $_POST['color'] ?? '#f97316';
        $deadline = $_POST['deadline'] ?? null;
        
        if (!$name || $target <= 0) { echo json_encode(['success'=>false,'error'=>'Data tidak lengkap']); exit; }
        
        $stmt = $db->prepare("INSERT INTO goals (user_id, name, description, target_amount, emoji, color, deadline) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$userId, $name, $desc, $target, $emoji, $color, $deadline ?: null]);
        echo json_encode(['success'=>true, 'id'=>$db->lastInsertId()]);
        exit;
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM goals WHERE id=? AND user_id=?")->execute([$id, $userId]);
        $db->prepare("DELETE FROM transactions WHERE goal_id=? AND user_id=?")->execute([$id, $userId]);
        echo json_encode(['success'=>true]);
        exit;
    }
    
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $target = floatval($_POST['target_amount'] ?? 0);
        $emoji = $_POST['emoji'] ?? '🎯';
        $deadline = $_POST['deadline'] ?? null;
        $stmt = $db->prepare("UPDATE goals SET name=?,description=?,target_amount=?,emoji=?,deadline=? WHERE id=? AND user_id=?");
        $stmt->execute([$name, $desc, $target, $emoji, $deadline ?: null, $id, $userId]);
        echo json_encode(['success'=>true]);
        exit;
    }
}

$goalsStmt = $db->prepare("SELECT * FROM goals WHERE user_id=? ORDER BY created_at DESC");
$goalsStmt->execute([$userId]);
$goals = $goalsStmt->fetchAll();

function formatRp($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}
function formatRupiah($n) {
    if ($n >= 1000000) return 'Rp ' . number_format($n/1000000, 1, ',', '.') . ' Jt';
    if ($n >= 1000) return 'Rp ' . number_format($n/1000, 0, ',', '.') . ' Rb';
    return 'Rp ' . number_format($n, 0, ',', '.');
}

$fireLevels = [
    0 => ['emoji' => '🌑', 'label' => 'Belum Mulai'],
    1 => ['emoji' => '✨', 'label' => 'Percikan Api'],
    2 => ['emoji' => '🔥', 'label' => 'Nyala Kecil'],
    3 => ['emoji' => '🔥🔥', 'label' => 'Api Tumbuh'],
    4 => ['emoji' => '🔥💥', 'label' => 'Api Kuat'],
    5 => ['emoji' => '💥🌋', 'label' => 'Badai Api'],
    6 => ['emoji' => '🌋⚡', 'label' => 'Inferno'],
    7 => ['emoji' => '🌟🔥⚡', 'label' => 'LEGENDARY'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Tabungan - TabunganKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
    .goal-card-top {
        padding: 1.15rem 1.35rem;
        background: linear-gradient(135deg, #fff7ed 0%, #fef9f0 100%);
        border-bottom: 1px solid rgba(249,115,22,.08);
        display: flex; align-items: flex-start; gap: .9rem;
    }
    .goal-emoji-big { font-size: 2.2rem; flex-shrink:0; line-height:1; margin-top:.1rem; }
    .goal-card-body { padding: 1.25rem 1.35rem; }
    .goal-card-actions {
        display:flex; gap:.5rem; padding:.9rem 1.35rem;
        border-top:1px solid var(--gray-100); background:var(--gray-50);
    }
    .daily-target {
        background:#f0fdf4; border-radius:var(--r); padding:.7rem;
        text-align:center; border:1px solid rgba(34,197,94,.12);
    }
    .daily-target .val { font-family:'Plus Jakarta Sans',sans-serif; font-weight:800; color:var(--green-dark); font-size:1.05rem; }
    .daily-target .lbl { font-size:.72rem; color:var(--gray-400); font-weight:600; margin-top:1px; }
    </style>
</head>
<body>
<div class="app-layout">
<?php include 'includes/sidebar.php'; ?>
<main class="main-content">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
        <div>
            <div class="page-title">🎯 Target Tabunganku</div>
            <div class="page-subtitle">Kelola semua tujuan tabunganmu di sini</div>
        </div>
        <button class="btn btn-orange btn-lg" onclick="openModal('createModal')">
            ✨ Buat Target Baru
        </button>
    </div>

    <?php if (empty($goals)): ?>
    <div class="empty-state" style="padding:4rem;background:white;border-radius:24px;box-shadow:var(--shadow)">
        <div class="empty-icon">🎯</div>
        <h3>Belum ada target tabungan</h3>
        <p style="margin-bottom:1.5rem">Buat target pertamamu dan mulai perjalanan menabung!</p>
        <button class="btn btn-orange btn-lg" onclick="openModal('createModal')">✨ Buat Target Pertama</button>
    </div>
    <?php else: ?>
    <div class="goals-grid">
        <?php foreach ($goals as $goal):
            $pct = $goal['target_amount'] > 0 ? min(100, round(($goal['current_amount']/$goal['target_amount'])*100, 1)) : 0;
            $fl = getFireLevel($pct);
            $fire = $fireLevels[$fl];
            $remaining = max(0, $goal['target_amount'] - $goal['current_amount']);
            // Days until deadline
            $daysLeft = null;
            $dailyNeeded = null;
            if ($goal['deadline']) {
                $daysLeft = max(0, (strtotime($goal['deadline']) - time()) / 86400);
                $dailyNeeded = $daysLeft > 0 ? ceil($remaining / $daysLeft) : null;
            }
        ?>
        <div class="goal-card-full fade-in-up" id="goal-<?= $goal['id'] ?>">
            <div class="goal-card-top">
                <div class="goal-emoji-big"><?= $goal['emoji'] ?></div>
                <div style="flex:1">
                    <div style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:1.1rem;color:var(--gray-900)"><?= htmlspecialchars($goal['name']) ?></div>
                    <?php if ($goal['description']): ?>
                    <div style="font-size:0.8rem;color:var(--gray-500);margin-top:0.2rem"><?= htmlspecialchars($goal['description']) ?></div>
                    <?php endif; ?>
                    <?php if ($goal['deadline']): ?>
                    <div style="font-size:0.75rem;color:var(--purple);font-weight:600;margin-top:0.3rem">
                        📅 Target: <?= date('d M Y', strtotime($goal['deadline'])) ?>
                        <?php if ($daysLeft !== null): ?>
                        · <?= round($daysLeft) ?> hari lagi
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="text-align:center;flex-shrink:0">
                    <?= renderFlame($fl, 'sm', 'goal_' . $goal['id'], htmlspecialchars($goal['name']) . ' → ' . $fire['label']) ?>
                    <div style="font-size:0.68rem;color:var(--gray-500);margin-top:0.25rem;font-weight:600;max-width:64px;line-height:1.2"><?= $fire['label'] ?></div>
                </div>
            </div>
            <div class="goal-card-body">
                <!-- Progress amounts -->
                <div style="display:flex;justify-content:space-between;margin-bottom:0.75rem">
                    <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;color:var(--orange);font-size:1.3rem"><?= formatRp($goal['current_amount']) ?></span>
                    <span style="color:var(--gray-500);font-size:0.85rem;align-self:flex-end">dari <?= formatRupiah($goal['target_amount']) ?></span>
                </div>
                <!-- 7 api terpisah -->
                <div style="padding:0.5rem 0">
                    <?= renderFlameStages($pct, $fl, 'light') ?>
                </div>
                <!-- Progress bar -->
                <div class="progress-bar" style="height:10px;margin-top:0.75rem">
                    <div class="progress-fill" style="width:<?= $pct ?>%"></div>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:0.4rem">
                    <span style="font-weight:700;color:var(--orange);font-size:0.85rem"><?= $pct ?>% tercapai</span>
                    <span style="font-size:0.8rem;color:var(--gray-500)">Sisa: <?= formatRupiah($remaining) ?></span>
                </div>

                <?php if ($dailyNeeded && $remaining > 0): ?>
                <div class="daily-target" style="margin-top:1rem">
                    <div class="val"><?= formatRupiah($dailyNeeded) ?> / hari</div>
                    <div class="lbl">untuk mencapai target tepat waktu</div>
                </div>
                <?php endif; ?>

                <?php if ($pct >= 100): ?>
                <div style="text-align:center;padding:0.75rem;background:linear-gradient(135deg,#fef3c7,#fde68a);border-radius:12px;margin-top:1rem;font-weight:700;color:#92400e">
                    🏆 TARGET TERCAPAI! LUAR BIASA!
                </div>
                <?php endif; ?>
            </div>
            <div class="goal-card-actions">
                <button class="btn btn-green btn-sm" onclick="openAddSavings(<?= $goal['id'] ?>, '<?= htmlspecialchars($goal['name']) ?>')">💰 Tambah Tabungan</button>
                <button class="btn btn-ghost btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($goal)) ?>)">✏️ Edit</button>
                <button class="btn btn-danger btn-sm" onclick="deleteGoal(<?= $goal['id'] ?>, '<?= htmlspecialchars($goal['name']) ?>')">🗑️</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>
</div>

<!-- Create Modal -->
<div class="modal-overlay" id="createModal">
<div class="modal">
    <div class="modal-header">
        <div class="modal-title">✨ Buat Target Baru</div>
        <button class="modal-close" onclick="closeModal('createModal')">✕</button>
    </div>
    <div class="modal-body">
        <div class="form-group">
            <label class="form-label">Nama Target *</label>
            <input type="text" class="form-input" id="c_name" placeholder="Misal: Beli iPhone, Liburan Bali...">
        </div>
        <div class="form-group">
            <label class="form-label">Pilih Emoji</label>
            <div class="emoji-picker-row" id="emojiPicker">
                <?php foreach (['🎯','🏠','✈️','🚗','📱','💻','🎓','💍','🏋️','🌴','🎮','📷','🎸','🍕','⚽','🐕','🌺','🎁'] as $em): ?>
                <span class="emoji-opt" onclick="selectEmoji('<?= $em ?>')"><?= $em ?></span>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="c_emoji" value="🎯">
        </div>
        <div class="form-group">
            <label class="form-label">Deskripsi (opsional)</label>
            <input type="text" class="form-input" id="c_desc" placeholder="Ceritakan sedikit tentang target ini">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Target Jumlah (Rp) *</label>
                <div class="input-rp-wrapper">
                    <span class="input-rp-prefix">Rp</span>
                    <input type="text" inputmode="numeric" class="form-input" id="c_target" placeholder="5.000.000" oninput="formatRupiahInput(this)">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Deadline (opsional)</label>
                <input type="date" class="form-input" id="c_deadline" min="<?= date('Y-m-d') ?>">
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal('createModal')">Batal</button>
        <button class="btn btn-orange" onclick="createGoal()">✨ Buat Target</button>
    </div>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <div class="modal-title">✏️ Edit Target</div>
        <button class="modal-close" onclick="closeModal('editModal')">✕</button>
    </div>
    <div class="modal-body">
        <input type="hidden" id="e_id">
        <div class="form-group">
            <label class="form-label">Nama Target *</label>
            <input type="text" class="form-input" id="e_name">
        </div>
        <div class="form-group">
            <label class="form-label">Pilih Emoji</label>
            <div class="emoji-picker-row" id="emojiPickerEdit">
                <?php foreach (['🎯','🏠','✈️','🚗','📱','💻','🎓','💍','🏋️','🌴','🎮','📷','🎸','🍕','⚽','🐕','🌺','🎁'] as $em): ?>
                <span class="emoji-opt" onclick="selectEmojiEdit('<?= $em ?>')"><?= $em ?></span>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="e_emoji" value="🎯">
        </div>
        <div class="form-group">
            <label class="form-label">Deskripsi</label>
            <input type="text" class="form-input" id="e_desc">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Target Jumlah (Rp)</label>
                <div class="input-rp-wrapper">
                    <span class="input-rp-prefix">Rp</span>
                    <input type="text" inputmode="numeric" class="form-input" id="e_target" oninput="formatRupiahInput(this)">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Deadline</label>
                <input type="date" class="form-input" id="e_deadline">
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal('editModal')">Batal</button>
        <button class="btn btn-orange" onclick="saveEdit()">💾 Simpan</button>
    </div>
</div>
</div>

<!-- Add Savings Modal -->
<div class="modal-overlay" id="addSavingsModal">
<div class="modal">
    <div class="modal-header">
        <div class="modal-title">💰 Tambah Tabungan</div>
        <button class="modal-close" onclick="closeModal('addSavingsModal')">✕</button>
    </div>
    <div class="modal-body">
        <p style="color:var(--gray-500);margin-bottom:1rem" id="addSavingsGoalName"></p>
        <input type="hidden" id="as_goal_id">
        <div class="form-group">
            <label class="form-label">Jumlah Tabungan (Rp) *</label>
            <div class="input-rp-wrapper">
                <span class="input-rp-prefix">Rp</span>
                <input type="text" inputmode="numeric" class="form-input" id="as_amount" placeholder="0" oninput="formatRupiahInput(this)">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Catatan</label>
            <input type="text" class="form-input" id="as_note" placeholder="Dari mana uang ini?">
        </div>
        <div class="form-group">
            <label class="form-label">Tanggal</label>
            <input type="date" class="form-input" id="as_date" value="<?= date('Y-m-d') ?>">
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal('addSavingsModal')">Batal</button>
        <button class="btn btn-green" onclick="addSavings()">💰 Tambah Tabungan</button>
    </div>
</div>
</div>

<div class="toast" id="globalToast"></div>

<script src="js/format.js"></script>
<script src="js/fire-sound.js"></script>
<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

let selectedEmoji = '🎯';
function selectEmoji(em) {
    selectedEmoji = em;
    document.getElementById('c_emoji').value = em;
    document.querySelectorAll('#emojiPicker .emoji-opt').forEach(e => e.classList.remove('selected'));
    event.target.classList.add('selected');
}
let selectedEmojiEdit = '🎯';
function selectEmojiEdit(em) {
    selectedEmojiEdit = em;
    document.getElementById('e_emoji').value = em;
    document.querySelectorAll('#emojiPickerEdit .emoji-opt').forEach(e => e.classList.remove('selected'));
    event.target.classList.add('selected');
}

async function createGoal() {
    const name = document.getElementById('c_name').value.trim();
    const target = parseRupiah(document.getElementById('c_target').value);
    if (!name || !target || target <= 0) { showToast('⚠️ Nama dan target harus diisi', 'error'); return; }
    const fd = new FormData();
    fd.append('action','create');
    fd.append('name', name);
    fd.append('description', document.getElementById('c_desc').value);
    fd.append('target_amount', target);
    fd.append('emoji', document.getElementById('c_emoji').value);
    fd.append('deadline', document.getElementById('c_deadline').value);
    const r = await fetch('goals.php', {method:'POST', body:fd});
    const data = await r.json();
    if (data.success) { showToast('🎯 Target berhasil dibuat!', 'success'); setTimeout(()=>location.reload(), 800); }
    else { showToast('❌ '+data.error, 'error'); }
}

function openEdit(goal) {
    document.getElementById('e_id').value = goal.id;
    document.getElementById('e_name').value = goal.name;
    document.getElementById('e_desc').value = goal.description || '';
    setRupiahValue(document.getElementById('e_target'), goal.target_amount);
    document.getElementById('e_emoji').value = goal.emoji;
    document.getElementById('e_deadline').value = goal.deadline || '';
    selectedEmojiEdit = goal.emoji;
    document.querySelectorAll('#emojiPickerEdit .emoji-opt').forEach(e => {
        e.classList.toggle('selected', e.textContent === goal.emoji);
    });
    openModal('editModal');
}
async function saveEdit() {
    const target = parseRupiah(document.getElementById('e_target').value);
    const fd = new FormData();
    fd.append('action','edit');
    fd.append('id', document.getElementById('e_id').value);
    fd.append('name', document.getElementById('e_name').value);
    fd.append('description', document.getElementById('e_desc').value);
    fd.append('target_amount', target);
    fd.append('emoji', document.getElementById('e_emoji').value);
    fd.append('deadline', document.getElementById('e_deadline').value);
    const r = await fetch('goals.php', {method:'POST', body:fd});
    const data = await r.json();
    if (data.success) { showToast('✅ Berhasil diubah!', 'success'); setTimeout(()=>location.reload(), 800); }
    else { showToast('❌ Gagal', 'error'); }
}

async function deleteGoal(id, name) {
    if (!confirm(`Hapus target "${name}"? Semua data terkait akan ikut terhapus.`)) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    const r = await fetch('goals.php', {method:'POST', body:fd});
    const data = await r.json();
    if (data.success) { showToast('🗑️ Target dihapus', 'success'); setTimeout(()=>location.reload(), 800); }
}

function openAddSavings(goalId, goalName) {
    document.getElementById('as_goal_id').value = goalId;
    document.getElementById('addSavingsGoalName').textContent = '🎯 Target: ' + goalName;
    document.getElementById('as_amount').value = '';
    document.getElementById('as_note').value = '';
    document.getElementById('as_date').value = new Date().toISOString().split('T')[0];
    openModal('addSavingsModal');
}
async function addSavings() {
    const amount = parseRupiah(document.getElementById('as_amount').value);
    if (!amount || amount <= 0) { showToast('⚠️ Masukkan jumlah yang valid', 'error'); return; }
    const fd = new FormData();
    fd.append('type','income');
    fd.append('amount', amount);
    fd.append('note', document.getElementById('as_note').value || 'Tabungan');
    fd.append('goal_id', document.getElementById('as_goal_id').value);
    fd.append('date', document.getElementById('as_date').value);
    const r = await fetch('api/transaction.php', {method:'POST', body:fd});
    const data = await r.json();
    if (data.success) { showToast('💰 Tabungan berhasil ditambah!', 'success'); closeModal('addSavingsModal'); setTimeout(()=>location.reload(), 900); }
    else { showToast('❌ '+data.error, 'error'); }
}

// Close on outside click
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
});
</script>
</body>
</html>
