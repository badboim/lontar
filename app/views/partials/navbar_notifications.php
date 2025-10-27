<?php if (empty($notifications)): ?>
  <div class="text-center text-muted">Tidak ada notifikasi.</div>
<?php else: ?>
  <?php foreach ($notifications as $n): ?>
    <div class="notif-item <?= $n['is_read']?'':'unread' ?> mb-1">
      <a href="<?= e($n['link']) ?>" class="text-light text-decoration-none d-block">
        <?= e($n['message']) ?>
      </a>
      <div class="small text-muted"><?= date('d/m H:i', strtotime($n['created_at'])) ?></div>
      <hr class="border-secondary my-1">
    </div>
  <?php endforeach; ?>
<?php endif; ?>
