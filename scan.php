<?php
require_once __DIR__ . '/db.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Attendance Scanner - EventPass QR</title>
    <!-- HTML5 QR Code Library -->
    <script src="https://unpkg.com/html5-qrcode"></script>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v3h-3M14 20h7"/></svg>
            </span>
            <span>EventPass QR</span>
        </a>
        <nav class="nav-links">
            <a class="nav-pill" href="index.php">Register</a>
            <a class="nav-pill active" href="scan.php">QR Scanner</a>
            <a class="nav-pill" href="dashboard.php">Dashboard</a>
            <a class="nav-pill" href="admins.php">Manage Admins</a>
            <a class="nav-pill danger" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?>)</a>
        </nav>
    </div>
</header>

<main class="page-shell medium">
    <div class="card-header" style="margin-bottom:20px;">
        <span class="eyebrow">Live Check-in Desk</span>
        <h1 class="page-title">Attendance QR Scanner</h1>
        <p class="page-subtitle">Scan with your camera, upload a QR image, or enter a ticket token manually.</p>
    </div>

    <div class="split-layout">
        <section class="card" style="padding:22px;">
            <div class="form-label" style="margin-bottom:10px;">Camera / Image Scanner</div>
            <div class="scanner-viewport">
                <div id="reader"></div>
            </div>
        </section>

        <section class="card" style="padding:22px;">
            <div class="manual-panel">
                <div class="form-label" style="margin-bottom:4px;">Manual Verification</div>
                <div style="font-size:12.5px; color:var(--text-secondary);">No webcam? Paste or type the 12-character pass ID below.</div>
                <div class="manual-row">
                    <input class="input" type="text" id="manualToken" placeholder="e.g. A3F89C10B2D4">
                    <button class="btn btn-primary" id="verifyBtn" type="button" onclick="submitManual()">Verify</button>
                </div>
            </div>

            <!-- Scan Result Notification -->
            <div id="resultBox" class="result-box"></div>
        </section>
    </div>
</main>

<script>
const SCAN_COOLDOWN_MS = 4000;
let isVerifying = false;
let lastScannedToken = '';
let lastScannedAt = 0;

function normalizeToken(raw) {
    return String(raw || '')
        .trim()
        .replace(/^ID\s*:\s*#?/i, '')
        .replace(/^#+/, '')
        .trim()
        .toUpperCase();
}

function playBeep(type = 'success') {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.value = type === 'success' ? 880 : 350;
        osc.start();
        gain.gain.exponentialRampToValueAtTime(0.00001, ctx.currentTime + 0.25);
    } catch (e) {}
}

function appendField(parent, label, value) {
    const row = document.createElement('div');
    row.style.marginTop = '4px';
    const b = document.createElement('b');
    b.textContent = label + ' ';
    row.appendChild(b);
    row.appendChild(document.createTextNode(value ?? ''));
    parent.appendChild(row);
}

function renderResult(status, data) {
    const box = document.getElementById('resultBox');
    box.style.display = 'block';
    box.textContent = '';

    const heading = document.createElement('h3');
    heading.style.margin = status === 'error' ? '0' : '0 0 6px 0';
    heading.style.fontSize = '16px';

    if (status === 'success') {
        playBeep('success');
        box.className = 'result-box success';
        heading.textContent = '✅ ' + (data.message || 'Attendance Marked!');
        box.appendChild(heading);
        appendField(box, 'Student:', `${data.name || ''} (ID: ${data.student_id || ''})`);
        appendField(box, 'Time:', data.scanned_at || '');
    } else if (status === 'warning') {
        playBeep('warning');
        box.className = 'result-box warning';
        heading.textContent = '⚠️ ' + (data.message || 'Already Marked Present!');
        box.appendChild(heading);
        appendField(box, 'Student:', `${data.name || ''} (ID: ${data.student_id || ''})`);
        appendField(box, 'Previously Scanned At:', data.scanned_at || '');
    } else {
        playBeep('error');
        box.className = 'result-box error';
        heading.textContent = '❌ ' + (data.message || 'Verification failed.');
        box.appendChild(heading);
    }
}

function verifyToken(rawToken, isManual = false) {
    const token = normalizeToken(rawToken);
    if (!token) {
        if (isManual) {
            renderResult('error', { message: 'Please enter a QR token.' });
        }
        return;
    }

    const now = Date.now();
    if (isVerifying) {
        return;
    }
    if (!isManual && token === lastScannedToken && (now - lastScannedAt) < SCAN_COOLDOWN_MS) {
        return;
    }

    isVerifying = true;
    lastScannedToken = token;
    lastScannedAt = now;

    fetch('verify.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'token=' + encodeURIComponent(token)
    })
    .then(async (response) => {
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            throw new Error((data && data.message) || 'Server error while verifying token.');
        }
        renderResult(data.status, data);
        if (isManual) {
            document.getElementById('manualToken').select();
        }
    })
    .catch((err) => {
        lastScannedToken = '';
        renderResult('error', { message: err.message || 'Network error. Please try again.' });
    })
    .finally(() => {
        isVerifying = false;
    });
}

function submitManual() {
    const val = document.getElementById('manualToken').value;
    verifyToken(val, true);
}

document.getElementById('manualToken').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        submitManual();
    }
});

// Scanner with File Upload & Camera fallback
if (typeof Html5QrcodeScanner !== 'undefined') {
    const html5QrcodeScanner = new Html5QrcodeScanner(
        "reader",
        { fps: 10, qrbox: { width: 250, height: 250 } },
        false
    );
    html5QrcodeScanner.render((decodedText) => verifyToken(decodedText, false));
} else {
    document.getElementById('reader').innerHTML =
        '<div class="offline-note">Camera QR library could not be loaded (offline or CDN blocked). Use Manual Verification below.</div>';
}
</script>
</body>
</html>
