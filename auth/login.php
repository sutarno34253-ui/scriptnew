<?php
// auth/login.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../app/config/mainconfig.php';

$page_type = 'auth';
$page_name = 'Login';

$result_set  = mysqli_query($db, "SELECT web_logo FROM settings WHERE id = 1 LIMIT 1");
$web_setting = $result_set ? mysqli_fetch_assoc($result_set) : [];

function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

if (isset($_SESSION['user_id']) && isset($_SESSION['x_uniqueid'])) {
    $check_user = $model->db_query($db, "*", "users", "id = '" . protect($_SESSION['user_id']) . "' AND x_uniqueid = '" . protect($_SESSION['x_uniqueid']) . "'");
    if ($check_user['count'] !== 1) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ' . base_url() . 'auth/login.php');
        exit;
    } else {
        header('Location: ' . base_url());
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    if ($_POST['ajax_action'] === 'do_login') {
        $phone = protect(trim($_POST['phone']));
        $phone = preg_replace('/^(?:\+62|62|0)?/', '62', $phone);
        $password = trim($_POST['password']);
        $check_user = $model->db_query($db, "*", "users", "phone = '" . $phone . "'");

        if ($check_user['count'] == 1 && password_verify($password, $check_user['rows']['password'])) {
            $uniqueid = time();
            $_SESSION['user_id'] = $check_user['rows']['id'];
            $_SESSION['x_uniqueid'] = $uniqueid;

            $model->db_update($db, "users", ['x_uniqueid' => $uniqueid], "id = '" . $check_user['rows']['id'] . "'");
            $model->db_insert($db, "login_logs", ['user_id' => $check_user['rows']['id'], 'ip_address' => getUserIP(), 'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 'created_at' => date('Y-m-d H:i:s')]);
            echo json_encode(['success' => true, 'redirect' => base_url()]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Nomor HP atau Password salah']);
        }
    }
    exit;
}

$nama_web    = htmlspecialchars($web['title'] ?? 'P-Force');
$reff        = isset($_GET['reff']) ? htmlspecialchars($_GET['reff']) : '';
$web_logo    = !empty($web_setting['web_logo']) ? base_url() . 'assets/images/' . htmlspecialchars($web_setting['web_logo']) : base_url() . 'assets/img/logo.png';
$web_favicon = !empty($web_setting['web_logo']) ? base_url() . 'assets/images/' . htmlspecialchars($web_setting['web_logo']) : base_url() . 'assets/img/favicon.ico';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<title>Masuk | <?= $nama_web ?></title>
<link rel="icon" type="image/png" href="<?= $web_favicon ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Style auth untuk login/register ditentukan oleh assets/css/auth-bibit.css (CSS inline dimatikan) -->
<style id="auth-login-inline-disabled"></style>
<link rel="stylesheet" href="<?= base_url('assets/css/auth-bibit.css') ?>?v=20260601-26">

<style id="tsel-auth-mobile-redesign-disabled">
@media (max-width:719px){
  :root{
    --tsel-red:#e60028;
    --tsel-red-dark:#b90022;
    --tsel-blue:#0065b3;
    --tsel-blue-soft:#e9f4ff;
    --tsel-ink:#111827;
    --tsel-muted:#697588;
    --tsel-card:#ffffff;
    --tsel-bg:#f5f7fb;
    --tsel-line:rgba(17,24,39,.08);
    --tsel-shadow:0 18px 42px rgba(17,24,39,.12);
  }
  html,body{background:var(--tsel-bg)!important;color:var(--tsel-ink)!important}
  body::before{
    background:
      linear-gradient(180deg,#fff4f6 0%,#f7f9ff 42%,#eef6ff 100%)!important;
  }
  .screen{background:transparent!important}
  .phone-frame{
    width:100%!important;
    max-width:460px!important;
    min-height:100dvh!important;
    background:var(--tsel-bg)!important;
    box-shadow:none!important;
    padding-bottom:96px!important;
  }
  .top-surface{
    min-height:316px!important;
    padding:12px 14px 116px!important;
    border-radius:0 0 32px 32px!important;
    background:linear-gradient(140deg,#ed1b3b 0%,#d50027 42%,#0065b3 100%)!important;
    box-shadow:0 22px 48px rgba(214,0,39,.22)!important;
  }
  .top-surface::before{
    inset:-76px -72px auto auto!important;
    width:290px!important;
    height:210px!important;
    border:0!important;
    border-radius:56px!important;
    background:linear-gradient(135deg,rgba(255,255,255,.22),rgba(255,255,255,.04))!important;
    transform:rotate(18deg)!important;
  }
  .top-surface::after{
    left:-80px!important;
    right:-80px!important;
    bottom:-74px!important;
    width:auto!important;
    height:142px!important;
    border-radius:50% 50% 0 0!important;
    background:rgba(255,255,255,.16)!important;
    transform:none!important;
  }
  .app-bar{
    padding:8px!important;
    border:1px solid rgba(255,255,255,.24)!important;
    border-radius:24px!important;
    background:rgba(255,255,255,.13)!important;
    backdrop-filter:blur(18px)!important;
  }
  .brand-mark{
    width:44px!important;
    height:44px!important;
    border:0!important;
    border-radius:17px!important;
    background:#fff!important;
    box-shadow:0 12px 26px rgba(60,0,16,.18)!important;
  }
  .brand-mark img{width:31px!important;height:31px!important;padding:2px!important}
  .brand-name span{font-size:10px!important;color:rgba(255,255,255,.74)!important}
  .brand-name strong{font-size:17px!important;letter-spacing:0!important}
  .ghost-action{
    width:43px!important;
    height:43px!important;
    border-radius:17px!important;
    background:#fff!important;
    color:var(--tsel-red)!important;
    border:0!important;
    box-shadow:0 12px 26px rgba(60,0,16,.14)!important;
  }
  .balance-card{
    margin-top:18px!important;
    padding:16px!important;
    border-radius:30px!important;
    background:#fff!important;
    border:1px solid rgba(255,255,255,.88)!important;
    box-shadow:0 24px 56px rgba(83,0,20,.18)!important;
  }
  .balance-card::before{
    height:6px!important;
    inset:0 18px auto!important;
    border-radius:0 0 999px 999px!important;
    background:linear-gradient(90deg,var(--tsel-red),#ff6a7e,var(--tsel-blue))!important;
  }
  .balance-card::after{display:none!important}
  .signal-dot{background:linear-gradient(145deg,var(--tsel-red),var(--tsel-red-dark))!important;border-radius:18px!important}
  .balance-label{color:#7b8596!important;letter-spacing:.08em!important}
  .balance-value{
    margin-top:6px!important;
    color:var(--tsel-red)!important;
    font-size:31px!important;
    letter-spacing:0!important;
  }
  .secure-chip{background:#fff1f4!important;color:var(--tsel-red)!important}
  .card-line{
    height:7px!important;
    margin:15px 0 13px!important;
    background:linear-gradient(90deg,var(--tsel-red),#ff8a9a,var(--tsel-blue))!important;
  }
  .mini-stat{
    border-radius:18px!important;
    background:#f8fafc!important;
    border:1px solid var(--tsel-line)!important;
    box-shadow:none!important;
  }
  .content-panel{
    margin:-84px 12px 0!important;
    padding-bottom:112px!important;
  }
  .quick-menu{
    gap:8px!important;
    padding:10px!important;
    border-radius:30px!important;
    background:rgba(255,255,255,.96)!important;
    box-shadow:var(--tsel-shadow)!important;
  }
  .tile-icon{
    width:48px!important;
    height:48px!important;
    border-radius:20px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
    box-shadow:none!important;
  }
  .quick-tile:nth-child(2) .tile-icon{background:#eef8ff!important;color:var(--tsel-blue)!important}
  .quick-tile:nth-child(3) .tile-icon{background:#fff7e6!important;color:#e68a00!important}
  .quick-tile:nth-child(4) .tile-icon{background:#eff6ff!important;color:#175cd3!important}
  .quick-tile span{font-size:10px!important;color:#263244!important}
  .login-sheet{
    margin-top:14px!important;
    padding:18px!important;
    border-radius:32px!important;
    background:#fff!important;
    border:1px solid rgba(255,255,255,.9)!important;
    box-shadow:0 18px 38px rgba(17,24,39,.1)!important;
  }
  .sheet-title{display:block!important;margin-bottom:18px!important}
  .sheet-title h2{font-size:24px!important;letter-spacing:0!important;color:var(--tsel-ink)!important}
  .sheet-title p{max-width:none!important;color:var(--tsel-muted)!important}
  .register-pill{margin-top:12px!important;background:#fff0f3!important;color:var(--tsel-red)!important}
  .input-card{
    min-height:66px!important;
    border-radius:24px!important;
    background:#f8fafc!important;
    border:1px solid var(--tsel-line)!important;
  }
  .input-card:focus-within{
    background:#fff!important;
    border-color:rgba(230,0,40,.34)!important;
    box-shadow:0 0 0 4px rgba(230,0,40,.1)!important;
  }
  .input-icon,.icon-btn{
    border-radius:18px!important;
    background:#fff0f3!important;
    color:var(--tsel-red)!important;
  }
  .dial,.input-card input{color:var(--tsel-ink)!important}
  .switch-note a{color:var(--tsel-red)!important}
  .submit-btn{
    min-height:60px!important;
    border-radius:23px!important;
    background:linear-gradient(135deg,var(--tsel-red),#ff4d64 45%,var(--tsel-blue))!important;
    box-shadow:0 18px 34px rgba(230,0,40,.24)!important;
  }
  .support-strip{grid-template-columns:1fr 1fr!important;gap:10px!important}
  .support-card{
    border-radius:24px!important;
    background:#fff!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .support-card::after{background:linear-gradient(90deg,var(--tsel-red),rgba(0,101,179,.28))!important}
  .mini-icon{background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important}
  .auth-bottom-nav{
    position:fixed;
    left:50%;
    bottom:calc(10px + env(safe-area-inset-bottom));
    z-index:60;
    width:calc(100% - 22px);
    max-width:438px;
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:6px;
    padding:7px;
    border:1px solid rgba(255,255,255,.82);
    border-radius:28px;
    background:rgba(255,255,255,.9);
    box-shadow:0 20px 48px rgba(17,24,39,.18);
    transform:translateX(-50%);
    backdrop-filter:blur(22px);
  }
  .auth-nav-tab{
    min-width:0;
    min-height:58px;
    display:grid;
    place-items:center;
    align-content:center;
    gap:4px;
    border-radius:22px;
    color:#667085;
    font-size:9px;
    font-weight:900;
  }
  .auth-nav-tab svg{width:20px;height:20px}
  .auth-nav-tab.active{
    color:#fff;
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue));
    box-shadow:0 12px 24px rgba(230,0,40,.22);
  }
}
@media (max-width:360px){
  .balance-value{font-size:28px!important}
  .quick-menu{gap:6px!important}
  .auth-bottom-nav{width:calc(100% - 16px);padding:6px}
}
</style>
<style id="tsel-auth-mobile-stability-fix-disabled">
@media (max-width:719px){
  body{background:#f5f7fb!important}
  body::before{
    background:linear-gradient(180deg,#fff3f5 0%,#f6f8fc 46%,#eef6ff 100%)!important;
  }
  .phone-frame{
    width:100%!important;
    max-width:none!important;
    background:#f5f7fb!important;
    overflow:visible!important;
  }
  .top-surface{
    min-height:auto!important;
    padding:12px 14px 22px!important;
    border-radius:0 0 30px 30px!important;
    overflow:hidden!important;
  }
  .top-surface::before{
    display:block!important;
    width:230px!important;
    height:150px!important;
    right:-72px!important;
    top:-54px!important;
    border-radius:42px!important;
  }
  .top-surface::after{display:none!important}
  .balance-card{
    margin-top:14px!important;
    padding:14px!important;
    border-radius:28px!important;
  }
  .balance-card::before{
    content:""!important;
    position:absolute!important;
    display:block!important;
    height:5px!important;
    left:18px!important;
    right:18px!important;
    top:0!important;
    background:linear-gradient(90deg,#e60028,#ff6d7e,#0065b3)!important;
  }
  .content-panel{
    margin:12px 12px 0!important;
    padding-bottom:116px!important;
  }
  .quick-menu,.login-sheet,.support-card{
    transform:none!important;
  }
  .quick-menu::before,.quick-menu::after,
  .login-sheet::before,.login-sheet::after,
  .support-card::before{
    display:none!important;
  }
  .quick-menu{
    width:100%!important;
    margin:0!important;
    padding:8px!important;
    border-radius:28px!important;
    background:#fff!important;
  }
  .quick-tile{gap:5px!important;padding:3px 1px!important}
  .tile-icon{width:42px!important;height:42px!important;border-radius:17px!important}
  .quick-tile span{font-size:9px!important}
  .login-sheet{
    position:relative!important;
    width:100%!important;
    margin:14px 0 0!important;
    padding:16px!important;
    border-radius:28px!important;
    background:#fff!important;
  }
  .login-sheet::before{
    content:""!important;
    display:block!important;
    position:absolute!important;
    top:0!important;
    left:18px!important;
    width:70px!important;
    height:5px!important;
    border-radius:0 0 999px 999px!important;
    background:linear-gradient(90deg,#e60028,#0065b3)!important;
  }
  .sheet-title{margin-top:4px!important;margin-bottom:12px!important}
  .sheet-title h2{font-size:22px!important;line-height:1.15!important}
  .sheet-title p{margin-top:5px!important;line-height:1.45!important}
  .input-card{
    min-height:58px!important;
    padding:10px 12px!important;
  }
  .input-icon,.icon-btn{width:38px!important;height:38px!important;flex-basis:38px!important}
  .field-stack{gap:9px!important}
  .option-row{
    flex-direction:row!important;
    align-items:center!important;
    margin:14px 2px 15px!important;
  }
  .submit-btn{min-height:58px!important}
  .support-strip{
    margin-top:14px!important;
  }
  .support-card::after{
    top:0!important;
    height:4px!important;
  }
  .auth-bottom-nav{
    width:calc(100% - 20px)!important;
    max-width:440px!important;
  }
}
@media (max-width:360px){
  .content-panel{margin-left:10px!important;margin-right:10px!important}
  .quick-menu{grid-template-columns:repeat(4,minmax(0,1fr))!important}
  .tile-icon{width:42px!important;height:42px!important}
  .quick-tile span{font-size:9px!important}
  .sheet-title h2{font-size:21px!important}
  .support-strip{grid-template-columns:1fr!important}
}
</style>
<link rel="stylesheet" href="<?= base_url('assets/css/auth-bibit.css') ?>?v=20260601-26">
</head>
<body class="auth-login-page">
<div class="screen">
  <main class="phone-frame">
    <section class="top-surface">
      <header class="app-bar">
        <a href="<?= base_url() ?>" class="brand-lockup" aria-label="<?= $nama_web ?>">
          <span class="brand-mark"><img src="<?= $web_logo ?>" alt="<?= $nama_web ?>"></span>
          <span class="brand-name">
            <span>Investasi digital</span>
            <strong><?= $nama_web ?></strong>
          </span>
        </a>
        <button class="ghost-action" type="button" aria-label="Pusat keamanan" id="securityInfo">
          <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.4-2.8 8.3-7 9.7-4.2-1.4-7-5.3-7-9.7V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.3 12.2l1.8 1.8 3.8-4"/></svg>
        </button>
      </header>
    </section>

    <section class="content-panel">
      <section class="login-sheet" id="loginSheet">
        <div class="sheet-title">
          <div>
            <h2>Masuk ke akun</h2>
            <p>Pantau portofolio, saldo, dan peluang investasi dari satu dashboard yang ringan.</p>
          </div>
          <a href="register.php<?= !empty($reff) ? '?reff='.$reff : '' ?>" class="register-pill">Buat akun</a>
        </div>

        <form id="loginForm" autocomplete="on" novalidate>
          <div class="field-stack">
            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 18h4"/></svg>
              </span>
              <div class="input-main">
                <label for="phone">Nomor WhatsApp</label>
                <div class="phone-line">
                  <span class="dial">+62</span>
                  <input type="tel" id="phone" placeholder="812 3456 7890" inputmode="numeric" autocomplete="tel" required>
                </div>
              </div>
            </div>

            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 10V7a5 5 0 00-10 0v3"/><rect x="4" y="10" width="16" height="11" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2"/></svg>
              </span>
              <div class="input-main">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
              </div>
              <button type="button" class="icon-btn" id="togglePassword" aria-label="Tampilkan kata sandi">
                <svg id="eyeIcon" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.6-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.6 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>

          <button type="submit" class="submit-btn" id="submitBtn">
            <span>Lanjutkan</span>
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
          </button>
        </form>

        <p class="switch-note">
          Belum punya akses?
          <a href="register.php<?= !empty($reff) ? '?reff='.$reff : '' ?>">Daftar sekarang</a>
        </p>
      </section>

      <section class="support-strip" aria-label="Informasi tambahan">
        <article class="support-card">
          <span class="mini-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 4.5-3.2 8.5-8 9.5C7.2 20.5 4 16.5 4 12V7l8-4z"/></svg></span>
          <div class="support-copy"><strong>Privasi akun</strong><span>Akses akun diproses dengan validasi aman.</span></div>
        </article>
        <article class="support-card">
          <span class="mini-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11h10M7 15h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-4.6-7.9"/></svg></span>
          <div class="support-copy"><strong>Mobile first</strong><span>Tampilan ringan untuk investor aktif.</span></div>
        </article>
      </section>
    </section>
    <nav class="auth-bottom-nav auth-bottom-nav-login" aria-label="Navigasi utama">
      <a class="auth-nav-tab active" href="javascript:void(0)" id="bottomLogin">
        <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3"/></svg>
        <span>Masuk</span>
      </a>
      <a class="auth-nav-tab" href="register.php<?= !empty($reff) ? '?reff='.$reff : '' ?>">
        <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6M22 11h-6"/></svg>
        <span>Daftar</span>
      </a>
    </nav>
  </main>
</div>

<div class="loading-overlay" id="loadingOv" aria-live="polite" aria-busy="true">
  <div class="loader-card">
    <div class="loader-mark">
      <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.4-2.8 8.3-7 9.7-4.2-1.4-7-5.3-7-9.7V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.7 1.7 3.7-4"/></svg>
    </div>
    <strong>Memverifikasi akun</strong>
    <span>Sebentar, kami sedang membuka sesi Anda.</span>
  </div>
</div>

<script>
const submitDefault = '<span>Lanjutkan</span><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>';

function showInfo(title, text) {
  Swal.fire({
    icon: 'info',
    title: title,
    text: text,
    confirmButtonText: 'Mengerti'
  });
}

document.getElementById('togglePassword').addEventListener('click', function () {
  const password = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  const isHidden = password.type === 'password';
  password.type = isHidden ? 'text' : 'password';
  this.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  icon.innerHTML = isHidden
    ? '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.7 10.7A2 2 0 0012 14a2 2 0 001.3-.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.9 5.7A9.8 9.8 0 0112 5.5c5.9 0 9.5 6.5 9.5 6.5a15.8 15.8 0 01-3 3.7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.5 6.8C3.9 8.6 2.5 12 2.5 12s3.6 6.5 9.5 6.5c1.5 0 2.8-.4 4-1"/>' 
    : '<path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.6-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.6 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>';
});

document.getElementById('securityInfo').addEventListener('click', function () {
  showInfo('Pusat Keamanan', 'Pastikan Anda login hanya melalui halaman resmi dan jangan pernah membagikan kata sandi kepada siapa pun.');
});

document.getElementById('bottomLogin').addEventListener('click', function () {
  document.getElementById('loginSheet').scrollIntoView({ behavior: 'smooth', block: 'start' });
  document.getElementById('phone').focus();
});

$('#loginForm').on('submit', function(e) {
  e.preventDefault();
  const phone = $.trim($('#phone').val());
  const password = $.trim($('#password').val());

  if (!phone || !password) {
    Swal.fire({
      icon: 'warning',
      title: 'Data belum lengkap',
      text: 'Isi nomor WhatsApp dan kata sandi terlebih dahulu.',
      confirmButtonText: 'Lengkapi'
    });
    return;
  }

  $('#loadingOv').addClass('show');
  $('#submitBtn').prop('disabled', true).html('<span>Memproses...</span>');

  $.ajax({
    url: window.location.pathname,
    type: 'POST',
    data: { ajax_action: 'do_login', phone: phone, password: password },
    dataType: 'json',
    success: function(res) {
      if (res.success) {
        window.location.href = res.redirect || '/';
      } else {
        $('#loadingOv').removeClass('show');
        $('#submitBtn').prop('disabled', false).html(submitDefault);
        Swal.fire({
          icon: 'error',
          title: 'Autentikasi gagal',
          text: res.message || 'Nomor atau kata sandi tidak valid.',
          confirmButtonText: 'Coba Lagi'
        });
      }
    },
    error: function() {
      $('#loadingOv').removeClass('show');
      $('#submitBtn').prop('disabled', false).html(submitDefault);
      Swal.fire({
        icon: 'error',
        title: 'Koneksi terputus',
        text: 'Periksa koneksi Anda lalu coba kembali.',
        confirmButtonText: 'Tutup'
      });
    }
  });
});
</script>
</body>
</html>
