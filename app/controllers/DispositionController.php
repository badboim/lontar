<?php
require_once __DIR__ . '/../core/Helpers.php';
require_once __DIR__ . '/../core/Auth.php';

function dispositions_form(PDO $pdo, int $doc_id)
{
  requireLogin();
  $role = role_id();

  // Load document
  $st = $pdo->prepare("SELECT d.*, s.name AS pengirim, subj.title AS perihal
                       FROM documents d
                       LEFT JOIN senders s ON s.id=d.sender_id
                       LEFT JOIN subjects_lookup subj ON subj.id=d.subject_id
                       WHERE d.id=?");
  $st->execute([$doc_id]);
  $doc = $st->fetch(PDO::FETCH_ASSOC);
  if (!$doc) {
    http_response_code(404);
    echo 'Document not found';
    return;
  }

  // Load users
  $mgmtUsers = $pdo->query("SELECT id,name FROM users WHERE role_id=3 AND is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
  $opUsers   = $pdo->query("SELECT id,name FROM users WHERE role_id=4 AND is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

  // Existing dispositions for this document
  $st = $pdo->prepare("SELECT id, assigned_to, level, instruction_text
                       FROM dispositions WHERE document_id=?");
  $st->execute([$doc_id]);
  $current = $st->fetchAll(PDO::FETCH_ASSOC);

  $assignedMgmt = [];
  $instrMgmt = [];
  $assignedOps  = [];
  $instrOps  = [];

  foreach ($current as $c) {
    if ($c['level'] === 'dekan') { // these are “management users” assigned by Dekan
      $assignedMgmt[] = (int)$c['assigned_to'];
      $instrMgmt[(int)$c['assigned_to']] = $c['instruction_text'] ?? '';
    } elseif ($c['level'] === 'operator') {
      $assignedOps[] = (int)$c['assigned_to'];
      $instrOps[(int)$c['assigned_to']] = $c['instruction_text'] ?? '';
    }
  }

  render('dispositions/form', [
    'doc_id'       => $doc_id,
    'doc'          => $doc,
    'mgmt'         => $mgmtUsers,
    'ops'          => $opUsers,
    'assignedMgmt' => $assignedMgmt,
    'assignedOps'  => $assignedOps,
    'instrMgmt'    => $instrMgmt,
    'instrOps'     => $instrOps,
    'role'         => $role,
    'title'        => 'Disposisi'
  ]);
}

function dispositions_store(PDO $pdo)
{
  requireLogin();
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    return;
  }
  $doc_id      = (int)($_POST['doc_id'] ?? 0);
  $role        = role_id();
  $uid         = user()['id'] ?? 0;

  // Incoming form arrays
  $mgmtSel     = array_map('intval', $_POST['assigned_mgmt'] ?? []);
  $opsSel      = array_map('intval', $_POST['assigned_ops'] ?? []);
  $instrGlobal = trim($_POST['instruction'] ?? '');
  $instrMgmt   = $_POST['instruction_mgmt'] ?? [];
  $instrOps    = $_POST['instruction_ops'] ?? [];

  if ($doc_id === 0) {
    echo 'Invalid doc';
    return;
  }

  $pdo->beginTransaction();
  try {
    // If Dekan: full control (rewrite mgmt+ops)
    // If Management: only rewrite operator assignments (keep mgmt rows)
    if ($role === 2) {
      // wipe all, then reinsert
      $pdo->prepare("DELETE FROM dispositions WHERE document_id=?")->execute([$doc_id]);
    } elseif ($role === 3) {
      // wipe ONLY operator-level dispositions
      $pdo->prepare("DELETE FROM dispositions WHERE document_id=? AND level='operator'")->execute([$doc_id]);
      // ignore any submitted mgmt changes from form (we won't use $mgmtSel)
      $mgmtSel = [];
    } else {
      throw new Exception('Not allowed');
    }

    // Insert mgmt (Dekan only)
    if ($role === 2 && !empty($mgmtSel)) {
      $st = $pdo->prepare('INSERT INTO dispositions
        (document_id, assigned_by, assigned_to, level, type, instruction_text, status)
        VALUES (?,?,?,?,?,?,?)');
      $stLog = $pdo->prepare('INSERT INTO disposition_logs
        (disposition_id, action, note, created_by) VALUES (?,?,?,?)');

      foreach ($mgmtSel as $uid_to) {
        $instr = trim($instrMgmt[$uid_to] ?? $instrGlobal);
        $st->execute([$doc_id, $uid, $uid_to, 'dekan', 'disposisi', $instr, 'pending']);
        $dispId = $pdo->lastInsertId();
        $stLog->execute([$dispId, 'assigned', $instr !== '' ? $instr : null, $uid]);
      }
    }

    // Insert operators (Dekan or Management may add/edit)
    if (!empty($opsSel)) {
      $st = $pdo->prepare('INSERT INTO dispositions
        (document_id, assigned_by, assigned_to, level, type, instruction_text, status)
        VALUES (?,?,?,?,?,?,?)');
      $stLog = $pdo->prepare('INSERT INTO disposition_logs
        (disposition_id, action, note, created_by) VALUES (?,?,?,?)');

      foreach ($opsSel as $uid_to) {
        $instr = trim($instrOps[$uid_to] ?? $instrGlobal);
        // For operators, initial status = menunggu_acc_atasan (but the doc overall will not show that after mgmt approve)
        $st->execute([$doc_id, $uid, $uid_to, 'operator', 'disposisi', $instr, 'menunggu_acc_atasan']);
        $dispId = $pdo->lastInsertId();
        $stLog->execute([$dispId, 'assigned', $instr !== '' ? $instr : null, $uid]);
      }
    }

    // Ensure document is marked at least as "terdisposisi" after setting dispositions
    $pdo->prepare('UPDATE documents SET status="terdisposisi" WHERE id=?')->execute([$doc_id]);

    $pdo->commit();
    // --- Notification trigger: only for operator assignments ---
    if (!empty($ops)) {
      $notif = $pdo->prepare("
    INSERT INTO notifications (user_id, type, message, link, is_read, created_at)
    VALUES (:uid, 'new_doc', :msg, :url, 0, NOW())
  ");

      foreach ($ops as $uid_to) {
        // Get assigned docs summary (agenda + perihal)
        $docinfo = $pdo->prepare("SELECT agenda_no, id, (SELECT title FROM subjects_lookup WHERE id=d.subject_id) AS perihal FROM documents d WHERE id=?");
        $docinfo->execute([$doc_id]);
        $d = $docinfo->fetch(PDO::FETCH_ASSOC);
        $msg = "Dokumen baru diterima: " . $d['agenda_no'] . " – " . $d['perihal'];
        $url = "/lontar/public/?r=dashboard&doc_id=" . $doc_id;
        $notif->execute([':uid' => $uid_to, ':msg' => $msg, ':url' => $url]);
      }
    }
    // --- Create notification(s) for newly assigned users ---
    if (!empty($_POST['assigned_to'])) {
      $notif = $pdo->prepare("
    INSERT INTO notifications (user_id, type, message, link, is_read, created_at)
    VALUES (:uid, 'new_doc', :msg, :url, 0, NOW())
  ");
      $docInfo = $pdo->prepare("
    SELECT agenda_no, (SELECT title FROM subjects_lookup WHERE id=d.subject_id) AS perihal 
    FROM documents d WHERE id=?
  ");
      $docInfo->execute([$doc_id]);
      $doc = $docInfo->fetch(PDO::FETCH_ASSOC);
      $msg = 'Dokumen baru diterima: ' . $doc['agenda_no'] . ' – ' . $doc['perihal'];
      $url = '/lontar/public/?r=dispositions/view&doc_id=' . $doc_id;

      foreach ($_POST['assigned_to'] as $uid_to) {
        $notif->execute([':uid' => $uid_to, ':msg' => $msg, ':url' => $url]);
      }
    }

    redirect('dashboard'); // auto refresh view
  } catch (Throwable $ex) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($ex->getMessage());
  }
}

function dispositions_view(PDO $pdo, int $doc_id)
{
  requireLogin();

  $st = $pdo->prepare("
    SELECT d.*, s.name AS pengirim, subj.title AS perihal
    FROM documents d
    LEFT JOIN senders s ON d.sender_id = s.id
    LEFT JOIN subjects_lookup subj ON subj.id = d.subject_id
    WHERE d.id = ?
  ");
  $st->execute([$doc_id]);
  $doc = $st->fetch(PDO::FETCH_ASSOC);

  if (!$doc) {
    http_response_code(404);
    echo 'Dokumen tidak ditemukan';
    return;
  }

  // Get all dispositions + logs
  $q = $pdo->prepare("
    SELECT dis.id, dis.assigned_to, u.name AS penerima, dis.level, dis.instruction_text, dis.status, dis.updated_at
    FROM dispositions dis
    LEFT JOIN users u ON u.id = dis.assigned_to
    WHERE dis.document_id = ?
    ORDER BY dis.level, u.name
  ");
  $q->execute([$doc_id]);
  $disps = $q->fetchAll(PDO::FETCH_ASSOC);

  $logQ = $pdo->prepare("
    SELECT dl.*, u.name AS actor
    FROM disposition_logs dl
    LEFT JOIN users u ON u.id = dl.created_by
    WHERE dl.disposition_id IN (SELECT id FROM dispositions WHERE document_id = ?)
    ORDER BY dl.created_at DESC
  ");
  $logQ->execute([$doc_id]);
  $logs = $logQ->fetchAll(PDO::FETCH_ASSOC);

  render('dispositions/view', [
    'title' => 'Detail Disposisi',
    'doc'   => $doc,
    'disps' => $disps,
    'logs'  => $logs
  ]);
}
