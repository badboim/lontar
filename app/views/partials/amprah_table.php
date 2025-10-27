<div class="table-responsive">
  <table class="table table-dark table-sm align-middle">
    <thead><tr>
      <th>#</th><th>Nomor</th><th>Status</th><th>Upload</th><th>Batalkan</th>
    </tr></thead>
    <tbody>
    <?php foreach ($r['amp'] as $i=>$a): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= e($a['nomor_full']) ?></td>
        <td>
          <?php if ((int)$a['is_canceled']===1): ?>
            <span class="badge bg-secondary">Dibatalkan</span>
          <?php elseif (!empty($a['file_path'])): ?>
            <span class="badge bg-success">Sudah diunggah</span>
          <?php else: ?>
            <span class="badge bg-warning text-dark">Menunggu upload</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ((int)$a['is_canceled']===0 && empty($a['file_path'])): ?>
            <form method="post" action="/lontar/public/?r=operator/upload_amprahan" enctype="multipart/form-data" class="d-flex gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="amp_id" value="<?= (int)$a['id'] ?>">
              <input type="file" name="file" accept="application/pdf" class="form-control form-control-sm" required>
              <button class="btn btn-sm btn-info">Upload</button>
            </form>
          <?php elseif (!empty($a['file_path'])): ?>
            <a class="btn btn-sm btn-outline-info" target="_blank" href="/lontar/uploads/<?= e($a['file_path']) ?>">Lihat</a>
          <?php endif; ?>
        </td>
        <td>
          <?php if ((int)$a['is_canceled']===0 && empty($a['file_path'])): ?>
            <form method="post" action="/lontar/public/?r=operator/cancel_amprahan" onsubmit="return confirm('Batalkan nomor ini?')">
              <?= csrf_field() ?>
              <input type="hidden" name="amp_id" value="<?= (int)$a['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">X</button>
            </form>
          <?php else: ?> —
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
