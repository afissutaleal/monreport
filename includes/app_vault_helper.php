<?php
// includes/app_vault_helper.php
// Brankas terenkripsi (AES-256-GCM) untuk akun aplikasi pelaporan Balmon Samarinda.
// Kunci enkripsi disimpan terpisah di config/vault.key (diabaikan oleh .gitignore & diblokir .htaccess).

if (!function_exists('vaultGetSecretKey')) {
    function vaultGetSecretKey(): string {
        $keyFile = __DIR__ . '/../config/vault.key';
        if (is_file($keyFile)) {
            $hex = trim((string)@file_get_contents($keyFile));
            if (strlen($hex) === 64 && ctype_xdigit($hex)) {
                return hex2bin($hex);
            }
        }
        $rawKey = random_bytes(32);
        @file_put_contents($keyFile, bin2hex($rawKey), LOCK_EX);
        @chmod($keyFile, 0600);
        return $rawKey;
    }
}

if (!function_exists('vaultEncrypt')) {
    function vaultEncrypt(string $plaintext): string {
        if ($plaintext === '') return '';
        $key = vaultGetSecretKey();
        if (function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
            $iv = random_bytes(12);
            $tag = '';
            $ct = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($ct !== false) {
                return 'gcm:' . base64_encode($iv . $tag . $ct);
            }
        }
        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(16);
            $ct = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            if ($ct !== false) {
                $mac = hash_hmac('sha256', $iv . $ct, $key, true);
                return 'cbc:' . base64_encode($iv . $mac . $ct);
            }
        }
        return '';
    }
}

if (!function_exists('vaultDecrypt')) {
    function vaultDecrypt(string $encoded): string {
        if ($encoded === '') return '';
        $key = vaultGetSecretKey();
        if (str_starts_with($encoded, 'gcm:')) {
            $blob = base64_decode(substr($encoded, 4), true);
            if ($blob === false || strlen($blob) < 28) return '';
            $iv  = substr($blob, 0, 12);
            $tag = substr($blob, 12, 16);
            $ct  = substr($blob, 28);
            $pt  = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            return ($pt === false) ? '' : $pt;
        }
        if (str_starts_with($encoded, 'cbc:')) {
            $blob = base64_decode(substr($encoded, 4), true);
            if ($blob === false || strlen($blob) < 48) return '';
            $iv  = substr($blob, 0, 16);
            $mac = substr($blob, 16, 32);
            $ct  = substr($blob, 48);
            $calc = hash_hmac('sha256', $iv . $ct, $key, true);
            if (!hash_equals($mac, $calc)) return '';
            $pt = openssl_decrypt($ct, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
            return ($pt === false) ? '' : $pt;
        }
        return '';
    }
}

if (!function_exists('vaultEnsureSchemaAndSeed')) {
    function vaultEnsureSchemaAndSeed(PDO $pdo): void {
        if (!sqlTableExists($pdo, 'app_account_vault')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS app_account_vault (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    app_slug TEXT UNIQUE,
                    app_name TEXT NOT NULL,
                    app_desc TEXT DEFAULT '',
                    app_url TEXT DEFAULT '',
                    accent_color TEXT DEFAULT '#1D4ED8',
                    icon_class TEXT DEFAULT 'fa-key',
                    username_enc TEXT DEFAULT '',
                    password_enc TEXT DEFAULT '',
                    notes_enc TEXT DEFAULT '',
                    updated_by TEXT DEFAULT '',
                    updated_at TEXT DEFAULT '',
                    sort_order INTEGER DEFAULT 100
                )
            ");
        }

        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM app_account_vault")->fetchColumn();
        if ($cnt === 0) {
            $defaults = [
                ['rol',            'ROL (New ROL)',   'Pelaporan Monitoring SFR & TV Digital',         'https://rol.postel.go.id/',                                          '#1D4ED8', 'fa-tower-broadcast',      1],
                ['apstard',        'APSTARD',         'Pelaporan Radio Siaran FM & Microwavelink',     'https://apstard.postel.go.id/',                                      '#059669', 'fa-radio',                2],
                ['smart',          'SMART',           'Pendataan & Pengawasan Perangkat (APT)',        'https://smart.postel.go.id/auth/login',                              '#0891B2', 'fa-microchip',            3],
                ['mosfet',         'MOSFET',          'Pelaporan Monitoring Frekuensi HF',             'https://mosfet.postel.go.id/account/login',                          '#D97706', 'fa-wave-square',          4],
                ['lapor-gangguan', 'Lapor Gangguan',  'Trouble Ticket & Penanganan Gangguan SFR',      'https://laporgangguansfr.postel.go.id/index.php?class=LoginForm',    '#DC2626', 'fa-triangle-exclamation', 5],
                ['smart-monitor',  'Smart Monitor',   'Pusat Monitoring Telekomunikasi (QoS / PMT)',   'https://smartmon-pmt.komdigi.go.id/smartmonitor/index.html#/dashboard', '#4F46E5', 'fa-gauge-high',        6],
            ];
            $insKw = dbIsMysql() ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';
            $stmt = $pdo->prepare("
                {$insKw} app_account_vault
                (app_slug, app_name, app_desc, app_url, accent_color, icon_class, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($defaults as $d) {
                $stmt->execute($d);
            }
        }
    }
}

if (!function_exists('vaultGetSummary')) {
    function vaultGetSummary(PDO $pdo): array {
        vaultEnsureSchemaAndSeed($pdo);
        $r = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN username_enc != '' OR password_enc != '' THEN 1 ELSE 0 END) AS configured
            FROM app_account_vault
        ")->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'total'      => (int)($r['total'] ?? 0),
            'configured' => (int)($r['configured'] ?? 0),
        ];
    }
}

if (!function_exists('vaultListDecrypted')) {
    function vaultListDecrypted(PDO $pdo): array {
        vaultEnsureSchemaAndSeed($pdo);
        $rows = $pdo->query("
            SELECT * FROM app_account_vault
            ORDER BY sort_order ASC, id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $r) {
            $u = vaultDecrypt((string)$r['username_enc']);
            $p = vaultDecrypt((string)$r['password_enc']);
            $n = vaultDecrypt((string)$r['notes_enc']);
            $out[] = [
                'id'           => (int)$r['id'],
                'app_slug'     => (string)$r['app_slug'],
                'app_name'     => (string)$r['app_name'],
                'app_desc'     => (string)$r['app_desc'],
                'app_url'      => (string)$r['app_url'],
                'accent_color' => (string)($r['accent_color'] ?: '#1D4ED8'),
                'icon_class'   => (string)($r['icon_class'] ?: 'fa-key'),
                'username'     => $u,
                'password'     => $p,
                'notes'        => $n,
                'has_creds'    => ($u !== '' || $p !== ''),
                'updated_by'   => (string)$r['updated_by'],
                'updated_at'   => (string)$r['updated_at'],
            ];
        }
        return $out;
    }
}
