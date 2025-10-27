<div class="row">
  <!-- Sidebar Filters -->
  <div class="col-md-3 mb-3">
    <div class="card bg-dark text-light p-3">
      <h5 class="mb-3">Filter</h5>

      <!-- Filter by Status -->
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select id="status" name="status"
          class="form-select form-select-sm bg-dark text-light"
          onchange="applyFilter()">
          <option value="">-- All --</option>
          <option value="belum_disposisi" <?= ($filters['status'] ?? '') === 'belum_disposisi' ? 'selected' : '' ?>>Belum Disposisi</option>
          <option value="menunggu_acc_atasan" <?= ($filters['status'] ?? '') === 'menunggu_acc_atasan' ? 'selected' : '' ?>>Menunggu Acc Atasan</option>
          <option value="terdisposisi" <?= ($filters['status'] ?? '') === 'terdisposisi' ? 'selected' : '' ?>>Terdisposisi</option>
          <option value="perlu_ditindaklanjuti" <?= ($filters['status'] ?? '') === 'perlu_ditindaklanjuti' ? 'selected' : '' ?>>Perlu Ditindaklanjuti</option>
          <option value="dalam_proses" <?= ($filters['status'] ?? '') === 'dalam_proses' ? 'selected' : '' ?>>Dalam Proses</option>
          <option value="selesai" <?= ($filters['status'] ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai</option>
          <option value="dalam_review" <?= ($filters['status'] ?? '') === 'dalam_review' ? 'selected' : '' ?>>Dalam Review</option>
          <option value="arsip" <?= ($filters['status'] ?? '') === 'arsip' ? 'selected' : '' ?>>Arsip</option>
          <option value="lewat_deadline" <?= ($filters['status'] ?? '') === 'lewat_deadline' ? 'selected' : '' ?>>Lewat Deadline</option>
        </select>
      </div>

      <!-- Filter by Priority -->
      <div class="mb-3">
        <label class="form-label">Priority</label>
        <select id="priority" name="priority"
          class="form-select form-select-sm bg-dark text-light"
          onchange="applyFilter()">
          <option value="">-- All --</option>
          <option value="rutin" <?= ($filters['priority'] ?? '') === 'rutin' ? 'selected' : '' ?>>Rutin</option>
          <option value="penting" <?= ($filters['priority'] ?? '') === 'penting' ? 'selected' : '' ?>>Penting</option>
          <option value="mendesak" <?= ($filters['priority'] ?? '') === 'mendesak' ? 'selected' : '' ?>>Mendesak</option>
        </select>
      </div>

      <!-- Quick filter -->
      <div class="mb-3">
        <label class="form-label">Quick</label>
        <div class="d-grid gap-2">
          <button class="btn btn-sm btn-outline-info" onclick="applyQuick('pending')">Pending Only</button>
          <button class="btn btn-sm btn-outline-success" onclick="applyQuick('completed')">Completed</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="col-md-9">
    <div class="d-flex align-items-center mb-3">
      <div>
        <h1 class="h4 mb-0 text-light"><?= e($title ?? 'Dashboard') ?></h1>
        <?php if (!empty($subtitle)): ?>
          <div class="text-muted small"><?= e($subtitle) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($rows)): ?>
      <div class="alert alert-secondary">No data yet.</div>
    <?php else: ?>
      <div class="row row-cols-1 row-cols-md-2 g-3">
        <?php foreach ($rows as $r): ?>
          <?php
          $status = strtolower($r['status'] ?? 'belum_disposisi');
          $priority = strtolower($r['priority'] ?? 'rutin');
          $priorityClass = 'bg-success';
          if ($priority === 'penting') $priorityClass = 'bg-warning text-dark';
          elseif ($priority === 'mendesak') $priorityClass = 'bg-danger';

          $role = role_id();
          $isApprovedOrRejected = in_array($status, ['selesai', 'arsip', 'done', 'approved', 'rejected']);
          ?>
          <div class="col">
            <div class="card p-3 bg-dark text-light h-100 shadow-sm">

              <!-- Header -->
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="fw-bold"><?= !empty($r['perihal']) ? e($r['perihal']) : '(No Subject)' ?></div>
                  <div class="small opacity-75"><?= !empty($r['pengirim']) ? e($r['pengirim']) : '(Unknown Sender)' ?></div>
                  <div class="mt-2 small opacity-75"><?= !empty($r['received_date']) ? date('d-m-Y', strtotime($r['received_date'])) : '-' ?></div>
                </div>

                <div class="d-flex flex-column gap-1 align-items-end">
                  <span class="badge <?= status_badge_class($status) ?>">
                    <?= ucfirst(str_replace('_', ' ', $status)) ?>
                  </span>
                  <span class="badge <?= $priorityClass ?>"><?= ucfirst($priority) ?></span>
                </div>
              </div>

              <!-- Buttons -->
              <div class="mt-3 d-flex flex-wrap gap-2">
                <?php if ($role === 2): // Dekan 
                ?>
                  <?php if ($status === 'belum_disposisi'): ?>
                    <a class="btn btn-sm btn-primary"
                      href="/lontar/public/?r=dispositions/form&doc_id=<?= (int)$r['id'] ?>">
                      Disposisi
                    </a>
                  <?php elseif (in_array($status, ['terdisposisi', 'menunggu_acc_atasan'])): ?>
                    <a class="btn btn-sm btn-warning text-dark"
                      href="/lontar/public/?r=dispositions/form&doc_id=<?= (int)$r['id'] ?>">
                      Edit Disposisi
                    </a>
                  <?php endif; ?>
                <?php elseif ($role === 3): // Management 
                ?>
                  <?php
                  $decision = strtolower($r['decision'] ?? '');
                  ?>
                  <?php if ($decision === 'approved'): ?>
                    <span class="badge bg-secondary">Approved</span>
                  <?php elseif ($decision === 'rejected'): ?>
                    <span class="badge bg-secondary">Rejected</span>
                  <?php else: ?>
                    <button class="btn btn-sm btn-outline-success"
                      onclick="toggleApproveForm(<?= (int)$r['id'] ?>)">
                      Approve
                    </button>
                    <button class="btn btn-sm btn-outline-danger"
                      onclick="toggleRejectForm(<?= (int)$r['id'] ?>)">
                      Reject
                    </button>
                  <?php endif; ?>

                  <!-- Edit Disposisi (only operator assignments will be changeable for Management) -->
                  <a href="/lontar/public/?r=dispositions/form&doc_id=<?= (int)$r['id'] ?>"
                    class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil-square"></i> Edit Disposisi
                  </a>

                <?php elseif ($role === 4): // Operator 
                ?>
                  <?php
                  // --- determine if button should be disabled ---
                  $mgmtApproved = (int)($r['mgmt_approved'] ?? 0) === 1;
                  $disabled = $mgmtApproved ? '' : 'disabled title="Menunggu persetujuan manajemen"';

                  // grey-out if document already finished or archived
                  $statusLower = strtolower($r['status'] ?? '');
                  if (in_array($statusLower, ['selesai', 'arsip'])) {
                    $disabled = 'disabled title="Agenda telah selesai"';
                  }
                  ?>
                  <button class="btn btn-sm btn-outline-warning"
                    data-bs-toggle="modal"
                    data-bs-target="#opModal<?= (int)$r['id'] ?>"
                    <?= $disabled ?>>
                    Tindak Lanjut
                  </button>
                <?php endif; ?>




                <a class="btn btn-sm btn-outline-secondary"
                  href="/lontar/public/?r=dispositions/view&doc_id=<?= (int)$r['id'] ?>">
                  Lihat Disposisi
                </a>

                <?php if (!empty($r['pdf_file'])): ?>
                  <a href="/lontar/uploads/<?= e($r['pdf_file']) ?>"
                    target="_blank" class="btn btn-sm btn-outline-info">
                    Lihat PDF
                  </a>
                <?php endif; ?>
              </div>

              <!-- Hidden Approve Form -->
              <?php if ($role === 3): ?>
                <form method="post" action="/lontar/public/?r=management/approve"
                  class="mt-2 d-none" id="approveForm<?= (int)$r['id'] ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="doc_id" value="<?= (int)$r['id'] ?>">
                  <input type="text" name="instruction" class="form-control form-control-sm mb-1"
                    placeholder="Instruction (optional)">
                  <input type="number" name="deadline" class="form-control form-control-sm mb-1"
                    placeholder="Deadline in days (optional)">
                  <button type="submit" class="btn btn-sm btn-success">Confirm Approve</button>
                </form>

                <form method="post" action="/lontar/public/?r=management/reject"
                  class="mt-2 d-none" id="rejectForm<?= (int)$r['id'] ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="doc_id" value="<?= (int)$r['id'] ?>">
                  <textarea name="reason" rows="2" class="form-control form-control-sm mb-1"
                    placeholder="Reason (required)"></textarea>
                  <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
                </form>
              <?php endif; ?>

            </div>
          </div>
          <?php if ($role === 4): ?>
            <div class="modal fade" id="opModal<?= (int)$r['id'] ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content bg-dark text-light">
                  <div class="modal-header">
                    <h5 class="modal-title">Update Status — <?= e($r['agenda_no']) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">

                    <!-- Actions -->
                    <div class="mb-3">
                      <div class="d-flex gap-2">
                        <button class="btn btn-success btn-sm" onclick="toggleOpTab('done<?= (int)$r['id'] ?>')">Selesai</button>
                        <button class="btn btn-primary btn-sm" onclick="toggleOpTab('amp<?= (int)$r['id'] ?>')">Amprah Nomor Dokumen</button>
                      </div>
                    </div>

                    <!-- SELESAI -->
                    <div id="done<?= (int)$r['id'] ?>" class="op-pane mb-3" style="display:none;">
                      <form method="post" action="/lontar/public/?r=operator/update_status">
                        <?= csrf_field() ?>
                        <input type="hidden" name="doc_id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="selesai">
                        <label class="form-label">Deskripsi pekerjaan yang telah diselesaikan</label>
                        <textarea name="note" rows="3" class="form-control mb-2" placeholder="Jelaskan ringkas pekerjaan yang dilakukan"></textarea>
                        <?php
                        // disable Selesai until all amprahan (if any) have files uploaded
                        $allUploaded = (int)($r['all_amprahan_uploaded'] ?? 1) === 1;
                        ?>
                        <button class="btn btn-success" <?= $allUploaded ? '' : 'disabled title="Lengkapi unggah dokumen amprahan terlebih dahulu"' ?>>Tandai Selesai & Arsip</button>
                      </form>
                      <?php if (!$allUploaded): ?>
                        <div class="small text-warning mt-1">Semua nomor hasil amprahan wajib sudah terunggah sebelum menandai selesai.</div>
                      <?php endif; ?>
                    </div>

                    <!-- AMPRAH -->
                    <div id="amp<?= (int)$r['id'] ?>" class="op-pane mb-3" style="display:none;">
                      <form id="amprahForm<?= (int)$r['id'] ?>" class="amprah-form" data-doc="<?= (int)$r['id'] ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="doc_id" value="<?= (int)$r['id'] ?>">
                        <div class="row g-2 align-items-end">
                          <div class="col-md-6">
                            <label class="form-label">Kode Surat</label>
                            <select name="kode_surat" class="form-select form-select-sm" required>
                              <?php
                              $kodeList = [
                                '001' => 'Institusi & Peraturan mengenai Perkuliahan',
                                '002' => 'Laporan',
                                '003' => 'Penelitian dan Pengabdian',
                                '004' => 'Perjanjian Kerja Sama',
                                '005' => 'Surat Keputusan',
                                '006' => 'Surat Tugas',
                                '007' => 'Surat Keterangan',
                                '008' => 'Surat Pernyataan',
                                '009' => 'Surat Permohonan',
                                '010' => 'Penerimaan Mahasiswa',
                                '011' => 'Mutasi Mahasiswa',
                                '012' => 'Kegiatan Mahasiswa',
                                '013' => 'Bimbingan & Penyuluhan',
                                '014' => 'Pengumuman',
                                '015' => 'Beasiswa',
                                '016' => 'Rapat / Undangan',
                                '017' => 'Gedung',
                                '018' => 'Ruangan',
                                '019' => 'Peralatan',
                                '020' => 'Pengangkatan Pegawai',
                                '021' => 'Kenaikan Gaji / Tingkat',
                                '022' => 'Seminar / Pelatihan',
                                '023' => 'Bantuan Tunjangan',
                                '024' => 'Cuti / Izin',
                                '025' => 'Pembayaran SPP',
                                '026' => 'Penetapan SPP',
                                '027' => 'Permintaan Penerimaan',
                                '028' => 'Penggunaan Keuangan',
                                '029' => 'Penyaluran Keuangan',
                                '030' => 'Permintaan Gaji / Honor',
                                '031' => 'Bantuan',
                                '032' => 'Surat Pengantar',
                                '033' => 'Sertifikat',
                                '034' => 'Surat Balasan',
                                '035' => 'Surat Pemberitahuan',
                                '036' => 'Lain-lain'
                              ];
                              foreach ($kodeList as $k => $v) {
                                echo '<option value="' . e($k) . '">' . e($k) . ' - ' . e($v) . '</option>';
                              }
                              ?>
                            </select>
                          </div>
                          <div class="col-md-3">
                            <label class="form-label">Jumlah</label>
                            <input type="number" name="qty" min="1" max="10" value="1" class="form-control form-control-sm" required>
                          </div>
                          <div class="col-md-3">
                            <button class="btn btn-primary w-100">Amprah</button>
                          </div>
                        </div>
                      </form>

                      <div id="amprahList<?= (int)$r['id'] ?>" class="mt-3 small text-muted">
                        <?php if (!empty($r['amp'])): ?>
                          <?php include __DIR__ . '/partials/amprah_table.php'; ?>
                        <?php else: ?>
                          Belum ada nomor hasil amprahan.
                        <?php endif; ?>
                      </div>
                    </div>


                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- JS -->
