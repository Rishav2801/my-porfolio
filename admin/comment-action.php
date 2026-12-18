<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/comments.php');
verify_csrf();
$id=(int)($_POST['id']??0); $action=(string)($_POST['action']??'');
try {
    $pdo=db();
    if ($action==='delete') { $stmt=$pdo->prepare('DELETE FROM comments WHERE id=:id'); $stmt->execute(['id'=>$id]); flash('success','Comment deleted permanently.'); }
    elseif (in_array($action,['approve','reject'],true)) { $status=$action==='approve'?'approved':'rejected'; $stmt=$pdo->prepare('UPDATE comments SET status=:status,approved_at=:approved_at WHERE id=:id'); $stmt->execute(['status'=>$status,'approved_at'=>$status==='approved'?date('Y-m-d H:i:s'):null,'id'=>$id]); flash('success','Comment status changed to '.$status.'.'); }
    else flash('error','Unknown comment action.');
} catch (Throwable $exception) { flash('error',$exception->getMessage()); }
redirect('admin/comments.php');
