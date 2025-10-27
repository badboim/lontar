<?php
require_once __DIR__ . '/../core/Helpers.php';
require_once __DIR__ . '/../core/Auth.php';

/**
 * Fetch current user's notifications (for navbar bell)
 */
function notifications_get(PDO $pdo){
  requireLogin();
  $uid = user()['id'];

  $st = $pdo->prepare("SELECT id, message, link, is_read, created_at 
                       FROM notifications 
                       WHERE user_id=? 
                       ORDER BY created_at DESC 
                       LIMIT 10");
  $st->execute([$uid]);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  // Directly output partial without layout wrapper
include __DIR__ . '/../views/partials/navbar_notifications.php';
exit;

}

/**
 * For Kepala TU – list of operators with unprocessed docs
 */
function notifications_operator_summary(PDO $pdo){
  requireLogin(); requireRole([1]); // Kepala TU only

  $st = $pdo->query("
    SELECT 
      u.id, u.name, u.whatsapp_number,
      COUNT(d.id) AS new_docs
    FROM users u
    LEFT JOIN dispositions dis ON dis.assigned_to = u.id AND dis.level='operator'
    LEFT JOIN documents d ON d.id = dis.document_id
    WHERE u.role_id=4
      AND (d.status IN ('terdisposisi','menunggu_acc_atasan'))
    GROUP BY u.id, u.name, u.whatsapp_number
    ORDER BY u.name
  ");
  $ops = $st->fetchAll(PDO::FETCH_ASSOC);

  // Pre-fetch their documents for the message (limit 5)
  $getDocs = $pdo->prepare("
    SELECT agenda_no, 
           (SELECT title FROM subjects_lookup WHERE id=d.subject_id) AS perihal
    FROM documents d
    JOIN dispositions dis ON dis.document_id = d.id
    WHERE dis.assigned_to=? AND dis.level='operator'
      AND d.status IN ('terdisposisi','menunggu_acc_atasan')
    ORDER BY d.id DESC
    LIMIT 5
  ");

  foreach ($ops as &$op) {
    $getDocs->execute([$op['id']]);
    $op['docs'] = $getDocs->fetchAll(PDO::FETCH_ASSOC);
  }

  // Directly output partial without layout wrapper
include __DIR__ . '/../views/partials/navbar_whatsapp_ops.php';
exit;

}
