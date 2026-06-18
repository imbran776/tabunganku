<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
requireLogin();
$user        = getCurrentUser();
$displayName = !empty($user['display_name']) ? $user['display_name'] : $user['username'];
$initial     = strtoupper(mb_substr($displayName, 0, 1));
$hasAvatar   = !empty($user['avatar']) && file_exists(AVATAR_DIR . $user['avatar']);
$avatarUrl   = $hasAvatar ? 'data/avatars/' . htmlspecialchars($user['avatar']) . '?v=' . filemtime(AVATAR_DIR . $user['avatar']) : '';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- ═══ MOBILE HEADER ═══ -->
<div class="mobile-header">
    <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">☰</button>
    <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;color:var(--orange);font-size:1.2rem;">🔥 TabunganKu</span>
    <button class="mobile-avatar-btn" onclick="openProfileModal()" aria-label="Profil">
        <?php if ($hasAvatar): ?>
        <img src="<?= $avatarUrl ?>" alt="Avatar" class="avatar-img" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--orange)">
        <?php else: ?>
        <div class="user-avatar" style="width:34px;height:34px;font-size:0.85rem;cursor:pointer"><?= $initial ?></div>
        <?php endif; ?>
    </button>
</div>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ═══ SIDEBAR ═══ -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <a href="dashboard.php">🔥 TabunganKu</a>
    </div>

    <!-- Profil — klik untuk edit -->
    <button class="sidebar-user" onclick="openProfileModal()" title="Klik untuk edit profil" style="width:100%;text-align:left;background:none;border:none;cursor:pointer;padding:1rem 1.5rem;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;gap:0.75rem;transition:background 0.2s" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background='none'">
        <div class="user-avatar-wrap" style="position:relative;flex-shrink:0">
            <?php if ($hasAvatar): ?>
            <img src="<?= $avatarUrl ?>" alt="Avatar" id="sidebarAvatarImg"
                 style="width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid var(--orange);display:block">
            <?php else: ?>
            <div class="user-avatar" id="sidebarAvatarInitial" style="width:42px;height:42px;font-size:1rem"><?= $initial ?></div>
            <?php endif; ?>
            <div style="position:absolute;bottom:-2px;right:-2px;width:16px;height:16px;background:var(--orange);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.55rem;color:white;border:2px solid white">✏️</div>
        </div>
        <div class="user-info" style="flex:1;min-width:0">
            <div class="user-name" id="sidebarDisplayName"><?= htmlspecialchars($displayName) ?></div>
            <div class="user-sub" style="font-size:0.72rem;color:var(--gray-400)">Klik untuk edit profil</div>
        </div>
    </button>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= $currentPage==='dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a>
        <a href="goals.php" class="nav-item <?= $currentPage==='goals' ? 'active' : '' ?>">
            <span class="nav-icon">🎯</span> Target Tabungan
        </a>
        <a href="transactions.php" class="nav-item <?= $currentPage==='transactions' ? 'active' : '' ?>">
            <span class="nav-icon">💸</span> Pemasukan & Pengeluaran
        </a>
        <a href="progress.php" class="nav-item <?= $currentPage==='progress' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span> Statistik Progress
        </a>
    </nav>

    <div class="sidebar-bottom">
        <form action="logout.php" method="POST">
            <button type="submit" class="btn-logout">
                <span class="nav-icon">🚪</span> Keluar
            </button>
        </form>
    </div>
</aside>

