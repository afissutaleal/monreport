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
$startLit = !empty($error);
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
            --bg-void: #050b16;
            --bg-navy: #0b1629;
            --bg-card: rgba(13, 25, 48, 0.78);
            --bg-panel: rgba(9, 18, 36, 0.72);
            --border-glass: rgba(148, 184, 232, 0.16);
            --border-lit: rgba(253, 200, 68, 0.35);
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --kemkomdigi-blue: #3b77bc;
            --kemkomdigi-navy: #14375e;
            --amber: #fdc844;
            --amber-deep: #f59e0b;
            --emerald: #10b981;
            --indigo: #6366f1;
            --danger: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-void);
            color: var(--text-main);
            overflow-x: hidden;
        }

        ::selection {
            background: var(--amber);
            color: var(--kemkomdigi-navy);
        }

        /* Background canvas with square grid + ambient ribbons */
        .stage {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px 40px;
            background:
                radial-gradient(circle at 50% 0%, rgba(59, 119, 188, 0.12), transparent 55%),
                linear-gradient(180deg, #040914 0%, #091326 55%, #050b16 100%);
            transition: background 0.7s ease;
        }

        .stage::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.05) 1px, transparent 1px);
            background-size: 38px 38px;
            mask-image: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.9) 25%, transparent 80%);
            pointer-events: none;
            z-index: 0;
        }

        /* Ambient blurred wave orbs */
        .ambient-orb {
            position: fixed;
            border-radius: 999px;
            filter: blur(95px);
            pointer-events: none;
            opacity: 0.16;
            transition: opacity 0.8s ease, transform 0.8s ease;
            z-index: 0;
        }

        .orb-1 {
            width: 440px;
            height: 440px;
            background: #3b77bc;
            top: -120px;
            left: -100px;
        }

        .orb-2 {
            width: 380px;
            height: 380px;
            background: #fdc844;
            bottom: -140px;
            right: 8%;
            opacity: 0.08;
        }

        .orb-3 {
            width: 320px;
            height: 320px;
            background: #6366f1;
            top: 30%;
            right: -120px;
            opacity: 0.10;
        }

        body.lamp-lit .orb-1 { opacity: 0.34; }
        body.lamp-lit .orb-2 { opacity: 0.24; }
        body.lamp-lit .orb-3 { opacity: 0.22; }

        /* Lamp Spotlight Cone from Top-Right */
        .spotlight-cone {
            position: fixed;
            top: -40px;
            right: -40px;
            width: 115vw;
            height: 115vh;
            background: radial-gradient(
                ellipse 75% 65% at 86% 12%,
                rgba(253, 200, 68, 0.22) 0%,
                rgba(253, 200, 68, 0.09) 32%,
                rgba(59, 119, 188, 0.06) 58%,
                transparent 80%
            );
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 1;
        }

        body.lamp-lit .spotlight-cone {
            opacity: 1;
        }

        /* Interactive Hanging/Table Lamp Widget (Top-Right) */
        .lamp-rig {
            position: fixed;
            top: 0;
            right: 28px;
            z-index: 30;
            display: flex;
            flex-direction: column;
            align-items: center;
            user-select: none;
        }

        .lamp-mount {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
        }

        .lamp-wire {
            width: 2px;
            height: 22px;
            background: linear-gradient(180deg, #475569, #94a3b8);
        }

        .lamp-shade {
            position: relative;
            width: 78px;
            height: 44px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            border: 1.5px solid rgba(148, 163, 184, 0.3);
            border-radius: 40px 40px 10px 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: flex-end;
            justify-content: center;
            transition: all 0.4s ease;
        }

        body.lamp-lit .lamp-shade {
            border-color: rgba(253, 200, 68, 0.65);
            box-shadow: 0 10px 30px rgba(253, 200, 68, 0.28);
        }

        .lamp-bulb {
            width: 26px;
            height: 12px;
            border-radius: 0 0 16px 16px;
            background: #334155;
            margin-bottom: -6px;
            transition: all 0.35s ease;
        }

        body.lamp-lit .lamp-bulb {
            background: #fef08a;
            box-shadow: 0 0 22px 6px rgba(253, 200, 68, 0.85), 0 0 48px 14px rgba(253, 200, 68, 0.35);
        }

        /* Pull Chain */
        .pull-chain-btn {
            background: none;
            border: none;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 10px 6px;
            margin-left: 24px;
            margin-top: -2px;
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .pull-chain-btn:hover {
            transform: translateY(4px);
        }

        .pull-chain-btn.pulling {
            transform: translateY(14px);
        }

        .chain-links {
            width: 2px;
            height: 44px;
            background: repeating-linear-gradient(
                to bottom,
                #cbd5e1 0px,
                #cbd5e1 3px,
                transparent 3px,
                transparent 5px
            );
        }

        .chain-knob {
            width: 11px;
            height: 16px;
            border-radius: 999px;
            background: linear-gradient(135deg, #fde047, #f59e0b);
            border: 1.5px solid #fef9c3;
            box-shadow: 0 0 10px rgba(253, 200, 68, 0.55);
        }

        .click-here-cta {
            margin-top: 8px;
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid rgba(253, 200, 68, 0.85);
            background: linear-gradient(135deg, #fde047 0%, #f59e0b 100%);
            color: #0f172a;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            box-shadow: 0 0 22px rgba(253, 200, 68, 0.55), 0 6px 16px rgba(0, 0, 0, 0.45);
            animation: pulseGlow 1.9s infinite ease-in-out;
            transition: opacity 0.4s ease, transform 0.3s ease;
        }

        .click-here-cta:hover {
            transform: scale(1.06);
        }

        body.lamp-lit .click-here-cta {
            opacity: 0;
            pointer-events: none;
            transform: translateY(-6px) scale(0.92);
        }

        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 18px rgba(253, 200, 68, 0.45), 0 6px 16px rgba(0, 0, 0, 0.45); }
            50% { box-shadow: 0 0 32px rgba(253, 200, 68, 0.85), 0 6px 20px rgba(0, 0, 0, 0.5); }
        }

        /* Dark Mode Prompt Overlay (When Unlit) */
        .unlit-prompt {
            position: fixed;
            inset: 0;
            z-index: 15;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px;
            background: rgba(3, 7, 16, 0.62);
            backdrop-filter: blur(4px);
            transition: opacity 0.65s ease, visibility 0.65s ease;
        }

        body.lamp-lit .unlit-prompt {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .unlit-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(253, 200, 68, 0.12);
            border: 1px solid rgba(253, 200, 68, 0.35);
            color: var(--amber);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            margin-bottom: 18px;
        }

        .unlit-prompt h2 {
            font-family: 'Comfortaa', sans-serif;
            font-size: clamp(24px, 4vw, 34px);
            font-weight: 700;
            color: #f8fafc;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }

        .unlit-prompt p {
            max-width: 460px;
            font-size: 14px;
            line-height: 1.65;
            color: #94a3b8;
            margin-bottom: 26px;
        }

        .unlit-open-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 26px;
            border-radius: 999px;
            border: 1px solid rgba(253, 200, 68, 0.55);
            background: linear-gradient(135deg, #fdc844 0%, #f59e0b 100%);
            color: #0b1629;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 12px 32px rgba(253, 200, 68, 0.32);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .unlit-open-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 38px rgba(253, 200, 68, 0.48);
        }

        /* Main Split Glassmorphic Portal Card */
        .portal-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1020px;
            opacity: 0.18;
            filter: blur(5px) brightness(0.42);
            transform: scale(0.97) translateY(10px);
            transition: all 0.75s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }

        body.lamp-lit .portal-wrapper {
            opacity: 1;
            filter: blur(0) brightness(1);
            transform: scale(1) translateY(0);
            pointer-events: auto;
        }

        .portal-card {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            border-radius: 28px;
            background: var(--bg-card);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid var(--border-glass);
            box-shadow:
                0 25px 70px -15px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.04) inset;
            overflow: hidden;
            transition: border-color 0.6s ease, box-shadow 0.6s ease;
        }

        body.lamp-lit .portal-card {
            border-color: rgba(253, 200, 68, 0.24);
            box-shadow:
                0 30px 80px -15px rgba(0, 0, 0, 0.82),
                0 0 55px -12px rgba(253, 200, 68, 0.14);
        }

        /* Left Column */
        .portal-info {
            position: relative;
            padding: 36px 34px;
            background: linear-gradient(155deg, rgba(20, 55, 94, 0.58) 0%, rgba(10, 21, 42, 0.85) 100%);
            border-right: 1px solid rgba(148, 184, 232, 0.12);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 22px;
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo-box {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.94);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 24px rgba(253, 200, 68, 0.26);
            flex-shrink: 0;
        }

        .brand-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-text h1 {
            font-family: 'Comfortaa', sans-serif;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #ffffff;
            line-height: 1.2;
        }

        .brand-text span {
            display: block;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: var(--amber);
            margin-top: 3px;
        }

        /* Bespoke Telemetry Hero Visual */
        .hero-telemetry {
            position: relative;
            border-radius: 20px;
            padding: 20px;
            background: linear-gradient(135deg, #0b1830 0%, #102a45 60%, #163a61 100%);
            border: 1px solid rgba(96, 165, 250, 0.22);
            overflow: hidden;
            min-height: 176px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .hero-telemetry::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
            pointer-events: none;
        }

        .hero-chip {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            width: fit-content;
            padding: 5px 11px;
            border-radius: 999px;
            background: rgba(5, 11, 22, 0.65);
            border: 1px solid rgba(253, 200, 68, 0.35);
            font-size: 11px;
            font-weight: 600;
            color: #fde68a;
        }

        .hero-wave-svg {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 76px;
            margin: 6px 0;
        }

        .hero-caption {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 11.5px;
            color: #cbd5e1;
        }

        .hero-caption strong {
            color: #ffffff;
            font-weight: 700;
        }

        .info-desc {
            font-size: 13.5px;
            line-height: 1.65;
            color: #cbd5e1;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .status-box {
            padding: 13px 14px;
            border-radius: 16px;
            background: rgba(5, 11, 22, 0.65);
            border: 1px solid rgba(148, 184, 232, 0.14);
        }

        .status-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #94a3b8;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .status-val {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #f8fafc;
        }

        .dot-live {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--emerald);
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pingDot 1.8s infinite;
            flex-shrink: 0;
        }

        @keyframes pingDot {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Right Column (Auth Form) */
        .portal-auth {
            padding: 36px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--bg-panel);
        }

        .auth-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            width: fit-content;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(253, 200, 68, 0.12);
            border: 1px solid rgba(253, 200, 68, 0.35);
            color: var(--amber);
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .auth-title {
            font-family: 'Comfortaa', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 6px;
        }

        .auth-sub {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 22px;
            line-height: 1.5;
        }

        .alert-glass {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 14px;
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fecaca;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .field-group {
            margin-bottom: 16px;
        }

        .field-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 7px;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
            background: rgba(5, 11, 22, 0.78);
            border: 1px solid rgba(148, 184, 232, 0.2);
            border-radius: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-shell:focus-within {
            border-color: var(--amber);
            box-shadow: 0 0 0 3px rgba(253, 200, 68, 0.14);
        }

        .input-icon {
            padding: 0 12px 0 15px;
            color: var(--amber);
            font-size: 14px;
        }

        .input-shell input {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            padding: 13px 14px 13px 0;
        }

        .input-shell input::placeholder {
            color: #64748b;
        }

        .toggle-pw-btn {
            background: none;
            border: none;
            color: #64748b;
            padding: 0 14px;
            cursor: pointer;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--amber);
        }

        .btn-submit {
            width: 100%;
            margin-top: 6px;
            padding: 13px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #fdc844 0%, #f59e0b 45%, #4f46e5 100%);
            background-size: 160% 100%;
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
            box-shadow: 0 10px 26px rgba(245, 158, 11, 0.25), 0 6px 20px rgba(79, 70, 229, 0.25);
            transition: background-position 0.35s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-submit:hover {
            background-position: 100% 0;
            transform: translateY(-1.5px);
            box-shadow: 0 14px 32px rgba(79, 70, 229, 0.38);
        }

        /* Collapsible Quick Demo Helper */
        .demo-section {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(148, 184, 232, 0.14);
        }

        .demo-toggle {
            width: 100%;
            background: rgba(15, 29, 54, 0.65);
            border: 1px solid rgba(148, 184, 232, 0.16);
            border-radius: 12px;
            padding: 9px 12px;
            color: #cbd5e1;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: border-color 0.2s ease, color 0.2s ease;
        }

        .demo-toggle:hover {
            border-color: rgba(253, 200, 68, 0.4);
            color: var(--amber);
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
            padding: 7px 11px;
            border-radius: 10px;
            background: rgba(5, 11, 22, 0.7);
            border: 1px solid rgba(148, 184, 232, 0.15);
            color: #e2e8f0;
            font-family: inherit;
            font-size: 11.5px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .demo-chip:hover {
            border-color: var(--amber);
            background: rgba(253, 200, 68, 0.1);
            transform: translateX(2px);
        }

        .demo-chip strong {
            color: var(--amber);
        }

        /* Footer Controls */
        .auth-footer {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(148, 184, 232, 0.12);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 11.5px;
            color: #64748b;
        }

        .footer-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .footer-link-btn {
            background: none;
            border: none;
            color: #94a3b8;
            font-family: inherit;
            font-size: 11.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s ease;
        }

        .footer-link-btn:hover {
            color: var(--amber);
        }

        /* Responsive */
        @media (max-width: 880px) {
            .portal-card {
                grid-template-columns: 1fr;
            }
            .portal-info {
                border-right: none;
                border-bottom: 1px solid rgba(148, 184, 232, 0.12);
                padding: 26px 22px;
            }
            .portal-auth {
                padding: 26px 22px;
            }
            .lamp-rig {
                right: 16px;
            }
            .lamp-shade {
                width: 64px;
                height: 36px;
            }
            .chain-links {
                height: 32px;
            }
        }
        @media (max-width: 575.98px) {
            .stage {
                padding: 16px 12px 28px;
                align-items: flex-start;
            }
            .portal-card {
                margin-top: 66px;
                border-radius: 18px;
            }
            .portal-info,
            .portal-auth {
                padding: 20px 16px;
            }
            .lamp-rig {
                right: 10px;
                transform: scale(0.76);
                transform-origin: top right;
            }
            body.lamp-lit .lamp-rig {
                position: absolute;
                top: 0;
                right: 10px;
            }
            .form-input {
                padding: 11px 42px 11px 38px;
                font-size: 13.5px;
            }
            .auth-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body class="<?= $startLit ? 'lamp-lit' : '' ?>" data-theme-version="<?= htmlspecialchars($themeVersion) ?>">

    <!-- Ambient Glows & Spotlight Cone -->
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>
    <div class="spotlight-cone"></div>

    <!-- Interactive Pull-Chain Lamp -->
    <div class="lamp-rig" title="Klik tali atau lampu untuk menyalakan/mematikan">
        <div class="lamp-mount" onclick="toggleLamp(true)">
            <div class="lamp-wire"></div>
            <div class="lamp-shade">
                <div class="lamp-bulb"></div>
            </div>
        </div>
        <button type="button" id="pullChainBtn" class="pull-chain-btn" onclick="toggleLamp(true)" aria-label="Tarik tali lampu">
            <span class="chain-links"></span>
            <span class="chain-knob"></span>
        </button>
        <button type="button" class="click-here-cta" onclick="setLamp(true)">
            <i class="fa-solid fa-bolt"></i> KLIK DISINI
        </button>
    </div>

    <!-- Unlit Dimmed Welcome Overlay -->
    <div class="unlit-prompt" id="unlitPrompt">
        <div class="unlit-badge">
            <i class="fa-solid fa-tower-broadcast"></i> BALMON SAMARINDA • KEMKOMDIGI RI
        </div>
        <h2>Portal Monitoring &amp; Pelaporan</h2>
        <p>Tarik tali lampu di pojok kanan atas atau klik tombol di bawah untuk menyalakan portal otentikasi MONREPORT.</p>
        <button type="button" class="unlit-open-btn" onclick="setLamp(true)">
            <i class="fa-regular fa-lightbulb"></i> Nyalakan Lampu &amp; Masuk Sistem
        </button>
    </div>

    <!-- Main Illuminated Split Glassmorphic Card -->
    <main class="stage">
        <div class="portal-wrapper">
            <div class="portal-card">

                <!-- Left Info Column -->
                <section class="portal-info">
                    <div>
                        <div class="brand-row">
                            <div class="brand-logo-box">
                                <img src="assets/images/logo-monreport.png" alt="Logo MONREPORT">
                            </div>
                            <div class="brand-text">
                                <h1>MONREPORT</h1>
                                <span>BALMON KELAS I SAMARINDA • KALTIM</span>
                            </div>
                        </div>
                    </div>

                    <div class="hero-telemetry">
                        <div class="hero-chip">
                            <i class="fa-solid fa-wave-square"></i>
                            Pengukuran Spektrum, Stasiun &amp; QoS Seluler
                        </div>

                        <svg class="hero-wave-svg" viewBox="0 0 420 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="waveGrad" x1="0" y1="0" x2="420" y2="0" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#3B77BC"/>
                                    <stop offset="50%" stop-color="#FDC844"/>
                                    <stop offset="100%" stop-color="#10B981"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 46 Q 35 12, 70 46 T 140 46 T 210 22 T 280 50 T 350 28 T 420 42" stroke="url(#waveGrad)" stroke-width="2.6" stroke-linecap="round"/>
                            <path d="M0 54 Q 42 32, 84 54 T 168 50 T 252 38 T 336 58 T 420 46" stroke="rgba(148, 184, 232, 0.35)" stroke-width="1.4" stroke-dasharray="4 4"/>
                            <circle cx="210" cy="22" r="4.5" fill="#FDC844"/>
                            <circle cx="350" cy="28" r="4.5" fill="#10B981"/>
                            <circle cx="70" cy="46" r="3.5" fill="#3B77BC"/>
                        </svg>

                        <div class="hero-caption">
                            <span><strong>Kementerian Komunikasi dan Digital RI</strong></span>
                            <span>10 Kab/Kota Kalimantan Timur</span>
                        </div>
                    </div>

                    <p class="info-desc">
                        Sistem terpadu pelaporan capaian Perjanjian Kinerja (PK), monitoring spektrum frekuensi radio, pemeriksaan stasiun &amp; microwave link, penertiban APT, serta evaluasi kualitas layanan (QoS).
                    </p>

                    <div class="status-grid">
                        <div class="status-box">
                            <div class="status-label">Status Node</div>
                            <div class="status-val">
                                <span class="dot-live"></span> AKTIF ONLINE
                            </div>
                        </div>
                        <div class="status-box">
                            <div class="status-label">Metode Uji</div>
                            <div class="status-val">
                                <i class="fa-solid fa-satellite-dish" style="color: var(--amber);"></i> Remote &amp; Open Site
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Right Auth Column -->
                <section class="portal-auth">
                    <div>
                        <div class="auth-badge">
                            <i class="fa-solid fa-shield-halved"></i> PORTAL AKSES AMAN
                        </div>
                        <h2 class="auth-title">Otentikasi Pengguna ✨</h2>
                        <p class="auth-sub">Masukkan NIP atau Email Dinas beserta kata sandi untuk mengakses dashboard MONREPORT.</p>

                        <?php if ($error): ?>
                            <div class="alert-glass" role="alert">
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
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>AKSES MASUK SISTEM</span>
                            </button>
                        </form>

                        <!-- Quick Demo Login Helper (Preserved) -->
                        <div class="demo-section">
                            <button type="button" class="demo-toggle" onclick="toggleDemoAccounts()">
                                <span><i class="fa-solid fa-key" style="color: var(--amber); margin-right: 6px;"></i> Quick Demo Login (Akun Petugas)</span>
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
                    </div>

                    <div class="auth-footer">
                        <span>BALMON SAMARINDA &copy; 2026</span>
                        <div class="footer-actions">
                            <button type="button" class="footer-link-btn" onclick="toggleLamp(true)">
                                <i class="fa-regular fa-lightbulb"></i> Tarik tali untuk mematikan lampu
                            </button>
                            <button type="button" class="footer-link-btn" onclick="toggleLoginTheme()" id="themePrefBtn">
                                <i class="fa-solid fa-circle-half-stroke"></i> Mode Dashboard: <span id="themePrefLabel"><?= htmlspecialchars(ucfirst($themeVersion)) ?></span>
                            </button>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <script>
    function animateChainPull() {
        const chain = document.getElementById('pullChainBtn');
        if (!chain) return;
        chain.classList.add('pulling');
        setTimeout(() => chain.classList.remove('pulling'), 220);
    }

    function setLamp(on) {
        animateChainPull();
        if (on) {
            document.body.classList.add('lamp-lit');
            try { sessionStorage.setItem('monreport_lamp_lit', '1'); } catch (e) {}
            setTimeout(() => {
                const idInput = document.getElementById('loginIdentifier');
                if (idInput) idInput.focus();
            }, 350);
        } else {
            document.body.classList.remove('lamp-lit');
            try { sessionStorage.setItem('monreport_lamp_lit', '0'); } catch (e) {}
        }
    }

    function toggleLamp(withPull) {
        if (withPull) animateChainPull();
        const isLit = document.body.classList.contains('lamp-lit');
        setLamp(!isLit);
    }

    function fillLogin(nip, pass) {
        setLamp(true);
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

    // Restore lamp state within same tab session (unless error already lit it)
    (function() {
        <?php if (!$startLit): ?>
        try {
            if (sessionStorage.getItem('monreport_lamp_lit') === '1') {
                document.body.classList.add('lamp-lit');
            }
        } catch (e) {}
        <?php endif; ?>
    })();
    </script>
</body>
</html>
