/**
 * fire-sound.js — Efek suara saat level api naik (sintesis Web Audio,
 * tidak perlu file audio) + deteksi kenaikan level via localStorage.
 */

let _fireAudioCtx = null;
function getFireAudioCtx() {
    if (!_fireAudioCtx) {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) return null;
        _fireAudioCtx = new AC();
    }
    if (_fireAudioCtx.state === 'suspended') {
        _fireAudioCtx.resume().catch(() => {});
    }
    return _fireAudioCtx;
}

// "Whoosh" — semburan noise yang memudar, kesan api menyambar
function playWhoosh(ctx, level) {
    const dur = 0.35 + Math.min(level, 7) * 0.04;
    const sampleRate = ctx.sampleRate;
    const bufferSize = Math.floor(sampleRate * dur);
    const buffer = ctx.createBuffer(1, bufferSize, sampleRate);
    const data = buffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
        const decay = Math.pow(1 - i / bufferSize, 2);
        data[i] = (Math.random() * 2 - 1) * decay;
    }
    const noise = ctx.createBufferSource();
    noise.buffer = buffer;

    const filter = ctx.createBiquadFilter();
    filter.type = 'bandpass';
    filter.frequency.value = 500 + level * 150;
    filter.Q.value = 0.7;

    const gain = ctx.createGain();
    gain.gain.value = 0.22;

    noise.connect(filter).connect(gain).connect(ctx.destination);
    noise.start();
}

// Chime naik nada — makin tinggi level, makin banyak & makin "wah" nadanya
function playChime(ctx, level) {
    const notes = [523.25, 659.25, 783.99, 987.77, 1046.5, 1318.51, 1567.98, 2093.0];
    const noteCount = Math.min(3 + Math.floor(level / 2), notes.length);

    for (let i = 0; i < noteCount; i++) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = level >= 6 ? 'triangle' : 'sine';
        osc.frequency.value = notes[i];

        const start = ctx.currentTime + i * 0.085;
        gain.gain.setValueAtTime(0, start);
        gain.gain.linearRampToValueAtTime(0.22, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.4);

        osc.connect(gain).connect(ctx.destination);
        osc.start(start);
        osc.stop(start + 0.45);
    }

    // Sparkle ekstra untuk level legendaris (7)
    if (level >= 7) {
        for (let i = 0; i < 6; i++) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 1600 + Math.random() * 1800;
            const start = ctx.currentTime + 0.28 + i * 0.06;
            gain.gain.setValueAtTime(0, start);
            gain.gain.linearRampToValueAtTime(0.09, start + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.25);
            osc.connect(gain).connect(ctx.destination);
            osc.start(start);
            osc.stop(start + 0.3);
        }
    }
}

function playFireLevelUpSound(level) {
    try {
        const ctx = getFireAudioCtx();
        if (!ctx) return;
        playWhoosh(ctx, level);
        playChime(ctx, level);
    } catch (e) {
        console.warn('Audio tidak tersedia:', e);
    }
}

// Bandingkan level api saat ini dengan yang tersimpan di localStorage.
// Kalau naik: kasih efek visual "level-up" + simpan suara pending.
function checkFireLevelUp() {
    document.querySelectorAll('.flame-widget[data-fire-key]').forEach(el => {
        const key = 'fireLevel_' + el.dataset.fireKey;
        const current = parseInt(el.dataset.level, 10);
        const prevRaw = localStorage.getItem(key);

        if (prevRaw !== null) {
            const prev = parseInt(prevRaw, 10);
            if (current > prev) {
                el.classList.add('level-up');
                sessionStorage.setItem('pendingFireSound', String(current));
                const label = el.dataset.label || '';
                if (typeof showToast === 'function') {
                    showToast('🎉 Naik level! ' + label, 'success');
                }
                setTimeout(() => el.classList.remove('level-up'), 1700);
            }
        }
        localStorage.setItem(key, String(current));
    });
}

// Coba mainkan suara yang "pending" (browser baru izinkan audio setelah ada interaksi user)
function tryPlayPendingFireSound() {
    const pending = sessionStorage.getItem('pendingFireSound');
    if (pending !== null) {
        playFireLevelUpSound(parseInt(pending, 10));
        sessionStorage.removeItem('pendingFireSound');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    checkFireLevelUp();
    tryPlayPendingFireSound();
    ['click', 'touchstart', 'keydown'].forEach(evt => {
        document.addEventListener(evt, tryPlayPendingFireSound, { once: true, passive: true });
    });
});
