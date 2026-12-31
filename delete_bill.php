<?php
require_once __DIR__.'/includes/db.php';require_once __DIR__.'/includes/auth.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('bills.php');}verify_csrf();$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
$st=$pdo->prepare('DELETE FROM utility_bills WHERE id=? AND user_id=?');$st->execute([$id,(int)$_SESSION['user_id']]);
set_flash($st->rowCount()?'Utility bill deleted.':'Utility bill not found.',$st->rowCount()?'success':'error');redirect('bills.php');
