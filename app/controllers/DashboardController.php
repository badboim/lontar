<?php
function dashboard_index(PDO $pdo){
    $u    = user();
    $role = role_id();

    // Collect filters from query string
    $filters = [
        'status'   => $_GET['status']   ?? '',
        'priority' => $_GET['priority'] ?? '',
        'quick'    => $_GET['quick']    ?? ''
    ];

    // Build generic WHERE for documents table (used by several roles)
    $where  = [];
    $params = [];

    if (!empty($filters['status'])) {
        $where[] = "d.status = :status";
        $params[':status'] = $filters['status'];
    }
    if (!empty($filters['priority'])) {
        $where[] = "p.name = :priority";
        $params[':priority'] = $filters['priority'];
    }
    if (!empty($filters['quick'])) {
        if ($filters['quick'] === 'pending') {
            $where[] = "d.status IN ('belum_disposisi','menunggu_acc_atasan','terdisposisi')";
        } elseif ($filters['quick'] === 'completed') {
            $where[] = "d.status IN ('selesai','arsip')";
        }
    }

    $whereSql = $where ? "WHERE ".implode(" AND ", $where) : "";

    // Base select used by several roles
    $baseSelect = "
        d.id, d.agenda_no, d.received_date, d.status, d.pdf_file,
        s.name AS pengirim,
        subj.title AS perihal,
        p.name AS priority
        FROM documents d
        LEFT JOIN senders         s    ON d.sender_id  = s.id
        LEFT JOIN subjects_lookup subj ON d.subject_id = subj.id
        LEFT JOIN priorities      p    ON d.priority_id= p.id
    ";

    // Kepala TU
    if ($role === 1) {
        $sql = "SELECT $baseSelect $whereSql ORDER BY d.id DESC LIMIT 20";
        $st  = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        render('dashboard/index', [
            'title'    => 'Dashboard — Kepala TU',
            'subtitle' => 'Incoming Documents',
            'rows'     => $rows,
            'filters'  => $filters,
        ]);
        return;
    }

    // Dekan
    if ($role === 2) {
        $sql = "SELECT $baseSelect $whereSql ORDER BY d.id DESC LIMIT 20";
        $st  = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        // Dekan can revise operator assignment anytime
        foreach ($rows as &$r) { $r['can_edit'] = true; }

        render('dashboard/index', [
            'title'    => 'Dashboard — Dekan',
            'subtitle' => 'Docs awaiting disposition',
            'rows'     => $rows,
            'filters'  => $filters,
        ]);
        return;
    }

    // Management (assigned by Dekan) — show with decision state
if ($role === 3) {
  $sql = "
    SELECT 
      d.id, d.agenda_no, d.received_date, d.status AS status, d.pdf_file,
      s.name AS pengirim,
      subj.title AS perihal,
      p.name AS priority,
      x.status AS disp_status,
      /* derive decision from latest logs of this disposition */
      CASE 
        WHEN EXISTS (
          SELECT 1 FROM disposition_logs dl 
          WHERE dl.disposition_id = x.id AND dl.action='approved'
        ) 
        THEN 'approved'
        WHEN EXISTS (
          SELECT 1 FROM disposition_logs dl
          WHERE dl.disposition_id = x.id AND dl.action='rejected'
        )
        THEN 'rejected'
        ELSE NULL
      END AS decision
    FROM dispositions x
    JOIN documents d               ON d.id = x.document_id
    LEFT JOIN senders s            ON d.sender_id = s.id
    LEFT JOIN subjects_lookup subj ON d.subject_id = subj.id
    LEFT JOIN priorities p         ON d.priority_id = p.id
    WHERE x.assigned_to = :uid
      AND x.level       = 'dekan'
  ";
  if ($where) {
    $sql .= " AND " . implode(' AND ', $where);
  }
  $sql .= " ORDER BY d.id DESC LIMIT 20";

  $st = $pdo->prepare($sql);
  $st->execute(array_merge($params, [':uid' => $u['id']]));
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  render('dashboard/index', [
    'title'    => 'Dashboard — Manajemen',
    'subtitle' => 'Assigned by Dekan',
    'rows'     => $rows,
    'filters'  => $filters,
  ]);
  return;
}


    // Operator — show docs assigned, mgmt approval flag, amprahan list, and upload-complete flag
if ($role === 4) {
  $sql = "
    SELECT 
      d.id, d.agenda_no, d.received_date, d.status AS status, d.pdf_file,
      s.name AS pengirim,
      subj.title AS perihal,
      p.name AS priority,
      COALESCE(os.status, 'Pending') AS op_status,
      /* management approval exists? */
      EXISTS(
        SELECT 1 FROM dispositions md
        WHERE md.document_id=d.id AND md.level='dekan'
          AND EXISTS (SELECT 1 FROM disposition_logs dl WHERE dl.disposition_id=md.id AND dl.action='approved')
      ) AS mgmt_approved,
      /* all amprahan uploaded or none exist? */
      CASE 
        WHEN NOT EXISTS (SELECT 1 FROM amprahan a WHERE a.document_id=d.id AND a.is_canceled=0) THEN 1
        WHEN EXISTS (
          SELECT 1 FROM amprahan a 
          WHERE a.document_id=d.id AND a.is_canceled=0 AND (a.file_path IS NULL OR a.file_path='')
        ) THEN 0
        ELSE 1
      END AS all_amprahan_uploaded
    FROM dispositions x
    JOIN documents d               ON d.id = x.document_id
    LEFT JOIN operator_status os   ON os.document_id = d.id AND os.operator_user_id = :uid
    LEFT JOIN senders s            ON d.sender_id = s.id
    LEFT JOIN subjects_lookup subj ON d.subject_id = subj.id
    LEFT JOIN priorities p         ON d.priority_id = p.id
    WHERE x.assigned_to = :uid
      AND x.level       = 'operator'
  ";
  if ($where) {
    $sql .= " AND " . implode(' AND ', $where);
  }
  $sql .= " ORDER BY d.id DESC LIMIT 20";

  $st = $pdo->prepare($sql);
  $st->execute(array_merge($params, [':uid' => $u['id']]));
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  // attach amprahan list to each row
  $getAmp = $pdo->prepare("SELECT id, nomor_full, is_canceled, file_path FROM amprahan WHERE document_id=? ORDER BY id ASC");
  foreach ($rows as &$row){
    $getAmp->execute([$row['id']]);
    $row['amp'] = $getAmp->fetchAll(PDO::FETCH_ASSOC);
  }

  render('dashboard/index', [
    'title'    => 'Dashboard — Operator',
    'subtitle' => 'Your assigned documents',
    'rows'     => $rows,
    'filters'  => $filters,
  ]);
  return;
}


    // Fallback
    render('dashboard/index', [
        'title'   => 'Dashboard',
        'rows'    => [],
        'filters' => $filters
    ]);
}
