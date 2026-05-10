<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role']!='guru') header('Location: login.php');

require 'db.php';

$id = intval($_GET['id'] ?? 0);
if($id<=0){
    header('Location: dashboard_guru.php?error=ID+tidak+valid'); exit;
}

// ambil reservasi
$stmt = $conn->prepare("SELECT * FROM reservations WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param('ii', $id, $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows==0){
    header('Location: dashboard_guru.php?error=Reservasi+tidak+ditemukan'); exit;
}
$row = $res->fetch_assoc();
if($row['status'] !== 'menunggu'){
    header('Location: dashboard_guru.php?error=Hanya+reservasi+yang+berstatus+menunggu+yang+bisa+diubah'); exit;
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Edit Reservasi</title><link rel="stylesheet" href="assets/style.css"></head>
<body>
<div class="topbar">Edit Reservasi — <a href="dashboard_guru.php">Dashboard</a> — <a href="logout.php">Logout</a></div>
<div class="container">
  <h2>Edit Reservasi</h2>
  <?php if(isset($_GET['error'])): ?><div class="error"><?=htmlspecialchars($_GET['error'])?></div><?php endif; ?>
  <form method="post" action="proses_edit.php">
    <input type="hidden" name="id" value="<?=htmlspecialchars($row['id'])?>">
    <label>Tanggal</label><input type="date" name="date" required value="<?=htmlspecialchars($row['date'])?>">
    <label>Waktu Mulai</label><input type="time" name="start_time" required value="<?=substr($row['start_time'],0,5)?>">
    <label>Waktu Selesai</label><input type="time" name="end_time" required value="<?=substr($row['end_time'],0,5)?>">
    <label>Laboratorium</label>
    <select name="lab" required>
      <option <?=($row['lab']=='Laboratorium Komputer')?'selected':''?>>Laboratorium Komputer</option>
      <option <?=($row['lab']=='Laboratorium Fisika')?'selected':''?>>Laboratorium Fisika</option>
      <option <?=($row['lab']=='Laboratorium Bahasa')?'selected':''?>>Laboratorium Bahasa</option>
    </select>
    <label>Mata Pelajaran / Keperluan</label><input name="subject" required value="<?=htmlspecialchars($row['subject'])?>">
    <button type="submit">Simpan Perubahan</button>
  </form>
</div>
</body>
</html>
