<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/flame.php';
requireLogin();
$db     = getDB();
$userId = $_SESSION['user_id'];
$user   = getCurrentUser();
$displayName = !empty($user['display_name']) ? $user['display_name'] : $user['username'];

/* ── Stats global ── */
$s = $db->prepare("SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) as ti,
                          COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) as to2
                   FROM transactions WHERE user_id=?");
$s->execute([$userId]); $row = $s->fetch();
$totalIn  = $row['ti'];  $totalOut = $row['to2'];
$netBalance = $totalIn - $totalOut;

$tod = $db->prepare("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE user_id=? AND type='income' AND date=date('now')");
$tod->execute([$userId]); $todayIn = $tod->fetch()['t'];

/* ── Goals ── */
$goalsStmt = $db->prepare("SELECT * FROM goals WHERE user_id=? AND status='active' ORDER BY created_at ASC");
$goalsStmt->execute([$userId]);
$goals = $goalsStmt->fetchAll();

/* ── Active (focused) goal — stored in session or first goal ── */
$focusId = $_SESSION['focus_goal'] ?? ($goals[0]['id'] ?? null);
$focusGoal = null;
foreach ($goals as $g) { if ($g['id'] == $focusId) { $focusGoal = $g; break; } }
if (!$focusGoal && !empty($goals)) { $focusGoal = $goals[0]; $focusId = $focusGoal['id']; }

/* ── Focus goal stats ── */
$focusPct   = 0; $focusLevel = 0;
if ($focusGoal) {
    $focusPct   = $focusGoal['target_amount'] > 0
        ? min(100, round(($focusGoal['current_amount'] / $focusGoal['target_amount']) * 100, 1))
        : 0;
    $focusLevel = getFireLevel($focusPct);
}

/* ── Overall (all goals combined) for stats ── */
$totalTarget   = array_sum(array_column($goals, 'target_amount'));
$totalProgress = array_sum(array_column($goals, 'current_amount'));
$overallPct    = $totalTarget > 0 ? min(100, round(($totalProgress / $totalTarget) * 100, 1)) : 0;

/* ── Streak ── */
$wk = $db->prepare("SELECT date FROM transactions WHERE user_id=? AND type='income' AND date>=date('now','-6 days') GROUP BY date");
$wk->execute([$userId]); $weekDays = array_column($wk->fetchAll(), 'date');

/* ── Recent transactions ── */
$rtx = $db->prepare("SELECT t.*, g.name as gname, g.emoji as gemoji FROM transactions t LEFT JOIN goals g ON t.goal_id=g.id WHERE t.user_id=? ORDER BY t.created_at DESC LIMIT 7");
$rtx->execute([$userId]); $recentTx = $rtx->fetchAll();

/* ── Fire level labels ── */
$fireLevels = [
    0=>['label'=>'Belum Mulai',  'desc'=>'Yuk mulai menabung!'],
    1=>['label'=>'Percikan Api', 'desc'=>'Awal yang bagus!'],
    2=>['label'=>'Nyala Kecil',  'desc'=>'Api mulai menyala!'],
    3=>['label'=>'Api Tumbuh',   'desc'=>'Semangat makin membara!'],
    4=>['label'=>'Api Kuat',     'desc'=>'Luar biasa, terus!'],
    5=>['label'=>'Badai Api',    'desc'=>'Hampir di puncak!'],
    6=>['label'=>'Inferno',      'desc'=>'Sedikit lagi!'],
    7=>['label'=>'LEGENDARY',    'desc'=>'Target tercapai! 🎉'],
];

