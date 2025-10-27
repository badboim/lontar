<?php
require_once __DIR__ . '/../core/Helpers.php';
require_once __DIR__ . '/../core/Auth.php';

/**
 * Operator updates their status:
 * - action = selesai -> requires 'note'; archives doc
 * - action = start_amprah is handled by /generate_amprahan
 */
function operator_update_status(PDO $pdo)
{
  requireLogin();
  requireRole([4]);
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    return;
  }

  $uid    = user()['id'];
  $doc_id = (int)($_POST['doc_id'] ?? 0);
  $action = trim($_POST['action'] ?? '');
  $note   = trim($_POST['note'] ?? '');

  if ($doc_id <= 0) {
    echo 'Invalid document';
    return;
  }

  // Guard: management must have approved before any operator action
  $approved = _operator_has_mgmt_approval($pdo, $doc_id);
  if (!$approved) {
    echo 'Management belum approve';
    return;
  }

  if ($action === 'selesai') {
    if ($note === '') {
      echo 'Mohon isi deskripsi pekerjaan (note)';
      return;
    }

    $pdo->beginTransaction();
    try {
      // Upsert operator_status -> Selesai
      _upsert_operator_status($pdo, $doc_id, $uid, 'Selesai');

      // Log operator update
      $dl = $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by, created_at)
                           VALUES (
                             (SELECT id FROM dispositions WHERE document_id=? AND level='operator' AND assigned_to=? LIMIT 1),
                             'operator_update', ?, ?, NOW()
                           )");
      $dl->execute([$doc_id, $uid, 'Selesai: ' . $note, $uid]);

      // Mark document completed and archive immediately
      $pdo->prepare("UPDATE documents SET status='arsip', completed_at=NOW() WHERE id=?")->execute([$doc_id]);

      $pdo->commit();
      redirect('dashboard');
    } catch (Throwable $e) {
      $pdo->rollBack();
      http_response_code(500);
      echo 'Error: ' . e($e->getMessage());
    }
    return;
  }

  echo 'Unknown action';
}

/**
 * Generate amprahan numbers (1..N) for a document
 * Inputs: doc_id, kode_surat, qty
 * Uses operator's department code and current y/m
 */
function operator_generate_amprahan(PDO $pdo)
{
  requireLogin();
  requireRole([4]);
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    return;
  }

  $uid       = user()['id'];
  $doc_id    = (int)($_POST['doc_id'] ?? 0);
  $kodeSurat = trim($_POST['kode_surat'] ?? '');
  $qty       = max(1, (int)($_POST['qty'] ?? 1));
  if ($doc_id <= 0 || $kodeSurat === '') {
    echo 'Invalid input';
    return;
  }

  // management approval required
  if (!_operator_has_mgmt_approval($pdo, $doc_id)) {
    echo 'Management belum approve';
    return;
  }

  // resolve operator's department code
  $dept = _get_operator_department_code($pdo, $uid);
  if (!$dept) {
    echo 'Kode bagian operator tidak ditemukan';
    return;
  }

  $y = (int)date('Y');
  $m = (int)date('n');

  $pdo->beginTransaction();
  try {
    $insert = $pdo->prepare("INSERT INTO amprahan
      (document_id, operator_user_id, nomor_serial, nomor_full, bagian_code, kode_surat, year, month, is_canceled, file_path, created_at)
      VALUES (?,?,?,?,?,?,?,?,0,NULL,NOW())");

    // call stored procedure for each number
    for ($i = 0; $i < $qty; $i++) {
      // Example SP: CALL sp_generate_amprahan_no(:bagian,:kode,:yy,:mm,@serial,@nomor);
      $call = $pdo->prepare("CALL sp_generate_amprahan_no(?,?,?, ?, @ser, @nom)");
      $call->execute([$dept, $kodeSurat, $y, $m]);
      $row  = $pdo->query("SELECT @ser AS serial, @nom AS nomor")->fetch(PDO::FETCH_ASSOC);

      $insert->execute([$doc_id, $uid, $row['serial'], $row['nomor'], $dept, $kodeSurat, $y, $m]);

      // log
      $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by, created_at)
        VALUES (
          (SELECT id FROM dispositions WHERE document_id=? AND level='operator' AND assigned_to=? LIMIT 1),
          'amprahan_generated', ?, ?, NOW()
        )")->execute([$doc_id, $uid, $row['nomor'], $uid]);
    }

    // document now in progress
    $pdo->prepare("UPDATE documents SET status='sedang_dikerjakan' WHERE id=?")->execute([$doc_id]);

    $pdo->commit();
    // Return updated amprahan table HTML (AJAX)
    $getAmp = $pdo->prepare("SELECT id, nomor_full, is_canceled, file_path FROM amprahan WHERE document_id=? ORDER BY id ASC");
    $getAmp->execute([$doc_id]);
    $rows = $getAmp->fetchAll(PDO::FETCH_ASSOC);
    ob_start();
    $r = ['amp' => $rows]; // mimic structure expected by partial
    include __DIR__ . '/../views/partials/amprah_table.php';
    echo ob_get_clean();
    exit;
  } catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($e->getMessage());
  }
}

/**
 * Upload file for a specific amprahan row
 * Inputs: amprahan_id, file (pdf)
 * Moves to /uploads/keluar/{nomor_full}.pdf
 */
