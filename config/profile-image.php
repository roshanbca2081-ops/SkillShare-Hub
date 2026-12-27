<?php
require_once __DIR__ . '/upload-security.php';

/**
 * Validate, store, and save a user's profile image.
 * Returns its project-relative public path after the database update succeeds.
 */
function saveUserProfileImage(PDO $pdo, $userId, array $upload)
{
    $temporaryPath = (string)($upload['tmp_name'] ?? '');
    if ($temporaryPath !== '' && is_uploaded_file($temporaryPath)) {
        $imageInfo = @getimagesize($temporaryPath);
        if ($imageInfo === false || empty($imageInfo['mime'])) {
            throw new RuntimeException('The selected file is not a valid image.');
        }
    }

    $stored = secureStoreUpload(
        $upload,
        'profiles',
        [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/gif' => ['gif'],
            'image/webp' => ['webp'],
        ],
        2 * 1024 * 1024,
        'user_' . (int)$userId
    );

    $relativePath = $stored['relative_path'];
    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    $projectRoot = dirname(__DIR__);
    $uploadDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profiles';
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The profile image folder could not be created. Check folder permissions.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('The profile image folder is not writable. Check folder permissions.');
    }

    try {
        $stmt = $pdo->prepare('SELECT id, avatar FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            throw new RuntimeException('The account no longer exists.');
        }
        $oldAvatar = (string)($user['avatar'] ?? '');

        $update = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
        $update->execute([$relativePath, (int)$userId]);
        if ($update->rowCount() < 1) {
            $verify = $pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
            $verify->execute([(int)$userId]);
            if ($verify->fetchColumn() !== $relativePath) {
                throw new RuntimeException('The profile image was uploaded, but the account could not be updated.');
            }
        }
    } catch (Throwable $e) {
        @unlink($absolutePath);
        throw $e;
    }

    // Remove only the previous local profile image, after the new database path is saved.
    $oldAvatar = str_replace('\\', '/', ltrim($oldAvatar, '/'));
    if (strpos($oldAvatar, 'uploads/profiles/') === 0 && !preg_match('~(^|/)\.\.?(/|$)~', $oldAvatar)) {
        $oldAbsolutePath = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldAvatar));
        $resolvedUploadDirectory = realpath($uploadDirectory);
        if ($oldAbsolutePath && $resolvedUploadDirectory && is_file($oldAbsolutePath)
            && strpos($oldAbsolutePath, $resolvedUploadDirectory . DIRECTORY_SEPARATOR) === 0
            && $oldAbsolutePath !== realpath($absolutePath)) {
            @unlink($oldAbsolutePath);
        }
    }

    return $relativePath;
}