<script>
  function applyFilter() {
    const status = document.getElementById('status').value;
    const priority = document.getElementById('priority').value;
    let url = new URL(window.location.href);
    if (status) url.searchParams.set('status', status);
    else url.searchParams.delete('status');
    if (priority) url.searchParams.set('priority', priority);
    else url.searchParams.delete('priority');
    window.location.href = url.toString();
  }

  function applyQuick(type) {
    let url = new URL(window.location.href);
    url.searchParams.set('quick', type);
    window.location.href = url.toString();
  }

  function toggleApproveForm(id) {
    document.getElementById('approveForm' + id).classList.toggle('d-none');
    document.getElementById('rejectForm' + id).classList.add('d-none');
  }

  function toggleRejectForm(id) {
    document.getElementById('rejectForm' + id).classList.toggle('d-none');
    document.getElementById('approveForm' + id).classList.add('d-none');
  }
</script>

<script>
  function toggleOpTab(id) {
    document.querySelectorAll('.op-pane').forEach(el => el.style.display = 'none');
    const t = document.getElementById(id);
    if (t) t.style.display = 'block';
  }
</script>

<script>
// --------------- AJAX Amprah Submit ----------------
document.querySelectorAll('.amprah-form').forEach(form=>{
  form.addEventListener('submit',async e=>{
    e.preventDefault();
    const fd = new FormData(form);
    const docId = form.dataset.doc;
    const res = await fetch('/lontar/public/?r=operator/generate_amprahan', {method:'POST', body:fd});
    if(!res.ok){alert('Gagal amprah nomor');return;}
    const html = await res.text();
    document.getElementById('amprahList'+docId).innerHTML = html;
    showToast('Nomor berhasil di-amprah');
  });
});

