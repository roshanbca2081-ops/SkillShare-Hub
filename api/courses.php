<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/functions.php';

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        $stmt = $pdo->prepare("SELECT c.*, u.full_name as mentor_name, u.avatar 
                               FROM courses c 
                               JOIN users u ON c.mentor_id = u.id 
                               WHERE c.status = 'active' 
                               ORDER BY c.created_at DESC LIMIT 20");
        $stmt->execute();
        $courses = $stmt->fetchAll();
        echo json_encode($courses);
        break;
        
    case 'detail':
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $stmt = $pdo->prepare("SELECT c.*, u.full_name as mentor_name, u.avatar, u.bio as mentor_bio,
                               (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
                               FROM courses c 
                               JOIN users u ON c.mentor_id = u.id 
                               WHERE c.id = ?");
        $stmt->execute([$id]);
        $course = $stmt->fetch();
        echo json_encode($course);
        break;
        
    case 'enroll':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'CSRF validation failed']);
            exit();
        }
        if (!isLoggedIn() || !isFresher()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit();
        }
        $course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
        $user_id = getUserId();

        $courseStmt = $pdo->prepare("SELECT id, price, status FROM courses WHERE id = ? LIMIT 1");
        $courseStmt->execute([$course_id]);
        $course = $courseStmt->fetch();

        if (!$course || $course['status'] !== 'active') {
            echo json_encode(['success' => false, 'message' => 'Course is unavailable']);
            exit();
        }

        if ((float)$course['price'] > 0) {
            echo json_encode([
                'success' => false,
                'requires_payment' => true,
                'checkout_url' => '../fresher/payment/course-checkout.php?course=' . $course_id,
                'message' => 'Payment verification is required before enrollment'
            ]);
            exit();
        }

        $stmt = $pdo->prepare("INSERT INTO enrollments (fresher_id, course_id, status) VALUES (?, ?, 'active') ON DUPLICATE KEY UPDATE status = 'active'");
        $success = $stmt->execute([$user_id, $course_id]);

        echo json_encode(['success' => $success]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>