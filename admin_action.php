<?php
declare(strict_types=1);

require __DIR__ . '/includes/Auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

requireCsrfToken();
require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/Notifications.php';

$action = (string) ($_POST['action'] ?? '');
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$result = ['ok' => false, 'message' => 'The update could not be completed.'];

try {
    if ($id === false) {
        throw new InvalidArgumentException('Invalid item.');
    }

    if ($action === 'delete_game') {
        $pdo->prepare('DELETE FROM game WHERE id = :id')->execute([':id' => $id]);
        $result = ['ok' => true, 'message' => 'Game deleted.'];
    } elseif ($action === 'delete_request') {
        $pdo->prepare('DELETE FROM contact_request WHERE id = :id')->execute([':id' => $id]);
        $result = ['ok' => true, 'message' => 'Support request deleted.'];
    } elseif ($action === 'delete_review') {
        $pdo->prepare('DELETE FROM review WHERE id = :id')->execute([':id' => $id]);
        $result = ['ok' => true, 'message' => 'Review permanently deleted.'];
    } elseif ($action === 'review_visibility') {
        $visibility = (string) ($_POST['visibility'] ?? '');
        if (!in_array($visibility, ['hide', 'show'], true)) {
            throw new InvalidArgumentException('Invalid review visibility.');
        }
        $pdo->prepare('UPDATE review SET is_hidden = :is_hidden WHERE id = :id')->execute([':is_hidden' => $visibility === 'hide' ? 1 : 0, ':id' => $id]);
        $result = ['ok' => true, 'message' => $visibility === 'hide' ? 'Review hidden from the community.' : 'Review is visible to the community again.'];
    } elseif ($action === 'request_status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
            throw new InvalidArgumentException('Invalid request status.');
        }
        $pdo->beginTransaction();
        updateRequestStatusWithNotification($pdo, (int) $id, $status);
        $pdo->commit();
        $result = ['ok' => true, 'message' => 'Request status updated.'];
    } elseif ($action === 'user_status') {
        $status = (string) ($_POST['status'] ?? '');
        $admin = currentUser();
        if (!in_array($status, ['active', 'disabled'], true) || $id === (int) $admin['id']) {
            throw new InvalidArgumentException('Invalid member status.');
        }
        $pdo->prepare('UPDATE users SET status = :status WHERE id = :id AND role = "member"')->execute([':status' => $status, ':id' => $id]);
        $result = ['ok' => true, 'message' => 'Member status updated.'];
    } else {
        throw new InvalidArgumentException('Unknown admin action.');
    }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    $result = ['ok' => false, 'message' => $error instanceof InvalidArgumentException ? $error->getMessage() : 'Unable to save the change.'];
    error_log('Admin action: ' . $error->getMessage());
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($result);
