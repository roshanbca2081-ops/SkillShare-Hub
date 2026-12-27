<?php
$page_title = 'Upload Resource';
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../config/functions.php';
require_once '../../config/auth.php';
require_once '../../config/upload-security.php';

requireMentor();

$user_id = getUserId();

// Get mentor's courses
$stmt = $pdo->prepare("SELECT id, title FROM courses WHERE mentor_id = ? AND status IN ('active', 'pending')");
$stmt->execute([$user_id]);
$courses = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_resource'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['alert'] = ['type' => 'danger', 'icon' => 'exclamation-circle', 'message' => 'The upload could not be verified. Reload the page and try again.'];
        redirect('upload.php');
    }

    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $course_id = (int)$_POST['course_id'];
    $is_public = isset($_POST['is_public']) ? 1 : 0;

    $errors = [];
    if (strlen($title) < 3) $errors[] = 'Title must be at least 3 characters.';
    if (!$course_id) $errors[] = 'Please select a course.';

    if (!isset($_FILES['resource_file']) || (int)$_FILES['resource_file']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select a file to upload.';
    } else {
        try {
            $stored = secureStoreUpload(
                $_FILES['resource_file'],
                'resources',
                [
                    'application/pdf' => ['pdf'],
                    'application/msword' => ['doc'],
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
                    'application/vnd.ms-powerpoint' => ['ppt'],
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
                    'application/vnd.ms-excel' => ['xls'],
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
                    'image/jpeg' => ['jpg', 'jpeg'],
                    'image/png' => ['png'],
                    'image/gif' => ['gif'],
                    'image/webp' => ['webp'],
                    'video/mp4' => ['mp4'],
                    'video/webm' => ['webm'],
                    'audio/mpeg' => ['mp3'],
                    'audio/wav' => ['wav'],
                    'audio/x-wav' => ['wav'],
                    'application/zip' => ['zip'],
                    'application/x-zip-compressed' => ['zip'],
                    'application/vnd.rar' => ['rar'],
                    'application/x-rar-compressed' => ['rar'],
                    'text/plain' => ['txt'],
                ],
                50 * 1024 * 1024,
                'resource_' . $user_id
            );

            if (empty($errors)) {
                $stmt = $pdo->prepare("INSERT INTO resources (mentor_id, course_id, title, description, file_url, file_type, is_public)
                                       VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $course_id, $title, $description, $stored['relative_path'], $stored['extension'], $is_public]);

                $_SESSION['alert'] = ['type' => 'success', 'icon' => 'check-circle', 'message' => 'Resource uploaded successfully!'];
                redirect('index.php');
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!empty($errors)) {
        $_SESSION['alert'] = ['type' => 'danger', 'icon' => 'exclamation-circle', 'message' => implode('<br>', $errors)];
    }
}
?>
<?php include '../../includes/header.php'; ?>
<?php include '../../includes/navbar.php'; ?>
<?php include '../../includes/alerts.php'; ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 d-md-block sidebar p-0">
            <?php include '../../includes/mentor-sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Upload Resource</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="mb-3">
                                    <label class="form-label">Resource Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" 
                                           placeholder="Enter resource title" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Course <span class="text-danger">*</span></label>
                                    <select name="course_id" class="form-select" required>
                                        <option value="">Select a course</option>
                                        <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>">
                                            <?php echo htmlspecialchars($course['title']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3" 
                                              placeholder="Describe the resource"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">File <span class="text-danger">*</span></label>
                                    <input type="file" name="resource_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mp3,.wav,.zip,.rar,.txt" required>
                                    <small class="text-muted">
                                        Allowed: PDF, DOC, PPT, Images, Videos, Audio, ZIP (Max 50MB)
                                    </small>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" name="is_public" class="form-check-input" id="isPublic" checked>
                                    <label class="form-check-label" for="isPublic">Make this resource public</label>
                                    <br><small class="text-muted">Public resources are visible to all students in the course</small>
                                </div>
                                
                                <button type="submit" name="upload_resource" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Upload Resource
                                </button>
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                        <div class="card-body p-4">
                            <h6><i class="fas fa-info-circle text-primary"></i> Tips</h6>
                            <ul class="list-unstyled small">
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-1"></i>
                                    Use descriptive titles
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-1"></i>
                                    Provide clear descriptions
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-1"></i>
                                    Organize by course
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-1"></i>
                                    Keep files organized
                                </li>
                                <li>
                                    <i class="fas fa-check text-success me-1"></i>
                                    Respect copyright laws
                                </li>
                            </ul>
                            
                            <hr>
                            
                            <h6>Supported File Types</h6>
                            <div class="d-flex flex-wrap gap-1">
                                <span class="badge bg-light text-dark border">PDF</span>
                                <span class="badge bg-light text-dark border">DOC</span>
                                <span class="badge bg-light text-dark border">PPT</span>
                                <span class="badge bg-light text-dark border">XLS</span>
                                <span class="badge bg-light text-dark border">Images</span>
                                <span class="badge bg-light text-dark border">Videos</span>
                                <span class="badge bg-light text-dark border">Audio</span>
                                <span class="badge bg-light text-dark border">ZIP</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>