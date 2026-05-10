<?php
// Temporary helper: create an admin user for debugging.
// Remove this file after use.
require 'db.php';

$username = 'adminlab';
$password = 'admin123';
$name = 'Administrator';
$role = 'admin';

// check if user exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo "User '$username' already exists.\n";
    echo "Login at login.php with the existing credentials.\n";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $conn->prepare("INSERT INTO users (username,password,role,name) VALUES (?,?,?,?)");
$ins->bind_param('ssss', $username, $hash, $role, $name);
if ($ins->execute()) {
    echo "Admin user created successfully.\n";
    echo "Username: $username\nPassword: $password\n";
    echo "Please delete this file after logging in.\n";
} else {
    echo "Failed to create admin user.\n";
}