// --------------- Refresh Amprahan when modal opens ----------------
document.querySelectorAll('.modal[id^="opModal"]').forEach(modal=>{
  modal.addEventListener('show.bs.modal', async ev=>{
    const docId = modal.id.replace('opModal','');
    const list = modal.querySelector('#amprahList'+docId);
    if(list){
      const res = await fetch('/lontar/public/?r=operator/refresh_amprahan&doc_id='+docId);
      if(res.ok) list.innerHTML = await res.text();
    }
  });
});

// --------------- Handle upload/cancel without closing modal --------
document.addEventListener('submit', async function(e){
  const form = e.target.closest('form[action*="operator/upload_amprahan"],form[action*="operator/cancel_amprahan"]');
  if(!form) return;
  e.preventDefault();
  const fd = new FormData(form);
  const action = form.getAttribute('action');
  const docId = form.closest('.modal').id.replace('opModal','');
  const list = document.getElementById('amprahList'+docId);
  const res = await fetch(action, {method:'POST', body:fd});
  if(res.ok){
    const html = await fetch('/lontar/public/?r=operator/refresh_amprahan&doc_id='+docId).then(r=>r.text());
    list.innerHTML = html;
    showToast('Perubahan disimpan');
  }else{
    alert('Gagal memproses permintaan');
  }
});

// small toast helper
function showToast(msg){
  const div=document.createElement('div');
  div.className='toast align-items-center text-bg-success border-0 position-fixed bottom-0 end-0 m-3';
  div.role='alert';
  div.innerHTML='<div class="d-flex"><div class="toast-body">'+msg+'</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  document.body.append(div);
  const t=new bootstrap.Toast(div,{delay:2000});
  t.show();
  t._element.addEventListener('hidden.bs.toast',()=>div.remove());
}

// toggle panes (Selesai / Amprah)
function toggleOpTab(id){
  document.querySelectorAll('.op-pane').forEach(el=>el.style.display='none');
  const t=document.getElementById(id);
  if(t)t.style.display='block';
}
</script>
