<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/flame.php';
requireLogin();
$db = getDB();
$userId = $_SESSION['user_id'];

// Goals with progress
$goalsStmt = $db->prepare("SELECT * FROM goals WHERE user_id=? ORDER BY created_at DESC");
$goalsStmt->execute([$userId]);
$goals = $goalsStmt->fetchAll();

// Monthly income/expense for last 6 months
$monthlyStmt = $db->prepare("
    SELECT strftime('%Y-%m', date) as month, type, SUM(amount) as total
    FROM transactions WHERE user_id=? AND date >= date('now','-6 months')
    GROUP BY month, type ORDER BY month
");
$monthlyStmt->execute([$userId]);
$monthlyRaw = $monthlyStmt->fetchAll();

$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $monthlyData[$m] = ['income'=>0,'expense'=>0,'label'=>date('M', strtotime($m.'-01'))];
}
foreach ($monthlyRaw as $row) {
    if (isset($monthlyData[$row['month']])) {
        $monthlyData[$row['month']][$row['type']] = floatval($row['total']);
    }
}

// Total stats
$totIn = $db->prepare("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE user_id=? AND type='income'");
$totIn->execute([$userId]);
$totalIncome = $totIn->fetch()['t'];

$totOut = $db->prepare("SELECT COALESCE(SUM(amount),0) as t FROM transactions WHERE user_id=? AND type='expense'");
$totOut->execute([$userId]);
$totalExpense = $totOut->fetch()['t'];

// Streak count
$streakStmt = $db->prepare("SELECT COUNT(DISTINCT date) as days FROM transactions WHERE user_id=? AND type='income' AND date >= date('now','-30 days')");
$streakStmt->execute([$userId]);
$streakDays = $streakStmt->fetch()['days'];

// Overall
$totalTarget = array_sum(array_column($goals, 'target_amount'));
$totalProgress = array_sum(array_column($goals, 'current_amount'));
$overallPct = $totalTarget > 0 ? min(100, round(($totalProgress/$totalTarget)*100, 1)) : 0;
$fireLevel = getFireLevel($overallPct);

$fireLevels = [
    0 => ['emoji' => '🌑', 'label' => 'Belum Mulai', 'color' => '#9ca3af', 'desc' => 'Mulai menabung untuk menyalakan api!'],
    1 => ['emoji' => '✨', 'label' => 'Percikan Api', 'color' => '#fbbf24', 'desc' => 'Api mulai berkedip, terus menabung!'],
    2 => ['emoji' => '🔥', 'label' => 'Nyala Kecil', 'color' => '#f97316', 'desc' => 'Apimu mulai menyala dengan cantik!'],
    3 => ['emoji' => '🔥🔥', 'label' => 'Api Tumbuh', 'color' => '#ef4444', 'desc' => 'Wuih apinya semakin besar!'],
    4 => ['emoji' => '🔥💥', 'label' => 'Api Kuat', 'color' => '#dc2626', 'desc' => 'Luar biasa! Apimu berkobar!'],
    5 => ['emoji' => '💥🌋', 'label' => 'Badai Api', 'color' => '#9333ea', 'desc' => 'Apinya udah kayak badai! Hampir sampai!'],
    6 => ['emoji' => '🌋⚡', 'label' => 'Inferno', 'color' => '#7c3aed', 'desc' => 'INFERNO! Sedikit lagi menuju puncak!'],
    7 => ['emoji' => '🌟🔥⚡', 'label' => 'LEGENDARY', 'color' => '#d97706', 'desc' => 'TARGET TERCAPAI! LUAR BIASA SEKALI!'],
];
$fire = $fireLevels[$fireLevel];

