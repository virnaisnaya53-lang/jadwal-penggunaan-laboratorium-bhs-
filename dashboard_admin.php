<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role']!='admin') header('Location: login.php');

require 'db.php';
$uid = $_SESSION['user_id'];

// get notifications (latest decisions)
$notif_q = $conn->prepare("SELECT status, date, start_time, end_time, lab FROM reservations WHERE user_id=? AND status<>'menunggu' ORDER BY decided_at DESC LIMIT 5");
$notif_q->bind_param('i',$uid);
$notif_q->execute();
$notif_res = $notif_q->get_result();

$force_clear = false;
$count_jadwal = 0;
$count_user = 0;
$count_guru = 0;    

$tbl = $conn->query("SHOW TABLES LIKE 'teachers'");
if($tbl && $tbl->num_rows){
    $res = $conn->query("SELECT COUNT(*) AS c FROM teachers");
    if($res){ $r = $res->fetch_assoc(); $count_guru = (int)($r['c'] ?? 0); }
} else {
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
    $res = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role LIKE '%guru%' OR role LIKE '%teacher%'");
    if($res){ $r = $res->fetch_assoc(); $count_guru = (int)($r['c'] ?? 0); }
  }
}

// pending reservations for admin approval
$pend = $conn->query("SELECT r.*, u.name FROM reservations r JOIN users u ON r.user_id=u.id WHERE r.status='menunggu' ORDER BY r.date, r.start_time");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard Admin</title>
<style>
/* shared styles with guru dashboard */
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
    <a class="navlink" href="dashboard_admin.php">🏠 Dashboard</a>
    <a class="navlink" href="reservasi.php">📝 Pemesanan Lab</a>
    <a class="navlink" href="jadwal.php">📅 Jadwal Lab</a>
    <a class="navlink" href="data_guru.php">👩‍🏫 Data Guru</a>
  </aside>

  <main class="content">
    <div class="header-row">
      <h2>Dashboard (Admin)</h2>
      <div style="color:var(--muted)">Role: <?=htmlspecialchars($_SESSION['role'])?></div>
    </div>

    <?php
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

    <div class="section">
      <h3>Permohonan Reservasi (Menunggu)</h3>
      <?php if(!$pend || $pend->num_rows==0): ?>
        <p>Tidak ada permohonan baru.</p>
      <?php else: ?>
        <table class="table">
          <tr><th>Guru</th><th>Tanggal</th><th>Waktu</th><th>Lab</th><th>Subject</th><th>Aksi</th></tr>
          <?php while($r = $pend->fetch_assoc()): ?>
            <tr>
              <td><?=htmlspecialchars($r['name'])?></td>
              <td><?=htmlspecialchars($r['date'])?></td>
              <td><?=substr($r['start_time'],0,5)?> - <?=substr($r['end_time'],0,5)?></td>
              <td><?=htmlspecialchars($r['lab'])?></td>
              <td><?=htmlspecialchars($r['subject'])?></td>
              <td>
                <form style="display:inline" method="post" action="proses_approval.php">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="approve">
                  <button type="submit" class="btn">Approve</button>
                </form>
                <form style="display:inline" method="post" action="proses_approval.php">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="reject">
                  <button type="submit" style="background:#ef4444;color:#fff;border:none;padding:6px 10px;border-radius:6px;">Reject</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </table>
      <?php endif; ?>
    </div>

  </main>
</div>
</body>
</html>