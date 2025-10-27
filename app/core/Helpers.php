<?php
function render(string $view, array $params = []){
    // unpack variables (like $title, $doc, etc.)
    extract($params, EXTR_SKIP);

    // build full path to the view file
    $viewFile = __DIR__ . '/../views/' . $view . '.php';

    // pass into layout safely
    $GLOBALS['__viewFile'] = $viewFile;
    $GLOBALS['__params']   = $params;

    include __DIR__ . '/../views/layouts/main.php';
}

function redirect(string $route) {
    $base = '/lontar/public/?r='; // adjust if your base path changes
    header('Location: ' . $base . ltrim($route, '/'));
    exit;
}

function status_badge_class(string $s): string {
  switch ($s) {
    case 'belum_disposisi':       return 'bg-secondary';
    case 'menunggu_acc_atasan':   return 'bg-purple';         // custom
    case 'terdisposisi':          return 'bg-primary';
    case 'perlu_ditindaklanjuti': return 'bg-warning text-dark';
    case 'dalam_proses':          return 'bg-info text-dark';
    case 'selesai':               return 'bg-success';
    case 'dalam_review':          return 'bg-danger';
    case 'arsip':                 return 'bg-dark-green';     // custom
    case 'lewat_deadline':        return 'bg-dark-red';       // custom
    default:                      return 'bg-secondary';
  }
}


function isLoggedIn(): bool { return isset($_SESSION['user']); }
function user() { return $_SESSION['user'] ?? null; }
function role_id() { return $_SESSION['user']['role_id'] ?? null; }
function requireLogin(){ if (!isLoggedIn()) redirect('auth/login'); }
function requireRole($roles){ $roles = (array)$roles; if (!in_array(role_id(), $roles)) { http_response_code(403); echo 'Forbidden'; exit; } }

function csrf_token(){ if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(){ return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">'; }
function verify_csrf($t){ return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t ?? ''); }

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
