<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role']!='guru') header('Location: login.php');
require 'db.php';

$id = intval($_POST['id'] ?? 0);
$date = $_POST['date'] ?? '';
$start = $_POST['start_time'] ?? '';
$end = $_POST['end_time'] ?? '';
$lab = $_POST['lab'] ?? '';
$subject = trim($_POST['subject'] ?? '');

if(!$id || !$date || !$start || !$end || !$lab || !$subject){
    header("Location: edit_reservation.php?id={$id}&error=Lengkapi+form"); exit;
}
if($start >= $end){
    header("Location: edit_reservation.php?id={$id}&error=Waktu+tidak+valid"); exit;
}

// pastikan reservasi milik user dan status menunggu
$stmt = $conn->prepare("SELECT status,user_id FROM reservations WHERE id=? LIMIT 1");
$stmt->bind_param('i',$id); $stmt->execute(); $res = $stmt->get_result();
if($res->num_rows==0){ header("Location: dashboard_guru.php?error=Reservasi+tidak+ditemukan"); exit; }
$r = $res->fetch_assoc();
if($r['user_id'] != $_SESSION['user_id']){ header("Location: dashboard_guru.php?error=Tidak+berhak"); exit; }
if($r['status'] !== 'menunggu'){ header("Location: dashboard_guru.php?error=Hanya+reservasi+menunggu+yang+bisa+diubah"); exit; }

// cek bentrok dengan reservasi yang sudah disetujui (exclude current id)
$conf = $conn->prepare("SELECT id FROM reservations WHERE status='disetujui' AND lab=? AND date=? AND NOT (end_time<=? OR start_time>=?) LIMIT 1");
$conf->bind_param('ssss',$lab,$date,$start,$end);
$conf->execute();
$conf->store_result();
if($conf->num_rows>0){
    header("Location: edit_reservation.php?id={$id}&error=Bentrok+dengan+reservasi+yang+disetujui"); exit;
}

// update
$upd = $conn->prepare("UPDATE reservations SET lab=?, subject=?, date=?, start_time=?, end_time=? WHERE id=?");
$upd->bind_param('sssssi', $lab, $subject, $date, $start, $end, $id);
$ok = $upd->execute();

if($ok){
    header("Location: dashboard_guru.php?msg=Perubahan+tersimpan");
} else {
    header("Location: edit_reservation.php?id={$id}&error=Gagal+menyimpan");
}
