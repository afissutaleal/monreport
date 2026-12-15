<?php
// profile.php
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();
$pageTitle = "Profil & Pengaturan Petugas";

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $theme = trim($_POST['theme_mode'] ?? 'light');
    if (!in_array($theme, ['light', 'dark'])) {
        $theme = 'light';
    }
    $oldPass = $_POST['old_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $resetAvatar = isset($_POST['reset_avatar']) && $_POST['reset_avatar'] == '1';

    try {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format email dinas tidak valid.");
        }

        // Check if email already used by another user
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $currentUser['id']]);
        if ($check->fetch()) {
            throw new Exception("Email '$email' sudah digunakan oleh personel lain.");
        }

        // Handle avatar upload / reset
        $newAvatarPath = null;
        if ($resetAvatar) {
            $defaultAvatar = 'assets/images/avatar/' . (($currentUser['id'] % 9) ?: 1) . '.jpg';
            if (!empty($currentUser['avatar']) && str_starts_with($currentUser['avatar'], 'uploads/avatars/')) {
                $oldFile = __DIR__ . '/' . $currentUser['avatar'];
                if (file_exists($oldFile)) @unlink($oldFile);
            }
            $newAvatarPath = $defaultAvatar;
        } elseif (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $fInfo = pathinfo($_FILES['avatar']['name']);
            $ext = strtolower($fInfo['extension'] ?? '');
            if (!in_array($ext, $allowedExts)) {
                throw new Exception("Format foto tidak didukung. Harap gunakan format JPG, JPEG, PNG, atau WEBP.");
            }
            if ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
                throw new Exception("Ukuran foto maksimal 5 MB.");
            }
            $uploadDir = __DIR__ . '/uploads/avatars';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = 'avatar_' . $currentUser['id'] . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $targetPath = $uploadDir . '/' . $newFileName;
            $uploadSuccess = is_uploaded_file($_FILES['avatar']['tmp_name']) 
                ? move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath) 
                : copy($_FILES['avatar']['tmp_name'], $targetPath);

            if ($uploadSuccess) {
                $newAvatarPath = 'uploads/avatars/' . $newFileName;
                if (!empty($currentUser['avatar']) && str_starts_with($currentUser['avatar'], 'uploads/avatars/')) {
                    $oldFile = __DIR__ . '/' . $currentUser['avatar'];
                    if (file_exists($oldFile)) @unlink($oldFile);
                }
            } else {
                throw new Exception("Gagal menyimpan foto profil yang diunggah.");
            }
        }

        // Build update query dynamically
        $fields = ["email = ?", "phone = ?", "theme_mode = ?"];
        $params = [$email, $phone, $theme];

        if ($newAvatarPath !== null) {
            $fields[] = "avatar = ?";
            $params[] = $newAvatarPath;
        }

        if (!empty($newPass)) {
            if (empty($oldPass)) {
                throw new Exception("Kata sandi lama wajib diisi jika ingin mengubah kata sandi.");
            } elseif (!password_verify($oldPass, $currentUser['password'])) {
                throw new Exception("Kata sandi lama salah.");
            }
            $fields[] = "password = ?";
            $params[] = password_hash($newPass, PASSWORD_BCRYPT);
        }

        $params[] = $currentUser['id'];
        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        setcookie('version', $theme, time() + (365*24*60*60), '/');
        $_COOKIE['version'] = $theme;
        $_SESSION['user_theme'] = $theme;
        $msg = "Profil dan preferensi akun berhasil diperbarui!";
        
        // Force refresh user data from DB
        $currentUser = currentUser(true);
    } catch (Exception $e) {
        $err = "Gagal memperbarui data: " . $e->getMessage();
    }
}

