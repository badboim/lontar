<?php if (empty($operators)): ?>
  <div class="text-center text-muted">Tidak ada operator.</div>
<?php else: ?>
  <?php foreach ($operators as $op): 
    $count = (int)$op['new_docs'];
    $wa = preg_replace('/\D+/','', $op['whatsapp_number'] ?? '');
    $msg = "Halo {$op['name']}, Anda menerima {$count} dokumen baru:\n";
    $i=1;
    foreach ($op['docs'] as $d){
      $msg .= "{$i}. Agenda {$d['agenda_no']} Perihal {$d['perihal']}\n";
      $i++;
    }
    $msg .= "Mohon segera ditindaklanjuti.\n- Kepala Tata Usaha";
    $msg = rawurlencode($msg);
    $url = "https://wa.me/{$wa}?text={$msg}";
  ?>
    <div class="d-flex justify-content-between align-items-center mb-1">
      <span><?= e($op['name']) ?> <span class="text-muted">(<?= $count ?>)</span></span>
      <?php if(!empty($wa)): ?>
        <a href="<?= $url ?>" target="_blank" class="text-success ms-2">
          <i class="bi bi-whatsapp fs-6"></i>
        </a>
      <?php else: ?>
        <span class="text-muted small">no WA</span>
      <?php endif; ?>
    </div>
    <hr class="border-secondary my-1">
  <?php endforeach; ?>
<?php endif; ?>
