<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role']!='guru') header('Location: login.php');

require 'db.php';
$uid = $_SESSION['user_id'];

// get notifications (latest decisions for this user)
$notif_q = $conn->prepare("SELECT status, date, start_time, end_time, lab FROM reservations WHERE user_id=? AND status<>'menunggu' ORDER BY decided_at DESC LIMIT 5");
$notif_q->bind_param('i',$uid);
$notif_q->execute();
$notif_res = $notif_q->get_result();

// --- REPLACE: sebelumnya force_clear dan count statis ---
// $force_clear = true; // set true untuk mengosongkan ...
// $count_guru = 6; // ...
// $count_jadwal = 0;
// $count_user = 0;

// NEW: ambil jumlah guru secara dinamis dari DB (fallback ke users.role jika tabel teachers tidak ada)
$force_clear = false;
$count_jadwal = 0;
$count_user = 0;
$count_guru = 0;    

$tbl = $conn->query("SHOW TABLES LIKE 'teachers'");
if($tbl && $tbl->num_rows){
    $res = $conn->query("SELECT COUNT(*) AS c FROM teachers");
    if($res){ $r = $res->fetch_assoc(); $count_guru = (int)($r['c'] ?? 0); }
} else {
  // first check for local JSON storage used by data_guru.php
  $jsonPath = __DIR__ . '/data/teachers.json';
  if(file_exists($jsonPath)){
    $j = @file_get_contents($jsonPath);
    $arr = json_decode($j, true);
    if(is_array($arr)){
      $count_guru = count($arr);
    } else {
      $count_guru = 0;
    }
  } else {
    // fallback: hitung users yang punya role 'guru' atau 'teacher'
    $res = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role LIKE '%guru%' OR role LIKE '%teacher%'");
    if($res){ $r = $res->fetch_assoc(); $count_guru = (int)($r['c'] ?? 0); }
  }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard Guru</title>
<style>
/* new embedded styles to mimic the screenshots */
:root{--nav:#173547;--accent:#1e73be;--card:#fff;--muted:#6b7280}
*{box-sizing:border-box;font-family:Helvetica, Arial, sans-serif}
body{margin:0;background:#f6f7f8;color:#222}
.topbar{background:var(--accent);color:#fff;padding:14px 18px;display:flex;justify-content:space-between;align-items:center}
.topbar a{color:#fff;text-decoration:none;font-weight:600}
.app{display:flex;min-height:calc(100vh - 56px)}
.sidebar{width:220px;background:var(--nav);color:#fff;padding:20px;display:flex;flex-direction:column;gap:12px}
.sidebar .brand{font-size:20px;font-weight:700;margin-bottom:8px}
.navlink{display:flex;align-items:center;gap:10px;padding:10px;border-radius:6px;color:#cfe7f5;text-decoration:none}
.navlink:hover{background:rgba(255,255,255,0.04)}
.content{flex:1;padding:28px}
.header-row{display:flex;justify-content:space-between;align-items:center;gap:10px}
.cards{display:flex;gap:18px;margin:18px 0}
.card{background:var(--card);padding:22px;border-radius:8px;box-shadow:0 6px 14px rgba(13,20,25,0.06);flex:1;text-align:center}
.card h4{margin:0;color:#2b2b2b}
.card p{margin:8px 0 0;font-size:22px;font-weight:700}
.section{background:#fff;border-radius:8px;padding:18px;margin-top:18px;box-shadow:0 6px 18px rgba(12,20,30,0.04)}
.btn{display:inline-block;background:var(--accent);color:#fff;padding:8px 14px;border-radius:6px;text-decoration:none}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th, .table td{padding:10px;border-bottom:1px solid #eee;text-align:left}
.notif-list{list-style:none;padding:0;margin:0}
.notif-list li{padding:8px 10px;border-radius:6px;background:#f3f7fa;margin-bottom:8px}
.reserv-action a{color:var(--accent);text-decoration:none;margin-right:8px}
@media(max-width:800px){
  .app{flex-direction:column}
  .sidebar{width:100%;flex-direction:row;overflow:auto}
  .cards{flex-direction:column}
}
</style>
</head>
<body>
<div class="topbar">
  <div>Laboratorium Sekolah</div>
  <div>Welcome, <?=htmlspecialchars($_SESSION['name'])?> — <a href="logout.php">Logout</a></div>
</div>

<div class="app">
  <aside class="sidebar">
    <div class="brand">Menu</div>
    <a class="navlink" href="dashboard_guru.php">🏠 Dashboard</a>
    <a class="navlink" href="reservasi.php">📝 Pemesanan Lab</a>
    <a class="navlink" href="jadwal.php">📅 Jadwal Lab</a>
    <a class="navlink" href="data_guru.php">👩‍🏫 Data Guru</a>
    <!-- ...existing code... additional links if any ... -->
  </aside>

  <main class="content">
    <div class="header-row">
      <h2>Dashboard</h2>
      <div style="color:var(--muted)">Role: <?=htmlspecialchars($_SESSION['role'])?></div>
    </div>

    <?php
    // tampilkan flash message (jika ada) dan hapus dari session
    if(!empty($_SESSION['flash_success'])){
        echo '<div style="margin-top:12px;padding:10px;border-radius:6px;background:#ecfeff;color:#065f46;border:1px solid #67f6e6;">' . htmlspecialchars($_SESSION['flash_success']) . '</div>';
        unset($_SESSION['flash_success']);
    }
    if(!empty($_SESSION['flash_error'])){
        echo '<div style="margin-top:12px;padding:10px;border-radius:6px;background:#fff5f5;color:#7f1d1d;border:1px solid #fca5a5;">' . htmlspecialchars($_SESSION['flash_error']) . '</div>';
        unset($_SESSION['flash_error']);
    }
    ?>

    <div class="cards">
      <div class="card">
        <h4>Data Guru</h4>
        <p><?= $count_guru ?></p>
        <!-- tombol tambah guru -->
        <!-- <div style="margin-top:10px">
          <a class="btn" href="data_guru.php">Tambah Guru</a>
        </div> -->
      </div>
      <div class="card">
        <h4>Jadwal Lab</h4>
        <p><?= $count_jadwal ?></p>
      </div>
      <div class="card">
        <h4>User</h4>
        <p><?= $count_user ?></p>
      </div>
    </div>

    <div class="section" style="display:flex;gap:18px;flex-wrap:wrap">
      <div style="flex:1;min-width:300px">
        <h3>Notifikasi Terakhir</h3>
        <?php if($force_clear || $notif_res->num_rows==0): ?>
          <p class="muted">Tidak ada notifikasi.</p>
        <?php else: ?>
          <ul class="notif-list">
            <?php while($r = $notif_res->fetch_assoc()): ?>
              <li><?=htmlspecialchars($r['status'])?> — <?=htmlspecialchars($r['lab'])?> pada <?=htmlspecialchars($r['date'])?> <?=substr($r['start_time'],0,5)?>‑<?=substr($r['end_time'],0,5)?></li>
            <?php endwhile; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div style="flex:1;min-width:320px">
        <h3>Buat Reservasi Cepat</h3>
        <a class="btn" href="reservasi.php">PESAN</a>
        <p style="margin-top:10px;color:var(--muted)">Isi form reservasi untuk memesan laboratorium.</p>
      </div>
    </div>

    <div class="section">
      <h3>Riwayat Reservasi Saya</h3>
      <?php
      $his = $conn->prepare("SELECT * FROM reservations WHERE user_id=? ORDER BY date DESC, start_time DESC");
      $his->bind_param('i',$uid); $his->execute(); $his_r = $his->get_result();
      if($force_clear || $his_r->num_rows==0) echo "<p>Belum ada reservasi.</p>";
      else{
        echo "<table class='table'><tr><th>Tanggal</th><th>Waktu</th><th>Lab</th><th>Mata Pelajaran</th><th>Status</th><th>Aksi</th></tr>";
        while($row=$his_r->fetch_assoc()){
          $date = htmlspecialchars($row['date']);
          $time = htmlspecialchars(substr($row['start_time'],0,5)." - ".substr($row['end_time'],0,5));
          $lab = htmlspecialchars($row['lab']);
          $subject = htmlspecialchars($row['subject']);
          $status = htmlspecialchars($row['status']);
          // aksi berdasarkan status (tampilkan Edit & Batal jika masih menunggu)
          echo "<tr>";
          echo "<td>{$date}</td><td>{$time}</td><td>{$lab}</td><td>{$subject}</td><td>{$status}</td>";
          $status_norm = strtolower(trim($row['status'] ?? ''));
          $is_owner = ((int)$row['user_id'] === (int)$_SESSION['user_id']);
          if($status_norm === 'menunggu' && $is_owner){
            $id = (int)$row['id'];
            // edit_reservation.php harus ada; cancel_reservation.php sudah tersedia
            $edit_link = "/Projek_kik_tim_1/edit_reservation.php?id={$id}";
            $cancel_link = "/Projek_kik_tim_1/cancel_reservation.php?id={$id}";
            echo "<td class='reserv-action'><a href='".htmlspecialchars($edit_link)."'>Edit</a> <a href='".htmlspecialchars($cancel_link)."' onclick=\"return confirm('Batalkan reservasi ini?')\">Batal</a></td>";
          } else {
            echo "<td>
            <!-- TAMBAH: form Hapus kecil (POST) -->
            <form method='post' action='/Projek_kik_tim_1/proses_hapus_reservasi.php' style='display:inline' onsubmit=\"return confirm('Hapus reservasi ini?');\">
              <input type='hidden' name='id' value='".(int)$row['id']."'>
              <button type='submit' class='link' style='background:none;border:none;color:#1d4ed8;cursor:pointer;padding:0;margin-left:8px;'>Hapus</button>
            </form>
            </td>";
          }
          echo "</tr>";
        }
        echo "</table>";
      }
      ?>
    </div>

  </main>
</div>
</body>
</html>