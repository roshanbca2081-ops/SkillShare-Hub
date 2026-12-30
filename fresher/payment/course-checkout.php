<?php
$page_title = 'Course Payment';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/payment-gateways.php';
requireFresher();

$userId = (int)getUserId();
$courseId = (int)($_GET['course'] ?? $_SESSION['checkout_course'] ?? 0);
$message = '';
$form = [];

$stmt = $pdo->prepare('SELECT id, title, price FROM courses WHERE id = ? LIMIT 1');
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course || (float)$course['price'] <= 0) {
    redirect('public/courses.php');
}
$detailPage = 'public/course-detail.php?id=' . $courseId;

$stmt = $pdo->prepare("SELECT id FROM enrollments WHERE fresher_id = ? AND course_id = ? AND status != 'dropped' LIMIT 1");
$stmt->execute([$userId, $courseId]);
if ($stmt->fetch()) {
    redirect($detailPage);
}

if (isset($_GET['data'])) {
    try {
        $decoded = base64_decode((string)$_GET['data'], true);
        $response = is_string($decoded) ? json_decode($decoded, true) : null;
        if (!is_array($response)) {
            throw new RuntimeException('Invalid eSewa payment response.');
        }

        $statusCheck = verifyEsewaResponse($response);
        $responseUuid = (string)($response['transaction_uuid'] ?? '');
        $responseAmount = isset($response['total_amount']) ? (float)str_replace(',', '', (string)$response['total_amount']) : -1;
        $expectedAmount = (float)$course['price'];

        if (($response['status'] ?? '') !== 'COMPLETE'
            || ($response['product_code'] ?? '') !== $paymentConfig['esewa_product_code']
            || !preg_match('/\AC' . preg_quote((string)$courseId, '/') . '-[A-Fa-f0-9]{16}\z/', $responseUuid)
            || abs($responseAmount - $expectedAmount) > 0.001) {
            throw new RuntimeException('The eSewa response did not match this course payment.');
        }

        $requestedPaymentId = (int)($_GET['payment_id'] ?? 0);
        $paymentStmt = $pdo->prepare("SELECT id, amount FROM payments WHERE transaction_id = ? AND fresher_id = ? AND course_id = ? AND payment_method = 'esewa' AND status = 'pending'" . ($requestedPaymentId > 0 ? ' AND id = ?' : '') . ' LIMIT 1 FOR UPDATE');
        $pdo->beginTransaction();
        $paymentParams = [$responseUuid, $userId, $courseId];
        if ($requestedPaymentId > 0) {
            $paymentParams[] = $requestedPaymentId;
        }
        $paymentStmt->execute($paymentParams);
        $payment = $paymentStmt->fetch();

        if (!$payment
            || abs((float)$payment['amount'] - $expectedAmount) > 0.001
            || ($statusCheck['status'] ?? '') !== 'COMPLETE'
            || ($statusCheck['transaction_uuid'] ?? '') !== $responseUuid
            || ($statusCheck['product_code'] ?? '') !== $paymentConfig['esewa_product_code']
            || abs((float)($statusCheck['total_amount'] ?? -1) - $expectedAmount) > 0.001) {
            throw new RuntimeException('eSewa has not confirmed this payment.');
        }

        $updatePayment = $pdo->prepare("UPDATE payments SET status = 'completed', payment_date = NOW() WHERE id = ? AND status = 'pending'");
        $updatePayment->execute([(int)$payment['id']]);
        if ($updatePayment->rowCount() !== 1) {
            throw new RuntimeException('The payment could not be finalized.');
        }

        $enroll = $pdo->prepare("INSERT INTO enrollments (fresher_id, course_id, status) VALUES (?, ?, 'active') ON DUPLICATE KEY UPDATE status = 'active'");
        $enroll->execute([$userId, $courseId]);
        $pdo->commit();

        $_SESSION['alert'] = ['type' => 'success', 'icon' => 'check-circle', 'message' => 'Payment successful. You are now enrolled.'];
        redirect($detailPage);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Course eSewa callback verification failed: ' . $error->getMessage());
        $message = 'We could not verify the payment, so you have not been enrolled. If your wallet was charged, contact support.';
    }
} elseif (isset($_GET['failed'])) {
    $message = 'The payment was cancelled or did not finish. You have not been enrolled.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Your request expired. Please try again.';
    } elseif (!paymentGatewayReady('esewa') || $paymentConfig['base_url'] === '') {
        $message = 'eSewa is not configured. Check config/payment.local.php.';
    } else {
        $total = number_format((float)$course['price'], 2, '.', '');
        $uuid = 'C' . $courseId . '-' . bin2hex(random_bytes(8));

        $pdo->beginTransaction();
        try {
            $existing = $pdo->prepare("SELECT id FROM payments WHERE fresher_id = ? AND course_id = ? AND payment_method = 'esewa' AND status = 'pending' LIMIT 1 FOR UPDATE");
            $existing->execute([$userId, $courseId]);
            if ($existing->fetch()) {
                throw new RuntimeException('A previous payment attempt is still awaiting verification.');
            }

            $insert = $pdo->prepare("INSERT INTO payments (fresher_id, course_id, amount, payment_method, status, transaction_id, payment_date) VALUES (?, ?, ?, 'esewa', 'pending', ?, NOW())");
            $insert->execute([$userId, $courseId, $total, $uuid]);
            $paymentId = (int)$pdo->lastInsertId();
            $pdo->commit();

            $signed = 'total_amount=' . $total . ',transaction_uuid=' . $uuid . ',product_code=' . $paymentConfig['esewa_product_code'];
            $form = [
                'amount' => $total,
                'tax_amount' => '0',
                'total_amount' => $total,
                'transaction_uuid' => $uuid,
                'product_code' => $paymentConfig['esewa_product_code'],
                'product_service_charge' => '0',
                'product_delivery_charge' => '0',
                'success_url' => paymentAppUrl('fresher/payment/course-checkout.php?course=' . $courseId . '&payment_id=' . $paymentId),
                'failure_url' => paymentAppUrl('fresher/payment/course-checkout.php?course=' . $courseId . '&payment_id=' . $paymentId . '&failed=1'),
                'signed_field_names' => 'total_amount,transaction_uuid,product_code',
                'signature' => base64_encode(hash_hmac('sha256', $signed, $paymentConfig['esewa_secret_key'], true)),
            ];
            $_SESSION['checkout_course'] = $courseId;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Course eSewa checkout initiation failed: ' . $error->getMessage());
            $message = $error instanceof RuntimeException ? $error->getMessage() : 'We could not start the course payment. Please try again.';
        }
    }
}

$esewaUrl = $paymentConfig['environment'] === 'production'
    ? 'https://epay.esewa.com.np/api/epay/main/v2/form'
    : 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="container py-5" style="max-width:560px">
  <div class="card border-0 shadow-sm"><div class="card-body p-4 text-center">
    <h1 class="h4"><?php echo htmlspecialchars($course['title']); ?></h1>
    <p class="h3 text-primary"><?php echo formatNpr($course['price']); ?></p>
    <?php if ($message): ?><div class="alert alert-warning"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($form): ?>
      <form method="POST" action="<?php echo htmlspecialchars($esewaUrl, ENT_QUOTES, 'UTF-8'); ?>">
        <?php foreach ($form as $name => $value): ?>
          <input type="hidden" name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endforeach; ?>
        <button class="btn btn-success btn-lg" type="submit">Continue to eSewa</button>
      </form>
    <?php else: ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
        <button class="btn btn-success btn-lg" type="submit">Pay with eSewa</button>
      </form>
    <?php endif; ?>
    <a class="d-block mt-3" href="../../<?php echo htmlspecialchars($detailPage, ENT_QUOTES, 'UTF-8'); ?>">Back to course</a>
  </div></div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
