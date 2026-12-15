<?php
// api/upload_avatar.php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Silakan login terlebih dahulu.']);
    exit;
}

$currentUser = currentUser();
if (!$currentUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User tidak ditemukan.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'reset') {
        $defaultAvatar = 'assets/images/avatar/' . (($currentUser['id'] % 9) ?: 1) . '.jpg';
        if (!empty($currentUser['avatar']) && str_starts_with($currentUser['avatar'], 'uploads/avatars/')) {
            $oldFilePath = __DIR__ . '/../' . $currentUser['avatar'];
            if (file_exists($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$defaultAvatar, $currentUser['id']]);
        currentUser(true);
        echo json_encode(['success' => true, 'avatar' => $defaultAvatar, 'message' => 'Foto profil berhasil dikembalikan ke avatar default.']);
        exit;
    }

    if (empty($_FILES['avatar']['name']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Tidak ada file foto yang dipilih atau terjadi kesalahan unggah.']);
        exit;
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $fileInfo = pathinfo($_FILES['avatar']['name']);
    $ext = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($ext, $allowedExts)) {
        echo json_encode(['success' => false, 'message' => 'Format file tidak didukung. Harap gunakan format JPG, JPEG, PNG, atau WEBP.']);
        exit;
    }

    if ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Ukuran file foto maksimal 5 MB.']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFileName = 'avatar_' . $currentUser['id'] . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $targetPath = $uploadDir . '/' . $newFileName;

    $uploadSuccess = is_uploaded_file($_FILES['avatar']['tmp_name']) 
        ? move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath) 
        : copy($_FILES['avatar']['tmp_name'], $targetPath);

    if ($uploadSuccess) {
        $relativeAvatarPath = 'uploads/avatars/' . $newFileName;

        // Delete old custom avatar if exists
        if (!empty($currentUser['avatar']) && str_starts_with($currentUser['avatar'], 'uploads/avatars/')) {
            $oldFilePath = __DIR__ . '/../' . $currentUser['avatar'];
            if (file_exists($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        $pdo = getDbConnection();
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$relativeAvatarPath, $currentUser['id']]);
        currentUser(true);

        echo json_encode([
            'success' => true,
            'avatar' => $relativeAvatarPath,
            'message' => 'Foto profil berhasil diperbarui!'
        ]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file foto ke server.']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Metode request tidak valid.']);
