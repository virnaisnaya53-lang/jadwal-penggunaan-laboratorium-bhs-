<?php
session_start();
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['guru','admin'])) header('Location: login.php');
require 'db.php';

// helper
function table_exists($conn, $name){
    $res = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($name)."'");
    return $res && $res->num_rows>0;
}

$subjects = [];
$labs = [];
$schedules = [];

if(table_exists($conn, 'subjects')){
    $q = $conn->query("SELECT name FROM subjects ORDER BY name");
    while($r = $q->fetch_assoc()) $subjects[] = $r['name'];
} else {
    $subjects = ['Matematika','Fisika','Kimia','Biologi','Informatika'];
}

if(table_exists($conn, 'labs')){
    $q = $conn->query("SELECT name FROM labs ORDER BY name");
    while($r = $q->fetch_assoc()) $labs[] = $r['name'];
} else {
    // changed default lab options per request
    $labs = ['Laboratorium Bahasa','Laboratorium Kimia','Laboratorium Fisika'];
}

if(table_exists($conn, 'schedules')){
    $q = $conn->query("SELECT date, start_time, end_time, day FROM schedules ORDER BY date, start_time");
    while($r = $q->fetch_assoc()){
        $val = "{$r['date']}|{$r['start_time']}|{$r['end_time']}";
        $label = substr($r['start_time'],0,5) . " – " . substr($r['end_time'],0,5) . ", " . ($r['day'] ?? $r['date']);
        $schedules[$val] = $label;
    }
} else {
    $schedules["2025-01-06|08:00:00|10:00:00"] = "08:00 – 10:00, Senin";
    $schedules["2025-01-07|10:00:00|12:00:00"] = "10:00 – 12:00, Selasa";
}

// --- TAMBAH: generate semua slot mingguan (Mon-Fri) agar dropdown Jadwal mencakup semua cell di halaman jadwal ---
$weekDays = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
// sesuaikan time slots dengan yang digunakan di jadwal.php
$timeSlots = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00'];

// map nama hari ke bahasa Indonesia untuk label
$dayLabelMap = [
    'Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu',
    'Thursday'=>'Kamis','Friday'=>'Jumat'
];

try {
    $today = new DateTimeImmutable('today');
    $weekday = (int)$today->format('N'); // 1..7
    // cari Monday minggu ini
    $monday = $today->modify('-'.($weekday - 1).' days');
} catch(Exception $e){
    $monday = new DateTimeImmutable('today');
}

// buat slot untuk setiap hari Senin-Jumat dan setiap time slot (durasi 1 jam)
for($d = 0; $d < 5; $d++){
    $dateObj = $monday->modify("+{$d} days");
    $dateStr = $dateObj->format('Y-m-d');
    $dayName = $weekDays[$d];
    $dayLabel = $dayLabelMap[$dayName] ?? $dayName;
    foreach($timeSlots as $startH){
        // hitung end = start + 1 jam
        $startDT = DateTime::createFromFormat('H:i', $startH);
        if(!$startDT) continue;
        $endDT = clone $startDT;
        $endDT->modify('+1 hour');
        $startFull = $startDT->format('H:i:s');
        $endFull = $endDT->format('H:i:s');
        $val = "{$dateStr}|{$startFull}|{$endFull}";
        $label = substr($startFull,0,5) . " – " . substr($endFull,0,5) . ", " . $dayLabel;
        if(!isset($schedules[$val])){
            $schedules[$val] = $label;
        }
    }
}
// --- END TAMBAH ---

// tambahkan load teachers (local file or DB) sebelum render form
$teachers = [];
// local storage
if(file_exists(__DIR__ . '/data/teachers.json')){
    $json = @file_get_contents(__DIR__ . '/data/teachers.json');
    $arr = json_decode($json, true);
    if(is_array($arr)){
        foreach($arr as $t) $teachers[] = ['id'=>($t['id'] ?? 0),'name'=>($t['name'] ?? '')];
    }
}
// fallback DB teachers table
if(empty($teachers) && table_exists($conn,'teachers')){
    $q = $conn->query("SELECT id,name FROM teachers ORDER BY name");
    while($r = $q->fetch_assoc()) $teachers[] = ['id'=>$r['id'],'name'=>$r['name']];
}
// fallback users with role guru
if(empty($teachers) && table_exists($conn,'users')){
    $q = $conn->query("SELECT id,name FROM users WHERE role LIKE '%guru%' OR role LIKE '%teacher%' ORDER BY name");
    while($r = $q->fetch_assoc()) $teachers[] = ['id'=>$r['id'],'name'=>$r['name']];
}
// ensure at least current session user is option
if(empty($teachers)){
    $teachers[] = ['id'=>$_SESSION['user_id'],'name'=>$_SESSION['name'] ?? ''];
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
    <div class="icon">📋</div>
    <div class="icon">🗓</div>
  </aside>

  <main class="main">
    <div class="header-row">
      <h1 class="page-title">Pemesanan Lab</h1>
    </div>

    <div class="container">
      <div class="form-card">
        <form method="post" action="/Projek_kik_tim_1/proses_reservasi.php" class="form-grid" novalidate>
          <label>Nama Guru</label>
          <select name="teacher_id" required>
            <?php foreach($teachers as $t): ?>
              <option value="<?=htmlspecialchars($t['id'])?>" <?php if((int)$t['id']==(int)($_SESSION['user_id']??0)) echo 'selected'; ?>><?=htmlspecialchars($t['name'])?></option>
            <?php endforeach; ?>
          </select>

          <label>Mata Pelajaran</label>
          <input type="text" name="subject" placeholder="Contoh: Matematika, Fisika" required>

          <label>Laboratorium</label>
          <select name="lab" required>
            <option value="">-- Pilih Laboratorium --</option>
            <?php foreach($labs as $l): ?>
              <option value="<?=htmlspecialchars($l)?>"><?=htmlspecialchars($l)?></option>
            <?php endforeach; ?>
          </select>

          <!-- Jadwal: dropdown (tanggal & waktu dihapus) -->
          <label>Jadwal</label>
          <select id="schedule_select" name="schedule">
            <option value="">-- Pilih Jadwal atau gunakan field di bawah --</option>
            <?php foreach($schedules as $val => $label): ?>
              <option value="<?=htmlspecialchars($val)?>"><?=htmlspecialchars($label)?></option>
            <?php endforeach; ?>
          </select>

          <div class="form-actions">
            <button class="btn-primary" type="submit">PESAN</button>
            <span class="note">Pastikan data benar sebelum menekan Pesan.</span>
          </div>
        </form>

        <div style="margin-top:18px">
          <?php
            $back = '/Projek_kik_tim_1/dashboard_guru.php';
            if(!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'){
              $back = '/Projek_kik_tim_1/dashboard_admin.php';
            }
          ?>
          <a class="btn" href="<?= htmlspecialchars($back) ?>">← Kembali ke Dashboard</a>
        </div>

      </div>
    </div>

  </main>
</div>

</body>
</html>