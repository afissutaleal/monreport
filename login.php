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
            --bg-forest-deep: #04130c;
            --bg-forest-mid: #072216;
            --bg-card: rgba(7, 30, 20, 0.80);
            --bg-panel: rgba(5, 22, 14, 0.76);
            --border-glass: rgba(110, 231, 183, 0.18);
            --border-bloom: rgba(52, 211, 153, 0.42);
            --text-main: #f0fdf4;
            --text-muted: #94b8a5;
            --emerald: #10b981;
            --emerald-bright: #34d399;
            --lime: #84cc16;
            --sun-gold: #fbbf24;
            --teal-deep: #064e3b;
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
            background-color: var(--bg-forest-deep);
            color: var(--text-main);
            overflow-x: hidden;
        }

        ::selection {
            background: var(--emerald-bright);
            color: #042f2e;
        }

        /* Garden Canvas with Subtle Botanical Grid */
        .stage {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px 40px;
            background:
                radial-gradient(circle at 50% 0%, rgba(16, 185, 129, 0.14), transparent 58%),
                linear-gradient(180deg, #03110b 0%, #072216 55%, #04130c 100%);
            transition: background 0.8s ease;
        }

        body.garden-bloomed .stage {
            background:
                radial-gradient(circle at 82% 10%, rgba(251, 191, 36, 0.16), transparent 45%),
                radial-gradient(circle at 20% 80%, rgba(16, 185, 129, 0.22), transparent 55%),
                linear-gradient(160deg, #041b12 0%, #063423 52%, #041a11 100%);
        }

        .stage::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(110, 231, 183, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(110, 231, 183, 0.045) 1px, transparent 1px);
            background-size: 38px 38px;
            mask-image: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.9) 25%, transparent 80%);
            pointer-events: none;
            z-index: 0;
        }

        /* Ambient Garden Orbs (Fireflies & Morning Dew) */
        .ambient-orb {
            position: fixed;
            border-radius: 999px;
            filter: blur(95px);
            pointer-events: none;
            opacity: 0.18;
            transition: opacity 0.8s ease, transform 0.8s ease;
            z-index: 0;
        }

        .orb-1 {
            width: 440px;
            height: 440px;
            background: #10b981;
            top: -120px;
            left: -100px;
        }

        .orb-2 {
            width: 380px;
            height: 380px;
            background: #84cc16;
            bottom: -140px;
            right: 8%;
            opacity: 0.10;
        }

        .orb-3 {
            width: 320px;
            height: 320px;
            background: #34d399;
            top: 30%;
            right: -120px;
            opacity: 0.12;
        }

        body.garden-bloomed .orb-1 { opacity: 0.36; }
        body.garden-bloomed .orb-2 { opacity: 0.26; }
        body.garden-bloomed .orb-3 { opacity: 0.28; }

        /* Sunbeam / Morning Mist Glow from Top-Right */
        .sunlight-cone {
            position: fixed;
            top: -40px;
            right: -40px;
            width: 115vw;
            height: 115vh;
            background: radial-gradient(
                ellipse 75% 65% at 86% 12%,
                rgba(52, 211, 153, 0.20) 0%,
                rgba(132, 204, 22, 0.10) 34%,
                rgba(251, 191, 36, 0.06) 58%,
                transparent 80%
            );
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.8s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 1;
        }

        body.garden-bloomed .sunlight-cone {
            opacity: 1;
        }

        /* Interactive Watering Can & Potted Plant Widget (Top-Right) */
        .garden-rig {
            position: fixed;
            top: 8px;
            right: 24px;
            z-index: 30;
            display: flex;
            flex-direction: column;
            align-items: center;
            user-select: none;
        }

        .garden-interactive-btn {
            background: rgba(6, 40, 26, 0.72);
            border: 1.5px solid rgba(110, 231, 183, 0.28);
            border-radius: 20px;
            padding: 8px 12px 6px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.45);
            transition: transform 0.25s ease, border-color 0.35s ease, box-shadow 0.35s ease;
        }

        .garden-interactive-btn:hover {
            transform: translateY(-2px);
            border-color: rgba(52, 211, 153, 0.65);
            box-shadow: 0 12px 30px rgba(16, 185, 129, 0.28);
        }

        body.garden-bloomed .garden-interactive-btn {
            border-color: rgba(52, 211, 153, 0.55);
            box-shadow: 0 10px 28px rgba(16, 185, 129, 0.25);
        }

        .garden-svg {
            width: 86px;
            height: 76px;
            overflow: visible;
        }

        .watering-can-group {
            transform-origin: 54px 20px;
            transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .garden-rig.pouring .watering-can-group {
            transform: rotate(-28deg) translate(-4px, 3px);
        }

        .water-drops {
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .garden-rig.pouring .water-drops {
            opacity: 1;
        }

        @keyframes dropFall {
            0% { transform: translateY(0); opacity: 0.95; }
            100% { transform: translateY(18px); opacity: 0; }
        }

        .garden-rig.pouring .w-drop-1 { animation: dropFall 0.45s ease-in infinite; }
        .garden-rig.pouring .w-drop-2 { animation: dropFall 0.45s ease-in infinite 0.15s; }
        .garden-rig.pouring .w-drop-3 { animation: dropFall 0.45s ease-in infinite 0.28s; }

        /* Plant growth transitions */
        .plant-stem-bloom {
            transform-origin: 26px 60px;
            transform: scaleY(0.55);
            transition: transform 0.7s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        body.garden-bloomed .plant-stem-bloom {
            transform: scaleY(1);
        }

        .plant-leaf-left,
        .plant-leaf-right {
            transform-origin: 26px 46px;
            transform: scale(0.65);
            opacity: 0.7;
            transition: transform 0.75s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.5s ease;
        }
        body.garden-bloomed .plant-leaf-left,
        body.garden-bloomed .plant-leaf-right {
            transform: scale(1);
            opacity: 1;
        }

        .plant-flower {
            transform-origin: 26px 32px;
            transform: scale(0);
            opacity: 0;
            transition: transform 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) 0.18s, opacity 0.45s ease 0.18s;
        }
        body.garden-bloomed .plant-flower {
            transform: scale(1);
            opacity: 1;
        }

        /* Floating SIRAM DISINI pill */
        .water-here-cta {
            margin-top: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background: linear-gradient(135deg, #34d399 0%, #10b981 100%);
            color: #032217;
            border: none;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.06em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            box-shadow: 0 0 22px rgba(52, 211, 153, 0.55), 0 6px 16px rgba(0, 0, 0, 0.45);
            animation: pulseGreenGlow 1.9s infinite ease-in-out;
            transition: opacity 0.4s ease, transform 0.3s ease;
        }

        .water-here-cta:hover {
            transform: scale(1.06);
        }

        body.garden-bloomed .water-here-cta {
            opacity: 0;
            pointer-events: none;
            transform: translateY(-6px) scale(0.92);
        }

        @keyframes pulseGreenGlow {
            0%, 100% { box-shadow: 0 0 18px rgba(52, 211, 153, 0.45), 0 6px 16px rgba(0, 0, 0, 0.45); }
            50% { box-shadow: 0 0 32px rgba(132, 204, 22, 0.85), 0 6px 20px rgba(0, 0, 0, 0.5); }
        }

        /* Garden Welcome Overlay (Before Watering) */
        .dry-prompt {
            position: fixed;
            inset: 0;
            z-index: 15;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px;
            background: rgba(3, 14, 9, 0.64);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            transition: opacity 0.65s ease, visibility 0.65s ease;
        }

        body.garden-bloomed .dry-prompt {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .dry-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(52, 211, 153, 0.4);
            color: var(--emerald-bright);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            margin-bottom: 18px;
        }

        .dry-prompt h2 {
            font-family: 'Comfortaa', sans-serif;
            font-size: clamp(24px, 4vw, 34px);
            font-weight: 700;
            color: #f0fdf4;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }

        .dry-prompt p {
            max-width: 470px;
            font-size: 14px;
            line-height: 1.65;
            color: #a7c4b5;
            margin-bottom: 26px;
        }

        .dry-open-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 26px;
            border-radius: 999px;
            border: 1px solid rgba(132, 204, 22, 0.55);
            background: linear-gradient(135deg, #34d399 0%, #10b981 55%, #059669 100%);
            color: #022c22;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 12px 32px rgba(16, 185, 129, 0.35);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .dry-open-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 38px rgba(52, 211, 153, 0.52);
        }

        /* Main Split Glassmorphic Portal Card */
        .portal-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 1020px;
            opacity: 0.18;
            filter: blur(5px) brightness(0.45);
            transform: scale(0.97) translateY(10px);
            transition: all 0.75s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }

        body.garden-bloomed .portal-wrapper {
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

        body.garden-bloomed .portal-card {
            border-color: rgba(52, 211, 153, 0.28);
            box-shadow:
                0 30px 80px -15px rgba(0, 0, 0, 0.8),
                0 0 55px -12px rgba(16, 185, 129, 0.18);
        }

        /* Left Column */
        .portal-info {
            position: relative;
            padding: 36px 34px;
            background: linear-gradient(155deg, rgba(6, 78, 59, 0.62) 0%, rgba(4, 24, 16, 0.88) 100%);
            border-right: 1px solid rgba(110, 231, 183, 0.14);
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
            background: rgba(255, 255, 255, 0.95);
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 24px rgba(52, 211, 153, 0.30);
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
            color: var(--emerald-bright);
            margin-top: 3px;
        }

        /* Botanical Spectrum Hero Visual */
        .hero-telemetry {
            position: relative;
            border-radius: 20px;
            padding: 20px;
            background: linear-gradient(135deg, #042419 0%, #063b29 60%, #0a4f36 100%);
            border: 1px solid rgba(52, 211, 153, 0.25);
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
            background: rgba(4, 19, 12, 0.72);
            border: 1px solid rgba(132, 204, 22, 0.4);
            font-size: 11px;
            font-weight: 600;
            color: #bef264;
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
            color: #cce7d8;
        }

        .hero-caption strong {
            color: #ffffff;
            font-weight: 700;
        }

        .info-desc {
            font-size: 13.5px;
            line-height: 1.65;
            color: #cce7d8;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .status-box {
            padding: 13px 14px;
            border-radius: 16px;
            background: rgba(4, 19, 12, 0.7);
            border: 1px solid rgba(110, 231, 183, 0.16);
        }

        .status-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #94b8a5;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .status-val {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #f0fdf4;
        }

        .dot-live {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--emerald-bright);
            box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7);
            animation: pingDot 1.8s infinite;
            flex-shrink: 0;
        }

        @keyframes pingDot {
            0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7); }
            70% { box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); }
            100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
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
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(52, 211, 153, 0.38);
            color: var(--emerald-bright);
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
            color: #d1fae5;
            margin-bottom: 7px;
        }

        .input-shell {
            position: relative;
            display: flex;
            align-items: center;
            background: rgba(4, 19, 12, 0.78);
            border: 1px solid rgba(110, 231, 183, 0.22);
            border-radius: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-shell:focus-within {
            border-color: var(--emerald-bright);
            box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.16);
        }

        .input-icon {
            padding: 0 12px 0 15px;
            color: var(--emerald-bright);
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
            color: #6b8e7b;
        }

        .toggle-pw-btn {
            background: none;
            border: none;
            color: #6b8e7b;
            padding: 0 14px;
            cursor: pointer;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--emerald-bright);
        }

        .btn-submit {
            width: 100%;
            margin-top: 6px;
            padding: 13px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #10b981 0%, #059669 50%, #65a30d 100%);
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
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
            box-shadow: 0 10px 26px rgba(16, 185, 129, 0.30), 0 6px 18px rgba(101, 163, 13, 0.22);
            transition: background-position 0.35s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-submit:hover {
            background-position: 100% 0;
            transform: translateY(-1.5px);
            box-shadow: 0 14px 32px rgba(16, 185, 129, 0.44);
        }

        /* Collapsible Quick Demo Helper */
        .demo-section {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(110, 231, 183, 0.14);
        }

        .demo-toggle {
            width: 100%;
            background: rgba(6, 40, 26, 0.65);
            border: 1px solid rgba(110, 231, 183, 0.18);
            border-radius: 12px;
            padding: 9px 12px;
            color: #d1fae5;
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
            border-color: rgba(52, 211, 153, 0.45);
            color: var(--emerald-bright);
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
            background: rgba(4, 19, 12, 0.72);
            border: 1px solid rgba(110, 231, 183, 0.16);
            color: #ecfdf5;
            font-family: inherit;
            font-size: 11.5px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .demo-chip:hover {
            border-color: var(--emerald-bright);
            background: rgba(16, 185, 129, 0.14);
            transform: translateX(2px);
        }

        .demo-chip strong {
            color: var(--emerald-bright);
        }

        /* Footer Controls */
        .auth-footer {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(110, 231, 183, 0.12);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 11.5px;
            color: #6b8e7b;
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
            color: #94b8a5;
            font-family: inherit;
            font-size: 11.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s ease;
        }

        .footer-link-btn:hover {
            color: var(--emerald-bright);
        }

        /* Responsive */
        @media (max-width: 880px) {
            .portal-card {
                grid-template-columns: 1fr;
            }
            .portal-info {
                border-right: none;
                border-bottom: 1px solid rgba(110, 231, 183, 0.14);
                padding: 26px 22px;
            }
            .portal-auth {
                padding: 26px 22px;
            }
            .garden-rig {
                right: 14px;
            }
        }
        @media (max-width: 575.98px) {
            .stage {
                padding: 16px 12px 28px;
                align-items: flex-start;
            }
            .portal-card {
                margin-top: 72px;
                border-radius: 18px;
            }
            .portal-info,
            .portal-auth {
                padding: 20px 16px;
            }
            .garden-rig {
                right: 10px;
                transform: scale(0.78);
                transform-origin: top right;
            }
            body.garden-bloomed .garden-rig {
                position: absolute;
                top: 4px;
                right: 10px;
            }
            .input-shell input {
                font-size: 13px;
            }
            .auth-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body class="<?= $startBloomed ? 'garden-bloomed' : '' ?>" data-theme-version="<?= htmlspecialchars($themeVersion) ?>">

    <!-- Ambient Fireflies / Dew Glows & Morning Sunlight Cone -->
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>
    <div class="sunlight-cone"></div>

    <!-- Interactive Watering Can & Growing Plant Widget -->
    <div class="garden-rig" id="gardenRig" title="Klik untuk menyiram tanaman & membuka portal">
        <button type="button" class="garden-interactive-btn" onclick="toggleGarden(true)" aria-label="Siram tanaman untuk membuka portal">
            <svg class="garden-svg" viewBox="0 0 88 76" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Terracotta Pot -->
                <path d="M16 54h20l-2.5 14a2 2 0 0 1-2 1.7H20.5a2 2 0 0 1-2-1.7L16 54z" fill="#D97706"/>
                <rect x="14" y="50" width="24" height="5" rx="2.5" fill="#F59E0B"/>
                <ellipse cx="26" cy="50" rx="9" ry="1.8" fill="#451A03" opacity="0.65"/>

                <!-- Growing Plant -->
                <g class="plant-stem-bloom">
                    <path d="M26 50V32" stroke="#34D399" stroke-width="2.8" stroke-linecap="round"/>
                </g>
                <g class="plant-leaf-left">
                    <path d="M26 44C18 44 13 38 15 33C20 33 25 37 26 44Z" fill="#10B981"/>
                </g>
                <g class="plant-leaf-right">
                    <path d="M26 41C34 41 39 35 37 30C32 30 27 34 26 41Z" fill="#84CC16"/>
                </g>
                <g class="plant-flower">
                    <circle cx="26" cy="27" r="4.5" fill="#FBBF24"/>
                    <circle cx="22" cy="29" r="3" fill="#34D399"/>
                    <circle cx="30" cy="29" r="3" fill="#34D399"/>
                    <circle cx="26" cy="24" r="3" fill="#A3E635"/>
                    <circle cx="26" cy="28" r="2.2" fill="#FEF08A"/>
                </g>

                <!-- Watering Can (Top-Right) -->
                <g class="watering-can-group">
                    <!-- Handle -->
                    <path d="M68 15c5 0 7 4 7 8s-2 7-7 7" stroke="#6EE7B7" stroke-width="2.8" stroke-linecap="round" fill="none"/>
                    <!-- Spout -->
                    <path d="M52 22L41 14" stroke="#34D399" stroke-width="3.2" stroke-linecap="round"/>
                    <ellipse cx="40.5" cy="13.5" rx="2.2" ry="3.2" transform="rotate(-35 40.5 13.5)" fill="#A7F3D0"/>
                    <!-- Body -->
                    <rect x="52" y="14" width="18" height="16" rx="4" fill="#10B981"/>
                    <rect x="55" y="14" width="12" height="3.5" rx="1.5" fill="#6EE7B7"/>
                </g>

                <!-- Falling Water Droplets -->
                <g class="water-drops">
                    <path class="w-drop-1" d="M36 20c0 2-1.5 3.5-1.5 3.5S33 22 33 20a1.5 1.5 0 0 1 3 0z" fill="#38BDF8"/>
                    <path class="w-drop-2" d="M32 24c0 2-1.5 3.5-1.5 3.5S29 26 29 24a1.5 1.5 0 0 1 3 0z" fill="#7DD3FC"/>
                    <path class="w-drop-3" d="M38 26c0 2-1.5 3.5-1.5 3.5S35 28 35 26a1.5 1.5 0 0 1 3 0z" fill="#38BDF8"/>
                </g>
            </svg>
        </button>
        <button type="button" class="water-here-cta" onclick="setGarden(true)">
            <i class="fa-solid fa-droplet"></i> SIRAM DISINI
        </button>
    </div>

    <!-- Unwatered Dimmed Welcome Overlay -->
    <div class="dry-prompt" id="dryPrompt">
        <div class="dry-badge">
            <i class="fa-solid fa-seedling"></i> BORNEO SPECTRUM GARDEN • BALMON SAMARINDA
        </div>
        <h2>Portal Monitoring &amp; Pelaporan</h2>
        <p>Siram tanaman di pojok kanan atas atau klik tombol di bawah untuk menumbuhkan taman digital dan membuka akses portal MONREPORT.</p>
        <button type="button" class="dry-open-btn" onclick="setGarden(true)">
            <i class="fa-solid fa-droplet"></i> Siram Tanaman &amp; Masuk Sistem
        </button>
    </div>

    <!-- Main Split Glassmorphic Card -->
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
                            <i class="fa-solid fa-leaf"></i>
                            Green Digital Monitoring &amp; QoS Kaltim
                        </div>

                        <svg class="hero-wave-svg" viewBox="0 0 420 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="waveGrad" x1="0" y1="0" x2="420" y2="0" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#10B981"/>
                                    <stop offset="50%" stop-color="#84CC16"/>
                                    <stop offset="100%" stop-color="#FBBF24"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 46 Q 35 12, 70 46 T 140 46 T 210 22 T 280 50 T 350 28 T 420 42" stroke="url(#waveGrad)" stroke-width="2.6" stroke-linecap="round"/>
                            <path d="M0 54 Q 42 32, 84 54 T 168 50 T 252 38 T 336 58 T 420 46" stroke="rgba(110, 231, 183, 0.35)" stroke-width="1.4" stroke-dasharray="4 4"/>
                            <circle cx="210" cy="22" r="4.5" fill="#84CC16"/>
                            <circle cx="350" cy="28" r="4.5" fill="#FBBF24"/>
                            <circle cx="70" cy="46" r="3.5" fill="#34D399"/>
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
                            <div class="status-label">Status Taman</div>
                            <div class="status-val">
                                <span class="dot-live"></span> TUMBUH &amp; ONLINE
                            </div>
                        </div>
                        <div class="status-box">
                            <div class="status-label">Cakupan Uji</div>
                            <div class="status-val">
                                <i class="fa-solid fa-seedling" style="color: var(--emerald-bright);"></i> Remote &amp; Open Site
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
                        <h2 class="auth-title">Otentikasi Pengguna 🌿</h2>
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
                                <i class="fa-solid fa-leaf"></i>
                                <span>AKSES MASUK SISTEM</span>
                            </button>
                        </form>

                        <!-- Quick Demo Login Helper (Preserved) -->
                        <div class="demo-section">
                            <button type="button" class="demo-toggle" onclick="toggleDemoAccounts()">
                                <span><i class="fa-solid fa-key" style="color: var(--emerald-bright); margin-right: 6px;"></i> Quick Demo Login (Akun Petugas)</span>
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
                            <button type="button" class="footer-link-btn" onclick="toggleGarden(true)">
                                <i class="fa-solid fa-seedling"></i> Istirahatkan tanaman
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
    function animateWatering() {
        const rig = document.getElementById('gardenRig');
        if (!rig) return;
        rig.classList.add('pouring');
        setTimeout(() => rig.classList.remove('pouring'), 900);
    }

    function setGarden(bloom) {
        if (bloom) {
            animateWatering();
            document.body.classList.add('garden-bloomed');
            try { sessionStorage.setItem('monreport_garden_bloomed', '1'); } catch (e) {}
            setTimeout(() => {
                const idInput = document.getElementById('loginIdentifier');
                if (idInput) idInput.focus();
            }, 420);
        } else {
            document.body.classList.remove('garden-bloomed');
            try { sessionStorage.setItem('monreport_garden_bloomed', '0'); } catch (e) {}
        }
    }

    function toggleGarden(withPour) {
        const isBloomed = document.body.classList.contains('garden-bloomed');
        if (!isBloomed && withPour) animateWatering();
        setGarden(!isBloomed);
    }

    function fillLogin(nip, pass) {
        setGarden(true);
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

    // Restore garden state within same tab session (unless error already bloomed it)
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
