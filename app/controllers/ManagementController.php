<?php
require_once __DIR__ . '/../core/Helpers.php';
require_once __DIR__ . '/../core/Auth.php';

function management_approve(PDO $pdo){
  requireLogin(); requireRole([3]); // Management only
  if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(419); echo 'CSRF token mismatch'; return; }

  $uid      = user()['id'];
  $doc_id   = (int)($_POST['doc_id'] ?? 0);
  $note     = trim($_POST['instruction'] ?? '');
  $deadline = (int)($_POST['deadline'] ?? 0);
  if ($doc_id === 0){ echo 'Invalid doc_id'; return; }

  $pdo->beginTransaction();
  try {
    // Mark the management-level disposition of THIS user as in_progress
    $st = $pdo->prepare("
  UPDATE dispositions
  SET 
    status='in_progress',
    deadline_days = CASE WHEN :ddl>0 THEN :ddl ELSE deadline_days END,
    effective_deadline = CASE WHEN :ddl>0 THEN DATE_ADD(CURDATE(), INTERVAL :ddl DAY) ELSE effective_deadline END,
    updated_at = NOW(),
    decided_at = NOW()
  WHERE document_id=:doc_id AND assigned_to=:uid AND level='dekan'
");
$st->execute([
  ':ddl'     => $deadline,
  ':doc_id'  => $doc_id,
  ':uid'     => $uid
]);

    // Write approval log
    // First fetch disposition id (this user + doc + level dekan)
    $st = $pdo->prepare("SELECT id FROM dispositions WHERE document_id=? AND assigned_to=? AND level='dekan' LIMIT 1");
    $st->execute([$doc_id, $uid]);
    if ($disp = $st->fetch(PDO::FETCH_ASSOC)){
      $stLog = $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by) VALUES (?,?,?,?)");
      $stLog->execute([$disp['id'], 'approved', ($note !== '' ? $note : null), $uid]);
    }

    // Update overall document status (NOT menunggu_acc_atasan)
    $pdo->prepare("UPDATE documents SET status='dalam_proses' WHERE id=?")->execute([$doc_id]);

    $pdo->commit();
    redirect('dashboard'); // auto refresh UI
  } catch(Throwable $ex){
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($ex->getMessage());
  }
}

function management_reject(PDO $pdo){
  requireLogin(); requireRole([3]);
  if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(419); echo 'CSRF token mismatch'; return; }

  $uid    = user()['id'];
  $doc_id = (int)($_POST['doc_id'] ?? 0);
  $reason = trim($_POST['reason'] ?? '');
  if ($doc_id === 0){ echo 'Invalid doc_id'; return; }

  $pdo->beginTransaction();
  try {
    // Log rejection on the management-level disposition of THIS user
    $st = $pdo->prepare("SELECT id FROM dispositions WHERE document_id=? AND assigned_to=? AND level='dekan' LIMIT 1");
    $st->execute([$doc_id, $uid]);
    if ($disp = $st->fetch(PDO::FETCH_ASSOC)){
      $stLog = $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by) VALUES (?,?,?,?)");
      $stLog->execute([$disp['id'], 'rejected', ($reason !== '' ? $reason : null), $uid]);
    }

    // Return document to Kepala TU queue
    $pdo->prepare("UPDATE documents SET status='belum_disposisi' WHERE id=?")->execute([$doc_id]);

    // Optional: clear operator dispositions when rejected (so Kepala TU can start fresh)
    $pdo->prepare("DELETE FROM dispositions WHERE document_id=? AND level='operator'")->execute([$doc_id]);

    $pdo->commit();
    redirect('dashboard');
  } catch(Throwable $ex){
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($ex->getMessage());
  }
}
