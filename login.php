<?php
// login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to index.php
if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($identifier) || empty($password)) {
        $error = "Silakan isi NIP/Email dan kata sandi.";
    } else {
        $pdo = getDbConnection();
        $cleanId = str_replace(' ', '', $identifier);
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR nip = ? OR replace(nip, ' ', '') = ?)");
        $stmt->execute([$identifier, $identifier, $cleanId]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nip'] = $user['nip'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            // Update heartbeat & device
            updateOfficerHeartbeat($user['id']);

            // Set cookie theme from user preference
            if (!empty($user['theme_mode'])) {
                setcookie('version', $user['theme_mode'], time() + (365*24*60*60), '/');
            }

            header("Location: index.php");
            exit;
        } else {
            $error = "NIP/Email atau kata sandi tidak sesuai.";
        }
    }
}

date_default_timezone_set('Asia/Makassar');
require_once __DIR__ . '/includes/pfr_knowledge_data.php';

// Daily PFR Knowledge Bank (automatically rotates 1 topic every day across 30 curated topics)
$pfrKnowledgeList = getPfrKnowledgeItems();
$daysSinceEpoch = (int) floor(strtotime(date('Y-m-d')) / 86400);
$dailyIndex = $daysSinceEpoch % count($pfrKnowledgeList);
$todayDateLabel = date('d M Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk - MONREPORT Balmon Samarinda</title>
    <link rel="shortcut icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --page-bg: #f3f5ff;
            --card-white: #ffffff;
            --teal-primary: #4f46e5;
            --teal-primary-hover: #4338ca;
            --teal-deep: #312e81;
            --teal-mid: #6366f1;
            --accent-yellow: #fbbf24;
            --accent-yellow-hover: #f59e0b;
            --ink-dark: #1e1b4b;
            --ink-body: #475569;
            --ink-muted: #7c859e;
            --border-light: #e2e6f3;
            --border-focus: #4f46e5;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --danger-text: #b91c1c;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--page-bg);
            color: var(--ink-dark);
            -webkit-font-smoothing: antialiased;
        }

        ::selection {
            background: var(--teal-primary);
            color: #ffffff;
        }

        .login-viewport {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 18px;
            overflow: hidden;
            background:
                radial-gradient(circle at 12% 18%, rgba(99, 102, 241, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(236, 72, 153, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 50% 50%, rgba(56, 189, 248, 0.1) 0%, transparent 55%),
                var(--page-bg);
        }

        /* Spectrum Analyzer Grid & Interactive Cursor Glow */
        .bg-spectrum-grid {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background-image:
                linear-gradient(to right, rgba(99, 102, 241, 0.065) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(99, 102, 241, 0.065) 1px, transparent 1px);
            background-size: 44px 44px;
        }

        .bg-cursor-glow {
            position: fixed;
            width: 340px;
            height: 340px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 1;
            transform: translate(-50%, -50%);
            background: radial-gradient(circle, rgba(99, 102, 241, 0.22) 0%, rgba(236, 72, 153, 0.12) 40%, transparent 72%);
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .bg-touch-ripple {
            position: fixed;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 1;
            transform: translate(-50%, -50%) scale(0.4);
            border: 2px solid rgba(99, 102, 241, 0.45);
            box-shadow: 0 0 14px rgba(236, 72, 153, 0.25);
            animation: bgRippleOut 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes bgRippleOut {
            0%   { transform: translate(-50%, -50%) scale(0.4); opacity: 0.85; }
            100% { transform: translate(-50%, -50%) scale(5.2); opacity: 0; }
        }

        /* Main Split Card Container */
        .split-card {
            position: relative;
            z-index: 5;
            width: 100%;
            max-width: 880px;
            min-height: 510px;
            background: var(--card-white);
            border-radius: 18px;
            box-shadow:
                0 24px 60px rgba(49, 46, 129, 0.14),
                0 4px 16px rgba(49, 46, 129, 0.06);
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
        }

        /* LEFT PANEL: Clean White Login Form */
        .left-panel {
            padding: 30px 38px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--card-white);
            position: relative;
            z-index: 2;
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-logo {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            object-fit: contain;
            background: #eef2ff;
            padding: 4px;
            border: 1px solid rgba(79, 70, 229, 0.18);
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink-dark);
        }

        .brand-sub {
            font-size: 10.5px;
            font-weight: 600;
            color: var(--teal-primary);
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .form-section {
            margin: auto 0;
            padding: 18px 0 14px;
        }

        .welcome-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--ink-dark);
            letter-spacing: -0.025em;
            margin-bottom: 5px;
        }

        .welcome-subtitle {
            font-size: 12.5px;
            color: var(--ink-muted);
            margin-bottom: 20px;
        }

        .alert-error {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 10px;
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        /* Outlined Floating-Inside Input Box (matching reference image) */
        .input-box {
            position: relative;
            border: 1.5px solid var(--border-light);
            border-radius: 10px;
            padding: 9px 14px 10px;
            margin-bottom: 14px;
            background: #ffffff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-box:focus-within {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(15, 104, 88, 0.1);
        }

        .input-box label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--ink-muted);
            margin-bottom: 3px;
            letter-spacing: 0.01em;
        }

        .input-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .input-box input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink-dark);
        }

        .input-box input::placeholder {
            color: #b4c2bc;
            font-weight: 400;
        }

        .toggle-pw-btn {
            border: none;
            background: transparent;
            color: var(--ink-muted);
            cursor: pointer;
            padding: 2px 4px;
            font-size: 14px;
            transition: color 0.15s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--teal-primary);
        }

        /* Remember & Help Row */
        .options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 0 22px;
            font-size: 12.5px;
        }

        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--ink-body);
            font-weight: 500;
            cursor: pointer;
            user-select: none;
        }

        .remember-label input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: var(--teal-primary);
            cursor: pointer;
        }

        .forgot-btn {
            border: none;
            background: transparent;
            color: #d9534f;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .forgot-btn:hover {
            text-decoration: underline;
        }

        .forgot-hint {
            display: none;
            margin-top: -12px;
            margin-bottom: 16px;
            padding: 10px 12px;
            border-radius: 8px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 12px;
            line-height: 1.45;
        }

        .forgot-hint.show {
            display: block;
        }

        /* Action Buttons Stack (Primary on top, Secondary below) */
        .action-row {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-login {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 9px;
            background: var(--teal-primary);
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 6px 16px rgba(15, 104, 88, 0.24);
        }

        .btn-login:hover {
            background: var(--teal-primary-hover);
            transform: translateY(-1px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-secondary {
            width: 100%;
            height: 42px;
            border: 1.5px solid #cfd9d4;
            border-radius: 9px;
            background: #ffffff;
            color: var(--ink-dark);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
        }

        .btn-secondary:hover {
            border-color: var(--teal-primary);
            color: var(--teal-primary);
            background: #f6fbf9;
        }

        /* Quick Demo Drawer */
        .demo-drawer {
            display: none;
            margin-top: 14px;
            padding: 10px;
            border-radius: 10px;
            background: #f6f9f7;
            border: 1px solid var(--border-light);
        }

        .demo-drawer.open {
            display: block;
        }

        .demo-drawer-title {
            font-size: 11px;
            font-weight: 700;
            color: var(--ink-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 8px;
        }

        .demo-list {
            display: flex;
            flex-direction: column;
            gap: 5px;
            max-height: 155px;
            overflow-y: auto;
        }

        .demo-chip {
            width: 100%;
            text-align: left;
            padding: 7px 10px;
            border-radius: 7px;
            border: 1px solid #e1eae5;
            background: #ffffff;
            color: var(--ink-dark);
            font-family: inherit;
            font-size: 12px;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
        }

        .demo-chip:hover {
            border-color: var(--teal-primary);
            background: #eef7f4;
        }

        .demo-chip strong {
            color: var(--teal-primary);
        }

        .left-footer {
            font-size: 11.5px;
            color: var(--ink-muted);
            line-height: 1.5;
            padding-top: 12px;
            border-top: 1px solid #f0f3f1;
        }

        /* CENTER DIVIDER BADGE (Yellow Circle on Split Seam) */
        .center-seam-btn {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            background: var(--accent-yellow);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.16);
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .center-seam-btn:hover {
            background: var(--accent-yellow-hover);
            transform: translate(-50%, -50%) scale(1.08);
        }

        .center-seam-btn i {
            font-size: 13px;
            margin-left: 2px;
        }

        /* RIGHT PANEL: Colorful Cheerful Daily PFR Knowledge Panel */
        .right-panel {
            position: relative;
            padding: 28px 34px 24px 40px;
            background:
                radial-gradient(circle at 85% 18%, rgba(56, 189, 248, 0.45) 0%, transparent 48%),
                radial-gradient(circle at 18% 85%, rgba(251, 191, 36, 0.28) 0%, transparent 45%),
                linear-gradient(140deg, #4338ca 0%, #7c3aed 48%, #db2777 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        /* Animated Frequency Watermark & Live Spectrum Bars */
        .spectrum-watermark {
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0.24;
            z-index: 1;
        }

        @keyframes rfPulseRing {
            0%   { transform: scale(0.88); opacity: 0.75; }
            50%  { transform: scale(1.06); opacity: 0.35; }
            100% { transform: scale(0.88); opacity: 0.75; }
        }

        @keyframes rfWaveSlide {
            0%   { transform: translateX(0px); }
            100% { transform: translateX(-150px); }
        }

        .rf-ring {
            transform-origin: 380px 140px;
            animation: rfPulseRing 4.2s ease-in-out infinite;
        }
        .rf-ring-2 { animation-delay: 0.8s; }
        .rf-ring-3 { animation-delay: 1.6s; }

        .rf-wave-flow {
            animation: rfWaveSlide 6s linear infinite;
        }

        /* Colorful Dancing Spectrum Equalizer Bars */
        .rf-eq-bars {
            position: absolute;
            left: 48px;
            right: 42px;
            bottom: 72px;
            height: 46px;
            display: flex;
            align-items: flex-end;
            gap: 5px;
            pointer-events: none;
            opacity: 0.32;
            z-index: 1;
        }

        @keyframes eqDance {
            0%, 100% { transform: scaleY(0.28); }
            50%      { transform: scaleY(1); }
        }

        .rf-eq-bar {
            flex: 1;
            height: 100%;
            border-radius: 4px 4px 0 0;
            transform-origin: bottom center;
            animation: eqDance 1.3s ease-in-out infinite;
        }

        .knowledge-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .daily-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.18);
            font-size: 11.5px;
            font-weight: 600;
            color: #e6f4ef;
            backdrop-filter: blur(6px);
        }

        .daily-pill .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--accent-yellow);
            box-shadow: 0 0 8px rgba(245, 183, 22, 0.8);
        }

        .date-chip {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.72);
            background: rgba(0, 0, 0, 0.22);
            padding: 5px 10px;
            border-radius: 7px;
        }

        .knowledge-card {
            position: relative;
            z-index: 2;
            margin: auto 0;
            padding: 24px 0;
            transition: opacity 0.22s ease, transform 0.22s ease;
        }

        .knowledge-card.is-switching {
            opacity: 0;
            transform: translateY(6px);
        }

        .k-meta-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .k-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(245, 183, 22, 0.16);
            border: 1px solid rgba(245, 183, 22, 0.35);
            color: var(--accent-yellow);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .k-category {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #bae6fd;
        }

        .k-badge {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.75);
            margin-top: 2px;
        }

        .k-title {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.28;
            letter-spacing: -0.02em;
            color: #ffffff;
            margin-bottom: 14px;
        }

        .k-body {
            font-size: 14px;
            line-height: 1.68;
            color: rgba(235, 245, 241, 0.88);
            margin-bottom: 18px;
        }

        .k-relevance {
            padding: 13px 15px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.08);
            border-left: 3px solid var(--accent-yellow);
            font-size: 12.8px;
            line-height: 1.55;
            color: #e9f5f0;
        }

        .k-relevance strong {
            color: var(--accent-yellow);
            font-weight: 700;
        }

        /* Bottom Navigation Arrows (matching reference image bottom-right) */
        .knowledge-bottom {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 12px;
        }

        .k-counter {
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .today-tag {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(245, 183, 22, 0.2);
            color: var(--accent-yellow);
            border: 1px solid rgba(245, 183, 22, 0.35);
        }

        .today-tag.hidden {
            display: none;
        }

        .nav-arrows {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-arrow-btn {
            width: 38px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: background 0.18s ease, color 0.18s ease, transform 0.15s ease;
        }

        .nav-arrow-btn.primary-arrow {
            background: #ffffff;
            color: var(--teal-deep);
            border-color: #ffffff;
        }

        .nav-arrow-btn:hover {
            transform: translateY(-1px);
            background: rgba(255, 255, 255, 0.22);
        }

        .nav-arrow-btn.primary-arrow:hover {
            background: var(--accent-yellow);
            border-color: var(--accent-yellow);
            color: var(--teal-deep);
        }

        /* Responsive Mobile / Tablet */
        @media (max-width: 860px) {
            .split-card {
                grid-template-columns: 1fr;
                max-width: 420px;
                min-height: auto;
            }

            .left-panel {
                padding: 24px 20px 20px;
            }

            .center-seam-btn {
                display: none;
            }

            .right-panel {
                padding: 22px 20px 20px;
            }

            .k-title {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <main class="login-viewport" id="loginViewport">
        <!-- Interactive Spectrum Grid + Cursor Touch Layer -->
        <div class="bg-spectrum-grid" aria-hidden="true"></div>
        <div class="bg-cursor-glow" id="bgCursorGlow" aria-hidden="true"></div>

        <div class="split-card">
            <!-- LEFT: White Login Form Panel -->
            <section class="left-panel">
                <div class="brand-row">
                    <img src="assets/images/logo-monreport.png" alt="Logo MONREPORT" class="brand-logo">
                    <div class="brand-text">
                        <span class="brand-name">MONREPORT</span>
                        <span class="brand-sub">Balmon Kelas I Samarinda</span>
                    </div>
                </div>

                <div class="form-section">
                    <h1 class="welcome-title">Selamat Datang!</h1>
                    <p class="welcome-subtitle">Silakan masuk ke akun petugas Anda.</p>

                    <?php if ($error): ?>
                        <div class="alert-error" role="alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span><?= htmlspecialchars($error) ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST" id="loginForm">
                        <div class="input-box">
                            <label for="loginIdentifier">NIP atau Email Dinas</label>
                            <div class="input-row">
                                <input type="text" name="identifier" id="loginIdentifier" placeholder="contoh: 19960310 201902 2 006" required autofocus>
                            </div>
                        </div>

                        <div class="input-box">
                            <label for="loginPassword">Kata Sandi</label>
                            <div class="input-row">
                                <input type="password" name="password" id="loginPassword" placeholder="••••••••" required>
                                <button type="button" class="toggle-pw-btn" onclick="togglePasswordVisibility()" aria-label="Tampilkan atau sembunyikan kata sandi">
                                    <i class="fa-regular fa-eye" id="pwEyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="options-row">
                            <label class="remember-label">
                                <input type="checkbox" id="rememberNip">
                                <span>Ingat NIP saya</span>
                            </label>
                            <button type="button" class="forgot-btn" onclick="toggleForgotHint()">Lupa kata sandi?</button>
                        </div>

                        <div class="forgot-hint" id="forgotHint">
                            Silakan hubungi <strong>Admin Tim</strong> untuk melakukan reset kata sandi akun MONREPORT Anda.
                        </div>

                        <div class="action-row">
                            <button type="submit" class="btn-login">
                                <span>Masuk</span>
                            </button>
                            <button type="button" class="btn-secondary" onclick="toggleDemoAccounts()">
                                <i class="fa-solid fa-key" style="font-size: 12px; color: var(--teal-primary);"></i>
                                <span>Akun Demo</span>
                            </button>
                        </div>
                    </form>

                    <!-- Quick Demo Login Helper (Preserved) -->
                    <div class="demo-drawer" id="demoDrawer">
                        <div class="demo-drawer-title">Pilih Akun Petugas (Demo)</div>
                        <div class="demo-list">
                            <button type="button" class="demo-chip" onclick="fillLogin('19711129 199103 1 000', 'password123')">
                                <strong>Kepala Balai:</strong> Edi Mulyono, S.Kom, M.M
                            </button>
                            <button type="button" class="demo-chip" onclick="fillLogin('19770506 200803 1 001', 'password123')">
                                <strong>Ketua Tim Montib:</strong> Andreo Yustiantoro Anjaya, ST
                            </button>
                            <button type="button" class="demo-chip" onclick="fillLogin('19880924 200803 1 001', 'password123')">
                                <strong>Ketua Tim Sarpras:</strong> Rifyal, ST
                            </button>
                            <button type="button" class="demo-chip" onclick="fillLogin('19950215 201902 1 002', 'password123')">
                                <strong>Ketua Tim Layanan:</strong> Muhammad Alif A.F, ST
                            </button>
                            <button type="button" class="demo-chip" onclick="fillLogin('19960310 201902 2 006', 'password123')">
                                <strong>Admin Tim:</strong> Ade Ulfah Laelatussifa, Amd
                            </button>
                        </div>
                    </div>
                </div>

                <div class="left-footer" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <span>Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda &copy; <?= date('Y') ?>.</span>
                    <a href="download_app.php" style="color: var(--teal-primary); font-weight:700; text-decoration:none;">
                        <i class="fa-solid fa-mobile-screen-button"></i> Download APK / PWA
                    </a>
                </div>
            </section>

            <!-- CENTER DECORATIVE SEAM BADGE -->
            <div class="center-seam-btn" aria-hidden="true" style="pointer-events: none;">
                <i class="fa-solid fa-tower-broadcast" style="font-size: 13px;"></i>
            </div>

            <!-- RIGHT: Daily PFR Knowledge Panel -->
            <aside class="right-panel" aria-label="Wawasan Harian PFR">
                <!-- Animated Radio Frequency & Sine Wave Watermark -->
                <svg class="spectrum-watermark" viewBox="0 0 500 600" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
                    <circle class="rf-ring" cx="380" cy="140" r="85" stroke="#fde68a" stroke-width="2"/>
                    <circle class="rf-ring rf-ring-2" cx="380" cy="140" r="145" stroke="#7dd3fc" stroke-width="1.6"/>
                    <circle class="rf-ring rf-ring-3" cx="380" cy="140" r="210" stroke="#f9a8d4" stroke-width="1.4"/>
                    <circle cx="380" cy="140" r="285" stroke="#ffffff" stroke-width="1" stroke-dasharray="6 6"/>
                    <g class="rf-wave-flow">
                        <path d="M0 440 Q 37.5 395, 75 440 T 150 440 T 225 440 T 300 440 T 375 440 T 450 440 T 525 440 T 600 440 T 675 440 T 750 440" stroke="#7dd3fc" stroke-width="2.2" fill="none"/>
                        <path d="M0 462 Q 37.5 422, 75 462 T 150 462 T 225 462 T 300 462 T 375 462 T 450 462 T 525 462 T 600 462 T 675 462 T 750 462" stroke="#fde68a" stroke-width="1.5" fill="none"/>
                    </g>
                </svg>

                <!-- Live Colorful RF Spectrum Equalizer Bars -->
                <div class="rf-eq-bars" aria-hidden="true">
                    <?php
                    $eqColors = ['#38bdf8','#60a5fa','#a78bfa','#f472b6','#fb7185','#fbbf24','#38bdf8','#818cf8','#e879f9','#fbbf24','#38bdf8','#60a5fa','#f472b6','#a78bfa','#fbbf24','#38bdf8'];
                    foreach ($eqColors as $idx => $col):
                        $dur = number_format(0.85 + (($idx * 17) % 9) * 0.11, 2);
                        $del = number_format((($idx * 13) % 7) * 0.12, 2);
                    ?>
                        <div class="rf-eq-bar" style="background: <?= $col ?>; animation-duration: <?= $dur ?>s; animation-delay: -<?= $del ?>s;"></div>
                    <?php endforeach; ?>
                </div>

                <div class="knowledge-top">
                    <div class="daily-pill">
                        <span class="dot"></span>
                        <span>Wawasan PFR Hari Ini</span>
                    </div>
                    <div class="date-chip" id="todayDateChip"><?= htmlspecialchars($todayDateLabel) ?></div>
                </div>

                <?php $todayItem = $pfrKnowledgeList[$dailyIndex]; ?>
                <div class="knowledge-card" id="knowledgeCard">
                    <div class="k-meta-row">
                        <div class="k-icon-box" id="kIconBox">
                            <i class="fa-solid <?= htmlspecialchars($todayItem['icon']) ?>" id="kIcon"></i>
                        </div>
                        <div>
                            <div class="k-category" id="kCategory"><?= htmlspecialchars($todayItem['category']) ?></div>
                            <div class="k-badge" id="kBadge"><?= htmlspecialchars($todayItem['badge']) ?></div>
                        </div>
                    </div>

                    <h2 class="k-title" id="kTitle"><?= htmlspecialchars($todayItem['title']) ?></h2>
                    <p class="k-body" id="kBody"><?= htmlspecialchars($todayItem['body'] ?? $todayItem['summary'] ?? '') ?></p>

                    <div class="k-relevance" id="kRelevance">
                        <strong>Peran PFR:</strong> <span id="kRelevanceText"><?= htmlspecialchars($todayItem['relevance']) ?></span>
                    </div>
                </div>

                <div class="knowledge-bottom">
                    <div class="k-counter">
                        <span id="kCounterText">Edisi <?= ($dailyIndex + 1) ?> / <?= count($pfrKnowledgeList) ?></span>
                        <span class="today-tag" id="todayTag">Berganti Setiap Hari</span>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <script>

    function fillLogin(nip, pass) {
        document.getElementById('loginIdentifier').value = nip;
        document.getElementById('loginPassword').value = pass;
        document.getElementById('demoDrawer').classList.remove('open');
    }

    function togglePasswordVisibility() {
        const pwInput = document.getElementById('loginPassword');
        const eyeIcon = document.getElementById('pwEyeIcon');
        if (!pwInput) return;
        const isPass = pwInput.type === 'password';
        pwInput.type = isPass ? 'text' : 'password';
        if (eyeIcon) {
            eyeIcon.className = isPass ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        }
    }

    function toggleDemoAccounts() {
        const drawer = document.getElementById('demoDrawer');
        if (drawer) drawer.classList.toggle('open');
    }

    function toggleForgotHint() {
        const hint = document.getElementById('forgotHint');
        if (hint) hint.classList.toggle('show');
    }

    // Remember NIP using localStorage
    (function() {
        const idInput = document.getElementById('loginIdentifier');
        const rememberCb = document.getElementById('rememberNip');
        const form = document.getElementById('loginForm');

        try {
            const savedNip = localStorage.getItem('monreport_saved_nip');
            if (savedNip && idInput) {
                idInput.value = savedNip;
                if (rememberCb) rememberCb.checked = true;
            }
            if (form) {
                form.addEventListener('submit', function() {
                    if (rememberCb && rememberCb.checked && idInput) {
                        localStorage.setItem('monreport_saved_nip', idInput.value.trim());
                    } else {
                        localStorage.removeItem('monreport_saved_nip');
                    }
                });
            }
        } catch (e) {}
    })();

    // Interactive Cursor Glow & Touch Ripple on Login Background
    (function() {
        const viewport = document.getElementById('loginViewport');
        const glow = document.getElementById('bgCursorGlow');
        if (!viewport || !glow) return;

        let lastRippleTime = 0;
        const rippleColors = [
            'rgba(99, 102, 241, 0.5)',
            'rgba(236, 72, 153, 0.45)',
            'rgba(56, 189, 248, 0.5)',
            'rgba(251, 191, 36, 0.55)'
        ];
        let colorIdx = 0;

        function spawnRipple(x, y) {
            const el = document.createElement('span');
            el.className = 'bg-touch-ripple';
            el.style.left = x + 'px';
            el.style.top = y + 'px';
            el.style.borderColor = rippleColors[colorIdx % rippleColors.length];
            colorIdx++;
            viewport.appendChild(el);
            setTimeout(() => el.remove(), 920);
        }

        viewport.addEventListener('mousemove', function(e) {
            glow.style.opacity = '1';
            glow.style.left = e.clientX + 'px';
            glow.style.top = e.clientY + 'px';

            // Spawn gentle touch ripple when hovering over background outside the card
            if (!e.target.closest('.split-card')) {
                const now = Date.now();
                if (now - lastRippleTime > 160) {
                    lastRippleTime = now;
                    spawnRipple(e.clientX, e.clientY);
                }
            }
        });

        viewport.addEventListener('mouseleave', function() {
            glow.style.opacity = '0';
        });

        viewport.addEventListener('click', function(e) {
            if (!e.target.closest('.split-card')) {
                spawnRipple(e.clientX, e.clientY);
            }
        });
    })();
    </script>
</body>
</html>