function fRp($n) {
    if ($n >= 1000000) return 'Rp '.number_format($n/1000000,1,',','.').' Jt';
    if ($n >= 1000)    return 'Rp '.number_format($n/1000,   0,',','.').' Rb';
    return 'Rp '.number_format($n,0,',','.');
}
function fRpFull($n) { return 'Rp '.number_format($n,0,',','.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard – TabunganKu</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<style>
/* ───── GOAL SELECTOR TABS ───── */
.goal-tabs-wrap {
    display: flex; align-items: center; gap: .5rem;
    margin-bottom: 1.25rem; overflow-x: auto;
    scrollbar-width: none; -webkit-overflow-scrolling: touch;
    padding-bottom: 2px;
}
.goal-tabs-wrap::-webkit-scrollbar { display:none; }
.goal-tab-btn {
    display: flex; align-items: center; gap: .45rem;
    padding: .5rem 1rem; border-radius: 999px;
    border: 2px solid var(--gray-200); background: white;
    font-family: inherit; font-weight: 600; font-size: .825rem;
    color: var(--gray-500); cursor: pointer; white-space: nowrap;
    transition: all .2s; flex-shrink: 0;
}
.goal-tab-btn:hover { border-color: var(--orange); color: var(--orange); }
.goal-tab-btn.active {
    background: linear-gradient(135deg,#fff7ed,#fef3c7);
    border-color: var(--orange); color: #c2410c; font-weight: 700;
}
.goal-tab-btn .tab-pct {
    font-size: .7rem; background: var(--orange); color: white;
    padding: .1rem .4rem; border-radius: 999px; font-weight: 700;
}
.goal-tab-btn.active .tab-pct { background: #c2410c; }

/* ───── FIRE HERO – PER TARGET ───── */
.fire-hero {
    background: linear-gradient(135deg,#0f0c17 0%,#1a0f2e 50%,#2d1b69 100%);
    border-radius: 22px; padding: 1.75rem;
    display: flex; align-items: center; gap: 1.75rem;
    margin-bottom: 1.5rem; position: relative; overflow: hidden;
}
.fire-hero::before {
    content:''; position:absolute; bottom:-30px; left:50%;
    transform:translateX(-50%);
    width:260px; height:120px;
    background: radial-gradient(ellipse, rgba(249,115,22,.25), transparent 70%);
    filter: blur(18px); pointer-events:none;
}
.fire-hero-body { flex:1; min-width:0; position:relative; z-index:1; }
.fire-hero-tag {
    display: inline-flex; align-items:center; gap:.4rem;
    font-size:.72rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
    color:rgba(255,255,255,.5); margin-bottom:.4rem;
}
.fire-hero-tag .goal-chip {
    background:rgba(249,115,22,.25); color:#fbbf24;
    padding:.15rem .6rem; border-radius:999px; font-size:.7rem;
    border:1px solid rgba(249,115,22,.35);
}
.fire-hero-level { font-family:'Plus Jakarta Sans',sans-serif; font-size:1.7rem; font-weight:800; color:white; line-height:1.15; }
.fire-hero-desc  { font-size:.85rem; color:rgba(255,255,255,.55); margin-top:.25rem; }
.fire-hero-progress {
    margin-top:1rem;
}
.fire-progress-bar {
    height:8px; background:rgba(255,255,255,.12); border-radius:999px; overflow:hidden; margin-bottom:.4rem;
}
.fire-progress-fill {
    height:100%; border-radius:999px;
    background:linear-gradient(90deg,#f97316,#fbbf24);
    transition: width 1s cubic-bezier(.34,1.56,.64,1);
    box-shadow: 0 0 10px rgba(249,115,22,.6);
}
.fire-progress-meta { display:flex; justify-content:space-between; }
.fire-progress-meta span { font-size:.75rem; font-weight:600; color:rgba(255,255,255,.5); }
.fire-progress-meta .hi { color:#fbbf24; }

/* no goals state */
.fire-hero-empty { text-align:center; color:rgba(255,255,255,.6); font-size:.9rem; padding:.5rem 0; }

/* ───── QUICK ACTION CARDS ───── */
.quick-cards {
    display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom:1.5rem;
}
.quick-card {
    background:white; border-radius:18px; padding:1.25rem;
    box-shadow:var(--shadow); border:2px solid transparent; transition:border .2s;
}
.quick-card.income-card  { border-color:rgba(34,197,94,.15); }
.quick-card.expense-card { border-color:rgba(239,68,68,.15); }
.quick-card-title {
    font-weight:700; font-size:.8rem; margin-bottom:.9rem;
    display:flex; align-items:center; gap:.4rem;
}
.quick-card.income-card  .quick-card-title { color:#16a34a; }
.quick-card.expense-card .quick-card-title { color:#dc2626; }
.quick-field { margin-bottom:.7rem; }
.quick-field label { display:block; font-size:.72rem; font-weight:600; color:var(--gray-500); margin-bottom:.3rem; }
.quick-field .form-input,.quick-field .form-select {
    padding:.6rem .85rem; font-size:.85rem; border-radius:10px;
}
.quick-field .input-rp-wrapper .form-input { padding-left:2.5rem; }
.quick-field .input-rp-prefix { font-size:.85rem; }
.btn-quick-income  { width:100%; padding:.65rem; border:none; border-radius:10px; font-family:inherit; font-weight:700; font-size:.85rem; cursor:pointer; background:linear-gradient(135deg,#22c55e,#16a34a); color:white; box-shadow:0 3px 10px rgba(34,197,94,.3); transition:all .2s; }
.btn-quick-income:hover  { transform:translateY(-1px); box-shadow:0 5px 16px rgba(34,197,94,.4); }
.btn-quick-expense { width:100%; padding:.65rem; border:none; border-radius:10px; font-family:inherit; font-weight:700; font-size:.85rem; cursor:pointer; background:linear-gradient(135deg,#f87171,#dc2626); color:white; box-shadow:0 3px 10px rgba(220,38,38,.28); transition:all .2s; }
.btn-quick-expense:hover { transform:translateY(-1px); box-shadow:0 5px 16px rgba(220,38,38,.38); }
.btn-quick-income:disabled,.btn-quick-expense:disabled { opacity:.6; cursor:default; transform:none; }

/* ───── STATS GRID ───── */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.5rem; }

/* ───── TARGET MINI LIST ───── */
.goal-mini-item {
    display:flex; align-items:center; gap:.75rem; padding:.75rem;
    background:var(--gray-50); border-radius:12px; margin-bottom:.5rem;
    transition:background .15s; cursor:pointer; text-decoration:none;
}
.goal-mini-item:hover { background:#fff7ed; }
.goal-mini-item:last-child { margin-bottom:0; }
.gmi-flame { flex-shrink:0; }
.gmi-info  { flex:1; min-width:0; }
.gmi-name  { font-weight:600; font-size:.875rem; color:var(--gray-900); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.gmi-bar   { height:5px; background:var(--gray-200); border-radius:999px; margin-top:.35rem; overflow:hidden; }
.gmi-fill  { height:100%; border-radius:999px; background:linear-gradient(90deg,var(--orange),var(--red)); transition:width .8s; }
.gmi-pct   { font-size:.72rem; font-weight:700; color:var(--orange); flex-shrink:0; }

/* ───── STREAK ───── */
.week-dot { width:34px; height:34px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:.82rem; font-weight:700; }
.week-dot.filled { background:linear-gradient(135deg,var(--orange),var(--red)); color:white; }
.week-dot.empty  { background:var(--gray-100); color:var(--gray-400); }
.week-dot-label  { font-size:.62rem; color:var(--gray-400); font-weight:600; text-align:center; margin-top:.2rem; }

/* ───── RESPONSIVE ───── */
@media (max-width:900px) { .stats-grid { grid-template-columns:repeat(2,1fr); } }
@media (max-width:640px) {
    .fire-hero { flex-direction:column; align-items:flex-start; gap:1.25rem; padding:1.35rem; }
    .quick-cards { grid-template-columns:1fr; }
    .stats-grid  { grid-template-columns:repeat(2,1fr); }
    .grid-2      { grid-template-columns:1fr; }
}
.mobile-avatar-btn { background:none; border:none; cursor:pointer; padding:0; line-height:1; display:flex; align-items:center; }
</style>
</head>
<body>
<div class="app-layout">
<?php include 'includes/sidebar.php'; ?>
<main class="main-content">

    <!-- Page header -->
    <div class="page-header" style="margin-bottom:1.25rem">
        <div class="page-title">Halo, <?= htmlspecialchars($displayName) ?>! 👋</div>
        <div class="page-subtitle"><?= date('l, d F Y') ?></div>
    </div>

    <?php if (!empty($goals)): ?>
    <!-- ── Goal selector tabs ── -->
    <div class="goal-tabs-wrap">
        <?php foreach ($goals as $g):
            $gPct = $g['target_amount']>0 ? min(100,round($g['current_amount']/$g['target_amount']*100,1)) : 0;
        ?>
        <button class="goal-tab-btn <?= $g['id']==$focusId ? 'active' : '' ?>"
                onclick="setFocus(<?= $g['id'] ?>)">
            <?= $g['emoji'] ?>
            <span><?= htmlspecialchars($g['name']) ?></span>
            <span class="tab-pct"><?= $gPct ?>%</span>
        </button>
        <?php endforeach; ?>
        <a href="goals.php" class="goal-tab-btn" style="border-style:dashed">＋ Target Baru</a>
    </div>
    <?php endif; ?>

    <!-- ── Fire Hero — fokus pada 1 target ── -->
    <?php if ($focusGoal): ?>
    <?php
    $remaining   = max(0, $focusGoal['target_amount'] - $focusGoal['current_amount']);
    $daysLeft    = null; $dailyNeeded = null;
    if ($focusGoal['deadline']) {
        $daysLeft    = max(0, ceil((strtotime($focusGoal['deadline']) - time()) / 86400));
        $dailyNeeded = $daysLeft > 0 ? ceil($remaining / $daysLeft) : null;
    }
    $fLabel = $fireLevels[$focusLevel]['label'];
    $fDesc  = $fireLevels[$focusLevel]['desc'];
    ?>
    <div class="fire-hero" id="fireHeroBox">
        <?= renderFlame($focusLevel, 'xl', 'goal_'.$focusGoal['id'], $fLabel) ?>
        <div class="fire-hero-body">
            <div class="fire-hero-tag">
                <span>Target aktif</span>
                <span class="goal-chip"><?= $focusGoal['emoji'] ?> <?= htmlspecialchars($focusGoal['name']) ?></span>
            </div>
            <div class="fire-hero-level">
                <?= $fLabel ?>
                <span style="font-size:1rem;color:rgba(255,255,255,.45);font-weight:500"> · Level <?= $focusLevel ?>/7</span>
            </div>
            <div class="fire-hero-desc"><?= $fDesc ?></div>

            <div class="fire-hero-progress">
                <div class="fire-progress-bar">
                    <div class="fire-progress-fill" style="width:<?= $focusPct ?>%"></div>
                </div>
                <div class="fire-progress-meta">
                    <span class="hi"><?= fRpFull($focusGoal['current_amount']) ?></span>
                    <span><?= $focusPct ?>% dari <?= fRp($focusGoal['target_amount']) ?></span>
                </div>
                <?php if ($dailyNeeded && $remaining > 0): ?>
                <div style="margin-top:.6rem;font-size:.75rem;color:rgba(255,255,255,.4)">
                    💡 Perlu <span style="color:#fbbf24;font-weight:700"><?= fRp($dailyNeeded) ?>/hari</span>
                    untuk capai target dalam <?= $daysLeft ?> hari
                </div>
                <?php elseif ($focusGoal['deadline']): ?>
                <div style="margin-top:.6rem;font-size:.75rem;color:rgba(255,255,255,.4)">
                    📅 Deadline: <?= date('d M Y', strtotime($focusGoal['deadline'])) ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- 7 stages for this goal -->
            <div style="margin-top:1rem">
                <?= renderFlameStages($focusPct, $focusLevel, 'dark') ?>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- No goals yet -->
    <div class="fire-hero" style="justify-content:center">
        <div class="fire-hero-empty">
            <div style="font-size:2.5rem;margin-bottom:.75rem">🎯</div>
            <div style="font-size:1rem;font-weight:700;color:white;margin-bottom:.4rem">Belum ada target tabungan</div>
            <div style="margin-bottom:1rem">Buat target pertamamu untuk mulai perjalanan menabung</div>
            <a href="goals.php" class="btn btn-orange">✨ Buat Target Pertama</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Stats ── -->
    <div class="stats-grid">
        <div class="stat-card green fade-in-up">
            <div class="stat-label">Saldo Bersih</div>
            <div class="stat-value"><?= fRp($netBalance) ?></div>
            <div class="stat-icon">💰</div>
        </div>
        <div class="stat-card orange fade-in-up">
            <div class="stat-label">Pemasukan Hari Ini</div>
            <div class="stat-value"><?= fRp($todayIn) ?></div>
            <div class="stat-icon">📈</div>
        </div>
        <div class="stat-card red fade-in-up">
            <div class="stat-label">Total Pengeluaran</div>
            <div class="stat-value"><?= fRp($totalOut) ?></div>
            <div class="stat-icon">📉</div>
        </div>
        <div class="stat-card purple fade-in-up">
            <div class="stat-label">Progress Semua Target</div>
            <div class="stat-value"><?= $overallPct ?>%</div>
            <div class="stat-icon">🎯</div>
        </div>
    </div>

    <!-- ── Quick Actions (income + expense side by side) ── -->
    <div class="quick-cards">

        <!-- INCOME -->
        <div class="quick-card income-card">
            <div class="quick-card-title">💰 Tambah Pemasukan</div>

            <div class="quick-field">
                <label>Jumlah</label>
                <div class="input-rp-wrapper">
                    <span class="input-rp-prefix">Rp</span>
                    <input type="text" inputmode="numeric" class="form-input" id="qiAmount"
                           placeholder="0" oninput="formatRupiahInput(this)">
                </div>
            </div>

            <div class="quick-field">
                <label>Catatan</label>
                <input type="text" class="form-input" id="qiNote" placeholder="Dari mana?">
            </div>

            <div class="quick-field">
                <label>Masuk ke target</label>
                <select class="form-select" id="qiGoal">
                    <option value="">— Tidak ke target —</option>
                    <?php foreach ($goals as $g): ?>
                    <option value="<?= $g['id'] ?>" <?= $g['id']==$focusId ? 'selected' : '' ?>>
                        <?= $g['emoji'] ?> <?= htmlspecialchars($g['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn-quick-income" id="btnQI" onclick="quickIncome()">＋ Tambah Pemasukan</button>
        </div>

        <!-- EXPENSE -->
        <div class="quick-card expense-card">
            <div class="quick-card-title">💸 Catat Pengeluaran</div>

            <div class="quick-field">
                <label>Jumlah</label>
                <div class="input-rp-wrapper">
                    <span class="input-rp-prefix">Rp</span>
                    <input type="text" inputmode="numeric" class="form-input" id="qeAmount"
                           placeholder="0" oninput="formatRupiahInput(this)">
                </div>
            </div>

            <div class="quick-field">
                <label>Keterangan</label>
                <input type="text" class="form-input" id="qeNote" placeholder="Beli apa?">
            </div>

            <div class="quick-field">
                <label>Kurangi dari target <span style="font-size:.68rem;color:var(--gray-400)">(opsional)</span></label>
                <select class="form-select" id="qeGoal">
                    <option value="">— Pengeluaran umum —</option>
                    <?php foreach ($goals as $g): ?>
                    <option value="<?= $g['id'] ?>">
                        <?= $g['emoji'] ?> <?= htmlspecialchars($g['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn-quick-expense" id="btnQE" onclick="quickExpense()">－ Catat Pengeluaran</button>
        </div>

    </div>

    <!-- ── Bottom grid ── -->
    <div class="grid-2" style="margin-bottom:1.5rem">

        <!-- Left: all goals mini list + streak -->
        <div style="display:flex;flex-direction:column;gap:1.25rem">

            <!-- Semua target ringkas -->
            <?php if (!empty($goals)): ?>
            <div class="card">
                <div class="card-header">
                    <span class="card-title">🎯 Semua Target</span>
                    <a href="goals.php" class="btn btn-ghost btn-sm">Kelola</a>
                </div>
                <?php foreach ($goals as $g):
                    $gp = $g['target_amount']>0 ? min(100,round($g['current_amount']/$g['target_amount']*100,1)) : 0;
                    $gl = getFireLevel($gp);
                ?>
                <div class="goal-mini-item" onclick="setFocus(<?= $g['id'] ?>)">
                    <div class="gmi-flame"><?= renderFlame($gl,'sm') ?></div>
                    <div class="gmi-info">
                        <div class="gmi-name"><?= $g['emoji'] ?> <?= htmlspecialchars($g['name']) ?></div>
                        <div class="gmi-bar"><div class="gmi-fill" style="width:<?= $gp ?>%"></div></div>
                        <div style="display:flex;justify-content:space-between;margin-top:.25rem">
                            <span style="font-size:.72rem;color:var(--gray-400)"><?= fRp($g['current_amount']) ?> / <?= fRp($g['target_amount']) ?></span>
                        </div>
                    </div>
                    <div class="gmi-pct"><?= $gp ?>%</div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Streak minggu ini -->
            <div class="card">
                <div class="card-title" style="margin-bottom:.9rem">🔥 Streak Nabung Minggu Ini</div>
                <div style="display:flex;gap:.45rem">
                    <?php
                    $dayNames = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
                    for ($i=6; $i>=0; $i--):
                        $dt = date('Y-m-d', strtotime("-{$i} days"));
                        $dn = $dayNames[date('N',strtotime($dt))-1];
                        $has = in_array($dt, $weekDays);
                    ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:.25rem">
                        <div class="week-dot <?= $has?'filled':'empty' ?>"><?= $has?'🔥':date('j',strtotime($dt)) ?></div>
                        <div class="week-dot-label"><?= $dn ?></div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- Right: transaksi terbaru -->
        <div class="card" style="height:fit-content">
            <div class="card-header">
                <span class="card-title">📋 Transaksi Terbaru</span>
                <a href="transactions.php" class="btn btn-ghost btn-sm">Semua</a>
            </div>
            <?php if (empty($recentTx)): ?>
            <div style="text-align:center;color:var(--gray-400);padding:2rem 1rem;font-size:.875rem">
                Belum ada transaksi
            </div>
            <?php else: ?>
            <div class="transaction-list">
                <?php foreach ($recentTx as $tx): ?>
                <div class="transaction-item">
                    <div class="tx-icon <?= $tx['type'] ?>"><?= $tx['type']==='income'?'💰':'💸' ?></div>
                    <div class="tx-info">
                        <div class="tx-note"><?= htmlspecialchars($tx['note'] ?: ($tx['type']==='income'?'Pemasukan':'Pengeluaran')) ?></div>
                        <div class="tx-date" style="display:flex;align-items:center;gap:.35rem;margin-top:.1rem">
                            <span style="font-size:.72rem;color:var(--gray-400)"><?= date('d M', strtotime($tx['date'])) ?></span>
                            <?php if ($tx['gname']): ?>
                            <span style="font-size:.7rem;background:<?= $tx['type']==='income'?'#fff7ed':'#fef2f2' ?>;color:<?= $tx['type']==='income'?'#c2410c':'#dc2626' ?>;padding:.1rem .45rem;border-radius:999px;font-weight:600">
                                <?= htmlspecialchars($tx['gemoji'].' '.$tx['gname']) ?>
                            </span>
                            <?php else: ?>
                            <span style="font-size:.7rem;background:var(--gray-100);color:var(--gray-500);padding:.1rem .45rem;border-radius:999px;font-weight:600">
                                Umum
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="tx-amount <?= $tx['type'] ?>"><?= $tx['type']==='income'?'+':'-' ?><?= fRp($tx['amount']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</main>
</div>

<div class="toast" id="globalToast"></div>
<script src="js/format.js"></script>
<script src="js/fire-sound.js"></script>
<script>
/* ── Pilih target fokus ── */
function setFocus(id) {
    // Tandai tab aktif
    document.querySelectorAll('.goal-tab-btn').forEach(b => {
        b.classList.toggle('active', b.getAttribute('onclick') === 'setFocus('+id+')');
    });
    // Simpan di server via fetch (session)
    fetch('api/focus.php?id=' + id).catch(()=>{});
    // Reload supaya hero, api, dan form ikut berubah
    window.location.href = '?focus=' + id;
}

/* ── Quick Income ── */
async function quickIncome() {
    const amount = parseRupiah(document.getElementById('qiAmount').value);
    if (!amount || amount <= 0) { showToast('⚠️ Masukkan jumlah yang valid', 'error'); return; }
    const btn = document.getElementById('btnQI');
    btn.disabled = true; btn.textContent = '⏳ Menyimpan...';
    const fd = new FormData();
    fd.append('type',    'income');
    fd.append('amount',  amount);
    fd.append('note',    document.getElementById('qiNote').value.trim() || 'Pemasukan');
    fd.append('goal_id', document.getElementById('qiGoal').value || '');
    fd.append('date',    new Date().toISOString().split('T')[0]);
    try {
        const r = await fetch('api/transaction.php', {method:'POST',body:fd});
        const d = await r.json();
        if (d.success) {
            showToast('💰 Pemasukan berhasil dicatat!', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast('❌ '+(d.error||'Gagal'), 'error');
            btn.disabled=false; btn.textContent='＋ Tambah Pemasukan';
        }
    } catch(e) {
        showToast('❌ Koneksi gagal', 'error');
        btn.disabled=false; btn.textContent='＋ Tambah Pemasukan';
    }
}

/* ── Quick Expense ── */
async function quickExpense() {
    const amount = parseRupiah(document.getElementById('qeAmount').value);
    if (!amount || amount <= 0) { showToast('⚠️ Masukkan jumlah pengeluaran yang valid', 'error'); return; }
    const btn = document.getElementById('btnQE');
    btn.disabled = true; btn.textContent = '⏳ Menyimpan...';
    const fd = new FormData();
    fd.append('type',    'expense');
    fd.append('amount',  amount);
    fd.append('note',    document.getElementById('qeNote').value.trim() || 'Pengeluaran');
    fd.append('goal_id', document.getElementById('qeGoal').value || '');
    fd.append('date',    new Date().toISOString().split('T')[0]);
    try {
        const r = await fetch('api/transaction.php', {method:'POST',body:fd});
        const d = await r.json();
        if (d.success) {
            showToast('💸 Pengeluaran berhasil dicatat!', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            showToast('❌ '+(d.error||'Gagal'), 'error');
            btn.disabled=false; btn.textContent='－ Catat Pengeluaran';
        }
    } catch(e) {
        showToast('❌ Koneksi gagal', 'error');
        btn.disabled=false; btn.textContent='－ Catat Pengeluaran';
    }
}

/* Enter key shortcuts */
['qiAmount','qiNote'].forEach(id => {
    document.getElementById(id)?.addEventListener('keypress', e => { if(e.key==='Enter') quickIncome(); });
});
['qeAmount','qeNote'].forEach(id => {
    document.getElementById(id)?.addEventListener('keypress', e => { if(e.key==='Enter') quickExpense(); });
});

/* Handle ?focus= param on load */
<?php
$fp = intval($_GET['focus'] ?? 0);
if ($fp > 0) {
    // Save to session
    $_SESSION['focus_goal'] = $fp;
    echo "// focus set to $fp\n";
}
?>
</script>
</body>
</html>
