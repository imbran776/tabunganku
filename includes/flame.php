<?php
/**
 * Render widget api SVG yang beranimasi (flicker, glow, percikan).
 *
 * @param int    $level    Level api 0-7 (menentukan warna & intensitas)
 * @param string $size     'sm' | 'md' | 'lg' | 'xl' | '2xl'
 * @param string $fireKey  Key unik untuk tracking level-up via localStorage
 *                          (misal 'overall' atau 'goal_5'). Kosongkan jika
 *                          tidak perlu deteksi level-up.
 * @param string $label    Label ditampilkan di toast saat level naik.
 * @param int|null $dataStage Nomor tahap (1-7) untuk widget di baris 7-tahap,
 *                             dipakai agar ikon ini ikut "meledak" saat
 *                             tahap tersebut baru menyala.
 */
function renderFlame($level, $size = 'md', $fireKey = '', $label = '', $dataStage = null) {
    $level = max(0, min(7, (int)$level));
    $path = "M50,4 C38,20 28,38 28,58 C28,76 36,92 40,108 L40,118 C40,120 60,120 60,118 L60,108 C64,92 72,76 72,58 C72,38 62,20 50,4 Z";

    ob_start();
    ?>
    <div class="flame-widget flame-<?= htmlspecialchars($size) ?> flame-L<?= $level ?>"
         data-level="<?= $level ?>"
         <?= $fireKey ? 'data-fire-key="' . htmlspecialchars($fireKey) . '"' : '' ?>
         <?= $label ? 'data-label="' . htmlspecialchars($label) . '"' : '' ?>
         <?= $dataStage !== null ? 'data-stage="' . (int)$dataStage . '"' : '' ?>>

        <div class="flame-glow"></div>

        <div class="flame-particles">
            <?php for ($i = 0; $i < 16; $i++):
                $left  = 14 + (($i * 23) % 72);
                $delay = round($i * 0.17, 2);
                $dur   = round(1.8 + ($i % 5) * 0.25, 2);
                $dx    = (($i % 2 === 0) ? 1 : -1) * (8 + ($i % 4) * 5);
            ?>
            <span class="spark" style="left:<?= $left ?>%; --dx:<?= $dx ?>px; animation-delay:<?= $delay ?>s; animation-duration:<?= $dur ?>s;"></span>
            <?php endfor; ?>
        </div>

        <svg class="flame-svg" viewBox="0 0 100 122" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
            <g transform="translate(50,120) scale(1) translate(-50,-120)">
                <path class="flame-layer flame-outer" d="<?= $path ?>"/>
            </g>
            <g transform="translate(50,120) scale(0.7) translate(-50,-120)">
                <path class="flame-layer flame-mid" d="<?= $path ?>"/>
            </g>
            <g transform="translate(50,120) scale(0.42) translate(-50,-120)">
                <path class="flame-layer flame-inner" d="<?= $path ?>"/>
            </g>
        </svg>

        <?php if ($level === 7): ?>
        <div class="legendary-ring"></div>
        <div class="legendary-stars">
            <span>✨</span><span>⭐</span><span>✨</span><span>💫</span>
        </div>
        <?php endif; ?>

        <?php if ($level === 0): ?>
        <div class="unlit-wick"></div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render baris 7 ikon api TERPISAH (seperti milestone Streak TikTok):
 * setiap tahap punya ukuran & warna sendiri. Tahap yang sudah tercapai
 * "menyala" dengan warna sesuai levelnya; yang belum tercapai tampil
 * abu-abu (padam). Tahap berikutnya yang akan dicapai diberi cincin
 * putus-putus berdenyut sebagai penanda target selanjutnya.
 *
 * @param float  $overallPct   Persentase progres keseluruhan (0-100)
 * @param int    $currentLevel Level api saat ini (0-7), dari getFireLevel()
 * @param string $theme        'light' (latar terang) atau 'dark' (showcase gelap)
 */
function renderFlameStages($overallPct, $currentLevel, $theme = 'light') {
    $stagePcts = [5, 20, 35, 50, 65, 80, 100];
    $scales    = [0.5, 0.62, 0.74, 0.86, 1.0, 1.16, 1.34];

    // Cari tahap berikutnya yang belum tercapai (untuk highlight "target selanjutnya")
    $nextTarget = null;
    foreach ($stagePcts as $idx => $sp) {
        if ($overallPct < $sp) { $nextTarget = $idx + 1; break; }
    }

    ob_start();
    ?>
    <div class="flame-stage-row theme-<?= htmlspecialchars($theme) ?>">
        <?php for ($i = 1; $i <= 7; $i++):
            $reached = $overallPct >= $stagePcts[$i - 1];
            $renderLevel = $reached ? $i : 0;
            $isNext = ($i === $nextTarget);
        ?>
        <div class="flame-stage-item <?= $isNext ? 'next-target' : '' ?>">
            <div class="flame-stage-inner" style="--s:<?= $scales[$i - 1] ?>;">
                <?= renderFlame($renderLevel, 'sm', '', '', $i) ?>
            </div>
            <span class="flame-stage-label"><?= $stagePcts[$i - 1] ?>%</span>
        </div>
        <?php if ($i < 7): ?>
        <div class="flame-stage-connector <?= $reached ? 'lit' : '' ?>"></div>
        <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php
    return ob_get_clean();
}
?>
