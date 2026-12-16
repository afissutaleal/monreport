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
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR nip = ? OR replace(nip, ' ', '') = ?) AND status_active = 1");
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

$themeVersion = $_COOKIE['version'] ?? 'light';
$startBloomed = !empty($error);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Portal Akses - MONREPORT Balmon Samarinda</title>
    <link rel="shortcut icon" type="image/png" href="assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        :root {
            /* Natural Botanical Plant Palette (No Neon) */
            --bg-mist-top: #edf4ee;
            --bg-mist-mid: #ddebe0;
            --bg-mist-bot: #cfe2d3;
            --leaf-dark: #1b4332;
            --leaf-forest: #2d6a4f;
            --leaf-mid: #40916c;
            --leaf-sage: #52796f;
            --leaf-soft: #74a57f;
            --leaf-pale: #b7d3be;
            --terracotta: #c26d3a;
            --terracotta-dark: #9c4f24;
            --sun-warm: #e9b44c;
            --card-bg: rgba(255, 255, 255, 0.92);
            --card-border: rgba(45, 106, 79, 0.16);
            --ink-main: #183024;
            --ink-muted: #527060;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-mist-top);
            color: var(--ink-main);
            overflow-x: hidden;
        }

        ::selection {
            background: var(--leaf-forest);
            color: #ffffff;
        }

        /* Lush Botanical Garden Stage */
        .garden-stage {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px 36px;
            background:
                radial-gradient(circle at 50% 18%, rgba(255, 248, 225, 0.85) 0%, transparent 55%),
                linear-gradient(180deg, var(--bg-mist-top) 0%, var(--bg-mist-mid) 55%, var(--bg-mist-bot) 100%);
            overflow: hidden;
            transition: background 0.8s ease;
        }

        /* Subtle Sun Rays in Morning Garden */
        .garden-sun {
            position: fixed;
            top: -90px;
            left: 50%;
            transform: translateX(-50%);
            width: 480px;
            height: 480px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(233, 180, 76, 0.24) 0%, rgba(233, 180, 76, 0.06) 45%, transparent 70%);
            pointer-events: none;
            z-index: 1;
            transition: transform 0.9s ease, opacity 0.9s ease;
            opacity: 0.55;
        }

        body.garden-bloomed .garden-sun {
            opacity: 1;
            transform: translateX(-50%) scale(1.18);
        }

        /* Animated Background Botanical Plants (Monstera, Palem, Pisang-pisangan) */
        .botanical-layer {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 2;
            overflow: hidden;
        }

        @keyframes swaySlow {
            0%, 100% { transform: rotate(-2.5deg) translateY(0); }
            50% { transform: rotate(2.8deg) translateY(-3px); }
        }

        @keyframes swayReverse {
            0%, 100% { transform: rotate(2.5deg) translateY(0); }
            50% { transform: rotate(-2.8deg) translateY(-3px); }
        }

        @keyframes swayPalm {
            0%, 100% { transform: rotate(-3.5deg); }
            50% { transform: rotate(3.2deg); }
        }

        .plant-monstera-left {
            position: absolute;
            left: -28px;
            bottom: -18px;
            width: clamp(190px, 26vw, 340px);
            transform-origin: bottom left;
            animation: swaySlow 6.5s ease-in-out infinite;
            opacity: 0.88;
            transition: transform 0.8s ease, opacity 0.8s ease;
        }

        .plant-palm-right {
            position: absolute;
            right: -30px;
            bottom: -20px;
            width: clamp(200px, 28vw, 360px);
            transform-origin: bottom right;
            animation: swayPalm 7.2s ease-in-out infinite;
            opacity: 0.9;
        }

        .plant-banana-top-left {
            position: absolute;
            left: -35px;
            top: -20px;
            width: clamp(160px, 22vw, 290px);
            transform-origin: top left;
            animation: swayReverse 8s ease-in-out infinite;
            opacity: 0.72;
        }

        .plant-heliconia-top-right {
            position: absolute;
            right: -35px;
            top: -15px;
            width: clamp(160px, 21vw, 280px);
            transform-origin: top right;
            animation: swaySlow 7.6s ease-in-out infinite;
            opacity: 0.72;
        }

        .plant-fern-bottom-center {
            position: absolute;
            left: 50%;
            bottom: -16px;
            transform: translateX(-50%);
            width: clamp(280px, 46vw, 540px);
            opacity: 0.55;
        }

        /* CENTERPIECE: Interactive Watering Scene (Before Login Card Opens) */
        .center-garden-overlay {
            position: fixed;
            inset: 0;
            z-index: 25;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px 18px;
            background: rgba(237, 244, 238, 0.52);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            transition: opacity 0.65s ease, visibility 0.65s ease, transform 0.65s ease;
        }

        body.garden-bloomed .center-garden-overlay {
            opacity: 0;
            visibility: hidden;
            transform: scale(1.04);
            pointer-events: none;
        }

        .garden-welcome-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 999px;
            background: rgba(45, 106, 79, 0.12);
            border: 1px solid rgba(45, 106, 79, 0.28);
            color: var(--leaf-dark);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            margin-bottom: 14px;
        }

        .center-garden-overlay h2 {
            font-family: 'Comfortaa', sans-serif;
            font-size: clamp(22px, 4vw, 32px);
            font-weight: 700;
            color: var(--leaf-dark);
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .center-garden-overlay p {
            max-width: 440px;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--ink-muted);
            margin-bottom: 18px;
        }

        /* Center Interactive Pot + Watering Can Stage */
        .center-pot-trigger {
            position: relative;
            background: rgba(255, 255, 255, 0.72);
            border: 1.5px solid rgba(45, 106, 79, 0.22);
            border-radius: 32px;
            padding: 18px 28px 16px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 18px 42px -12px rgba(27, 67, 50, 0.18);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            margin-bottom: 20px;
        }

        .center-pot-trigger:hover {
            transform: translateY(-3px);
            border-color: var(--leaf-forest);
            box-shadow: 0 22px 48px -12px rgba(27, 67, 50, 0.25);
        }

        .center-pot-svg {
            width: 170px;
            height: 145px;
            overflow: visible;
        }

        .can-group {
            transform-origin: 120px 36px;
            animation: canHover 2.8s ease-in-out infinite;
            transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes canHover {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-4px) rotate(-4deg); }
        }

        .center-pot-trigger.is-watering .can-group,
        body.garden-bloomed .can-group {
            animation: none;
            transform: rotate(-28deg) translate(-8px, 6px);
        }

        .center-drops {
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .center-pot-trigger.is-watering .center-drops {
            opacity: 1;
        }

        @keyframes dropPour {
            0% { transform: translateY(0); opacity: 0.95; }
            100% { transform: translateY(26px); opacity: 0; }
        }

        .center-pot-trigger.is-watering .cd1 { animation: dropPour 0.48s ease-in infinite; }
        .center-pot-trigger.is-watering .cd2 { animation: dropPour 0.48s ease-in infinite 0.16s; }
        .center-pot-trigger.is-watering .cd3 { animation: dropPour 0.48s ease-in infinite 0.3s; }

        .sprout-grow {
            transform-origin: 72px 104px;
            transform: scale(0.75);
            transition: transform 0.7s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .center-pot-trigger.is-watering .sprout-grow,
        body.garden-bloomed .sprout-grow {
            transform: scale(1.12);
        }

        .bloom-petals {
            transform-origin: 72px 52px;
            transform: scale(0);
            opacity: 0;
            transition: transform 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) 0.15s, opacity 0.4s ease 0.15s;
        }

        .center-pot-trigger.is-watering .bloom-petals,
        body.garden-bloomed .bloom-petals {
            transform: scale(1);
            opacity: 1;
        }

        .water-cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 13px 28px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, var(--leaf-forest) 0%, var(--leaf-dark) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 12px 28px rgba(27, 67, 50, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .water-cta-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 34px rgba(27, 67, 50, 0.36);
        }

        /* CENTERED SINGLE-COLUMN BOTANICAL LOGIN CARD (Completely New Layout!) */
        .login-card-wrap {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 455px;
            opacity: 0;
            transform: translateY(20px) scale(0.96);
            filter: blur(4px);
            pointer-events: none;
            transition: all 0.7s cubic-bezier(0.22, 1, 0.36, 1);
        }

        body.garden-bloomed .login-card-wrap {
            opacity: 1;
            transform: translateY(0) scale(1);
            filter: blur(0);
            pointer-events: auto;
        }

        .botanical-card {
            background: var(--card-bg);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid var(--card-border);
            border-radius: 28px;
            padding: 32px 30px 26px;
            box-shadow:
                0 24px 60px -16px rgba(27, 67, 50, 0.22),
                0 0 0 1px rgba(255, 255, 255, 0.6) inset;
        }

        .card-brand-head {
            text-align: center;
            margin-bottom: 22px;
        }

        .brand-emblem {
            width: 60px;
            height: 60px;
            margin: 0 auto 12px;
            border-radius: 18px;
            background: #ffffff;
            border: 1px solid rgba(45, 106, 79, 0.16);
            padding: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(27, 67, 50, 0.1);
        }

        .brand-emblem img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .card-brand-head h1 {
            font-family: 'Comfortaa', sans-serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--leaf-dark);
            letter-spacing: 0.01em;
            margin-bottom: 4px;
        }

        .card-brand-head .sub-unit {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            color: var(--leaf-forest);
            letter-spacing: 0.06em;
        }

        .card-brand-head .leaf-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 14px;
            color: var(--leaf-soft);
            font-size: 12px;
        }

        .card-brand-head .leaf-divider::before,
        .card-brand-head .leaf-divider::after {
            content: '';
            height: 1px;
            width: 56px;
            background: linear-gradient(90deg, transparent, rgba(45, 106, 79, 0.28), transparent);
        }

        .alert-botanical {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 14px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .field-group {
            margin-bottom: 15px;
        }

        .field-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--leaf-dark);
            margin-bottom: 6px;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
            background: #f8fbf8;
            border: 1.5px solid #cde0d1;
            border-radius: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .input-shell:focus-within {
            background: #ffffff;
            border-color: var(--leaf-forest);
            box-shadow: 0 0 0 3.5px rgba(45, 106, 79, 0.14);
        }

        .input-icon {
            padding: 0 11px 0 14px;
            color: var(--leaf-forest);
            font-size: 14px;
        }

        .input-shell input {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            color: var(--ink-main);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 500;
            padding: 12px 12px 12px 0;
        }

        .input-shell input::placeholder {
            color: #849c8d;
        }

        .toggle-pw-btn {
            background: none;
            border: none;
            color: #6b8775;
            padding: 0 14px;
            cursor: pointer;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--leaf-dark);
        }

        .btn-submit {
            width: 100%;
            margin-top: 6px;
            padding: 13px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--leaf-mid) 0%, var(--leaf-forest) 55%, var(--leaf-dark) 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            box-shadow: 0 10px 24px rgba(27, 67, 50, 0.26);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-submit:hover {
            transform: translateY(-1.5px);
            box-shadow: 0 14px 28px rgba(27, 67, 50, 0.34);
        }

        /* Collapsible Quick Demo Helper */
        .demo-section {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(45, 106, 79, 0.14);
        }

        .demo-toggle {
            width: 100%;
            background: #f2f7f3;
            border: 1px solid #cde0d1;
            border-radius: 12px;
            padding: 9px 12px;
            color: var(--leaf-dark);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .demo-toggle:hover {
            border-color: var(--leaf-forest);
            background: #e7f2ea;
        }

        .demo-list {
            display: none;
            grid-template-columns: 1fr;
            gap: 6px;
            margin-top: 9px;
        }

        .demo-list.open {
            display: grid;
        }

        .demo-chip {
            width: 100%;
            text-align: left;
            padding: 8px 11px;
            border-radius: 10px;
            background: #f8fbf8;
            border: 1px solid #d7e6da;
            color: var(--ink-main);
            font-family: inherit;
            font-size: 11.5px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .demo-chip:hover {
            border-color: var(--leaf-forest);
            background: #e9f4ec;
            transform: translateX(2px);
        }

        .demo-chip strong {
            color: var(--leaf-forest);
        }

        /* Card Footer */
        .card-footer {
            margin-top: 18px;
            padding-top: 12px;
            border-top: 1px solid rgba(45, 106, 79, 0.12);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            color: var(--ink-muted);
        }

        .footer-link-btn {
            background: none;
            border: none;
            color: var(--leaf-forest);
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s ease;
        }

        .footer-link-btn:hover {
            color: var(--leaf-dark);
            text-decoration: underline;
        }

        @media (max-width: 575.98px) {
            .garden-stage {
                padding: 18px 12px 28px;
            }
            .botanical-card {
                padding: 24px 18px 20px;
                border-radius: 22px;
            }
            .plant-monstera-left {
                width: 150px;
                left: -34px;
                bottom: -24px;
                opacity: 0.72;
            }
            .plant-palm-right {
                width: 155px;
                right: -34px;
                bottom: -24px;
                opacity: 0.72;
            }
            .plant-banana-top-left,
            .plant-heliconia-top-right {
                width: 125px;
                opacity: 0.55;
            }
            .card-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body class="<?= $startBloomed ? 'garden-bloomed' : '' ?>" data-theme-version="<?= htmlspecialchars($themeVersion) ?>">

    <div class="garden-sun"></div>

    <!-- Animated Tropical Plants Background (Monstera, Palem, Pisang-pisangan, Pakis) -->
    <div class="botanical-layer" aria-hidden="true">
        <!-- Top-Left: Pisang-pisangan (Banana / Heliconia Leaves) -->
        <svg class="plant-banana-top-left" viewBox="0 0 240 220" fill="none">
            <path d="M-10 -10 C40 40, 120 70, 185 135 C120 125, 50 95, -10 25 Z" fill="#40916c"/>
            <path d="M-10 -10 C50 20, 145 30, 215 68 C145 78, 65 65, -10 10 Z" fill="#2d6a4f"/>
            <path d="M-10 35 C30 85, 85 130, 125 190 C70 165, 20 115, -10 55 Z" fill="#52796f"/>
            <path d="M0 0 C60 40, 125 75, 185 135" stroke="#b7d3be" stroke-width="2" stroke-linecap="round" opacity="0.5"/>
            <path d="M0 0 C75 25, 145 45, 215 68" stroke="#b7d3be" stroke-width="2" stroke-linecap="round" opacity="0.5"/>
        </svg>

        <!-- Top-Right: Heliconia / Pisang-pisangan Merah-Hijau -->
        <svg class="plant-heliconia-top-right" viewBox="0 0 240 220" fill="none">
            <path d="M250 -10 C190 35, 110 60, 45 120 C115 115, 185 85, 250 25 Z" fill="#2d6a4f"/>
            <path d="M250 25 C195 75, 130 120, 85 185 C145 160, 205 110, 250 55 Z" fill="#40916c"/>
            <path d="M125 75 C115 95, 105 110, 92 125 C112 122, 125 112, 135 95 Z" fill="#c26d3a"/>
            <path d="M110 96 C100 116, 92 128, 82 142 C100 138, 112 126, 120 110 Z" fill="#e07a47"/>
        </svg>

        <!-- Bottom-Left: Monstera Deliciosa -->
        <svg class="plant-monstera-left" viewBox="0 0 260 250" fill="none">
            <!-- Stem -->
            <path d="M20 260 Q65 180 125 115" stroke="#1b4332" stroke-width="7" stroke-linecap="round"/>
            <path d="M10 260 Q50 210 75 165" stroke="#2d6a4f" stroke-width="5.5" stroke-linecap="round"/>
            <!-- Large Fenestrated Monstera Leaf -->
            <path d="M125 115 C95 65, 130 22, 178 36 C215 47, 232 95, 204 135 C190 155, 165 168, 145 164 C132 152, 130 135, 125 115 Z" fill="#2d6a4f"/>
            <!-- Split fenestrations -->
            <path d="M150 62 L188 70 M155 92 L205 102 M148 122 L192 130" stroke="#ddebe0" stroke-width="6" stroke-linecap="round"/>
            <!-- Secondary Monstera Leaf -->
            <path d="M75 165 C35 145, 25 105, 58 88 C88 73, 122 96, 115 135 C110 156, 92 168, 75 165 Z" fill="#40916c"/>
            <path d="M58 112 L86 122 M64 135 L95 142" stroke="#ddebe0" stroke-width="5" stroke-linecap="round"/>
            <!-- Small Terracotta Pot Accent -->
            <ellipse cx="42" cy="240" rx="45" ry="18" fill="#1b4332" opacity="0.35"/>
        </svg>

        <!-- Bottom-Right: Palem Tropis (Palm Fronds) -->
        <svg class="plant-palm-right" viewBox="0 0 270 260" fill="none">
            <!-- Main Arching Palm Frond 1 -->
            <path d="M245 260 Q205 155 110 75" stroke="#1b4332" stroke-width="5" stroke-linecap="round"/>
            <path d="M195 170 C165 155, 135 165, 115 182 C145 180, 175 178, 195 170 Z" fill="#2d6a4f"/>
            <path d="M175 142 C140 122, 108 130, 86 148 C118 148, 150 148, 175 142 Z" fill="#40916c"/>
            <path d="M152 115 C115 95, 82 102, 62 120 C95 122, 126 120, 152 115 Z" fill="#2d6a4f"/>
            <path d="M130 92 C98 72, 68 76, 52 94 C80 96, 106 96, 130 92 Z" fill="#52796f"/>
            <!-- Secondary Frond 2 -->
            <path d="M250 260 Q235 175 185 110" stroke="#2d6a4f" stroke-width="4.5" stroke-linecap="round"/>
            <path d="M225 185 C205 160, 180 155, 160 164 C185 172, 205 180, 225 185 Z" fill="#40916c"/>
            <path d="M210 150 C188 122, 162 116, 144 126 C168 135, 190 144, 210 150 Z" fill="#52796f"/>
            <path d="M196 122 C178 96, 156 90, 140 100 C160 108, 178 116, 196 122 Z" fill="#74a57f"/>
        </svg>

        <!-- Bottom-Center: Soft Ferns / Pakis -->
        <svg class="plant-fern-bottom-center" viewBox="0 0 420 90" fill="none">
            <path d="M40 90 Q110 45 180 80 Q115 78 40 90 Z" fill="#52796f"/>
            <path d="M380 90 Q310 45 240 80 Q305 78 380 90 Z" fill="#40916c"/>
            <path d="M130 90 Q210 35 290 90 Z" fill="#74a57f" opacity="0.65"/>
        </svg>
    </div>

    <!-- CENTERPIECE: Interactive Siram Tanaman Scene -->
    <div class="center-garden-overlay" id="centerGardenOverlay">
        <div class="garden-welcome-badge">
            <i class="fa-solid fa-leaf"></i> TAMAN DIGITAL • BALMON KELAS I SAMARINDA
        </div>
        <h2>Siram Tanaman &amp; Buka Portal</h2>
        <p>Sentuh pot tanaman atau tombol di bawah untuk menyiram tunas di tengah taman dan membuka portal MONREPORT.</p>

        <button type="button" class="center-pot-trigger" id="centerPotBtn" onclick="waterCenterGarden()" aria-label="Siram tanaman untuk membuka portal login">
            <svg class="center-pot-svg" viewBox="0 0 165 145" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Ground Shadow -->
                <ellipse cx="72" cy="134" rx="40" ry="6" fill="#1b4332" opacity="0.16"/>

                <!-- Terracotta Pot -->
                <path d="M46 104h52l-6 26a4 4 0 0 1-4 3H56a4 4 0 0 1-4-3l-6-26z" fill="#c26d3a"/>
                <rect x="42" y="97" width="60" height="9" rx="4.5" fill="#d9824c"/>
                <ellipse cx="72" cy="97" rx="23" ry="3.5" fill="#5c2d12" opacity="0.55"/>

                <!-- Growing Center Monstera/Sprout -->
                <g class="sprout-grow">
                    <path d="M72 97V60" stroke="#2d6a4f" stroke-width="4" stroke-linecap="round"/>
                    <!-- Left Leaf -->
                    <path d="M72 82C54 82 43 69 48 58C59 58 69 67 72 82Z" fill="#40916c"/>
                    <path d="M54 66L65 73" stroke="#ddebe0" stroke-width="2" stroke-linecap="round"/>
                    <!-- Right Leaf -->
                    <path d="M72 76C90 76 101 63 96 52C85 52 75 61 72 76Z" fill="#2d6a4f"/>
                    <path d="M90 60L79 67" stroke="#ddebe0" stroke-width="2" stroke-linecap="round"/>
                </g>

                <!-- Blooming Flower when watered -->
                <g class="bloom-petals">
                    <circle cx="72" cy="46" r="6" fill="#e9b44c"/>
                    <circle cx="65" cy="51" r="5" fill="#52796f"/>
                    <circle cx="79" cy="51" r="5" fill="#40916c"/>
                    <circle cx="72" cy="56" r="5" fill="#74a57f"/>
                    <circle cx="72" cy="51" r="3.5" fill="#fef08a"/>
                </g>

                <!-- Watering Can Positioned Above Center-Right -->
                <g class="can-group">
                    <path d="M136 22c8 0 12 6 12 13s-4 11-12 11" stroke="#40916c" stroke-width="4" stroke-linecap="round" fill="none"/>
                    <path d="M110 32L93 20" stroke="#2d6a4f" stroke-width="4.5" stroke-linecap="round"/>
                    <ellipse cx="91.5" cy="19" rx="3" ry="4.5" transform="rotate(-35 91.5 19)" fill="#74a57f"/>
                    <rect x="110" y="20" width="28" height="26" rx="6" fill="#2d6a4f"/>
                    <rect x="115" y="20" width="18" height="5" rx="2.5" fill="#74a57f"/>
                </g>

                <!-- Falling Water Droplets -->
                <g class="center-drops">
                    <path class="cd1" d="M84 30c0 3-2.2 5-2.2 5S79.6 33 79.6 30a2.2 2.2 0 0 1 4.4 0z" fill="#38bdf8"/>
                    <path class="cd2" d="M77 38c0 3-2.2 5-2.2 5S72.6 41 72.6 38a2.2 2.2 0 0 1 4.4 0z" fill="#0ea5e9"/>
                    <path class="cd3" d="M87 42c0 3-2.2 5-2.2 5S82.6 45 82.6 42a2.2 2.2 0 0 1 4.4 0z" fill="#38bdf8"/>
                </g>
            </svg>
        </button>

        <button type="button" class="water-cta-btn" onclick="waterCenterGarden()">
            <i class="fa-solid fa-droplet"></i>
            <span>Siram Tanaman &amp; Masuk</span>
        </button>
    </div>

    <!-- MAIN STAGE: Centered Single-Column Botanical Login Card -->
    <main class="garden-stage">
        <div class="login-card-wrap">
            <div class="botanical-card">
                <div class="card-brand-head">
                    <div class="brand-emblem">
                        <img src="assets/images/logo-monreport.png" alt="Logo MONREPORT">
                    </div>
                    <h1>MONREPORT</h1>
                    <div class="sub-unit">BALMON KELAS I SAMARINDA • KALTIM</div>
                    <div class="leaf-divider">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert-botanical" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="field-group">
                        <label class="field-label" for="loginIdentifier">NIP atau Email Dinas</label>
                        <div class="input-shell">
                            <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" name="identifier" id="loginIdentifier" placeholder="Masukkan NIP atau Email" required autofocus>
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label" for="loginPassword">Kata Sandi</label>
                        <div class="input-shell">
                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="loginPassword" placeholder="Masukkan kata sandi" required>
                            <button type="button" class="toggle-pw-btn" onclick="togglePasswordVisibility()" aria-label="Tampilkan atau sembunyikan kata sandi">
                                <i class="fa-regular fa-eye" id="pwEyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fa-solid fa-seedling"></i>
                        <span>Masuk ke Sistem</span>
                    </button>
                </form>

                <!-- Quick Demo Login Helper (Preserved) -->
                <div class="demo-section">
                    <button type="button" class="demo-toggle" onclick="toggleDemoAccounts()">
                        <span><i class="fa-solid fa-key me-1" style="color: var(--leaf-forest);"></i> Quick Demo Login (Akun Petugas)</span>
                        <i class="fa-solid fa-chevron-down" id="demoChevron"></i>
                    </button>
                    <div class="demo-list" id="demoList">
                        <button type="button" class="demo-chip" onclick="fillLogin('19711129 199103 1 000', 'password123')">
                            <strong>Kepala Balai:</strong> Edi Mulyono, S.Kom, M.M
                        </button>
                        <button type="button" class="demo-chip" onclick="fillLogin('19770506 200803 1 001', 'password123')">
                            <strong>Ketua Tim Montib:</strong> Andreo Yustiantoro Anjaya, ST
                        </button>
                        <button type="button" class="demo-chip" onclick="fillLogin('19960310 201902 2 006', 'password123')">
                            <strong>Admin Tim:</strong> Ade Ulfah Laelatussifa, Amd
                        </button>
                        <button type="button" class="demo-chip" onclick="fillLogin('19880924 200803 1 001', 'password123')">
                            <strong>Ketua Tim Sarpras:</strong> Rifyal, ST
                        </button>
                        <button type="button" class="demo-chip" onclick="fillLogin('19950215 201902 1 002', 'password123')">
                            <strong>Ketua Tim Layanan:</strong> Muhammad Alif A.F, ST
                        </button>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="button" class="footer-link-btn" onclick="resetGardenOverlay()">
                        <i class="fa-solid fa-droplet"></i> Siram ulang taman
                    </button>
                    <button type="button" class="footer-link-btn" onclick="toggleLoginTheme()" id="themePrefBtn">
                        <i class="fa-solid fa-circle-half-stroke"></i> Mode: <span id="themePrefLabel"><?= htmlspecialchars(ucfirst($themeVersion)) ?></span>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
    function waterCenterGarden() {
        const pot = document.getElementById('centerPotBtn');
        if (pot) pot.classList.add('is-watering');
        setTimeout(() => {
            document.body.classList.add('garden-bloomed');
            try { sessionStorage.setItem('monreport_garden_bloomed', '1'); } catch (e) {}
            if (pot) pot.classList.remove('is-watering');
            setTimeout(() => {
                const idInput = document.getElementById('loginIdentifier');
                if (idInput) idInput.focus();
            }, 350);
        }, 680);
    }

    function resetGardenOverlay() {
        document.body.classList.remove('garden-bloomed');
        try { sessionStorage.setItem('monreport_garden_bloomed', '0'); } catch (e) {}
    }

    function fillLogin(nip, pass) {
        document.body.classList.add('garden-bloomed');
        try { sessionStorage.setItem('monreport_garden_bloomed', '1'); } catch (e) {}
        document.getElementById('loginIdentifier').value = nip;
        document.getElementById('loginPassword').value = pass;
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
        const list = document.getElementById('demoList');
        const chev = document.getElementById('demoChevron');
        if (!list) return;
        const open = list.classList.toggle('open');
        if (chev) {
            chev.style.transform = open ? 'rotate(180deg)' : 'rotate(0deg)';
            chev.style.transition = 'transform 0.2s ease';
        }
    }

    function toggleLoginTheme() {
        const body = document.body;
        const current = body.getAttribute('data-theme-version') || 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        body.setAttribute('data-theme-version', next);
        document.cookie = "version=" + next + "; path=/; max-age=" + (365 * 24 * 60 * 60);
        const label = document.getElementById('themePrefLabel');
        if (label) label.textContent = next.charAt(0).toUpperCase() + next.slice(1);
    }

    (function() {
        <?php if (!$startBloomed): ?>
        try {
            if (sessionStorage.getItem('monreport_garden_bloomed') === '1') {
                document.body.classList.add('garden-bloomed');
            }
        } catch (e) {}
        <?php endif; ?>
    })();
    </script>
</body>
</html>
