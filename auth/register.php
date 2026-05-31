<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../app/config/mainconfig.php';

$page_type = 'auth';
$page_name = 'Register';
require __DIR__ . '/../app/middlewares/flash_message.php';

$result_set  = mysqli_query($db, "SELECT web_logo FROM settings WHERE id = 1 LIMIT 1");
$web_setting = $result_set ? mysqli_fetch_assoc($result_set) : [];

if (isset($_SESSION['user_id']) && isset($_SESSION['x_uniqueid'])) {
    $check_user = $model->db_query($db, "*", "users", "id = '" . protect($_SESSION['user_id']) . "' AND x_uniqueid = '" . protect($_SESSION['x_uniqueid']) . "'");
    if ($check_user['count'] === 1) {
        header('Location: ' . base_url());
        exit;
    } else {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}

$reff = '';
$reff_locked = false;
if (isset($_GET['reff'])) {
    $check_reff = $model->db_query($db, "id", "users", "referral_code = '" . protect($_GET['reff']) . "'");
    if ($check_reff['count'] == 1) {
        $reff = $_GET['reff'];
        $_SESSION['reff'] = $reff;
        $reff_locked = true;
    } else {
        $check_reff2 = $model->db_query($db, "id", "users", "id = '" . protect($_GET['reff']) . "'");
        if ($check_reff2['count'] == 1) {
            $reff = $_GET['reff'];
            $_SESSION['reff'] = $reff;
            $reff_locked = true;
        }
    }
}
if (empty($reff) && isset($_SESSION['reff'])) {
    $reff = $_SESSION['reff'];
    $reff_locked = true;
}

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']); return trim($ipList[0]); }
    else return $_SERVER['REMOTE_ADDR'];
}

function generateReferralCode($db, $length = 8) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $check = mysqli_query($db, "SELECT id FROM users WHERE referral_code='" . mysqli_real_escape_string($db, $code) . "' LIMIT 1");
    } while ($check && mysqli_num_rows($check) > 0);
    return $code;
}

function autoLogin($db, $model, $config, $user_id) {
    $check_user = $model->db_query($db, "*", "users", "id = '" . $user_id . "'");
    if ($check_user['count'] == 1) {
        $uniqueid = time();
        $_SESSION['user_id'] = $check_user['rows']['id'];
        $_SESSION['x_uniqueid'] = $uniqueid;
        $model->db_update($db, "users", ['x_uniqueid' => $uniqueid], "id = '" . $check_user['rows']['id'] . "'");
        return true;
    }
    return false;
}

