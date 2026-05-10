<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}
require 'db.php';

// tangkap flash message dari session
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// helper cek tabel (reuse)
function table_exists($conn, $name){
    $res = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($name)."'");
    return $res && $res->num_rows>0;
}

// kalender minggu berjalan (Senin - Jumat)
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
// waktu-slot yang ingin ditampilkan (sesuaikan jika perlu)
$timeSlots = ['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00'];

// --- GANTI: tentukan $today berdasarkan query param (date atau month) jika tersedia ---
$today = new DateTimeImmutable('today');
if(!empty($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])){
    try { $today = new DateTimeImmutable($_GET['date']); } catch(Exception $e){ /* ignore */ }
} elseif(!empty($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month'])){
    try { $today = new DateTimeImmutable($_GET['month'].'-01'); } catch(Exception $e){ /* ignore */ }
}

// hitung tanggal Monday dan Friday minggu ini
$weekday = (int)$today->format('N'); // 1 (Mon) .. 7 (Sun)
$monday = $today->modify('-'.($weekday - 1).' days')->format('Y-m-d');
$friday = $today->modify('+'.(5 - $weekday).' days')->format('Y-m-d');

// ambil reservasi pada rentang minggu ini (status bukan batal)
$events = [];
if(table_exists($conn, 'reservations')){
    $stmt = $conn->prepare("SELECT id, user_id, subject, lab, date, start_time, end_time, status FROM reservations WHERE date BETWEEN ? AND ? AND status <> 'batal'");
    if($stmt){
        $stmt->bind_param('ss',$monday,$friday);
        $stmt->execute();
        $res = $stmt->get_result();
        while($r = $res->fetch_assoc()){
            $dayName = date('l', strtotime($r['date'])); // Monday..Sunday
            if(!in_array($dayName, $days)) continue; // hanya Sen-Fri
            $start = substr($r['start_time'],0,5); // HH:MM
            // simpan beberapa event per slot
            $events[$dayName][$start][] = $r;
        }
    }
}

// tambahan: buat array opsi bulan sekitar bulan yang dipilih
$months = [];
$base = new DateTimeImmutable($today->format('Y-m-01'));
for($i = -6; $i <= 6; $i++){
    $m = $base->modify(($i>0?'+':'').$i.' month');
    $months[$m->format('Y-m')] = $m->format('F Y');
}

// highlight params (dikirim dari proses_reservasi.php)
$highlight_date = isset($_GET['date']) ? $_GET['date'] : '';
$highlight_start = isset($_GET['start']) ? $_GET['start'] : '';
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Jadwal Lab</title>
<link rel="stylesheet" href="/Projek_kik_tim_1/assets/style.css">
<style>
/* inline minimal highlight style */
.slot-highlight { outline: 3px solid #0ea5a4; background: rgba(14,165,164,0.08); border-radius:6px; box-shadow: 0 4px 12px rgba(2,6,23,0.06); }
.flash { padding:10px 12px; border-radius:6px; margin-bottom:12px; }
.flash-success { background:#ecfeff; color:#065f46; border:1px solid #67f6e6; }
.flash-error { background:#ffefef; color:#7f1d1d; border:1px solid #fca5a5; }
</style>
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
      <div class="header-row">
        <div class="page-title" id="jadwal_title_wrapper" style="display:flex;align-items:center;gap:12px;">
          <div id="jadwal_title_text" style="font-size:24px;font-weight:700;">Jadwal Lab</div>
          <div id="jadwal_week_display" style="font-size:18px;color:#334155;"></div>
          <button id="jadwal_edit_btn" title="Ubah minggu" style="background:transparent;border:none;cursor:pointer;font-size:18px;">✏️</button>
          <input type="date" id="jadwal_date_input" style="display:none;margin-left:8px;" />
        </div>
      </div>

      <div class="card">
        <!-- tampilkan flash jika ada -->
        <?php if($flash_success): ?>
          <div class="flash flash-success"><?=htmlspecialchars($flash_success)?></div>
        <?php endif; ?>
        <?php if($flash_error): ?>
          <div class="flash flash-error"><?=htmlspecialchars($flash_error)?></div>
        <?php endif; ?>

        <div class="calendar-wrap">
          <div class="calendar-header">
            <!-- month selector (dihasilkan dinamis) -->
            <select class="month-select" id="monthSelect" aria-label="Pilih bulan">
              <?php foreach($months as $val => $label): ?>
                <option value="<?=htmlspecialchars($val)?>" <?php if($val===($today->format('Y-m'))) echo 'selected'; ?>><?=htmlspecialchars($label)?></option>
              <?php endforeach; ?>
            </select>
            <div style="color:#6b7280">Minggu ini: <?=htmlspecialchars($monday)?> sampai <?=htmlspecialchars($friday)?></div>
          </div>

          <div class="calendar" role="table" aria-label="Jadwal mingguan">
            <div></div>
            <?php foreach($days as $d): ?>
              <div class="day-head"><?=htmlspecialchars($d)?></div>
            <?php endforeach; ?>

            <?php foreach($timeSlots as $t): ?>
              <div class="time-col time-slot"><?=htmlspecialchars($t)?></div>
              <?php foreach($days as $d): ?>
                <div class="cell <?php if(empty($events[$d][$t])) echo 'empty'; ?>" data-day="<?=htmlspecialchars($d)?>" data-time="<?=htmlspecialchars($t)?>">
                  <?php if(!empty($events[$d][$t])): ?>
                    <?php foreach($events[$d][$t] as $ev): ?>
                      <div class="pill" title="<?=htmlspecialchars($ev['subject'].' — '.$ev['lab'].' ('.$ev['status'].')')?>"">
                        <?=htmlspecialchars($ev['subject'] ?: $ev['lab'] ?: 'Reservasi')?>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="margin-top:12px">
          <a class="btn" href="/Projek_kik_tim_1/dashboard_guru.php">Kembali ke Dashboard</a>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
(function(){
  const display = document.getElementById('jadwal_week_display');
  const editBtn = document.getElementById('jadwal_edit_btn');
  const dateInput = document.getElementById('jadwal_date_input');
  const titleText = document.getElementById('jadwal_title_text');

  // helper format
  function fmt(d){ const y=d.getFullYear(), m=String(d.getMonth()+1).padStart(2,'0'), dd=String(d.getDate()).padStart(2,'0'); return `${y}-${m}-${dd}`; }
  function startOfWeek(date){ const d=new Date(date.getFullYear(),date.getMonth(),date.getDate()); const day=d.getDay(); const diff=(day+6)%7; d.setDate(d.getDate()-diff); return d; }
  function updateDisplayFromDate(date){ const mon=startOfWeek(date); const fri=new Date(mon); fri.setDate(mon.getDate()+4); display.textContent = ` (Minggu ${fmt(mon)} — ${fmt(fri)})`; }

  // inisialisasi: gunakan tanggal yang diset dari server jika ada, fallback ke localStorage atau today
  const serverDate = '<?= $today->format('Y-m-d') ?>';
  try {
    const saved = localStorage.getItem('jadwal_week_date');
    const d = saved ? new Date(saved) : new Date(serverDate);
    updateDisplayFromDate(d);
    dateInput.value = fmt(d);
  } catch(e){ updateDisplayFromDate(new Date(serverDate)); dateInput.value = serverDate; }

  editBtn.addEventListener('click', function(){ dateInput.style.display = dateInput.style.display === 'none' ? 'inline-block' : 'none'; if(dateInput.style.display!=='none') dateInput.focus(); });
  dateInput.addEventListener('change', function(){ if(!this.value) return; const d=new Date(this.value); updateDisplayFromDate(d); try{ localStorage.setItem('jadwal_week_date', this.value); }catch(e){} this.style.display='none'; // reload dengan date param agar server menampilkan minggu terkait
    const params = new URLSearchParams(location.search); params.set('date', this.value); params.delete('month'); location.search = params.toString();
  });

  // month select handler: arahkan ke ?month=YYYY-MM (server akan gunakan bulan untuk menentukan minggu)
  const monthSelect = document.getElementById('monthSelect');
  if(monthSelect){
    monthSelect.addEventListener('change', function(){
      const val = this.value; // YYYY-MM
      if(!val) return;
      const params = new URLSearchParams(location.search);
      params.set('month', val);
      params.delete('date'); // gunakan month param
      location.search = params.toString();
    });
  }

})();
</script>

<script>
(function(){
  // highlight & scroll to booked slot if params provided
  const highlightDate = <?= json_encode($highlight_date) ?>;
  const highlightStart = <?= json_encode($highlight_start) ?>; // format HH:MM
  if(highlightDate && highlightStart){
    try {
      const d = new Date(highlightDate);
      const options = { weekday: 'long' };
      const dayNameEn = d.toLocaleDateString('en-US', options); // e.g. "Monday"
      // normalize first letter uppercase rest lowercase to match server's data-day
      const dayKey = dayNameEn.charAt(0).toUpperCase() + dayNameEn.slice(1);
      // find cell with matching data-day and data-time
      const selector = '.cell[data-day="'+dayKey+'"][data-time="'+highlightStart+'"]';
      const cell = document.querySelector(selector);
      if(cell){
        cell.classList.add('slot-highlight');
        // ensure visible
        cell.scrollIntoView({behavior:'smooth', block:'center'});
      } else {
        // fallback: try matching by time only
        const cell2 = document.querySelector('.cell[data-time="'+highlightStart+'"]');
        if(cell2){
          cell2.classList.add('slot-highlight');
          cell2.scrollIntoView({behavior:'smooth', block:'center'});
        }
      }
    } catch(e){}
  }
})();
</script>
</body>
</html>
