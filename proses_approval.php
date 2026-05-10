<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role']!='admin') header('Location: login.php');
require 'db.php';

$id = intval($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if(!$id || ($action!='approve' && $action!='reject')) header('Location: dashboard_admin.php');

if($action=='reject'){
    $stmt = $conn->prepare("UPDATE reservations SET status='ditolak', decided_by=?, decided_at=NOW() WHERE id=?");
    $stmt->bind_param('ii', $_SESSION['user_id'], $id);
    $stmt->execute();
    header('Location: dashboard_admin.php');
    exit;
}

// approve: check conflict
$stmt = $conn->prepare("SELECT date, start_time, end_time, lab FROM reservations WHERE id=?");
$stmt->bind_param('i',$id); $stmt->execute(); $res = $stmt->get_result();
if($res->num_rows==0) { header('Location: dashboard_admin.php'); exit; }
$row = $res->fetch_assoc();
$date = $row['date']; $start = $row['start_time']; $end = $row['end_time']; $lab = $row['lab'];

// find any approved that overlap on same date & lab
$conf = $conn->prepare("SELECT id FROM reservations WHERE status='disetujui' AND lab=? AND date=? AND NOT (end_time<=? OR start_time>=?) LIMIT 1");
$conf->bind_param('ssss',$lab,$date,$start,$end);
$conf->execute();
$conf->store_result();
if($conf->num_rows>0){
    // conflict found — still allow but mark as rejected by default to prevent double booking
    header('Location: dashboard_admin.php?error=Bentrok+jadwal,+tolak+atau+atur+ulang');
    exit;
}

// no conflict: approve
$u = $_SESSION['user_id'];
$upd = $conn->prepare("UPDATE reservations SET status='disetujui', decided_by=?, decided_at=NOW() WHERE id=?");
$upd->bind_param('ii',$u,$id);
$upd->execute();

header('Location: dashboard_admin.php');