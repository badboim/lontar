<?php $isMgmt = ($role === 3); ?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card p-4">
      <h1 class="h5 mb-3">Disposisi Dokumen</h1>
      <p class="small text-muted">
        Agenda: <strong><?= e($doc['agenda_no']) ?></strong>
        (Received: <?= e($doc['received_date']) ?>)
      </p>

      <form method="post" action="/lontar/public/?r=dispositions/store">
        <?= csrf_field() ?>
        <input type="hidden" name="doc_id" value="<?= (int)$doc_id ?>">

        <!-- Management Section (disabled for Management role) -->
        <div class="mb-4">
          <label class="form-label fw-bold">User Manajemen</label>
          <?php
  // Desired display order
  $order = [
    'Wakil Dekan I',
    'Wakil Dekan II',
    'Kaprodi S1',
    'Kaprodi D3',
    'Kaprodi PSPA',
    'Kepala Tata Usaha'
  ];

  // Sort $mgmt according to that order
  usort($mgmt, function($a, $b) use ($order) {
    $posA = array_search(trim($a['name']), $order);
    $posB = array_search(trim($b['name']), $order);
    $posA = $posA === false ? 999 : $posA;
    $posB = $posB === false ? 999 : $posB;
    return $posA <=> $posB;
  });
?>

<?php foreach ($mgmt as $m): 
  $checked = in_array($m['id'], $assignedMgmt ?? []);
  $value   = $instrMgmt[$m['id']] ?? '';
?>
  <div class="form-check mb-1">
    <input class="form-check-input" type="checkbox"
           name="assigned_mgmt[]"
           value="<?= (int)$m['id'] ?>"
           id="m<?= (int)$m['id'] ?>"
           <?= $checked ? 'checked' : '' ?>
           <?= $isMgmt ? 'disabled' : '' ?>
           onclick="toggleBox('box_m<?= (int)$m['id'] ?>', this.checked)">
    <label class="form-check-label" for="m<?= (int)$m['id'] ?>">
      <?= e($m['name']) ?>
    </label>
  </div>
  <div id="box_m<?= (int)$m['id'] ?>" class="mb-2" style="display: <?= $checked ? 'block' : 'none' ?>;">
    <input type="text" 
           name="instruction_mgmt[<?= (int)$m['id'] ?>]" 
           class="form-control form-control-sm"
           value="<?= e($value) ?>"
           <?= $isMgmt ? 'disabled' : '' ?>
           placeholder="Instruksi untuk <?= e($m['name']) ?>">
  </div>
<?php endforeach; ?>

          <?php if ($isMgmt): ?>
            <div class="form-text">Sebagai user Manajemen, Anda tidak dapat mengubah daftar user Manajemen.</div>
          <?php endif; ?>
        </div>

        <!-- Operators Section -->
        <div class="mb-4">
          <label class="form-label fw-bold">Operator</label>
          <?php foreach ($ops as $o): 
            $checked = in_array($o['id'], $assignedOps ?? []);
            $value   = $instrOps[$o['id']] ?? '';
          ?>
            <div class="form-check mb-1">
              <input class="form-check-input" type="checkbox"
                     name="assigned_ops[]"
                     value="<?= (int)$o['id'] ?>"
                     id="o<?= (int)$o['id'] ?>"
                     <?= $checked ? 'checked' : '' ?>
                     onclick="toggleBox('box_o<?= (int)$o['id'] ?>', this.checked)">
              <label class="form-check-label" for="o<?= (int)$o['id'] ?>">
                <?= e($o['name']) ?>
              </label>
            </div>
            <div id="box_o<?= (int)$o['id'] ?>" class="mb-2" style="display: <?= $checked ? 'block' : 'none' ?>;">
              <input type="text" 
                     name="instruction_ops[<?= (int)$o['id'] ?>]" 
                     class="form-control form-control-sm"
                     value="<?= e($value) ?>"
                     placeholder="Instruksi untuk <?= e($o['name']) ?>">
            </div>
          <?php endforeach; ?>
        </div>

        <!-- General instruction -->
        <div class="mb-4">
          <label class="form-label">Instruksi umum (opsional)</label>
          <input type="text" name="instruction" class="form-control" placeholder="Instruksi umum">
          <div class="form-text">Instruksi per-user akan diprioritaskan jika diisi.</div>
        </div>

        <div class="d-flex gap-2">
          <a href="/lontar/public/?r=dashboard" class="btn btn-outline-secondary">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan Disposisi</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleBox(id, show){
  var el = document.getElementById(id);
  if (!el) return;
  el.style.display = show ? 'block' : 'none';
}
</script>
