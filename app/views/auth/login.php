<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LONTAR — Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
html,body{
  margin:0;height:100%;overflow:hidden;
  font-family:"Poppins",sans-serif;color:#fff;
}
body{
  background:#02050a;
}

/* ----- BACKGROUND LAYER (Animated Gradient) ----- */
#bg-gradient{
  position:fixed;inset:0;
  background:linear-gradient(-45deg,#000814,#001b33,#002a48,#000c19);
  background-size:400% 400%;
  animation:bgShift 40s ease infinite;
  z-index:0;
}
@keyframes bgShift{
  0%{background-position:0% 50%;}
  50%{background-position:100% 50%;}
  100%{background-position:0% 50%;}
}

/* ----- PARTICLES LAYER ----- */
#particles-js{
  position:fixed;inset:0;z-index:1;
}

/* ----- LOGIN CARD ----- */
.login-wrapper{
  position:relative;z-index:2;
  display:flex;align-items:center;justify-content:center;
  height:100vh;
}
.login-card{
  background:rgba(10,15,25,0.85);
  border:1px solid rgba(0,153,255,0.3);
  border-radius:1rem;
  padding:3rem 2.5rem;
  width:100%;max-width:420px;
  box-shadow:0 0 25px rgba(0,153,255,0.2);
  backdrop-filter:blur(8px);
  transition:all .3s ease;
}
.login-card:hover{box-shadow:0 0 30px rgba(0,153,255,0.4);}
.login-logo{width:120px;margin:0 auto 1.5rem;display:block;}

h3.title-main{letter-spacing:2px;font-weight:700;}
h5.title-sub{letter-spacing:4px;font-weight:300;color:#9ecbff;}

.form-control{
  background-color:rgba(255,255,255,0.05);
  border:1px solid rgba(255,255,255,0.2);color:#fff;
}
.form-control:focus{
  border-color:#00aaff;
  box-shadow:0 0 10px rgba(0,170,255,0.4);
  background-color:rgba(255,255,255,0.1);
  color:#fff;
}

.btn-login{
  background:linear-gradient(90deg,#0066cc,#0099ff);
  border:none;color:#fff;font-weight:500;transition:all .3s;
}
.btn-login:hover{
  background:linear-gradient(90deg,#0099ff,#00ccff);
  box-shadow:0 0 20px rgba(0,153,255,0.6);
}

.footer-text{
  text-align:center;margin-top:2rem;
  font-size:.85rem;color:rgba(255,255,255,0.6);
}
</style>
</head>

<body>
<div id="bg-gradient"></div>
<div id="particles-js"></div>

<div class="login-wrapper">
  <div class="login-card text-center">
    <img src="/lontar/uploads/Logo%20Lontar%20copy.png" alt="LONTAR Logo" class="login-logo">
    <h3 class="title-main mb-1">LONTAR</h3>
    <h5 class="title-sub mb-4">LAYANAN ONLINE TATA ARSIP & ROUTING</h5>

    <form method="post" action="/lontar/public/?r=auth/login">
      <?= csrf_field() ?>
      <div class="mb-3 text-start">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="you@ff-unmas.ac.id" required autofocus>
      </div>
      <div class="mb-4 text-start">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
      </div>
      <button class="btn btn-login w-100 py-2" type="submit">Sign In</button>
    </form>

    <p class="mt-3 small text-muted">
      Gunakan akun seeded, misalnya:<br>
      <strong>kepala.tu@ff-unmas.ac.id</strong> / <strong>Farmasi2025</strong>
    </p>

    <div class="footer-text">
      © <?= date('Y') ?> Fakultas Farmasi Universitas Mahasaraswati Denpasar
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
<script>
/* ----- PARTICLES CONFIG ----- */
particlesJS("particles-js", {
  "particles": {
    "number": { "value": 70, "density": { "enable": true, "value_area": 900 } },
    "color": { "value": "#55ccff" },
    "shape": { "type": "circle" },
    "opacity": {
      "value": 0.6,
      "random": true,
      "anim": {
        "enable": true,
        "speed": 0.8,
        "opacity_min": 0.2,
        "sync": false
      }
    },
    "size": {
      "value": 3,
      "random": true,
      "anim": {
        "enable": true,
        "speed": 2,
        "size_min": 0.5,
        "sync": false
      }
    },
    "line_linked": {
      "enable": true,
      "distance": 140,
      "color": "#33baff",
      "opacity": 0.4,
      "width": 1
    },
    "move": {
      "enable": true,
      "speed": 1.0,
      "direction": "none",
      "random": true,
      "straight": false,
      "out_mode": "out",
      "bounce": false
    }
  },
  "interactivity": {
    "detect_on": "canvas",
    "events": {
      "onhover": { "enable": true, "mode": "grab" },
      "onclick": { "enable": false },
      "resize": true
    },
    "modes": {
      "grab": { "distance": 160, "line_linked": { "opacity": 0.8 } }
    }
  },
  "retina_detect": true
});
</script>
</body>
</html>