$activeTheme = !empty($currentUser['theme_mode']) ? $currentUser['theme_mode'] : ($_COOKIE['version'] ?? 'light');
if (!in_array($activeTheme, ['light', 'dark'])) {
    $activeTheme = 'light';
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid">
        <!-- Breadcrumb & Header Profil -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ol class="breadcrumb mb-0 fs-11">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Profil Petugas</li>
            </ol>
        </div>

        <div class="row g-3">
            <div class="col-xl-4 col-lg-5">
                <div class="card border-0 shadow-sm text-center p-4 mb-3">
                    <div class="card-body">
                        <!-- Profile Avatar with Change Option -->
                        <div class="position-relative d-inline-block mb-3">
                            <img id="avatarPreviewImg" src="<?= htmlspecialchars($currentUser['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle border shadow-sm" width="120" height="120" style="object-fit: cover;" alt="<?= htmlspecialchars($currentUser['name']) ?>">
                            <label for="avatarFileInput" class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 p-0 d-flex align-items-center justify-content-center shadow-sm" style="width: 38px; height: 38px; cursor: pointer; border: 2.5px solid #ffffff;" title="Pilih Foto Baru">
                                <i class="fa fa-camera fs-14 text-white"></i>
                            </label>
                        </div>
                        
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-3 shadow-none" onclick="document.getElementById('avatarFileInput').click()">
                                <i class="fa fa-camera me-1"></i> Ganti Foto Profil
                            </button>
                            <?php if (!empty($currentUser['avatar']) && str_starts_with($currentUser['avatar'], 'uploads/avatars/')): ?>
                                <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-2 ms-1 shadow-none" onclick="triggerResetAvatar()" title="Kembalikan ke avatar default">
                                    <i class="fa fa-trash"></i>
                                </button>
                            <?php endif; ?>
                            
                            <!-- Status foto baru dipilih & tombol simpan foto cepat -->
                            <div id="avatarChosenBadge" class="fs-11 text-success mt-2 d-none font-w600 p-2 rounded bg-light border">
                                <div class="mb-1 text-truncate"><i class="fa fa-check-circle me-1 text-success"></i> <span id="avatarFileName">Foto baru dipilih</span></div>
                                <button type="button" id="btnSaveAvatarAjax" class="btn btn-success btn-xs px-3 py-1 rounded-pill fw-bold" onclick="uploadAvatarAjax()">
                                    <i class="fa fa-upload me-1"></i> Simpan Foto Sekarang
                                </button>
                            </div>
                        </div>

                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($currentUser['name']) ?></h4>
                        <span class="fs-13 text-muted d-block mb-2"><?= htmlspecialchars($currentUser['jabatan']) ?></span>
                        <span class="badge badge-primary light px-3 py-1 fs-12 mb-3">NIP: <?= htmlspecialchars($currentUser['nip']) ?></span>
                        
                        <div class="p-3 bg-light rounded-3 text-start fs-12 text-muted">
                            <div class="mb-2"><i class="fa fa-envelope text-primary me-2"></i> <?= htmlspecialchars($currentUser['email']) ?></div>
                            <div class="mb-2"><i class="fa fa-phone text-success me-2"></i> <?= htmlspecialchars($currentUser['phone'] ?: 'Belum diisi') ?></div>
                            <div class="mb-2"><i class="fa fa-shield-alt text-warning me-2"></i> Peran: <strong class="text-uppercase text-dark"><?= htmlspecialchars($currentUser['role']) ?></strong></div>
                            <div><i class="fa fa-circle-half-stroke text-info me-2"></i> Tema Pilihan: <strong id="profileThemeTextDisplay" class="text-capitalize text-dark"><?= htmlspecialchars($activeTheme) ?> Mode</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-8 col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-0 pb-0">
                        <h5 class="fw-bold mb-0"><i class="fa fa-user-pen text-primary me-2"></i> Pengaturan Data & Tampilan</h5>
                        <small class="text-muted">Perbarui kontak dan preferensi tema mode Light atau Dark</small>
                    </div>
                    <div class="card-body p-4">
                        <div id="profileAlertContainer">
                            <?php if ($msg): ?>
                                <div class="alert alert-success py-2 fs-13 mb-3"><i class="fa fa-check-circle me-1"></i> <?= htmlspecialchars($msg) ?></div>
                            <?php endif; ?>
                            <?php if ($err): ?>
                                <div class="alert alert-danger py-2 fs-13 mb-3"><i class="fa fa-exclamation-circle me-1"></i> <?= htmlspecialchars($err) ?></div>
                            <?php endif; ?>
                        </div>

                        <form id="profileForm" action="" method="POST" enctype="multipart/form-data">
                            <!-- Hidden inputs for avatar file & reset -->
                            <input type="file" name="avatar" id="avatarFileInput" accept="image/png, image/jpeg, image/jpg, image/webp" class="d-none" onchange="handleAvatarFileSelect(this)">
                            <input type="hidden" name="reset_avatar" id="resetAvatarInput" value="0">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">Nama Lengkap</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($currentUser['name']) ?>" disabled>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">NIP Dinas</label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($currentUser['nip']) ?>" disabled>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">Email Dinas (Komdigi)</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" placeholder="nama@komdigi.go.id" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">Nomor Telepon / WhatsApp (Opsional)</label>
                                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($currentUser['phone']) ?>" placeholder="08xxxxxxxxxx (opsional)">
                                </div>

                                <div class="col-12 mb-3">
                                    <label class="form-label font-w600 fs-13 mb-2 d-flex align-items-center">
                                        <i class="fa fa-palette text-primary me-2"></i> Pilihan Mode Tampilan (Sesuai Preferensi Petugas)
                                    </label>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div id="themeCardLight" class="p-3 rounded-3 border d-flex align-items-center justify-content-between theme-select-box <?= ($activeTheme === 'light') ? 'active-theme-card' : '' ?>" onclick="selectProfileTheme('light')">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-check me-3 mb-0">
                                                        <input class="form-check-input" type="radio" name="theme_mode" id="themeLight" value="light" <?= ($activeTheme === 'light') ? 'checked' : '' ?> onchange="selectProfileTheme('light')">
                                                    </div>
                                                    <div>
                                                        <label class="form-check-label fs-13 fw-bold d-block text-dark theme-title cursor-pointer mb-0" for="themeLight">
                                                            <i class="fa fa-sun text-warning me-1"></i> Mode Terang (Light Mode)
                                                        </label>
                                                    </div>
                                                </div>
                                                <span class="badge badge-sm badge-outline-warning ms-2 flex-shrink-0">Siang</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div id="themeCardDark" class="p-3 rounded-3 border d-flex align-items-center justify-content-between theme-select-box <?= ($activeTheme === 'dark') ? 'active-theme-card' : '' ?>" onclick="selectProfileTheme('dark')">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-check me-3 mb-0">
                                                        <input class="form-check-input" type="radio" name="theme_mode" id="themeDark" value="dark" <?= ($activeTheme === 'dark') ? 'checked' : '' ?> onchange="selectProfileTheme('dark')">
                                                    </div>
                                                    <div>
                                                        <label class="form-check-label fs-13 fw-bold d-block text-dark theme-title cursor-pointer mb-0" for="themeDark">
                                                            <i class="fa fa-moon text-info me-1"></i> Mode Gelap (Dark Mode)
                                                        </label>
                                                    </div>
                                                </div>
                                                <span class="badge badge-sm badge-outline-info ms-2 flex-shrink-0">Malam</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold text-primary mt-4 mb-3 border-top pt-3">
                                    <i class="fa fa-lock me-1"></i> Ganti Kata Sandi (Opsional)
                                </h6>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">Kata Sandi Saat Ini</label>
                                    <input type="password" name="old_password" class="form-control" placeholder="Isi hanya jika ingin ganti password">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label font-w600 fs-13">Kata Sandi Baru</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="Kata sandi baru">
                                </div>

                                <div class="col-12 text-end mt-3">
                                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                                        <i class="fa fa-save me-1"></i> Simpan Perubahan Profil
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.theme-select-box {
    cursor: pointer;
    transition: all 0.25s ease;
    background: #ffffff;
    border-color: #e2e8f0 !important;
}
.theme-select-box:hover {
    border-color: #002244 !important;
    transform: translateY(-1px);
}
.theme-select-box.active-theme-card {
    border-color: #002244 !important;
    background: #eef5fc !important;
    box-shadow: 0 4px 12px rgba(0, 34, 68, 0.08) !important;
}
body[data-theme-version="dark"] .theme-select-box {
    background: #101928 !important;
    border-color: #2a3749 !important;
}
body[data-theme-version="dark"] .theme-select-box:hover {
    border-color: #FFB400 !important;
    transform: translateY(-1px);
}
body[data-theme-version="dark"] .theme-select-box.active-theme-card {
    border-color: #FFB400 !important;
    background: #172338 !important;
    box-shadow: 0 4px 12px rgba(255, 180, 0, 0.12) !important;
}
body[data-theme-version="dark"] .theme-select-box .theme-title {
    color: #f1f5f9 !important;
}
body[data-theme-version="dark"] .p-3.bg-light {
    background-color: #101928 !important;
}
</style>

<script>
function handleAvatarFileSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            alert('Format file tidak didukung. Harap pilih gambar dengan format JPG, JPEG, PNG, atau WEBP.');
            input.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran file foto maksimal 5 MB.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatarPreviewImg');
            if (preview) {
                preview.src = e.target.result;
            }
            const badge = document.getElementById('avatarChosenBadge');
            const nameSpan = document.getElementById('avatarFileName');
            if (badge) badge.classList.remove('d-none');
            if (nameSpan) nameSpan.textContent = file.name;
        };
        reader.readAsDataURL(file);
    }
}

