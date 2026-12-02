<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Use the Delete button beside a review.'); }
requireCsrfToken();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($id === false) { http_response_code(400); exit('Invalid review.'); }
try { require __DIR__ . '/includes/DatabaseConnection.php'; $stmt=$pdo->prepare('DELETE FROM review WHERE id=:id AND user_id=:user_id'); $stmt->execute([':id'=>$id, ':user_id'=>$user['id']]); if ($stmt->rowCount() !== 1) { denyAccess('You can only delete your own review.'); } header('Location: reviews.php?deleted=1',true,303); exit; }
catch(PDOException $error){error_log('Delete review: '.$error->getMessage());http_response_code(503);exit('Unable to delete review.');}
