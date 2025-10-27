<div class="card bg-dark text-light p-4">
  <h4 class="mb-4 border-bottom pb-2">Detail Dokumen</h4>

  <div class="row small mb-3">
    <div class="col-md-6">
      <p><strong>Agenda:</strong> <?= e($doc['agenda_no']) ?></p>
      <p><strong>Tanggal Dokumen:</strong> <?= !empty($doc['doc_date']) ? e($doc['doc_date']) : '-' ?></p>
      <p><strong>Tanggal Diterima:</strong> <?= !empty($doc['received_date']) ? e($doc['received_date']) : '-' ?></p>
    </div>
    <div class="col-md-6">
      <p><strong>Pengirim:</strong> <?= e($doc['pengirim'] ?? '(Tidak diketahui)') ?></p>
      <p><strong>Perihal:</strong> <?= e($doc['perihal'] ?? '(Tanpa judul)') ?></p>
      <p><strong>Status Dokumen:</strong>
        <span class="badge <?= status_badge_class($doc['status'] ?? 'belum_disposisi') ?>">
          <?= ucfirst(str_replace('_', ' ', $doc['status'] ?? 'belum_disposisi')) ?>
        </span>
      </p>
    </div>
  </div>
</div>

<div class="card bg-dark text-light mt-4 p-4">
  <h4 class="mb-3 border-bottom pb-2">Disposisi Dokumen</h4>

  <?php if (empty($disps)): ?>
    <div class="alert alert-secondary mb-0">Belum ada disposisi untuk dokumen ini.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-dark table-sm align-middle mb-0">
        <thead>
          <tr>
            <th style="width:5%">#</th>
            <th>Penerima</th>
            <th>Level</th>
            <th>Instruksi</th>
            <th>Status</th>
            <th>Diperbarui</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($disps as $i => $d): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e($d['penerima']) ?></td>
              <td><span class="text-info"><?= ucfirst($d['level']) ?></span></td>
              <td><?= e($d['instruction_text'] ?: '-') ?></td>
              <td>
                <span class="badge <?= status_badge_class($d['status']) ?>">
                  <?= ucfirst(str_replace('_', ' ', $d['status'])) ?>
                </span>
              </td>
              <td><?= !empty($d['updated_at']) ? date('d-m-Y H:i', strtotime($d['updated_at'])) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card bg-dark text-light mt-4 p-4">
  <h4 class="mb-3 border-bottom pb-2">Riwayat Aksi</h4>

  <?php if (empty($logs)): ?>
    <div class="alert alert-secondary mb-0">Belum ada riwayat untuk dokumen ini.</div>
  <?php else: ?>
    <ul class="timeline list-unstyled small ps-2 mb-0">
      <?php foreach ($logs as $l): ?>
        <li class="mb-3 border-start border-info ps-3">
          <div><strong><?= e($l['actor']) ?></strong>
            <span class="text-muted">— <?= ucfirst($l['action']) ?></span>
          </div>
          <?php if (!empty($l['note'])): ?>
            <div class="fst-italic"><?= e($l['note']) ?></div>
          <?php endif; ?>
          <div class="text-muted"><?= date('d-m-Y H:i', strtotime($l['created_at'])) ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php
  // show uploaded amprahan docs if document is completed or archived
  if (in_array(strtolower($doc['status']), ['selesai', 'arsip'])):
    $q = $pdo->prepare("SELECT nomor_full, file_path, is_canceled FROM amprahan WHERE document_id=? ORDER BY id ASC");
    $q->execute([$doc['id']]);
    $amps = $q->fetchAll(PDO::FETCH_ASSOC);
    if ($amps):
  ?>
      <hr>
      <h5 class="mb-2">Dokumen Keluar (Hasil Operator)</h5>
      <div class="table-responsive small">
        <table class="table table-dark table-sm">
          <thead>
            <tr>
              <th>#</th>
              <th>Nomor Dokumen</th>
              <th>Status</th>
              <th>File</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($amps as $i => $a): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($a['nomor_full']) ?></td>
                <td>
                  <?php if ($a['is_canceled']): ?>
                    <span class="badge bg-secondary">Dibatalkan</span>
                  <?php elseif (!empty($a['file_path'])): ?>
                    <span class="badge bg-success">Tersedia</span>
                  <?php else: ?>
                    <span class="badge bg-warning text-dark">Belum Upload</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($a['file_path'])): ?>
                    <a href="/lontar/uploads/<?= e($a['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                      Lihat PDF
                    </a>
                  <?php else: ?> —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
  <?php endif;
  endif; ?>


  <div class="mt-3 text-end">
    <a href="/lontar/public/?r=dashboard" class="btn btn-outline-secondary">Kembali</a>
  </div>
</div>

<style>
  .timeline li::before {
    content: "●";
    color: #0dcaf0;
    position: absolute;
    margin-left: -12px;
    margin-top: 1px;
  }
</style>