<!-- ═══ MODAL EDIT PROFIL ═══ -->
<div class="modal-overlay" id="profileModal">
<div class="modal" style="max-width:420px">
    <div class="modal-header">
        <div class="modal-title">👤 Edit Profil</div>
        <button class="modal-close" onclick="closeModal('profileModal')">✕</button>
    </div>
    <div class="modal-body">

        <!-- Avatar -->
        <div style="display:flex;flex-direction:column;align-items:center;gap:1rem;margin-bottom:1.5rem">
            <div style="position:relative;display:inline-block">
                <div id="avatarPreviewWrap" style="width:90px;height:90px;border-radius:50%;overflow:hidden;border:3px solid var(--orange);background:linear-gradient(135deg,var(--orange),var(--red));display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;color:white;font-family:'Plus Jakarta Sans',sans-serif">
                    <?php if ($hasAvatar): ?>
                    <img id="avatarPreview" src="<?= $avatarUrl ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover">
                    <?php else: ?>
                    <span id="avatarPreviewInitial"><?= $initial ?></span>
                    <?php endif; ?>
                </div>
                <!-- Overlay kamera -->
                <label for="avatarFileInput" style="position:absolute;bottom:0;right:0;width:28px;height:28px;background:var(--gray-900);border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid white;font-size:0.75rem" title="Ganti foto">📷</label>
                <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="previewAndUploadAvatar(this)">
            </div>
            <div style="display:flex;gap:0.5rem">
                <label for="avatarFileInput" class="btn btn-ghost btn-sm" style="cursor:pointer">📷 Ganti Foto</label>
                <button class="btn btn-ghost btn-sm" onclick="removeAvatar()" id="removeAvatarBtn" style="<?= $hasAvatar ? '' : 'display:none' ?>">🗑️ Hapus</button>
            </div>
            <div id="avatarUploadStatus" style="font-size:0.8rem;color:var(--gray-500);min-height:1.2em"></div>
        </div>

        <!-- Display Name -->
        <div class="form-group">
            <label class="form-label">Nama Tampilan</label>
            <input type="text" class="form-input" id="editDisplayName"
                   value="<?= htmlspecialchars($displayName) ?>"
                   placeholder="Nama yang ditampilkan di sidebar"
                   maxlength="50">
            <div style="font-size:0.75rem;color:var(--gray-400);margin-top:0.3rem">
                Username akun: <strong><?= htmlspecialchars($user['username']) ?></strong>
            </div>
        </div>

    </div>
    <div class="modal-footer">
        <button class="btn btn-ghost" onclick="closeModal('profileModal')">Tutup</button>
        <button class="btn btn-orange" onclick="saveProfileName()" id="saveNameBtn">💾 Simpan Nama</button>
    </div>
</div>
</div>

<script>
/* ── Sidebar toggle ── */
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
}

/* ── Toast ── */
function showToast(msg, type='success') {
    let t = document.getElementById('globalToast');
    if (!t) { t = document.createElement('div'); t.id='globalToast'; t.className='toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.className = 'toast ' + type;
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => t.classList.remove('show'), 3200);
}

/* ── Modal helpers (safe: skip if already defined by the page) ── */
if (typeof openModal  === 'undefined') window.openModal  = id => document.getElementById(id)?.classList.add('open');
if (typeof closeModal === 'undefined') window.closeModal = id => document.getElementById(id)?.classList.remove('open');

/* ── Open profile modal ── */
function openProfileModal() {
    // Sync current display name into input
    const cur = document.getElementById('sidebarDisplayName')?.textContent?.trim();
    if (cur) document.getElementById('editDisplayName').value = cur;
    openModal('profileModal');
    setTimeout(() => document.getElementById('editDisplayName').focus(), 200);
}

/* ── Save display name ── */
async function saveProfileName() {
    const name = document.getElementById('editDisplayName').value.trim();
    if (!name) { showToast('⚠️ Nama tidak boleh kosong', 'error'); return; }
    const btn = document.getElementById('saveNameBtn');
    btn.disabled = true; btn.textContent = '⏳ Menyimpan...';
    try {
        const fd = new FormData();
        fd.append('action', 'update_name');
        fd.append('display_name', name);
        const r    = await fetch('api/profile.php', {method:'POST', body:fd});
        const data = await r.json();
        if (data.success) {
            // Update sidebar name live
            const el = document.getElementById('sidebarDisplayName');
            if (el) el.textContent = data.display_name;
            // Update avatar initial if no photo
            const ini = document.getElementById('avatarPreviewInitial');
            if (ini) ini.textContent = data.display_name.charAt(0).toUpperCase();
            showToast('✅ Nama berhasil diperbarui!', 'success');
            closeModal('profileModal');
        } else {
            showToast('❌ ' + (data.error||'Gagal'), 'error');
        }
    } catch(e) { showToast('❌ Koneksi gagal', 'error'); }
    btn.disabled = false; btn.textContent = '💾 Simpan Nama';
}

