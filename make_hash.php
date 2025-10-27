<?php
$password = "Farmasi2025"; // the plain password you want
$hash = password_hash($password, PASSWORD_BCRYPT);
echo "Password: $password\n";
echo "Hash: $hash\n";
