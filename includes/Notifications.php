<?php
declare(strict_types=1);

function updateRequestStatusWithNotification(PDO $pdo, int $requestId, string $status): bool
{
    $find = $pdo->prepare('SELECT user_id, subject, request_status FROM contact_request WHERE id = :id FOR UPDATE');
    $find->execute([':id' => $requestId]);
    $request = $find->fetch();
    if ($request === false || $request['request_status'] === $status) {
        return false;
    }

    $pdo->prepare('UPDATE contact_request SET request_status = :status WHERE id = :id')
        ->execute([':status' => $status, ':id' => $requestId]);

    if ($request['user_id'] === null || $status === 'Pending') {
        return true;
    }

    $messages = [
        'In Progress' => ['Yêu cầu đang được xử lý', 'Admin đang xem yêu cầu “%s” của bạn.'],
        'Resolved' => ['Yêu cầu đã được duyệt', 'Admin đã hoàn tất yêu cầu “%s” của bạn.'],
        'Rejected' => ['Yêu cầu đã bị từ chối', 'Admin không thể chấp nhận yêu cầu “%s” của bạn.'],
    ];
    if (!isset($messages[$status])) {
        return true;
    }

    [$title, $message] = $messages[$status];
    $insert = $pdo->prepare('INSERT INTO user_notification (user_id, type, title, message) VALUES (:user_id, "support_request", :title, :message)');
    $insert->execute([
        ':user_id' => (int) $request['user_id'],
        ':title' => $title,
        ':message' => sprintf($message, $request['subject']),
    ]);
    return true;
}
