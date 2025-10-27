<?php
function auth_login_form(){
  render('auth/login', ['title' => 'Login — LONTAR']);
}

function auth_login(PDO $pdo){
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(419);
    echo 'CSRF token mismatch';
    exit;
  }
  $email = trim($_POST['email'] ?? '');
  $pass  = (string)($_POST['password'] ?? '');
  if (auth_attempt($pdo, $email, $pass)) {
    redirect('dashboard');
  } else {
    render('auth/login', [
      'title' => 'Login — LONTAR',
      'error' => 'Invalid credentials'
    ]);
  }
}

function auth_logout(){
  auth_logout_now();
  redirect('auth/login');
}
