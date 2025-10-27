<nav class="navbar navbar-expand-lg navbar-dark">
<div class="container-fluid">
<img src="/lontar/uploads/Logo%20Lontar%20copy.png" width="30px" height="40px"  alt="LONTAR Logo" class="login-logo">
<a class="navbar-brand" href="/lontar/public/?r=dashboard"> LONTAR</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbars" aria-controls="navbars" aria-expanded="false" aria-label="Toggle navigation">
<span class="navbar-toggler-icon"></span>
</button>
<div class="collapse navbar-collapse" id="navbars">
<ul class="navbar-nav me-auto mb-2 mb-lg-0">
<?php if (isLoggedIn()): ?>
<li class="nav-item"><a class="nav-link" href="/lontar/public/?r=documents/list">Surat Masuk</a></li>
<?php if (role_id() === 1): // Kepala TU ?>
<li class="nav-item"><a class="nav-link" href="/lontar/public/?r=documents/create">Tambahkan Baru</a></li>
<?php endif; ?>
<?php endif; ?>
</ul>
<ul class="navbar-nav">
<?php if (!isLoggedIn()): ?>
<li class="nav-item"><a class="nav-link" href="/lontar/public/?r=auth/login">Login</a></li>
<?php else: ?>
<li class="nav-item"><span class="navbar-text me-3">Hello, <?= e(user()['name'] ?? 'User') ?></span></li>
<!-- 🔔 Notification Bell -->
<div class="dropdown me-3">
  <a href="#" class="text-light text-decoration-none position-relative" 
     id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-bell-fill fs-5"></i>
    <span id="notifCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"></span>
  </a>
  <div class="dropdown-menu dropdown-menu-end bg-dark text-light p-2 small" aria-labelledby="notifDropdown" id="notifMenu">
    <div class="text-center text-muted">Memuat...</div>
  </div>
</div>

<?php if (role_id() === 1): // Kepala TU ?>
<!-- 🟢 WhatsApp dropdown -->
<div class="dropdown me-3">
  <a href="#" class="text-light text-decoration-none position-relative" 
     id="waDropdown" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-whatsapp fs-5 text-success"></i>
  </a>
  <div class="dropdown-menu dropdown-menu-end bg-dark text-light p-2 small" aria-labelledby="waDropdown" id="waOpsMenu">
    <div class="text-center text-muted">Memuat...</div>
  </div>
</div>
<?php endif; ?>


<li class="nav-item"><a class="nav-link" href="/lontar/public/?r=auth/logout">Logout</a></li>
<?php endif; ?>
</ul>
</div>
</div>
</nav>

<!--Navbar AJAX Loader-->
<script>
async function loadNotifications(){
  const menu = document.getElementById('notifMenu');
  const count = document.getElementById('notifCount');
  const res = await fetch('/lontar/public/?r=notifications/get');
  if(!res.ok){menu.innerHTML='<div class="text-center text-danger">Error</div>';return;}
  const html = await res.text();
  menu.innerHTML = html;
  const n = menu.querySelectorAll('.notif-item.unread').length;
  count.textContent = n>0?n:'';
}

async function loadOperatorWhatsApp(){
  const menu = document.getElementById('waOpsMenu');
  const res = await fetch('/lontar/public/?r=notifications/ops');
  if(!res.ok){menu.innerHTML='<div class="text-center text-danger">Error</div>';return;}
  menu.innerHTML = await res.text();
}

document.addEventListener('DOMContentLoaded', ()=>{
  loadNotifications();
  const count=document.getElementById('notifCount');
  if(count){setInterval(loadNotifications, 60000);} // refresh every 60s

  const waBtn=document.getElementById('waDropdown');
  if(waBtn){ waBtn.addEventListener('click', loadOperatorWhatsApp); }
});
</script>
