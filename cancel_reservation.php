<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header('Location: /Projek_kik_tim_1/login.php'); exit;
}
require 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($id <= 0){
    header('Location: /Projek_kik_tim_1/dashboard_guru.php?msg=invalid_id'); exit;
}

$uid = (int)$_SESSION['user_id'];
$role = strtolower($_SESSION['role'] ?? '');

// Admin/staff boleh batalkan semua, selain itu hanya pemilik reservasi
if(in_array($role, ['admin','staff','petugas'])){
    $stmt = $conn->prepare("UPDATE reservations SET status = 'batal', decided_at = NOW() WHERE id = ?");
    if(!$stmt){ header('Location: /Projek_kik_tim_1/dashboard_guru.php?msg=error'); exit; }
    $stmt->bind_param('i', $id);
} else {
    $stmt = $conn->prepare("UPDATE reservations SET status = 'batal', decided_at = NOW() WHERE id = ? AND user_id = ?");
    if(!$stmt){ header('Location: /Projek_kik_tim_1/dashboard_guru.php?msg=error'); exit; }
    $stmt->bind_param('ii', $id, $uid);
}

$stmt->execute();

if($stmt->affected_rows > 0){
    header('Location: /Projek_kik_tim_1/dashboard_guru.php?msg=cancel_ok'); exit;
} else {
    header('Location: /Projek_kik_tim_1/dashboard_guru.php?msg=cancel_failed'); exit;
}
