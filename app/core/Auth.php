<?php
function auth_attempt(PDO $pdo, string $email, string $password): bool {
$sql = 'SELECT id, name, email, password_hash, role_id, department_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1';
$st = $pdo->prepare($sql);
$st->execute([$email]);
$u = $st->fetch(PDO::FETCH_ASSOC);
if ($u && password_verify($password, $u['password_hash'])) {
$_SESSION['user'] = [
'id' => (int)$u['id'],
'name' => $u['name'],
'email' => $u['email'],
'role_id' => (int)$u['role_id'],
'department_id' => $u['department_id'] ? (int)$u['department_id'] : null,
];
return true;
}
return false;
}


function auth_logout_now(){ session_destroy(); session_write_close(); }