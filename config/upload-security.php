<?php
/**
 * Secure upload validation and storage helpers.
 */

function secureUploadErrorMessage(array $upload)
{
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The file exceeds the upload limit.',
        UPLOAD_ERR_PARTIAL => 'The upload was incomplete. Please select the file again.',
        UPLOAD_ERR_NO_FILE => 'Please select a file to upload.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server upload temporary directory is missing.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not save the upload.',
        UPLOAD_ERR_EXTENSION => 'The server rejected the upload.',
    ];

    $errorCode = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    return $uploadErrors[$errorCode] ?? 'The file could not be uploaded.';
}

/**
 * Store an uploaded file with a random name after checking its real MIME type.
 *
 * @param array $upload $_FILES field
 * @param string $subdirectory One of profiles, assignments, messages, resources
 * @param array $allowedMimeTypes MIME types mapped to accepted extensions
 * @param int $maxBytes Maximum file size
 * @param string $prefix Random filename prefix
 * @return array{relative_path:string,extension:string,mime:string}
 */
function secureStoreUpload(array $upload, $subdirectory, array $allowedMimeTypes, $maxBytes, $prefix = 'upload')
{
    if (!isset($upload['error']) || (int)$upload['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(secureUploadErrorMessage($upload));
    }

    $temporaryPath = (string)($upload['tmp_name'] ?? '');
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('The uploaded file could not be verified. Please select it again.');
    }

    $size = (int)($upload['size'] ?? 0);
    if ($size < 1) {
        throw new RuntimeException('The uploaded file is empty.');
    }
    if ($size > (int)$maxBytes) {
        $megabytes = (int)round(((int)$maxBytes) / 1048576);
        throw new RuntimeException('The file size must not exceed ' . $megabytes . ' MB.');
    }

    $allowedDirectories = ['profiles', 'assignments', 'messages', 'resources'];
    if (!in_array($subdirectory, $allowedDirectories, true) || preg_match('/[^a-z]/', $subdirectory)) {
        throw new RuntimeException('Invalid upload destination.');
    }

    $originalName = (string)($upload['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($extension === '' || !preg_match('/\A[a-z0-9]{1,10}\z/', $extension)) {
        throw new RuntimeException('The file extension is not allowed.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower((string)$finfo->file($temporaryPath));
    if (!isset($allowedMimeTypes[$mime])) {
        throw new RuntimeException('The detected file type is not allowed.');
    }

    $extensions = array_map('strtolower', (array)$allowedMimeTypes[$mime]);
    if (!in_array($extension, $extensions, true)) {
        throw new RuntimeException('The file extension does not match its detected file type.');
    }

    $projectRoot = dirname(__DIR__);
    $uploadDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subdirectory;
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The upload folder could not be created. Check folder permissions.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('The upload folder is not writable. Check folder permissions.');
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix);
    $safePrefix = $safePrefix !== '' ? strtolower($safePrefix) : 'upload';
    $fileName = $safePrefix . '_' . bin2hex(random_bytes(16)) . '.' . $extension;
    $absolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($temporaryPath, $absolutePath)) {
        throw new RuntimeException('The file could not be saved. Check folder permissions and try again.');
    }

    return [
        'relative_path' => 'uploads/' . $subdirectory . '/' . $fileName,
        'extension' => $extension,
        'mime' => $mime,
    ];
}