function fRp($n) { if ($n >= 1000000) return 'Rp '.number_format($n/1000000,1,',','.').' Jt'; if ($n >= 1000) return 'Rp '.number_format($n/1000,0,',','.').' Rb'; return 'Rp '.number_format($n,0,',','.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistik Progress - TabunganKu</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
    .fire-showcase {
        background: linear-gradient(160deg, #0c0a14 0%, #16102a 45%, #241558 100%);
        border-radius: var(--r-2xl);
        padding: 2.5rem 2rem 2rem;
        margin-bottom: 1.5rem;
        display: flex; flex-direction: column; align-items: center; gap: 1rem;
        position: relative; overflow: hidden;
    }
    .fire-showcase::before {
        content:''; position:absolute; bottom:0; left:50%;
        transform:translateX(-50%);
        width:280px; height:130px;
        background:radial-gradient(ellipse,rgba(249,115,22,.28) 0%,transparent 70%);
        filter:blur(22px); pointer-events:none;
    }
    .fire-title { font-family:'Plus Jakarta Sans',sans-serif; font-weight:800; font-size:1.9rem; color:white; text-align:center; position:relative;z-index:1; letter-spacing:-.02em; }
    .fire-desc  { color:rgba(255,255,255,.55); text-align:center; font-size:.9rem; position:relative;z-index:1; max-width:400px; }
    .fire-pct   { font-family:'Plus Jakarta Sans',sans-serif; font-size:3.2rem; font-weight:800; color:white; position:relative;z-index:1; line-height:1; }
    .fire-pct span { font-size:1.3rem; color:rgba(255,255,255,.45); font-weight:600; }
    .sound-test-btn {
        position:relative;z-index:1;
        background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);
        color:rgba(255,255,255,.7); padding:.45rem 1rem; border-radius:var(--r-full);
        font-size:.78rem; font-weight:600; cursor:pointer; font-family:inherit;
        transition:all var(--t-fast);
    }
    .sound-test-btn:hover { background:rgba(255,255,255,.15); color:white; }
    .chart-container  { position:relative; height:170px; }
    .chart-bars       { display:flex; align-items:flex-end; gap:.5rem; height:140px; padding-bottom:.5rem; }
    .chart-bar-group  { flex:1; display:flex; gap:2px; align-items:flex-end; }
    .chart-bar        { flex:1; border-radius:5px 5px 0 0; transition:height .8s cubic-bezier(.34,1.56,.64,1); min-height:2px; }
    .chart-bar.income  { background:linear-gradient(180deg,#4ade80,#16a34a); }
    .chart-bar.expense { background:linear-gradient(180deg,#f87171,#dc2626); }
    .chart-labels { display:flex; gap:.5rem; margin-top:.25rem; }
    .chart-label  { flex:1; text-align:center; font-size:.68rem; color:var(--gray-400); font-weight:600; }
    .goals-compare { display:flex; flex-direction:column; gap:.75rem; }
    .goal-compare-item { padding:.9rem 1rem; background:var(--gray-50); border-radius:var(--r-md); border:1px solid var(--gray-100); transition:background var(--t-fast); }
    .goal-compare-item:hover { background:var(--orange-bg); }
    .gcl-row { display:flex; align-items:center; justify-content:space-between; margin-bottom:.5rem; }
    @media (max-width:640px) { .fire-showcase { padding:2rem 1.25rem 1.75rem; } .fire-title { font-size:1.5rem; } .fire-pct { font-size:2.5rem; } }
    </style>
</head>
<body>
<div class="app-layout">
<?php include 'includes/sidebar.php'; ?>
<main class="main-content">
    <div class="page-header">
        <div class="page-title">📊 Statistik & Progress</div>
        <div class="page-subtitle">Lihat perjalanan api tabunganmu</div>
    </div>

    <!-- FIRE SHOWCASE -->
    <div class="fire-showcase">
        <div class="fire-pct"><?= $overallPct ?><span>%</span></div>

        <?= renderFlame($fireLevel, '2xl', 'overall', $fire['label']) ?>

        <div class="fire-title"><?= $fire['label'] ?></div>
        <div class="fire-desc"><?= $fire['desc'] ?></div>

        <button class="sound-test-btn" onclick="playFireLevelUpSound(<?= $fireLevel ?>)">🔊 Coba Efek Suara</button>

        <!-- 7 api terpisah -->
        <?= renderFlameStages($overallPct, $fireLevel, 'dark') ?>
    </div>

    <!-- Stats Row -->
    <div class="stats-grid" style="margin-bottom:1.5rem">
        <div class="stat-card green fade-in-up">
            <div class="stat-label">Total Pemasukan</div>
            <div class="stat-value"><?= fRp($totalIncome) ?></div>
            <div class="stat-icon">💰</div>
        </div>
        <div class="stat-card red fade-in-up">
            <div class="stat-label">Total Pengeluaran</div>
            <div class="stat-value"><?= fRp($totalExpense) ?></div>
            <div class="stat-icon">💸</div>
        </div>
        <div class="stat-card orange fade-in-up">
            <div class="stat-label">Saldo Bersih</div>
            <div class="stat-value"><?= fRp($totalIncome - $totalExpense) ?></div>
            <div class="stat-icon">🏦</div>
        </div>
        <div class="stat-card purple fade-in-up">
            <div class="stat-label">Hari Nabung (30 hr)</div>
            <div class="stat-value"><?= $streakDays ?> hari 🔥</div>
            <div class="stat-icon">📅</div>
        </div>
    </div>

    <div class="grid-2">
        <!-- Monthly Chart -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">📈 Grafik 6 Bulan Terakhir</span>
                <div style="display:flex;gap:0.75rem;font-size:0.75rem">
                    <span style="color:#22c55e;font-weight:600">■ Masuk</span>
                    <span style="color:#ef4444;font-weight:600">■ Keluar</span>
                </div>
            </div>
            <?php
            $maxVal = 0;
            foreach ($monthlyData as $m) $maxVal = max($maxVal, $m['income'], $m['expense']);
            if ($maxVal == 0) $maxVal = 1;
            ?>
            <div class="chart-container">
                <div class="chart-bars">
                    <?php foreach ($monthlyData as $m => $d): ?>
                    <div class="chart-bar-group">
                        <div class="chart-bar income" style="height:<?= max(2, round($d['income']/$maxVal*140)) ?>px" title="Masuk: <?= fRp($d['income']) ?>"></div>
                        <div class="chart-bar expense" style="height:<?= max(2, round($d['expense']/$maxVal*140)) ?>px" title="Keluar: <?= fRp($d['expense']) ?>"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="chart-labels">
                    <?php foreach ($monthlyData as $m => $d): ?>
                    <div class="chart-label"><?= $d['label'] ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Goals Progress -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">🎯 Progress Per Target</span>
                <a href="goals.php" class="btn btn-ghost btn-sm">Kelola</a>
            </div>
            <?php if (empty($goals)): ?>
            <div class="empty-state" style="padding:2rem 1rem">
                <div class="empty-icon">🎯</div>
                <h3>Belum ada target</h3>
                <a href="goals.php" class="btn btn-orange btn-sm" style="margin-top:0.75rem">Buat Target</a>
            </div>
            <?php else: ?>
            <div class="goals-compare">
                <?php foreach ($goals as $goal):
                    $pct = $goal['target_amount'] > 0 ? min(100, round(($goal['current_amount']/$goal['target_amount'])*100,1)) : 0;
                    $fl = getFireLevel($pct);
                    $fire = $fireLevels[$fl];
                ?>
                <div class="goal-compare-item">
                    <div class="gcl-row">
                        <div style="display:flex;align-items:center;gap:0.5rem">
                            <span style="font-size:1.2rem"><?= $goal['emoji'] ?></span>
                            <span style="font-weight:600;font-size:0.875rem"><?= htmlspecialchars($goal['name']) ?></span>
                        </div>
                        <span class="fire-badge fire-<?= $fl ?>"><?= $fire['emoji'] ?> <?= $pct ?>%</span>
                    </div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                    <div style="display:flex;justify-content:space-between;margin-top:0.3rem;font-size:0.75rem;color:var(--gray-500)">
                        <span><?= fRp($goal['current_amount']) ?></span>
                        <span><?= fRp($goal['target_amount']) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Fire Level Guide -->
    <div class="card" style="margin-top:1.5rem">
        <div class="card-header">
            <span class="card-title">🔥 Panduan Level Api</span>
            <span style="font-size:0.8rem;color:var(--gray-400)">Makin tinggi %, makin besar & berwarna apinya</span>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.75rem">
            <?php foreach ($fireLevels as $lvl => $info):
                $isActive = ($lvl === $fireLevel);
            ?>
            <div style="padding:1rem;border-radius:14px;background:<?= $isActive ? '#fff7ed' : 'var(--gray-50)' ?>;border:2px solid <?= $isActive ? 'var(--orange)' : 'transparent' ?>;transition:all 0.3s;display:flex;flex-direction:column;align-items:center;gap:0.5rem;text-align:center">
                <?= renderFlame($lvl, 'sm') ?>
                <div style="font-weight:700;font-size:0.82rem;color:<?= $isActive ? 'var(--orange)' : 'var(--gray-700)' ?>"><?= htmlspecialchars($info['label']) ?></div>
                <div style="font-size:0.72rem;color:var(--gray-500);line-height:1.35"><?= htmlspecialchars($info['desc']) ?></div>
                <?php if ($isActive): ?>
                <div style="font-size:0.68rem;font-weight:700;color:var(--orange);background:#fff7ed;padding:0.2rem 0.5rem;border-radius:999px;border:1px solid var(--orange-light)">← Kamu di sini</div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
</div>
<div class="toast" id="globalToast"></div>
<script src="js/format.js"></script>
<script src="js/fire-sound.js"></script>
</body>
</html>
