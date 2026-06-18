<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$db = getDB();
$userId = $_SESSION['user_id'];

$filterType  = $_GET['type']  ?? 'all';
$filterMonth = $_GET['month'] ?? date('Y-m');

// Goals untuk dropdown
$goalsStmt = $db->prepare("SELECT id, name, emoji FROM goals WHERE user_id=? AND status='active' ORDER BY name");
$goalsStmt->execute([$userId]);
$goals = $goalsStmt->fetchAll();

// Transaksi dengan filter
$where  = "WHERE t.user_id=?";
$params = [$userId];
if ($filterType !== 'all') { $where .= " AND t.type=?"; $params[] = $filterType; }
if ($filterMonth)          { $where .= " AND strftime('%Y-%m', t.date)=?"; $params[] = $filterMonth; }

$txStmt = $db->prepare("
    SELECT t.*, g.name as goal_name, g.emoji as goal_emoji
    FROM transactions t
    LEFT JOIN goals g ON t.goal_id = g.id
    $where
    ORDER BY t.date DESC, t.created_at DESC
");
$txStmt->execute($params);
$transactions = $txStmt->fetchAll();

// Ringkasan bulan ini
$summStmt = $db->prepare("
    SELECT type, COALESCE(SUM(amount),0) as total
    FROM transactions
    WHERE user_id=? AND strftime('%Y-%m', date)=?
    GROUP BY type
");
$summStmt->execute([$userId, $filterMonth]);
$monthSumm = [];
foreach ($summStmt->fetchAll() as $s) $monthSumm[$s['type']] = $s['total'];
$monthIncome  = $monthSumm['income']  ?? 0;
$monthExpense = $monthSumm['expense'] ?? 0;
$monthNet     = $monthIncome - $monthExpense;

function fRp($n)      { return 'Rp ' . number_format($n, 0, ',', '.'); }
function fRpShort($n) {
    if ($n >= 1000000) return 'Rp ' . number_format($n/1000000, 1, ',', '.') . ' Jt';
    if ($n >= 1000)    return 'Rp ' . number_format($n/1000,    0, ',', '.') . ' Rb';
    return 'Rp ' . number_format($n, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - TabunganKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
    .filter-bar { display:flex; gap:.6rem; margin-bottom:1.25rem; flex-wrap:wrap; align-items:center; }
    .filter-pill {
        padding:.42rem .9rem; border-radius:var(--r-full);
        border:1.5px solid var(--gray-200); background:white;
        cursor:pointer; font-weight:600; font-size:.82rem;
        transition:all var(--t-fast); text-decoration:none; color:var(--gray-600);
    }
    .filter-pill:hover { border-color:var(--orange); color:var(--orange); }
    .filter-pill.active { border-color:var(--orange); background:var(--orange-bg); color:var(--orange-dark); }
    .summary-banner {
        display:grid; grid-template-columns:repeat(3,1fr); gap:.85rem;
        background:white; border-radius:var(--r-xl); padding:1.15rem;
        box-shadow:var(--shadow-sm); margin-bottom:1.25rem;
        border:1px solid var(--gray-100);
    }
    .summary-item { text-align:center; }
    .summary-item-label { font-size:.7rem; font-weight:700; color:var(--gray-400); text-transform:uppercase; letter-spacing:.05em; margin-bottom:.3rem; }
    .summary-item-value { font-family:'Plus Jakarta Sans',sans-serif; font-weight:800; font-size:1.15rem; }
    .tx-date-header {
        font-size:.72rem; font-weight:700; color:var(--gray-400);
        padding:.55rem 0 .3rem; text-transform:uppercase; letter-spacing:.07em;
        border-bottom:1px solid var(--gray-100); margin-bottom:.4rem; margin-top:.65rem;
    }
    .tx-date-header:first-child { margin-top:0; }
    .type-toggle { display:flex; background:var(--gray-100); border-radius:var(--r); padding:3px; gap:3px; }
    .type-btn {
        flex:1; padding:.6rem; border:none; border-radius:var(--r-sm); cursor:pointer;
        font-weight:700; font-size:.875rem; font-family:inherit;
        transition:all var(--t-fast); background:transparent; color:var(--gray-400);
    }
    .type-btn.active.income  { background:white; color:var(--green-dark); box-shadow:var(--shadow-xs); }
    .type-btn.active.expense { background:white; color:var(--red-dark);   box-shadow:var(--shadow-xs); }
    @media(max-width:640px) {
        .summary-banner { grid-template-columns:1fr 1fr; }
        .summary-banner .summary-item:last-child { grid-column:1/-1; }
    }
    </style>
</head>
<body>
<div class="app-layout">
<?php include 'includes/sidebar.php'; ?>
<main class="main-content">

    <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
        <div>
            <div class="page-title">💸 Pemasukan & Pengeluaran</div>
            <div class="page-subtitle">Catat semua pergerakan uangmu</div>
        </div>
        <button class="btn btn-orange" onclick="openAddModal()">+ Tambah Transaksi</button>
    </div>

    <!-- Ringkasan Bulan Ini -->
    <div class="summary-banner">
        <div class="summary-item">
            <div class="summary-item-label">💰 Pemasukan <?= date('M Y', strtotime($filterMonth.'-01')) ?></div>
            <div class="summary-item-value" style="color:var(--green)">+<?= fRpShort($monthIncome) ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-item-label">💸 Pengeluaran <?= date('M Y', strtotime($filterMonth.'-01')) ?></div>
            <div class="summary-item-value" style="color:var(--red)">-<?= fRpShort($monthExpense) ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-item-label">📊 Bersih</div>
            <div class="summary-item-value" style="color:<?= $monthNet >= 0 ? 'var(--green)' : 'var(--red)' ?>">
                <?= ($monthNet >= 0 ? '+' : '') . fRpShort($monthNet) ?>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-bar">
        <a href="?type=all&month=<?= $filterMonth ?>"     class="filter-pill <?= $filterType==='all'     ? 'active' : '' ?>">Semua</a>
        <a href="?type=income&month=<?= $filterMonth ?>"  class="filter-pill <?= $filterType==='income'  ? 'active' : '' ?>">💰 Pemasukan</a>
        <a href="?type=expense&month=<?= $filterMonth ?>" class="filter-pill <?= $filterType==='expense' ? 'active' : '' ?>">💸 Pengeluaran</a>
        <input type="month" class="form-input" style="width:auto;padding:.45rem .75rem"
               value="<?= htmlspecialchars($filterMonth) ?>"
               onchange="location.href='?type=<?= htmlspecialchars($filterType) ?>&month='+this.value">
    </div>

    <!-- Daftar Transaksi -->
    <div class="card" id="txList">
        <?php if (empty($transactions)): ?>
        <div class="empty-state">
            <div class="empty-icon">💸</div>
            <h3>Belum ada transaksi</h3>
            <p>Mulai catat pemasukan atau pengeluaranmu!</p>
            <button class="btn btn-orange" style="margin-top:1rem" onclick="openAddModal()">+ Tambah Sekarang</button>
        </div>
        <?php else: ?>
            <?php
            $currentDate = null;
            foreach ($transactions as $tx):
                if ($tx['date'] !== $currentDate):
                    if ($currentDate !== null) echo '</div>';
                    $currentDate = $tx['date'];
                    $today     = date('Y-m-d');
                    $yesterday = date('Y-m-d', strtotime('-1 day'));
                    if ($tx['date'] === $today)          $dlabel = 'Hari Ini';
                    elseif ($tx['date'] === $yesterday)  $dlabel = 'Kemarin';
                    else                                 $dlabel = date('d F Y', strtotime($tx['date']));
                    echo "<div class='tx-date-header'>".htmlspecialchars($dlabel)."</div><div class='transaction-list'>";
                endif;
            ?>
            <div class="transaction-item" id="tx-<?= $tx['id'] ?>">
                <div class="tx-icon <?= $tx['type'] ?>"><?= $tx['type'] === 'income' ? '💰' : '💸' ?></div>
                <div class="tx-info">
                    <div class="tx-note"><?= htmlspecialchars($tx['note'] ?: ($tx['type']==='income' ? 'Pemasukan' : 'Pengeluaran')) ?></div>
                    <div class="tx-date">
                        <?php if ($tx['goal_name']): ?>
                        <span class="badge badge-orange" style="font-size:.72rem"><?= htmlspecialchars($tx['goal_emoji'].' '.$tx['goal_name']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="tx-amount <?= $tx['type'] ?>">
                    <?= $tx['type']==='income' ? '+' : '-' ?><?= fRp($tx['amount']) ?>
                </div>
                <button onclick="deleteTx(<?= $tx['id'] ?>)"
                        style="background:none;border:none;cursor:pointer;color:var(--gray-300);padding:.3rem .4rem;font-size:.85rem;transition:color .2s"
                        onmouseover="this.style.color='#dc2626'" onmouseout="this.style.color='var(--gray-300)'"
                        title="Hapus transaksi">✕</button>
            </div>
            <?php endforeach; ?>
            <?php if ($currentDate !== null) echo '</div>'; ?>
        <?php endif; ?>
    </div>

</main>
</div>

<!-- ============ MODAL TAMBAH TRANSAKSI ============ -->
<div class="modal-overlay" id="addModal">
<div class="modal">
    <div class="modal-header">
        <div class="modal-title" id="modalTitle">+ Tambah Transaksi</div>
        <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <div class="modal-body">

        <!-- Toggle pemasukan / pengeluaran -->
        <div class="form-group">
            <div class="type-toggle">
                <button class="type-btn income active" id="btnIncome"  onclick="setType('income')">💰 Pemasukan</button>
                <button class="type-btn expense"       id="btnExpense" onclick="setType('expense')">💸 Pengeluaran</button>
            </div>
        </div>

        <!-- Jumlah -->
        <div class="form-group">
            <label class="form-label">Jumlah (Rp) *</label>
            <div class="input-rp-wrapper">
                <span class="input-rp-prefix">Rp</span>
                <input type="text" inputmode="numeric" class="form-input" id="tx_amount"
                       placeholder="0" oninput="formatRupiahInput(this)" autocomplete="off">
            </div>
        </div>

        <!-- Catatan -->
        <div class="form-group">
            <label class="form-label">Catatan</label>
            <input type="text" class="form-input" id="tx_note" placeholder="Keterangan transaksi..." autocomplete="off">
        </div>

        <!-- Tanggal -->
        <div class="form-group">
            <label class="form-label">Tanggal</label>
            <input type="date" class="form-input" id="tx_date" value="<?= date('Y-m-d') ?>">
        </div>

        <!-- Target (hanya muncul untuk pemasukan) -->
        <div class="form-group" id="goalGroup">
            <label class="form-label">Masuk ke Target (opsional)</label>
            <select class="form-select" id="tx_goal">
                <option value="">-- Tidak ada --</option>
                <?php foreach ($goals as $g): ?>
                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['emoji'].' '.$g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal('addModal')">Batal</button>
        <button class="btn btn-orange" id="submitBtn" onclick="submitTransaction()">💰 Simpan Pemasukan</button>
    </div>
</div>
</div>

<div class="toast" id="globalToast"></div>

<script src="js/format.js"></script>
<script src="js/fire-sound.js"></script>
<script>
// ── Modal helpers ──────────────────────────────────────────────
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// Close ketika klik di luar modal
document.querySelectorAll('.modal-overlay').forEach(el =>
    el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); })
);

// ── Type toggle ────────────────────────────────────────────────
let currentType = 'income';

function setType(t) {
    currentType = t;
    const isIncome = t === 'income';
    document.getElementById('btnIncome').classList.toggle('active', isIncome);
    document.getElementById('btnExpense').classList.toggle('active', !isIncome);
    document.getElementById('goalGroup').style.display = isIncome ? 'block' : 'none';
    document.getElementById('submitBtn').textContent  = isIncome ? '💰 Simpan Pemasukan' : '💸 Simpan Pengeluaran';
    document.getElementById('submitBtn').className    = 'btn ' + (isIncome ? 'btn-orange' : 'btn-red');
    document.getElementById('modalTitle').textContent = isIncome ? '💰 Tambah Pemasukan' : '💸 Tambah Pengeluaran';
}

// ── Buka modal (dengan reset form) ────────────────────────────
function openAddModal() {
    // Reset ke default income
    document.getElementById('tx_amount').value = '';
    document.getElementById('tx_note').value   = '';
    document.getElementById('tx_date').value   = new Date().toISOString().split('T')[0];
    document.getElementById('tx_goal').value   = '';
    setType('income');
    openModal('addModal');
    setTimeout(() => document.getElementById('tx_amount').focus(), 200);
}

// ── Submit transaksi ───────────────────────────────────────────
async function submitTransaction() {
    const rawAmount = parseRupiah(document.getElementById('tx_amount').value);
    if (!rawAmount || rawAmount <= 0) {
        showToast('⚠️ Masukkan jumlah yang valid', 'error');
        document.getElementById('tx_amount').focus();
        return;
    }

    const note   = document.getElementById('tx_note').value.trim() || (currentType === 'income' ? 'Pemasukan' : 'Pengeluaran');
    const date   = document.getElementById('tx_date').value;
    const goalId = currentType === 'income' ? (document.getElementById('tx_goal').value || '') : '';

    const btn = document.getElementById('submitBtn');
    btn.disabled    = true;
    btn.textContent = '⏳ Menyimpan...';

    try {
        const fd = new FormData();
        fd.append('type',    currentType);
        fd.append('amount',  rawAmount);
        fd.append('note',    note);
        fd.append('date',    date);
        fd.append('goal_id', goalId);

        const res  = await fetch('api/transaction.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            closeModal('addModal');
            showToast(currentType === 'income' ? '💰 Pemasukan berhasil dicatat!' : '💸 Pengeluaran berhasil dicatat!', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast('❌ ' + (data.error || 'Gagal menyimpan'), 'error');
            btn.disabled    = false;
            btn.textContent = currentType === 'income' ? '💰 Simpan Pemasukan' : '💸 Simpan Pengeluaran';
        }
    } catch(err) {
        showToast('❌ Koneksi gagal: ' + err.message, 'error');
        btn.disabled    = false;
        btn.textContent = currentType === 'income' ? '💰 Simpan Pemasukan' : '💸 Simpan Pengeluaran';
    }
}

// ── Hapus transaksi ────────────────────────────────────────────
async function deleteTx(id) {
    if (!confirm('Yakin hapus transaksi ini?')) return;
    try {
        const res  = await fetch('api/transaction.php?action=delete&id=' + id);
        const data = await res.json();
        if (data.success) {
            const el = document.getElementById('tx-' + id);
            if (el) { el.style.opacity = '0'; el.style.transform = 'translateX(30px)'; el.style.transition = 'all .3s'; setTimeout(() => el.remove(), 300); }
            showToast('🗑️ Transaksi dihapus', 'success');
        } else {
            showToast('❌ Gagal menghapus', 'error');
        }
    } catch(err) {
        showToast('❌ Koneksi gagal', 'error');
    }
}

// ── Keyboard shortcut: Enter untuk submit ─────────────────────
document.addEventListener('keydown', e => {
    if (e.key === 'Enter' && document.getElementById('addModal').classList.contains('open')) {
        const active = document.activeElement;
        if (active && active.tagName !== 'SELECT') submitTransaction();
    }
});
</script>
</body>
</html>
