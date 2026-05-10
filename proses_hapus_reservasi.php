<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header('Location: /Projek_kik_tim_1/login.php'); exit;
}
require __DIR__ . '/db.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if($id <= 0){
    $_SESSION['flash_error'] = 'ID reservasi tidak valid.';
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

// ambil reservasi
$stmt = $conn->prepare("SELECT id, user_id, status FROM reservations WHERE id = ? LIMIT 1");
if(!$stmt){
    $_SESSION['flash_error'] = 'Query gagal: ' . $conn->error;
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
if(!$row){
    $_SESSION['flash_error'] = 'Reservasi tidak ditemukan.';
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

// hanya pemilik boleh menghapus
if((int)$row['user_id'] !== (int)$_SESSION['user_id']){
    $_SESSION['flash_error'] = 'Anda tidak berhak menghapus reservasi ini.';
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

// jika sudah batal, beri tahu
if(strtolower($row['status']) === 'batal'){
    $_SESSION['flash_error'] = 'Reservasi sudah dibatalkan.';
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

// update status -> batal (soft delete)
$u = $conn->prepare("UPDATE reservations SET status = 'batal' WHERE id = ?");
if(!$u){
    $_SESSION['flash_error'] = 'Gagal mengubah status reservasi: ' . $conn->error;
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}
$u->bind_param('i', $id);
if(!$u->execute()){
    $_SESSION['flash_error'] = 'Gagal menghapus reservasi: ' . $u->error;
    header('Location: /Projek_kik_tim_1/dashboard_guru.php'); exit;
}

$_SESSION['flash_success'] = 'Reservasi berhasil dihapus.';
header('Location: /Projek_kik_tim_1/dashboard_guru.php');
exit;
