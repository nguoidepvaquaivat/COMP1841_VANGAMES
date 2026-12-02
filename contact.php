<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireLogin();
require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/AppFunctions.php';
require __DIR__ . '/includes/MailService.php';
$error = '';
$saved = isset($_GET['sent']);
$form = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    foreach (array_keys($form) as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $messageLength = function_exists('mb_strlen') ? mb_strlen($form['message'], 'UTF-8') : strlen($form['message']);

    if ($form['name'] === '') {
        $error = 'Please enter your name.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($form['subject'] === '') {
        $error = 'Please enter a subject.';
    } elseif ($messageLength === 0 || $messageLength > 5000) {
        $error = 'Please enter a message of up to 5,000 characters.';
    } else {
        try {
            $insert = $pdo->prepare('INSERT INTO contact_request(user_id,name,email,subject,message,delivery_status,request_status) VALUES(:user_id,:name,:email,:subject,:message,"pending","Pending")');
            $insert->execute([':user_id' => $user['id']] + $form);
            $requestId = (int) $pdo->lastInsertId();
            try {
                sendContactMail(['id' => $requestId] + $form);
                $pdo->prepare('UPDATE contact_request SET delivery_status="accepted", sent_at=NOW() WHERE id=:id')->execute([':id' => $requestId]);
            } catch (Throwable $mailError) {
                $pdo->prepare('UPDATE contact_request SET delivery_status="failed" WHERE id=:id')->execute([':id' => $requestId]);
                error_log('Contact SMTP failed: ' . $mailError->getMessage());
            }
            header('Location: contact.php?sent=1', true, 303);
            exit;
        } catch (Throwable $e) {
            if (isset($requestId)) {
                $failed = $pdo->prepare('UPDATE contact_request SET delivery_status="failed" WHERE id=:id');
                $failed->execute([':id' => $requestId]);
            }
            error_log('Contact request failed: ' . $e->getMessage());
            $error = 'Unable to save your message right now. Please try again later.';
        }
    }
}
$title='Contact | VANGAMES';ob_start();require __DIR__.'/templates/contact.html.php';$output=ob_get_clean();require __DIR__.'/templates/layout.html.php';