function operator_upload_amprahan(PDO $pdo)
{
  requireLogin();
  requireRole([4]);

  $amp_id = (int)($_POST['amp_id'] ?? 0);
  if ($amp_id <= 0 || empty($_FILES['file']['tmp_name'])) {
    echo 'Invalid upload';
    return;
  }

  // fetch amprahan
  $st = $pdo->prepare("SELECT a.*, d.id AS doc_id FROM amprahan a JOIN documents d ON d.id=a.document_id WHERE a.id=?");
  $st->execute([$amp_id]);
  $a = $st->fetch(PDO::FETCH_ASSOC);
  if (!$a) {
    echo 'Amprahan tidak ditemukan';
    return;
  }
  if ((int)$a['is_canceled'] === 1) {
    echo 'Nomor dibatalkan';
    return;
  }

  // move file
  $dir = __DIR__ . '/../../uploads/keluar';
  if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
  }
  // replace any / or \ with _ to avoid folder nesting
  $safeName = preg_replace('~[\\\\/]+~', '_', $a['nomor_full']);
  $safeName = preg_replace('~[^A-Za-z0-9._-]+~', '-', $safeName) . '.pdf';
  $dst = $dir . '/' . $safeName;


  if (!move_uploaded_file($_FILES['file']['tmp_name'], $dst)) {
    echo 'Gagal mengunggah file';
    return;
  }

  // store relative path
  $rel = 'keluar/' . $safeName;

  $pdo->beginTransaction();
  try {
    $pdo->prepare("UPDATE amprahan SET file_path=?, is_canceled=0 WHERE id=?")->execute([$rel, $amp_id]);

    // log
    $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by, created_at)
      VALUES (
        (SELECT id FROM dispositions WHERE document_id=? AND level='operator' AND assigned_to=? LIMIT 1),
        'amprahan_uploaded', ?, ?, NOW()
      )")->execute([$a['doc_id'], user()['id'], $a['nomor_full'], user()['id']]);

    $pdo->commit();
    redirect('dashboard');
  } catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($e->getMessage());
  }
}

/**
 * Cancel a generated nomor (flag only)
 */
function operator_cancel_amprahan(PDO $pdo)
{
  requireLogin();
  requireRole([4]);
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    return;
  }

  $amp_id = (int)($_POST['amp_id'] ?? 0);
  if ($amp_id <= 0) {
    echo 'Invalid';
    return;
  }

  $pdo->beginTransaction();
  try {
    // get doc_id + nomor for logging
    $st = $pdo->prepare("SELECT document_id, nomor_full FROM amprahan WHERE id=?");
    $st->execute([$amp_id]);
    $a = $st->fetch(PDO::FETCH_ASSOC);

    $pdo->prepare("UPDATE amprahan SET is_canceled=1 WHERE id=?")->execute([$amp_id]);

    $pdo->prepare("INSERT INTO disposition_logs (disposition_id, action, note, created_by, created_at)
      VALUES (
        (SELECT id FROM dispositions WHERE document_id=? AND level='operator' AND assigned_to=? LIMIT 1),
        'amprahan_canceled', ?, ?, NOW()
      )")->execute([$a['document_id'], user()['id'], $a['nomor_full'], user()['id']]);

    $pdo->commit();
    redirect('dashboard');
  } catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error: ' . e($e->getMessage());
  }
}

/* ---------- helpers ---------- */

function _upsert_operator_status(PDO $pdo, int $doc_id, int $uid, string $status)
{
  // normalize
  $status = in_array($status, ['Pending', 'Dalam Proses', 'Selesai']) ? $status : 'Pending';
  $sql = "INSERT INTO operator_status (document_id, operator_user_id, status, updated_at)
          VALUES (:d,:u,:s,NOW())
          ON DUPLICATE KEY UPDATE status=VALUES(status), updated_at=NOW()";
  $pdo->prepare($sql)->execute([':d' => $doc_id, ':u' => $uid, ':s' => $status]);
}

function _get_operator_department_code(PDO $pdo, int $uid)
{
  // assumes users table links to departments with code column
  $q = $pdo->prepare("SELECT d.code FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.id=?");
  $q->execute([$uid]);
  $row = $q->fetch(PDO::FETCH_ASSOC);
  return $row['code'] ?? null;
}

function _operator_has_mgmt_approval(PDO $pdo, int $doc_id)
{
  // any management disposition for this doc has an 'approved' log
  $sql = "SELECT EXISTS(
            SELECT 1
            FROM dispositions md
            WHERE md.document_id = :doc
              AND md.level='dekan'
              AND EXISTS (
                SELECT 1 FROM disposition_logs dl
                WHERE dl.disposition_id = md.id AND dl.action='approved'
              )
          ) AS ok";
  $st = $pdo->prepare($sql);
  $st->execute([':doc' => $doc_id]);
  return (bool)($st->fetchColumn());
}

function operator_refresh_amprahan(PDO $pdo){
  requireLogin(); requireRole([4]);

  $doc_id = (int)($_GET['doc_id'] ?? 0);
  if ($doc_id <= 0) { echo 'Invalid document'; return; }

  $getAmp = $pdo->prepare("SELECT id, nomor_full, is_canceled, file_path 
                           FROM amprahan 
                           WHERE document_id=? 
                           ORDER BY id ASC");
  $getAmp->execute([$doc_id]);
  $rows = $getAmp->fetchAll(PDO::FETCH_ASSOC);

  $r = ['amp' => $rows]; // mimic structure
  ob_start();
  include __DIR__ . '/../views/partials/amprah_table.php';
  echo ob_get_clean();
  exit;
}