function generateVerificationCode($length = 3) {
    $chars = '0123456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    if ($_POST['ajax_action'] === 'do_register') {
        $username = protect(trim($_POST['username'] ?? ''));
        $phone    = protect(trim($_POST['phone'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $verification_code = preg_replace('/\D/', '', trim($_POST['verification_code'] ?? ''));

        if (empty($username)) { echo json_encode(['success'=>false,'message'=>'Nama pengguna tidak boleh kosong']); exit; }
        if (strlen($username) < 3 || strlen($username) > 50) { echo json_encode(['success'=>false,'message'=>'Nama pengguna harus 3-50 karakter']); exit; }
        if (!preg_match('/^62[0-9]{8,13}$/', $phone)) { echo json_encode(['success'=>false,'message'=>'Nomor harus diawali 62 dan valid']); exit; }
        if (strlen($password) < 6) { echo json_encode(['success'=>false,'message'=>'Kata sandi minimal 6 karakter']); exit; }
        if (strlen($verification_code) < 3) { echo json_encode(['success'=>false,'message'=>'Kode verifikasi harus 3 angka']); exit; }
        if (empty($_SESSION['register_verification_code']) || $verification_code !== $_SESSION['register_verification_code']) {
            echo json_encode(['success'=>false,'message'=>'Kode verifikasi tidak sesuai, silakan cek kembali.']);
            exit;
        }

        $raw_refferal = isset($_POST['refferal']) ? protect(trim($_POST['refferal'])) : '';
        $refferal = '';
        if (!empty($raw_refferal)) {
            $check_ref = $model->db_query($db, "id", "users", "referral_code = '" . $raw_refferal . "'");
            if ($check_ref['count'] == 1) {
                $refferal = $check_ref['rows']['id'];
            } else {
                $check_ref2 = $model->db_query($db, "id", "users", "x_uniqueid = '" . $raw_refferal . "'");
                if ($check_ref2['count'] == 1) {
                    $refferal = $check_ref2['rows']['id'];
                } else {
                    $check_ref3 = $model->db_query($db, "id", "users", "id = '" . $raw_refferal . "'");
                    if ($check_ref3['count'] == 1) $refferal = $check_ref3['rows']['id'];
                }
            }
        }

        $user_ip = getUserIP();
        $check_ip = $model->db_query($db, "id", "users", "ip_address = '" . $user_ip . "'");
        if ($check_ip['count'] >= 10) { echo json_encode(['success'=>false,'message'=>'Maksimal 10 akun per perangkat']); exit; }

        $check_phone = $model->db_query($db, "id", "users", "phone = '" . $phone . "'");
        if ($check_phone['count'] > 0) { echo json_encode(['success'=>false,'message'=>'Nomor telepon sudah terdaftar']); exit; }

        $check_uname = $model->db_query($db, "id", "users", "username = '" . $username . "'");
        if ($check_uname['count'] > 0) { echo json_encode(['success'=>false,'message'=>'Nama pengguna sudah digunakan, coba yang lain']); exit; }

        $new_ref_code = generateReferralCode($db);

        $input_datauser = [
            'username'      => $username,
            'phone'         => $phone,
            'password'      => password_hash($password, PASSWORD_DEFAULT),
            'saldo'         => '0',
            'point'         => '0',
            'profit'        => '0',
            'status'        => 'Active',
            'created_at'    => date('Y-m-d H:i:s'),
            'ip_address'    => $user_ip,
            'referral_code' => $new_ref_code,
        ];
        if (!empty($refferal)) $input_datauser['uplink'] = $refferal;

        if ($model->db_insert($db, "users", $input_datauser)) {
            $new_user_id = mysqli_insert_id($db);
            unset($_SESSION['register_verification_code']);
            if (autoLogin($db, $model, $config, $new_user_id)) {
                echo json_encode(['success' => true, 'redirect' => base_url()]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Login otomatis gagal, silakan login manual']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Pendaftaran gagal, coba lagi']);
        }
        exit;
    }
}

$nama_web    = htmlspecialchars($web['title'] ?? 'Website');
$web_logo    = !empty($web_setting['web_logo']) ? base_url() . 'assets/images/' . htmlspecialchars($web_setting['web_logo']) : base_url() . 'assets/img/logo.png';
$web_favicon = !empty($web_setting['web_logo']) ? base_url() . 'assets/images/' . htmlspecialchars($web_setting['web_logo']) : base_url() . 'assets/img/favicon.ico';
$reff_url    = !empty($reff) ? '?reff=' . htmlspecialchars($reff) : '';
$register_verification_code = generateVerificationCode(3);
$_SESSION['register_verification_code'] = $register_verification_code;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<title>Daftar | <?= $nama_web ?></title>
<link rel="icon" type="image/png" href="<?= $web_favicon ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- CSS inline besar dimatikan agar style auth ditentukan oleh assets/css/auth-bibit.css -->
<style id="auth-register-inline-disabled"></style>
<link rel="stylesheet" href="<?= base_url('assets/css/auth-premium.css') ?>?v=20260531">
<link rel="stylesheet" href="<?= base_url('assets/css/auth-ultra.css') ?>?v=20260531-6">
<link rel="stylesheet" href="<?= base_url('assets/css/auth-vault.css') ?>?v=20260531-2">
<link rel="stylesheet" href="<?= base_url('assets/css/auth-gopay.css') ?>?v=20260531-1">
<style id="tsel-register-mobile-redesign">
@media (max-width:719px){
  :root{
    --tsel-red:#e60028;
    --tsel-red-dark:#b90022;
    --tsel-blue:#0065b3;
    --tsel-ink:#111827;
    --tsel-muted:#697588;
    --tsel-bg:#f5f7fb;
    --tsel-line:rgba(17,24,39,.08);
    --tsel-shadow:0 18px 42px rgba(17,24,39,.12);
  }
  html,body{background:var(--tsel-bg)!important;color:var(--tsel-ink)!important}
  body::before{
    background:linear-gradient(180deg,#fff4f6 0%,#f7f9ff 42%,#eef6ff 100%)!important;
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
    min-height:348px!important;
    padding:12px 14px 126px!important;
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
  .register-card{
    margin-top:18px!important;
    padding:16px!important;
    border-radius:30px!important;
    background:#fff!important;
    border:1px solid rgba(255,255,255,.88)!important;
    box-shadow:0 24px 56px rgba(83,0,20,.18)!important;
  }
  .register-card::before{
    height:6px!important;
    inset:0 18px auto!important;
    border-radius:0 0 999px 999px!important;
    background:linear-gradient(90deg,var(--tsel-red),#ff6a7e,var(--tsel-blue))!important;
  }
  .card-side{background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important;border-radius:18px!important}
  .register-label{color:#7b8596!important;letter-spacing:.08em!important}
  .register-title{color:var(--tsel-red)!important;font-size:31px!important;letter-spacing:0!important}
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
    margin:-92px 12px 0!important;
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
  .register-sheet{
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
  .sheet-chip{margin-top:12px!important;background:#fff0f3!important;color:var(--tsel-red)!important}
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
  .strength-track{background:#eef2f7!important}
  .verify-card{
    border-radius:26px!important;
    background:linear-gradient(180deg,#fff,#f8fafc)!important;
    border:1px solid var(--tsel-line)!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .verify-status{background:#fff0f3!important;color:var(--tsel-red)!important}
  .verify-status.ok{background:#ecfdf3!important;color:#078348!important}
  .code-box{
    border-radius:22px!important;
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
    box-shadow:0 14px 28px rgba(230,0,40,.18)!important;
  }
  .verify-input-row{
    border-radius:20px!important;
    background:#f8fafc!important;
    border:1px solid var(--tsel-line)!important;
  }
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
  .register-title{font-size:28px!important}
  .verify-grid{grid-template-columns:1fr!important}
  .quick-menu{gap:6px!important}
  .auth-bottom-nav{width:calc(100% - 16px);padding:6px}
}
</style>
<style id="tsel-register-mobile-stability-fix">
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
  .register-card{
    margin-top:14px!important;
    padding:14px!important;
    border-radius:28px!important;
  }
  .register-card::before{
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
  .quick-menu,.register-sheet,.support-card,.verify-card{
    transform:none!important;
  }
  .quick-menu::before,.quick-menu::after,
  .register-sheet::before,.register-sheet::after,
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
  .register-sheet{
    position:relative!important;
    width:100%!important;
    margin:14px 0 0!important;
    padding:16px!important;
    border-radius:28px!important;
    background:#fff!important;
  }
  .register-sheet::before{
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
  .verify-grid{
    grid-template-columns:100px minmax(0,1fr)!important;
  }
  .code-box{min-height:70px!important}
  .submit-btn{min-height:58px!important}
  .support-strip{margin-top:14px!important}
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
  .verify-grid{grid-template-columns:1fr!important}
  .support-strip{grid-template-columns:1fr!important}
}
</style>
<link rel="stylesheet" href="<?= base_url('assets/css/auth-bibit.css') ?>?v=20260601-26">
</head>
<body>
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
        <button class="ghost-action" type="button" aria-label="Informasi keamanan" id="securityInfo">
          <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.4-2.8 8.3-7 9.7-4.2-1.4-7-5.3-7-9.7V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.3 12.2l1.8 1.8 3.8-4"/></svg>
        </button>
      </header>

      <div class="register-card" aria-label="Ringkasan pendaftaran">
        <div class="register-top">
          <div class="register-copy">
            <span class="card-side" aria-hidden="true">
              <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M19 8v6M22 11h-6"/></svg>
            </span>
            <div>
              <span class="register-label">Investor baru</span>
              <strong class="register-title">Mulai</strong>
            </div>
          </div>
          <span class="secure-chip">
            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15.5A3.5 3.5 0 1112 8a3.5 3.5 0 010 7.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a8 8 0 10-14.8 0"/></svg>
            Aman
          </span>
        </div>
        <div class="card-line"></div>
        <div class="mini-row">
          <div class="mini-stat"><span>Form</span><strong>Ringkas</strong></div>
          <div class="mini-stat"><span>Verifikasi</span><strong>Aman</strong></div>
          <div class="mini-stat"><span>Akses</span><strong>Instan</strong></div>
        </div>
      </div>
    </section>

    <section class="content-panel">
      <section class="register-sheet" id="registerSheet">
        <div class="sheet-title">
          <div>
            <h2>Buat akun baru</h2>
            <p>Daftar cepat untuk mulai memantau saldo, portofolio, dan potensi keuntungan Anda.</p>
          </div>
          <span class="sheet-chip">Auto login</span>
        </div>

        <form id="registerForm" autocomplete="off" novalidate>
          <div class="field-stack">
            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="7" r="4"/></svg>
              </span>
              <div class="input-main">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="username" autocomplete="username" minlength="3" maxlength="50" required>
              </div>
            </div>

            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 18h4"/></svg>
              </span>
              <div class="input-main">
                <label for="phone">Nomor WhatsApp</label>
                <div class="phone-line">
                  <span class="dial">+62</span>
                  <input type="tel" id="phone" name="phone" placeholder="812 3456 7890" inputmode="numeric" autocomplete="tel" required>
                </div>
              </div>
            </div>

            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 10V7a5 5 0 00-10 0v3"/><rect x="4" y="10" width="16" height="11" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2"/></svg>
              </span>
              <div class="input-main">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
              </div>
              <button type="button" class="icon-btn" data-toggle-pass="password" aria-label="Tampilkan kata sandi">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.6-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.6 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>

            <div class="strength-wrap">
              <div class="strength-track"><div class="strength-bar" id="strengthBar"></div></div>
              <div class="meta-note"><span class="dot" id="strengthDot"></span><span id="strengthText">Belum diisi</span></div>
            </div>

            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-2.9 8.5-7 9.8-4.1-1.3-7-5.3-7-9.8V7l7-4z"/></svg>
              </span>
              <div class="input-main">
                <label for="password_confirm">Konfirmasi Sandi</label>
                <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi kata sandi" required>
              </div>
              <button type="button" class="icon-btn" data-toggle-pass="password_confirm" aria-label="Tampilkan kata sandi">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.6-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.6 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>

            <div class="meta-note"><span class="dot" id="confirmDot"></span><span id="confirmText">Belum diisi</span></div>

            <div class="input-card">
              <span class="input-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V8"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8H7.5a2.5 2.5 0 110-5C11 3 12 8 12 8zm0 0h4.5a2.5 2.5 0 100-5C13 3 12 8 12 8z"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h18v4H3z"/></svg>
              </span>
              <div class="input-main">
                <label for="refferal">Kode Undangan <?= $reff_locked ? 'Terkunci' : 'Opsional' ?></label>
                <input type="text" id="refferal" name="refferal" placeholder="Kode referral" value="<?= htmlspecialchars($reff) ?>" <?= $reff_locked ? 'readonly' : '' ?>>
              </div>
            </div>

            <div class="verify-card" id="verifyCard">
              <div class="verify-head">
                <div>
                  <strong>Verifikasi cepat</strong>
                  <span>Masukkan kode yang tampil agar pendaftaran tetap aman.</span>
                </div>
                <span class="verify-status" id="puzzleStatus">PENDING</span>
              </div>
              <div class="verify-grid">
                <div class="code-box" aria-label="Kode verifikasi">
                  <small>Kode</small>
                  <div class="code-value"><?= htmlspecialchars($register_verification_code) ?></div>
                </div>
                <div class="verify-form">
                  <label class="verify-label" for="verification_code">Input 3 angka</label>
                  <div class="verify-input-row">
                    <span class="verify-icon" aria-hidden="true">
                      <svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 13h5"/></svg>
                    </span>
                    <input type="text" id="verification_code" class="verify-input" name="verification_code" placeholder="Masukkan 3 angka" minlength="3" maxlength="3" inputmode="numeric" autocomplete="off" spellcheck="false" required>
                  </div>
                  <div class="verify-foot">Kode berubah otomatis setiap halaman dimuat ulang atau di-refresh.</div>
                </div>
              </div>
            </div>

            <button type="submit" class="submit-btn" id="submitBtn">
              <span>Daftar Sekarang</span>
              <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
            </button>
          </div>
        </form>

        <p class="switch-note">
          Sudah punya akun?
          <a href="login.php<?= $reff_url ?>">Masuk sekarang</a>
        </p>
      </section>

      <section class="support-strip" aria-label="Informasi tambahan">
        <article class="support-card">
          <span class="mini-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 4.5-3.2 8.5-8 9.5C7.2 20.5 4 16.5 4 12V7l8-4z"/></svg></span>
          <div class="support-copy"><strong>Data terlindungi</strong><span>Proses daftar memakai validasi berlapis.</span></div>
        </article>
        <article class="support-card">
          <span class="mini-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11h10M7 15h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-4.6-7.9"/></svg></span>
          <div class="support-copy"><strong>Akses instan</strong><span>Setelah berhasil, akun langsung masuk dashboard.</span></div>
        </article>
      </section>
    </section>
    <nav class="auth-bottom-nav auth-bottom-nav-register" aria-label="Navigasi utama">
      <a class="auth-nav-tab" href="login.php<?= $reff_url ?>">
        <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3"/></svg>
        <span>Masuk</span>
      </a>
      <a class="auth-nav-tab active" href="javascript:void(0)" id="bottomRegister">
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
    <strong>Mendaftarkan akun</strong>
    <span>Sebentar, kami sedang menyiapkan sesi Anda.</span>
  </div>
</div>

<script>
const submitDefault = '<span>Daftar Sekarang</span><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>';

function showInfo(title, text) {
  Swal.fire({
    icon: 'info',
    title: title,
    text: text,
    confirmButtonText: 'Mengerti'
  });
}

function showRegisterSuccess(redirectUrl) {
  Swal.fire({
    html:
      '<div class="register-success-html">' +
        '<div class="register-success-badge">' +
          '<svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>' +
        '</div>' +
        '<div class="register-success-title">Pendaftaran berhasil</div>' +
        '<div class="register-success-text">Akun Anda sudah aktif dan sedang diarahkan ke dashboard.</div>' +
        '<div class="register-success-note">Membuka sesi</div>' +
      '</div>',
    showConfirmButton: false,
    timer: 1700,
    timerProgressBar: true,
    customClass: {
      popup: 'register-success-popup'
    }
  }).then(function() {
    window.location.href = redirectUrl || '/';
  });
}

document.getElementById('securityInfo').addEventListener('click', function() {
  showInfo('Keamanan Pendaftaran', 'Gunakan data yang valid dan jangan pernah membagikan kata sandi akun kepada siapa pun.');
});

document.getElementById('bottomRegister').addEventListener('click', function() {
  document.getElementById('registerSheet').scrollIntoView({ behavior: 'smooth', block: 'start' });
  document.getElementById('username').focus();
});

document.querySelectorAll('[data-toggle-pass]').forEach(function(button) {
  button.addEventListener('click', function() {
    const field = document.getElementById(this.dataset.togglePass);
    const show = field.type === 'password';
    field.type = show ? 'text' : 'password';
    this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    this.innerHTML = show
      ? '<svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.7 10.7A2 2 0 0012 14a2 2 0 001.3-.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.9 5.7A9.8 9.8 0 0112 5.5c5.9 0 9.5 6.5 9.5 6.5a15.8 15.8 0 01-3 3.7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.5 6.8C3.9 8.6 2.5 12 2.5 12s3.6 6.5 9.5 6.5c1.5 0 2.8-.4 4-1"/></svg>'
      : '<svg fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.6-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.6 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  });
});

function checkStrength(pwd) {
  let score = 0;
  if (pwd.length >= 8) score++;
  if (/[A-Z]/.test(pwd)) score++;
  if (/[0-9]/.test(pwd)) score++;
  if (/[^A-Za-z0-9]/.test(pwd)) score++;
  return score;
}

function updateStrength() {
  const pwd = $('#password').val();
  const bar = document.getElementById('strengthBar');
  const dot = document.getElementById('strengthDot');
  const text = document.getElementById('strengthText');
  const levels = [
    { width:'25%', color:varRed(), label:'Sangat lemah' },
    { width:'50%', color:varAmber(), label:'Lemah' },
    { width:'75%', color:'#0b7dff', label:'Cukup kuat' },
    { width:'100%', color:'#15803d', label:'Kuat' }
  ];

  if (!pwd) {
    bar.style.width = '0';
    dot.style.background = '#9caabc';
    text.textContent = 'Belum diisi';
    updateConfirm();
    return;
  }

  const level = levels[Math.min(checkStrength(pwd), 3)];
  bar.style.width = level.width;
  bar.style.background = level.color;
  dot.style.background = level.color;
  text.textContent = level.label;
  updateConfirm();
}

function updateConfirm() {
  const pwd = $('#password').val();
  const confirm = $('#password_confirm').val();
  const dot = document.getElementById('confirmDot');
  const text = document.getElementById('confirmText');

  if (!confirm) {
    dot.style.background = '#9caabc';
    text.textContent = 'Belum diisi';
    return;
  }
  if (pwd === confirm) {
    dot.style.background = '#15803d';
    text.textContent = 'Kata sandi cocok';
  } else {
    dot.style.background = varRed();
    text.textContent = 'Belum sama';
  }
}

function varRed() {
  return getComputedStyle(document.documentElement).getPropertyValue('--red').trim() || '#ef4444';
}

function varAmber() {
  return getComputedStyle(document.documentElement).getPropertyValue('--amber').trim() || '#f59e0b';
}

$('#password').on('input', updateStrength);
$('#password_confirm').on('input', updateConfirm);

const verificationInput = document.getElementById('verification_code');
const puzzleStatus = document.getElementById('puzzleStatus');

function updateVerificationState() {
  const value = verificationInput.value.replace(/\D/g, '').slice(0, 3);
  verificationInput.value = value;
  if (value.length >= 3) {
    puzzleStatus.textContent = 'READY';
    puzzleStatus.classList.add('ok');
  } else {
    puzzleStatus.textContent = 'PENDING';
    puzzleStatus.classList.remove('ok');
  }
}

verificationInput.addEventListener('input', updateVerificationState);
verificationInput.addEventListener('blur', updateVerificationState);

$('#registerForm').on('submit', function(e) {
  e.preventDefault();
  const username = $.trim($('#username').val());
  const phone = $.trim($('#phone').val());
  const password = $.trim($('#password').val());
  const confirmP = $.trim($('#password_confirm').val());
  const refferal = $.trim($('#refferal').val());
  const verificationCode = $.trim($('#verification_code').val()).replace(/\D/g, '').slice(0, 3);

  if (!username || !phone || !password || !confirmP) {
    Swal.fire({ icon:'warning', title:'Data belum lengkap', text:'Lengkapi semua kolom wajib.', confirmButtonText:'Lengkapi' });
    return;
  }
  if (password !== confirmP) {
    Swal.fire({ icon:'warning', title:'Sandi tidak cocok', text:'Konfirmasi kata sandi harus sama.', confirmButtonText:'Periksa' });
    return;
  }
  if (password.length < 6) {
    Swal.fire({ icon:'warning', title:'Sandi terlalu pendek', text:'Minimal 6 karakter.', confirmButtonText:'Perbaiki' });
    return;
  }
  if (verificationCode.length < 3) {
    Swal.fire({ icon:'warning', title:'Verifikasi diperlukan', text:'Masukkan 3 angka kode verifikasi.', confirmButtonText:'Mengerti' });
    return;
  }
  $('#loadingOv').addClass('show');
  $('#submitBtn').prop('disabled', true).html('<span>Memproses...</span>');

  let phoneNum = phone.replace(/\D/g, '');
  if (phoneNum.startsWith('0')) phoneNum = phoneNum.substring(1);
  if (!phoneNum.startsWith('62')) phoneNum = '62' + phoneNum;

  $.ajax({
    url: window.location.pathname,
    type: 'POST',
    data: { ajax_action:'do_register', phone:phoneNum, password:password, username:username, refferal:refferal, verification_code:verificationCode },
    dataType: 'json',
    success: function(res) {
      $('#loadingOv').removeClass('show');
      if (res.success) {
        showRegisterSuccess(res.redirect || '/');
      } else {
        $('#submitBtn').prop('disabled', false).html(submitDefault);
        Swal.fire({ icon:'error', title:'Gagal mendaftar', text: res.message || 'Terjadi kesalahan.', confirmButtonText:'Coba Lagi' });
      }
    },
    error: function() {
      $('#loadingOv').removeClass('show');
      $('#submitBtn').prop('disabled', false).html(submitDefault);
      Swal.fire({ icon:'error', title:'Koneksi terputus', text:'Periksa jaringan lalu coba lagi.', confirmButtonText:'Tutup' });
    }
  });
});
</script>
</body>
</html>