function uploadAvatarAjax() {
    const input = document.getElementById('avatarFileInput');
    if (!input || !input.files || !input.files[0]) {
        alert('Silakan pilih file foto terlebih dahulu.');
        return;
    }

    const formData = new FormData();
    formData.append('avatar', input.files[0]);

    const btn = document.getElementById('btnSaveAvatarAjax');
    const originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Mengunggah...';
    }

    fetch('api/upload_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const preview = document.getElementById('avatarPreviewImg');
            if (preview && data.avatar) {
                preview.src = data.avatar + '?v=' + new Date().getTime();
            }
            // Update header avatars across page
            const headerAvatars = document.querySelectorAll('.header-profile2 img, .header-profile img, .nav-item .rounded-circle');
            headerAvatars.forEach(img => {
                if (img && data.avatar) img.src = data.avatar + '?v=' + new Date().getTime();
            });

            const badge = document.getElementById('avatarChosenBadge');
            if (badge) badge.classList.add('d-none');

            const alertBox = document.getElementById('profileAlertContainer');
            if (alertBox) {
                alertBox.innerHTML = '<div class="alert alert-success py-2 fs-13 mb-3"><i class="fa fa-check-circle me-1"></i> ' + data.message + '</div>';
            } else {
                alert(data.message);
            }
        } else {
            alert(data.message || 'Gagal mengunggah foto profil.');
        }
    })
    .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan saat mengunggah foto profil.');
    })
    .finally(() => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
}