/* ── Preview avatar before upload ── */
function previewAndUploadAvatar(input) {
    const file = input.files[0];
    if (!file) return;
    const maxMB = 3;
    if (file.size > maxMB * 1024 * 1024) {
        showToast(`⚠️ File terlalu besar (maks ${maxMB} MB)`, 'error');
        input.value = ''; return;
    }
    // Show local preview immediately
    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById('avatarPreviewWrap');
        wrap.innerHTML = `<img id="avatarPreview" src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover">`;
        // Also update sidebar avatar live
        updateSidebarAvatar(e.target.result);
    };
    reader.readAsDataURL(file);

    // Upload to server
    uploadAvatarFile(file);
}

async function uploadAvatarFile(file) {
    const statusEl = document.getElementById('avatarUploadStatus');
    statusEl.textContent = '⏳ Mengunggah...';
    statusEl.style.color = 'var(--gray-500)';
    try {
        const fd = new FormData();
        fd.append('action', 'upload_avatar');
        fd.append('avatar', file);
        const r    = await fetch('api/profile.php', {method:'POST', body:fd});
        const data = await r.json();
        if (data.success) {
            statusEl.textContent = '✅ Foto berhasil disimpan!';
            statusEl.style.color = 'var(--green)';
            document.getElementById('removeAvatarBtn').style.display = '';
            // Reload sidebar avatar with server URL (avoids staleness)
            updateSidebarAvatar(data.url + '?v=' + Date.now());
            setTimeout(() => { statusEl.textContent = ''; }, 3000);
        } else {
            statusEl.textContent = '❌ ' + (data.error||'Gagal mengunggah');
            statusEl.style.color = 'var(--red)';
        }
    } catch(e) {
        statusEl.textContent = '❌ Koneksi gagal';
        statusEl.style.color = 'var(--red)';
    }
}

/* ── Remove avatar ── */
async function removeAvatar() {
    if (!confirm('Hapus foto profil?')) return;
    const fd = new FormData(); fd.append('action','remove_avatar');
    const r    = await fetch('api/profile.php', {method:'POST', body:fd});
    const data = await r.json();
    if (data.success) {
        // Reset to initial letter
        const displayName = document.getElementById('editDisplayName').value.trim()
            || document.getElementById('sidebarDisplayName')?.textContent?.trim() || '?';
        const initial = displayName.charAt(0).toUpperCase();
        const wrap = document.getElementById('avatarPreviewWrap');
        wrap.innerHTML = `<span id="avatarPreviewInitial">${initial}</span>`;
        document.getElementById('removeAvatarBtn').style.display = 'none';
        // Reset sidebar to initial
        updateSidebarAvatar(null, initial);
        showToast('🗑️ Foto dihapus', 'success');
    } else {
        showToast('❌ Gagal menghapus', 'error');
    }
}

/* ── Update sidebar avatar live ── */
function updateSidebarAvatar(url, initial) {
    // Desktop sidebar
    const imgEl  = document.getElementById('sidebarAvatarImg');
    const iniEl  = document.getElementById('sidebarAvatarInitial');

    if (url) {
        // Has photo — show img, hide initial div
        if (imgEl) {
            imgEl.src = url;
        } else if (iniEl) {
            // Replace initial div with img
            const img = document.createElement('img');
            img.id = 'sidebarAvatarImg';
            img.src = url;
            img.alt = 'Avatar';
            img.style.cssText = 'width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid var(--orange);display:block';
            iniEl.parentNode.replaceChild(img, iniEl);
        }
    } else if (initial) {
        // No photo — show initial
        if (imgEl) {
            const div = document.createElement('div');
            div.id = 'sidebarAvatarInitial';
            div.className = 'user-avatar';
            div.style.cssText = 'width:42px;height:42px;font-size:1rem';
            div.textContent = initial;
            imgEl.parentNode.replaceChild(div, imgEl);
        } else if (iniEl) {
            iniEl.textContent = initial;
        }
    }
}

/* ── Enter key saves name ── */
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('editDisplayName')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') saveProfileName();
    });
    // Close profile modal when clicking outside
    const pm = document.getElementById('profileModal');
    if (pm) pm.addEventListener('click', e => { if (e.target === pm) pm.classList.remove('open'); });
});
</script>
