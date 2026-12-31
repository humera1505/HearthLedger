<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('subscriptions.php');}
verify_csrf();
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare('DELETE FROM subscriptions WHERE id=? AND user_id=?');
$stmt->execute([$id,(int)$_SESSION['user_id']]);
set_flash($stmt->rowCount() ? 'Subscription deleted.' : 'Subscription not found.', $stmt->rowCount() ? 'success' : 'error');
redirect('subscriptions.php');
