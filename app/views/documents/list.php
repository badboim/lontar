<table class="table table-dark table-striped align-middle">
  <thead>
    <tr>
      <th>ID</th>
      <th>Agenda</th>
      <th>Sender</th>
      <th>Subject</th>
      <th>Priority</th>
      <th>Doc Date</th>
      <th>Received</th>
      <th>Progress</th> <!-- 🆕 New column -->
      <th>Current Location</th> <!-- 🆕 New column -->
      <th>File</th>
    </tr>
  </thead>

  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id']) ?></td>
        <td><?= e($r['agenda_no']) ?></td>
        <td><?= e($r['sender']) ?></td>
        <td><?= e($r['subject']) ?></td>
        <td><?= ucfirst(e($r['priority'])) ?></td>
        <td><?= e($r['doc_date']) ?></td>
        <td><?= e($r['received_date']) ?></td>

        <!-- 🟦 Progress -->
        <td>
          <?php
            $op_status = $r['op_status'] ?? null;
            if (empty($op_status)) {
              echo '<span class="badge bg-secondary">Belum Diproses</span>';
            } elseif (strtolower($op_status) === 'pending') {
              echo '<span class="badge bg-warning text-dark">Menunggu</span>';
            } elseif (strtolower($op_status) === 'dalam proses') {
              echo '<span class="badge bg-info text-dark">Dalam Proses</span>';
            } elseif (strtolower($op_status) === 'selesai') {
              echo '<span class="badge bg-success">Selesai</span>';
            } else {
              echo '<span class="badge bg-secondary">'.e($op_status).'</span>';
            }
          ?>
        </td>

        <!-- 🟩 Current Location -->
        <td>
          <?php
            $status = strtolower($r['status'] ?? '');
            if (in_array($status, ['arsip', 'selesai'])) {
              echo 'Arsip';
            } elseif (!empty($r['mgmt_approved'])) {
              echo 'Operator';
            } elseif ($status === 'terdisposisi') {
              echo 'Manajemen';
            } elseif ($status === 'belum_disposisi') {
              echo 'Kepala TU';
            } else {
              echo 'Dekan';
            }
          ?>
        </td>

        <!-- 📎 File -->
        <td>
          <?php if (!empty($r['pdf_file'])): ?>
            <a href="/lontar/uploads/<?= e($r['pdf_file']) ?>" 
               class="btn btn-sm btn-outline-info" target="_blank">
               View PDF
            </a>
          <?php else: ?>
            <span class="text-muted">No file</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
