<?php
session_start();
if(!isset($_SESSION['user_id'])){
    header('Location: login.php'); exit;
}
require 'db.php';
$uid = $_SESSION['user_id'];

// helper untuk cek tabel
function table_exists($conn, $name){
    $res = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($name)."'");
    return $res && $res->num_rows>0;
}

$subjects = [];
$labs = [];
$schedules = [];

if(table_exists($conn, 'subjects')){
    $q = $conn->query("SELECT name FROM subjects");
    while($r = $q->fetch_assoc()) $subjects[] = $r['name'];
} else {
    $subjects = ['Matematika','Fisika','Kimia','Biologi','Informatika'];
}

if(table_exists($conn, 'labs')){
    $q = $conn->query("SELECT name FROM labs");
    while($r = $q->fetch_assoc()) $labs[] = $r['name'];
} else {
    $labs = ['Laboratorium Komputer','Laboratorium Fisika','Laboratorium Kimia'];
}

if(table_exists($conn, 'schedules')){
    $q = $conn->query("SELECT date, start_time, end_time, day FROM schedules ORDER BY date");
    while($r = $q->fetch_assoc()){
        $val = "{$r['date']}|{$r['start_time']}|{$r['end_time']}";
        $label = substr($r['start_time'],0,5) . " – " . substr($r['end_time'],0,5) . ", " . ($r['day'] ?? $r['date']);
        $schedules[$val] = $label;
    }
} else {
    $schedules["2025-01-06|08:00:00|10:00:00"] = "08:00 – 10:00, Senin";
    $schedules["2025-01-07|10:00:00|12:00:00"] = "10:00 – 12:00, Selasa";
}

$err = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $subject = trim($_POST['subject'] ?? '');
    $lab = trim($_POST['lab'] ?? '');
    $sched = $_POST['schedule'] ?? '';

    if($subject === '' || $lab === '' || $sched === '') {
        $err = 'Lengkapi semua field.';
    } else {
        $parts = explode('|', $sched);
        if(count($parts) < 3) {
            $err = 'Format jadwal tidak valid.';
        } else {
            $date = $parts[0];
            $start_time = $parts[1];
            $end_time = $parts[2];
            $status = 'menunggu';
            $stmt = $conn->prepare("INSERT INTO reservations (user_id, subject, lab, date, start_time, end_time, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if(!$stmt){
                $err = 'Gagal menyiapkan query.';
            } else {
                $stmt->bind_param('issssss', $uid, $subject, $lab, $date, $start_time, $end_time, $status);
                if($stmt->execute()){
                    header('Location: dashboard_guru.php?msg=reservasi_success'); exit;
                } else {
                    $err = 'Gagal menyimpan reservasi.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Pemesanan Lab</title>
<link rel="stylesheet" href="/Projek_kik_tim_1/assets/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="icon">🏠</div>
    <div class="icon">🗓</div>
    <div class="icon">📋</div>
  </aside>

  <main class="main">
    <div class="container">
      <h2 class="page-title">Pemesanan Lab</h2>

      <div class="form-card">
        <?php if($err): ?><div class="error"><?=htmlspecialchars($err)?></div><?php endif; ?>

        <form method="post" action="" class="form-grid" novalidate>
          <label>Nama</label>
          <input type="text" name="name" value="<?=htmlspecialchars($_SESSION['name'] ?? '')?>" readonly>

          <label>Mata Pelajaran</label>
          <select name="subject" required>
            <option value="">-- Pilih Mata Pelajaran --</option>
            <?php foreach($subjects as $s): ?>
              <option value="<?=htmlspecialchars($s)?>" <?php if(isset($_POST['subject']) && $_POST['subject']==$s) echo 'selected'; ?>><?=htmlspecialchars($s)?></option>
            <?php endforeach; ?>
          </select>

          <label>Laboratorium</label>
          <select name="lab" required>
            <option value="">-- Pilih Laboratorium --</option>
            <?php foreach($labs as $l): ?>
              <option value="<?=htmlspecialchars($l)?>" <?php if(isset($_POST['lab']) && $_POST['lab']==$l) echo 'selected'; ?>><?=htmlspecialchars($l)?></option>
            <?php endforeach; ?>
          </select>

          <label>Jadwal</label>
          <select name="schedule" required>
            <option value="">-- Pilih Jadwal --</option>
            <?php foreach($schedules as $val => $label): ?>
              <option value="<?=htmlspecialchars($val)?>" <?php if(isset($_POST['schedule']) && $_POST['schedule']==$val) echo 'selected'; ?>><?=htmlspecialchars($label)?></option>
            <?php endforeach; ?>
          </select>

          <div class="form-actions">
            <button class="btn-primary" type="submit">PESAN</button>
            <span class="note" style="margin-left:14px">Pastikan data benar sebelum menekan Pesan.</span>
          </div>
        </form>
      </div>

    </div>
  </main>
</div>
</body>
</html>