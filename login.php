<?php
session_start();
if(isset($_SESSION['user_id'])){
  if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'){
    header('Location: dashboard_admin.php'); exit;
  } else {
    header('Location: dashboard_guru.php'); exit;
  }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Lab Booking</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/login.css">
</head>
<body>

<div class="login-page">

  <div class="login-left">
    <div class="brand-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="#7DD6B3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="18" height="18" rx="3"/>
        <path d="M7 8h10M7 12h10M7 16h6"/>
      </svg>
    </div>
    <h1 class="left-title">Sistem <span>Reservasi</span><br>Lab Bahasa</h1>
    <p class="left-sub">Platform pemesanan ruang laboratorium bahasa yang terintegrasi untuk seluruh civitas akademika.</p>
    <div class="feature-list">
      <div class="feature-item"><div class="feature-dot"></div><span class="feature-text">Jadwal real-time & manajemen ruang</span></div>
      <div class="feature-item"><div class="feature-dot"></div><span class="feature-text">Persetujuan reservasi oleh admin</span></div>
      <div class="feature-item"><div class="feature-dot"></div><span class="feature-text">Riwayat & status booking lengkap</span></div>
    </div>
  </div>

  <div class="login-right">
    <div class="login-box">
      <h2 class="login-heading">Selamat datang</h2>
      <p class="login-sub">Masuk ke akun Anda untuk melanjutkan</p>

      <?php if(isset($_GET['error'])): ?>
        <div class="error"><?= htmlspecialchars($_GET['error']) ?></div>
      <?php endif; ?>

      <form method="post" action="proses_login.php">
        <div class="field">
          <label for="username">Username</label>
          <div class="input-icon-wrap">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
              </svg>
            </span>
            <input type="text" id="username" name="username" placeholder="Masukkan username" required autocomplete="username">
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="input-icon-wrap">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <rect x="3" y="11" width="18" height="11" rx="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
              </svg>
            </span>
            <input type="password" id="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
          </div>
        </div>

      

        <button type="submit" class="btn-login">Masuk</button>
      </form>
    </div>
  </div>

</div>
</body>
</html>