function triggerResetAvatar() {
    if (confirm('Apakah Anda yakin ingin mengembalikan foto profil ke avatar bawaan dinas?')) {
        fetch('api/upload_avatar.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=reset'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Gagal mereset foto profil.');
            }
        })
        .catch(() => {
            const resetInput = document.getElementById('resetAvatarInput');
            if (resetInput) {
                resetInput.value = '1';
                document.getElementById('profileForm').submit();
            }
        });
    }
}

function selectProfileTheme(theme) {
    if (!theme || (theme !== 'light' && theme !== 'dark')) return;

    const radioLight = document.getElementById('themeLight');
    const radioDark = document.getElementById('themeDark');
    const cardLight = document.getElementById('themeCardLight');
    const cardDark = document.getElementById('themeCardDark');
    const textDisplay = document.getElementById('profileThemeTextDisplay');

    if (theme === 'dark') {
        if (radioDark) radioDark.checked = true;
        if (cardDark) cardDark.classList.add('active-theme-card');
        if (cardLight) cardLight.classList.remove('active-theme-card');
        if (textDisplay) textDisplay.textContent = 'Dark Mode';
    } else {
        if (radioLight) radioLight.checked = true;
        if (cardLight) cardLight.classList.add('active-theme-card');
        if (cardDark) cardDark.classList.remove('active-theme-card');
        if (textDisplay) textDisplay.textContent = 'Light Mode';
    }

    // Call unified global theme setter for immediate preview & backend sync
    if (typeof window.setThemeMode === 'function') {
        window.setThemeMode(theme);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
