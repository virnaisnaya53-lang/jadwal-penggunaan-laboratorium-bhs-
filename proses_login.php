<?php
session_start();
require 'db.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if($username === '' || $password === ''){
    header('Location: login.php?error=Login+gagal'); exit;
}

$stmt = $conn->prepare("SELECT id,password,role,name FROM users WHERE username=? LIMIT 1");
if(!$stmt){
    header('Location: login.php?error=Login+gagal'); exit;
}
$stmt->bind_param('s',$username);
$stmt->execute();
$stmt->store_result();
if($stmt->num_rows==1){
    $stmt->bind_result($id,$hash,$role,$name);
    $stmt->fetch();
    if(password_verify($password,$hash)){
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['role'] = $role;
        $_SESSION['name'] = $name;
        // redirect explicitly to workspace root paths
        if($role === 'admin'){
            header('Location: /Projek_kik_tim_1/dashboard_admin.php');
            exit;
        } else {
            header('Location: /Projek_kik_tim_1/dashboard_guru.php');
            exit;
        }
    }
}
header('Location: login.php?error=Login+gagal');