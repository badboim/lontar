<?php

function documents_create_form(PDO $pdo)
{
  // load lookups
  $senders  = $pdo->query('SELECT id,name FROM senders ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
  $subjects = $pdo->query('SELECT id,title FROM subjects_lookup ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
  render('documents/create', [
    'title' => 'New Incoming Document',
    'senders' => $senders,
    'subjects' => $subjects
  ]);
}

function documents_store(PDO $pdo)
{
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    exit;
  }

  $priority_id   = (int)($_POST['priority_id'] ?? 1);
  $doc_date      = $_POST['doc_date'] ?? date('Y-m-d');
  $received_date = $_POST['received_date'] ?? date('Y-m-d');
  $doc_no        = trim($_POST['doc_no'] ?? '') ?: null;

  // Sender
  $sender_id   = (int)($_POST['sender_id'] ?? 0);
  $sender_new  = trim($_POST['sender_new'] ?? '');

  if ($sender_id === 0 && $sender_new !== '') {
    $st = $pdo->prepare('SELECT id FROM senders WHERE name = ? LIMIT 1');
    $st->execute([$sender_new]);
    $existing = $st->fetchColumn();

    if ($existing) {
      $sender_id = (int)$existing;
    } else {
      $st = $pdo->prepare('INSERT INTO senders(name) VALUES (?)');
      $st->execute([$sender_new]);
      $sender_id = (int)$pdo->lastInsertId();
    }
  }

  // Subject
  $subject_id  = (int)($_POST['subject_id'] ?? 0);
  $subject_new = trim($_POST['subject_new'] ?? '');

  if ($subject_id === 0 && $subject_new !== '') {
    $st = $pdo->prepare('SELECT id FROM subjects_lookup WHERE title = ? LIMIT 1');
    $st->execute([$subject_new]);
    $existing = $st->fetchColumn();

    if ($existing) {
      $subject_id = (int)$existing;
    } else {
      $st = $pdo->prepare('INSERT INTO subjects_lookup(title) VALUES (?)');
      $st->execute([$subject_new]);
      $subject_id = (int)$pdo->lastInsertId();
    }
  }


  $pdo->beginTransaction();
  try {
    $year = (int)date('Y');

    // ensure counter row
    $st = $pdo->prepare('INSERT INTO agenda_counters(`year`, last_number)
                         VALUES (?,0)
                         ON DUPLICATE KEY UPDATE last_number=last_number');
    $st->execute([$year]);

    // atomically increment and fetch
    $st = $pdo->prepare('UPDATE agenda_counters
                         SET last_number = LAST_INSERT_ID(last_number + 1)
                         WHERE `year` = ?');
    $st->execute([$year]);
    $seq = (int)$pdo->lastInsertId();
    $agenda_no = $year . '-' . str_pad((string)$seq, 6, '0', STR_PAD_LEFT);

    // Insert new document
    $st = $pdo->prepare('INSERT INTO documents(
      agenda_no, agenda_year, agenda_seq, priority_id,
      doc_date, received_date, doc_no, sender_id, subject_id, created_by
    ) VALUES(?,?,?,?,?,?,?,?,?,?)');

    $st->execute([
      $agenda_no,
      $year,
      $seq,
      $priority_id,
      $doc_date,
      $received_date,
      $doc_no,
      $sender_id,
      $subject_id,
      user()['id']
    ]);

    $doc_id = (int)$pdo->lastInsertId();

    // ✅ Handle PDF upload (AFTER we know $doc_id)
    if (!empty($_FILES['pdf_file']['name'])) {
      $file = $_FILES['pdf_file'];

      if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf' && $file['size'] <= 20 * 1024 * 1024) {
          // Decide subject title for filename
          if ($subject_new) {
            $subjectTitle = $subject_new;
          } else {
            $st = $pdo->prepare("SELECT title FROM subjects_lookup WHERE id=?");
            $st->execute([$subject_id]);
            $subjectTitle = $st->fetchColumn() ?: 'NoSubject';
          }

          $safeSubject = preg_replace('/[^A-Za-z0-9_\-]/', '_', $subjectTitle);
          $filename = $agenda_no . '_' . $safeSubject . '.pdf';

          $target   = __DIR__ . '/../../uploads/' . $filename;

          if (move_uploaded_file($file['tmp_name'], $target)) {
            $st = $pdo->prepare("UPDATE documents SET pdf_file=? WHERE id=?");
            $st->execute([$filename, $doc_id]);
          }
        }
      }
    }


    // add NEW tag
    $st = $pdo->prepare('INSERT INTO document_tags(document_id, tag_id, added_by)
                         SELECT ?, t.id, ? FROM tags t WHERE t.name = "NEW" LIMIT 1');
    $st->execute([$doc_id, user()['id']]);

    $pdo->commit();
    redirect('documents/list');
  } catch (Throwable $ex) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($ex->getMessage());
  }
}


function documents_list(PDO $pdo)
{
  $sql = "
  SELECT 
    d.id,
    d.agenda_no,
    s.name AS sender,
    subj.title AS subject,
    p.name AS priority,
    d.doc_date,
    d.received_date,
    d.status,
    d.pdf_file,

    /* 🟦 Operator progress */
    COALESCE(os.status, '') AS op_status,

    /* 🟩 Management approval flag */
    EXISTS(
      SELECT 1
      FROM dispositions md
      WHERE md.document_id = d.id
        AND md.level = 'dekan'
        AND EXISTS (
          SELECT 1
          FROM disposition_logs dl
          WHERE dl.disposition_id = md.id
            AND dl.action = 'approved'
        )
    ) AS mgmt_approved

  FROM documents d
  LEFT JOIN senders s ON d.sender_id = s.id
  LEFT JOIN subjects_lookup subj ON d.subject_id = subj.id
  LEFT JOIN priorities p ON d.priority_id = p.id

  /* link to operator progress table */
  LEFT JOIN operator_status os ON os.document_id = d.id

  ORDER BY d.id DESC
";

  $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  render('documents/list', ['title' => 'Documents', 'rows' => $rows]);
}
