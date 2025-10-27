<div class="row">
<div class="col-lg-8">
<div class="card p-4">
<h1 class="h5 mb-3">New Incoming Document</h1>
<form method="post" action="/lontar/public/?r=documents/store" enctype="multipart/form-data">
<?= csrf_field() ?>


<div class="row g-3">
<div class="col-md-6">
<label class="form-label">Priority</label>
<select name="priority_id" class="form-select">
<option value="1">Rutin</option>
<option value="2">Penting</option>
<option value="3">Mendesak</option>
</select>
</div>
<div class="col-md-6">
<label class="form-label">No. Dokumen (optional)</label>
<input type="text" name="doc_no" class="form-control" placeholder="e.g., 123/XX/2025">
</div>


<div class="col-md-6">
<label class="form-label">Tanggal Dokumen</label>
<input type="date" name="doc_date" class="form-control" value="<?= e(date('Y-m-d')) ?>">
</div>
<div class="col-md-6">
<label class="form-label">Tanggal Diterima</label>
<input type="date" name="received_date" class="form-control" value="<?= e(date('Y-m-d')) ?>">
</div>


<div class="col-md-6">
<label class="form-label">Pengirim</label>
<div class="input-group">
<select name="sender_id" class="form-select">
<option value="0">— Choose —</option>
<?php foreach ($senders as $s): ?>
<option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
<?php endforeach; ?>
</select>
<input type="text" name="sender_new" class="form-control" placeholder="Or type new sender">
</div>
</div>


<div class="col-md-6">
<label class="form-label">Perihal</label>
<div class="input-group">
<select name="subject_id" class="form-select">
<option value="0">— Choose —</option>
<?php foreach ($subjects as $s): ?>
<option value="<?= (int)$s['id'] ?>"><?= e($s['title']) ?></option>
<?php endforeach; ?>
</select>
<input type="text" name="subject_new" class="form-control" placeholder="Or type new subject">
</div>
</div>
</div>

<div class="mb-3">
  <label for="pdf_file" class="form-label">Upload PDF Document (max 20MB)</label>
  <input type="file" class="form-control" id="pdf_file" name="pdf_file" 
         accept="application/pdf">
</div>



<div class="mt-4 d-flex gap-2">
<button class="btn btn-primary" type="submit">Save & Generate Agenda</button>
<a class="btn btn-outline-secondary" href="/lontar/public/?r=documents/list">Cancel</a>
</div>
</form>
</div>
</div>
</div>

