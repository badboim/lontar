<div class="card bg-dark text-light p-3">
  <h5 class="mb-3">Filter</h5>

  <form method="get" action="/lontar/public/" id="filterForm">
    <input type="hidden" name="r" value="dashboard">

    <!-- Status -->
    <div class="mb-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select form-select-sm bg-dark text-light" onchange="this.form.submit()">
        <option value="">Semua</option>
        <?php
          $statuses = [
            'belum_disposisi','menunggu_acc_atasan','terdisposisi','perlu_ditindaklanjuti',
            'dalam_proses','selesai','dalam_review','arsip','lewat_deadline'
          ];
          foreach ($statuses as $s) {
            $sel = (($filters['status'] ?? '') === $s) ? 'selected' : '';
            echo "<option value=\"$s\" $sel>$s</option>";
          }
        ?>
      </select>
    </div>

    <!-- Priority -->
    <div class="mb-3">
      <label class="form-label">Priority</label>
      <select name="priority" class="form-select form-select-sm bg-dark text-light" onchange="this.form.submit()">
        <option value="">Semua</option>
        <option value="rutin"   <?= (($filters['priority']??'')==='rutin')?'selected':''; ?>>Rutin</option>
        <option value="penting" <?= (($filters['priority']??'')==='penting')?'selected':''; ?>>Penting</option>
        <option value="mendesak"<?= (($filters['priority']??'')==='mendesak')?'selected':''; ?>>Mendesak</option>
      </select>
    </div>

    <!-- Deadline quick filter -->
    <div class="mb-3">
      <label class="form-label">Deadline</label>
      <select name="deadline_q" class="form-select form-select-sm bg-dark text-light" onchange="this.form.submit()">
        <option value="">Semua</option>
        <option value="soon"    <?= (($filters['deadline_q']??'')==='soon')?'selected':''; ?>>Due ≤ 3 hari</option>
        <option value="overdue" <?= (($filters['deadline_q']??'')==='overdue')?'selected':''; ?>>Lewat Deadline</option>
      </select>
    </div>
  </form>
</div>
