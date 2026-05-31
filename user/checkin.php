<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__.'/../app/config/mainconfig.php';
require __DIR__.'/../app/middlewares/check_session.php';
require __DIR__.'/../app/middlewares/flash_message.php';
require __DIR__.'/../app/middlewares/is_login.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['x_uniqueid'])) {
    $check_user = $model->db_query(
        $db,
        "*",
        "users",
        "id='".protect($_SESSION['user_id'])."' AND x_uniqueid='".protect($_SESSION['x_uniqueid'])."'"
    );
    if ($check_user['count'] !== 1 || $check_user['rows']['status'] != 'Active') {
        logout();
        exit(header("Location:".base_url('auth/login')));
    }
} else {
    exit(header("Location:".base_url('auth/login')));
}

$user_id = $check_user['rows']['id'];
$user_name = $check_user['rows']['username'] ?? 'Member';

if (!function_exists('protect')) {
    function protect($s) { return is_scalar($s) ? trim((string)$s) : ''; }
}

$sq = mysqli_query($db, "SELECT * FROM settings LIMIT 1");
$settings = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name = $settings['title'] ?? 'Platform';
$web_logo = $settings['web_logo'] ?? '';
$bonus_checkin = (!empty($settings['bonus_checkin']) && (int)$settings['bonus_checkin'] > 0) ? (int)$settings['bonus_checkin'] : 1000;

$today = date('Y-m-d');
$cq = mysqli_query($db, "SELECT * FROM daily_checkin WHERE user_id='$user_id' AND tanggal='$today'");
$already = ($cq && mysqli_num_rows($cq) > 0);

if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_checkin'])) {
    if (!$already) {
        mysqli_query($db, "UPDATE users SET saldo=saldo+$bonus_checkin WHERE id='$user_id'");
        mysqli_query($db, "INSERT INTO daily_checkin(user_id,amount,tanggal)VALUES('$user_id','$bonus_checkin','$today')");
        $_SESSION['ci_flash'] = ['type' => 'success', 'amount' => $bonus_checkin];
    }
    header("Location:".base_url('user/checkin'));
    exit;
}

$show_toast = false;
$toast_amount = 0;
if (!empty($_SESSION['ci_flash'])) {
    $show_toast = ($_SESSION['ci_flash']['type'] === 'success');
    $toast_amount = (int)$_SESSION['ci_flash']['amount'];
    unset($_SESSION['ci_flash']);
    $already = true;
}

$tq = mysqli_query($db, "SELECT IFNULL(SUM(amount),0) as t FROM daily_checkin WHERE user_id='$user_id'");
$total_bonus = (float)(mysqli_fetch_assoc($tq)['t'] ?? 0);

$tcount_q = mysqli_query($db, "SELECT COUNT(*) as c FROM daily_checkin WHERE user_id='$user_id'");
$total_count = (int)(mysqli_fetch_assoc($tcount_q)['c'] ?? 0);

$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$mq = mysqli_query($db, "SELECT tanggal FROM daily_checkin WHERE user_id='$user_id' AND tanggal BETWEEN '$month_start' AND '$month_end'");
$month_done = [];
if ($mq) while ($r = mysqli_fetch_assoc($mq)) $month_done[] = $r['tanggal'];
$month_count = count($month_done);

$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));
$wq = mysqli_query($db, "SELECT tanggal FROM daily_checkin WHERE user_id='$user_id' AND tanggal BETWEEN '$week_start' AND '$week_end'");
$week_done = [];
if ($wq) while ($r = mysqli_fetch_assoc($wq)) $week_done[] = $r['tanggal'];
$week_count = count($week_done);
$week_fill = min(100, max(0, round(($week_count / 7) * 100)));

$streak = 0;
$check_day = $today;
while (true) {
    $sq2 = mysqli_query($db, "SELECT id FROM daily_checkin WHERE user_id='$user_id' AND tanggal='$check_day'");
    if ($sq2 && mysqli_num_rows($sq2) > 0) {
        $streak++;
        $check_day = date('Y-m-d', strtotime($check_day.' -1 day'));
    } else {
        break;
    }
}

$rq = mysqli_query($db, "SELECT * FROM daily_checkin WHERE user_id='$user_id' ORDER BY tanggal DESC LIMIT 10");
$history = [];
if ($rq) while ($r = mysqli_fetch_assoc($rq)) $history[] = $r;

$day_short = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
$logo_src = !empty($web_logo) ? base_url().'assets/images/'.htmlspecialchars($web_logo) : base_url().'assets/img/logo.png';

require __DIR__ . '/../app/views/layouts/header_user.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<title>Daily Klaim | <?= htmlspecialchars($site_name) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box}
*{margin:0;padding:0}
:root{
  --dana:#118cff;
  --cyan:#16c7ff;
  --deep:#0357b8;
  --ink:#071a33;
  --text:#173450;
  --muted:#71839c;
  --soft:#eff8ff;
  --line:#dbefff;
  --green:#14bf88;
  --orange:#ff9f2a;
  --red:#ef5b6b;
  --shadow:0 22px 54px rgba(2,85,178,.14);
}
html,body{
  min-height:100dvh;
  font-family:"Nunito Sans","Plus Jakarta Sans",sans-serif;
  color:var(--text);
  background:linear-gradient(180deg,#eaf7ff 0%,#f9fcff 42%,#eef8ff 100%);
  overflow-x:hidden;
}
body::before{
  content:"";
  position:fixed;
  inset:0;
  pointer-events:none;
  background:
    linear-gradient(90deg,rgba(17,140,255,.07) 1px,transparent 1px),
    linear-gradient(180deg,rgba(17,140,255,.06) 1px,transparent 1px);
  background-size:34px 34px;
  mask-image:linear-gradient(180deg,#000,transparent 72%);
}
a{color:inherit;text-decoration:none}
button{font:inherit}
svg{display:block}
.check-app{
  position:relative;
  width:min(100%,460px);
  min-height:100dvh;
  margin:0 auto;
  padding:0 14px 122px;
}
.hero{
  position:relative;
  margin:0 -14px;
  padding:calc(16px + env(safe-area-inset-top)) 16px 92px;
  color:#fff;
  overflow:hidden;
  border-radius:0 0 34px 34px;
  background:linear-gradient(155deg,#10c5ff 0%,#118cff 48%,#0357b8 100%);
  box-shadow:0 22px 50px rgba(3,87,184,.22);
}
.hero::before{
  content:"";
  position:absolute;
  inset:0;
  background:
    radial-gradient(circle at 86% 10%,rgba(255,255,255,.28),transparent 24%),
    radial-gradient(circle at 8% 88%,rgba(255,255,255,.14),transparent 30%),
    linear-gradient(90deg,rgba(255,255,255,.09) 1px,transparent 1px),
    linear-gradient(180deg,rgba(255,255,255,.08) 1px,transparent 1px);
  background-size:auto,auto,32px 32px,32px 32px;
}
.hero::after{
  content:"";
  position:absolute;
  left:-42px;
  right:-42px;
  bottom:-60px;
  height:122px;
  border-radius:50% 50% 0 0;
  background:rgba(255,255,255,.16);
}
.topbar,.reward-card{position:relative;z-index:1}
.topbar{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
}
.brand{
  min-width:0;
  display:flex;
  align-items:center;
  gap:10px;
}
.brand-logo{
  width:44px;
  height:44px;
  display:grid;
  place-items:center;
  border-radius:16px;
  background:#fff;
  box-shadow:0 12px 26px rgba(2,71,148,.18);
}
.brand-logo img{width:31px;height:31px;border-radius:10px;object-fit:cover}
.brand small{display:block;color:rgba(255,255,255,.75);font-size:11px;font-weight:900}
.brand strong{display:block;margin-top:3px;color:#fff;font-size:18px;line-height:1.1;font-weight:900}
.back-btn{
  width:42px;
  height:42px;
  display:grid;
  place-items:center;
  border-radius:16px;
  color:#fff;
  background:rgba(255,255,255,.14);
  border:1px solid rgba(255,255,255,.22);
  backdrop-filter:blur(14px);
}
.back-btn svg{width:20px;height:20px}
.reward-card{
  margin-top:22px;
  padding:18px;
  border-radius:30px;
  color:var(--ink);
  background:#fff;
  box-shadow:0 24px 58px rgba(1,59,128,.22);
  overflow:hidden;
}
.reward-card::before{
  content:"";
  position:absolute;
  inset:0;
  pointer-events:none;
  background:linear-gradient(125deg,rgba(17,140,255,.12),transparent 44%);
}
.reward-head{
  position:relative;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
}
.reward-icon{
  width:58px;
  height:58px;
  display:grid;
  place-items:center;
  border-radius:22px;
  color:#fff;
  background:linear-gradient(145deg,var(--cyan),var(--dana),var(--deep));
  box-shadow:0 16px 30px rgba(17,140,255,.26);
}
.reward-icon.done{background:linear-gradient(145deg,#18c58f,#079b70)}
.reward-icon svg{width:27px;height:27px}
.status-pill{
  min-height:32px;
  display:inline-flex;
  align-items:center;
  padding:0 12px;
  border-radius:999px;
  color:<?= $already ? '#0a8b69' : '#0a7ee6' ?>;
  background:<?= $already ? '#e8fff6' : '#eaf6ff' ?>;
  font-size:11px;
  font-weight:900;
}
.reward-label{
  position:relative;
  margin-top:18px;
  color:#6c7e94;
  font-size:11px;
  font-weight:900;
  text-transform:uppercase;
  letter-spacing:0;
}
.reward-amount{
  position:relative;
  display:flex;
  align-items:flex-end;
  justify-content:space-between;
  gap:12px;
  margin-top:6px;
}
.reward-amount strong{
  color:#061a34;
  font-size:34px;
  line-height:1;
  font-weight:900;
  letter-spacing:0;
  word-break:break-word;
}
.reward-amount span{
  flex:0 0 auto;
  color:#0a7ee6;
  background:#eaf6ff;
  border-radius:999px;
  padding:7px 10px;
  font-size:11px;
  font-weight:900;
}
.reward-copy{
  position:relative;
  margin-top:12px;
  color:var(--muted);
  font-size:12px;
  line-height:1.58;
  font-weight:800;
}
.claim-form{position:relative;margin-top:16px}
.claim-button,.done-button{
  width:100%;
  min-height:54px;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:9px;
  border:0;
  border-radius:19px;
  font-size:13px;
  font-weight:900;
}
.claim-button{
  color:#fff;
  background:linear-gradient(145deg,#18c8ff,#118cff,#0458bd);
  box-shadow:0 16px 32px rgba(17,140,255,.28);
}
.done-button{
  color:#0a8b69;
  background:#e8fff6;
  border:1px solid rgba(20,191,136,.2);
}
.claim-button svg,.done-button svg{width:20px;height:20px}
.stats{
  position:relative;
  z-index:2;
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:10px;
  margin:-56px 0 14px;
}
.stat{
  position:relative;
  overflow:hidden;
  min-height:96px;
  padding:12px;
  border-radius:23px;
  background:linear-gradient(180deg,#ffffff 0%,#f5fbff 100%);
  border:1px solid rgba(255,255,255,.92);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.95),var(--shadow);
}
.stat::before{
  content:"";
  position:absolute;
  inset:0;
  pointer-events:none;
  background:radial-gradient(circle at 88% 2%,rgba(17,140,255,.14),transparent 36%);
}
.stat::after{
  content:"";
  position:absolute;
  right:-30px;
  bottom:-42px;
  width:86px;
  height:86px;
  border-radius:50%;
  background:rgba(17,140,255,.06);
  pointer-events:none;
}
.stat-ico{
  position:relative;
  z-index:1;
  width:46px;
  height:46px;
  display:grid;
  place-items:center;
  border-radius:18px;
  color:#fff;
  background:linear-gradient(145deg,#27c8ff 0%,#0878f3 54%,#0457bf 100%);
  box-shadow:0 14px 26px rgba(7,120,243,.24),inset 0 1px 0 rgba(255,255,255,.38);
  overflow:hidden;
}
.stat-ico::before{
  content:"";
  position:absolute;
  inset:7px;
  border-radius:14px;
  border:1px solid rgba(255,255,255,.42);
}
.stat-ico::after{
  content:"";
  position:absolute;
  right:-8px;
  top:-10px;
  width:30px;
  height:30px;
  border-radius:50%;
  background:rgba(255,255,255,.22);
}
.stat:nth-child(2) .stat-ico{
  background:linear-gradient(145deg,#28dca9 0%,#0fb77f 54%,#067e61 100%);
  box-shadow:0 14px 26px rgba(12,168,119,.22),inset 0 1px 0 rgba(255,255,255,.36);
}
.stat:nth-child(2)::before{background:radial-gradient(circle at 88% 2%,rgba(20,191,136,.14),transparent 36%)}
.stat:nth-child(2)::after{background:rgba(20,191,136,.06)}
.stat:nth-child(3) .stat-ico{
  background:linear-gradient(145deg,#ffc34f 0%,#ff9826 52%,#e56b12 100%);
  box-shadow:0 14px 26px rgba(255,143,31,.22),inset 0 1px 0 rgba(255,255,255,.38);
}
.stat:nth-child(3)::before{background:radial-gradient(circle at 88% 2%,rgba(255,159,42,.16),transparent 36%)}
.stat:nth-child(3)::after{background:rgba(255,159,42,.07)}
.stat-ico svg{
  position:relative;
  z-index:1;
  width:23px;
  height:23px;
  filter:drop-shadow(0 2px 3px rgba(0,0,0,.14));
}
.stat strong{
  position:relative;
  z-index:1;
  display:block;
  margin-top:11px;
  color:var(--ink);
  font-size:15px;
  line-height:1.12;
  font-weight:900;
  word-break:break-word;
}
.stat span:not(.stat-ico){
  position:relative;
  z-index:1;
  display:block;
  margin-top:3px;
  color:var(--muted);
  font-size:9px;
  line-height:1.2;
  font-weight:900;
  text-transform:uppercase;
}
.panel{
  margin-bottom:14px;
  padding:15px;
  border-radius:26px;
  background:#fff;
  box-shadow:0 14px 32px rgba(4,82,170,.09);
}
.panel-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  margin-bottom:16px;
}
.panel-title{
  display:flex;
  align-items:center;
  gap:9px;
  color:var(--ink);
  font-size:15px;
  font-weight:900;
}
.panel-title span{
  width:34px;
  height:34px;
  display:grid;
  place-items:center;
  border-radius:14px;
  color:#fff;
  background:linear-gradient(145deg,var(--cyan),var(--dana));
}
.panel-title svg{width:17px;height:17px}
.week-badge{
  color:#0a7ee6;
  background:#eaf6ff;
  border-radius:999px;
  padding:7px 11px;
  font-size:11px;
  font-weight:900;
}
.week-track{
  position:relative;
  padding:0 2px;
}
.line-bg,.line-fill{
  position:absolute;
  left:18px;
  right:18px;
  top:16px;
  height:4px;
  border-radius:999px;
}
.line-bg{background:#dfefff}
.line-fill{
  right:auto;
  width:<?= $week_fill ?>%;
  max-width:calc(100% - 36px);
  background:linear-gradient(90deg,var(--cyan),var(--dana));
}
.week-days{
  position:relative;
  z-index:1;
  display:flex;
  justify-content:space-between;
}
.day{
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:7px;
}
.day-dot{
  width:34px;
  height:34px;
  display:grid;
  place-items:center;
  border-radius:50%;
  color:#9bb0c8;
  background:#f5faff;
  border:2px solid #dcefff;
}
.day.done .day-dot{
  color:#fff;
  background:linear-gradient(145deg,var(--cyan),var(--dana));
  border-color:transparent;
  box-shadow:0 8px 16px rgba(17,140,255,.24);
}
.day.active .day-dot{
  color:#0a7ee6;
  background:#eaf6ff;
  border-color:#65bdff;
}
.day.missed .day-dot{
  color:#ef5b6b;
  background:#fff0f2;
  border-color:#ffd7dd;
}
.day-dot svg{width:15px;height:15px}
.day-label{
  color:#8aa0b8;
  font-size:9px;
  font-weight:900;
  text-transform:uppercase;
}
.day.done .day-label,.day.active .day-label{color:#0a7ee6}
.history-list{
  display:grid;
  gap:9px;
}
.history-item{
  display:grid;
  grid-template-columns:42px 1fr auto;
  align-items:center;
  gap:11px;
  padding:11px;
  border-radius:18px;
  background:#f7fbff;
  border:1px solid #e5f2ff;
}
.history-ico{
  width:42px;
  height:42px;
  display:grid;
  place-items:center;
  border-radius:16px;
  color:#fff;
  background:linear-gradient(145deg,#17c7ff,#118cff);
}
.history-ico svg{width:19px;height:19px}
.history-info strong{
  display:block;
  color:var(--ink);
  font-size:12px;
  line-height:1.15;
  font-weight:900;
}
.history-info span{
  display:block;
  margin-top:3px;
  color:var(--muted);
  font-size:10px;
  font-weight:800;
}
.history-value{
  color:#0a8b69;
  font-size:12px;
  font-weight:900;
  white-space:nowrap;
}
.empty{
  padding:18px;
  border-radius:18px;
  color:var(--muted);
  background:#f7fbff;
  border:1px dashed #cfe8ff;
  text-align:center;
  font-size:12px;
  font-weight:800;
}
.toast{
  position:fixed;
  top:16px;
  left:50%;
  z-index:9999;
  width:calc(100% - 32px);
  max-width:360px;
  transform:translateX(-50%) translateY(-24px);
  opacity:0;
  display:flex;
  align-items:center;
  gap:12px;
  padding:13px;
  border-radius:20px;
  background:rgba(255,255,255,.95);
  box-shadow:0 18px 44px rgba(4,82,170,.16);
  border:1px solid rgba(20,191,136,.22);
  backdrop-filter:blur(18px);
  transition:.35s ease;
}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast-ico{
  width:40px;
  height:40px;
  flex:0 0 40px;
  display:grid;
  place-items:center;
  border-radius:15px;
  color:#fff;
  background:linear-gradient(145deg,#14bf88,#08a174);
}
.toast-ico svg{width:19px;height:19px}
.toast strong{display:block;color:var(--ink);font-size:13px;font-weight:900}
.toast span{display:block;margin-top:2px;color:var(--muted);font-size:11px;font-weight:800}
@media(min-width:720px){
  .check-app{
    margin:22px auto 28px;
    min-height:auto;
    border-radius:36px;
    background:rgba(255,255,255,.42);
    box-shadow:0 28px 80px rgba(3,87,184,.12);
    backdrop-filter:blur(16px);
  }
  .hero{border-radius:36px 36px 34px 34px}
}
@media(max-width:380px){
  .check-app{padding-left:10px;padding-right:10px}
  .hero{margin-left:-10px;margin-right:-10px}
  .reward-amount strong{font-size:29px}
  .stats{gap:7px}
  .stat{padding:10px;min-height:90px}
  .stat strong{font-size:13px}
  .panel{padding:13px;border-radius:23px}
  .day-dot{width:31px;height:31px}
  .history-item{grid-template-columns:40px 1fr}
  .history-value{grid-column:2}
}
</style>
</head>
<body>
<?php if ($show_toast): ?>
<div class="toast" id="ciToast">
  <div class="toast-ico"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
  <div><strong>Klaim berhasil</strong><span>Rp <?= number_format($toast_amount,0,',','.') ?> ditambahkan ke saldo.</span></div>
</div>
<script>
(function(){
  var toast=document.getElementById('ciToast');
  if(toast){
    setTimeout(function(){toast.classList.add('show');},120);
    setTimeout(function(){toast.classList.remove('show');},3600);
  }
})();
</script>
<?php endif; ?>

<main class="check-app">
  <section class="hero">
    <header class="topbar">
      <a href="<?= base_url() ?>" class="brand">
        <span class="brand-logo"><img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($site_name) ?>" onerror="this.src='<?= base_url() ?>assets/img/logo.png'"></span>
        <span>
          <small>Daily Klaim</small>
          <strong><?= htmlspecialchars($user_name) ?></strong>
        </span>
      </a>
      <a href="<?= base_url('index') ?>" class="back-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 6l-6 6 6 6"/></svg>
      </a>
    </header>

    <section class="reward-card">
      <div class="reward-head">
        <div class="reward-icon <?= $already ? 'done' : '' ?>">
          <?php if ($already): ?>
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          <?php else: ?>
          <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M7 7h7.5a3.5 3.5 0 010 7H9"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 17H7"/></svg>
          <?php endif; ?>
        </div>
        <span class="status-pill"><?= $already ? 'Selesai' : 'Tersedia' ?></span>
      </div>
      <div class="reward-label">Bonus hari ini</div>
      <div class="reward-amount">
        <strong>Rp <?= number_format($bonus_checkin,0,',','.') ?></strong>
        <span>Per hari</span>
      </div>
      <p class="reward-copy">
        <?= $already ? 'Klaim hari ini sudah masuk. Datang lagi besok untuk menjaga rangkaian check-in tetap aktif.' : 'Klaim bonus harian untuk menambah saldo utama. Satu tap saja, ringan seperti dompet digital.' ?>
      </p>
      <?php if (!$already): ?>
      <form method="POST" class="claim-form">
        <?php if (function_exists('csrf_token')): ?><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><?php endif; ?>
        <input type="hidden" name="do_checkin" value="1">
        <button type="submit" class="claim-button">
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 10l4 4 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 19h14"/></svg>
          Klaim Sekarang
        </button>
      </form>
      <?php else: ?>
      <div class="done-button">
        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        Check-in Selesai Hari Ini
      </div>
      <?php endif; ?>
    </section>
  </section>

  <section class="stats" aria-label="Statistik check-in">
    <article class="stat">
      <span class="stat-ico"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2L5 13h6l-1 9 8-12h-6l1-8z"/></svg></span>
      <strong><?= $streak ?> Hari</strong>
      <span>Streak</span>
    </article>
    <article class="stat">
      <span class="stat-ico"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4M16 3v4M4 10h16"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 15l2 2 4-5"/></svg></span>
      <strong><?= $total_count ?>x</strong>
      <span>Total klaim</span>
    </article>
    <article class="stat">
      <span class="stat-ico"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="3.5" y="6" width="17" height="12" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 10h.01M17 14h.01"/><circle cx="12" cy="12" r="2.6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6.5V5m12 14v-1.5"/></svg></span>
      <strong>Rp <?= number_format($total_bonus,0,',','.') ?></strong>
      <span>Terkumpul</span>
    </article>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div class="panel-title">
        <span><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="3"/></svg></span>
        Minggu Ini
      </div>
      <div class="week-badge"><?= $week_count ?>/7 Hari</div>
    </div>
    <div class="week-track">
      <div class="line-bg"></div>
      <div class="line-fill"></div>
      <div class="week-days">
        <?php for ($d=1; $d<=7; $d++):
          $dd = date('Y-m-d', strtotime($week_start.' +'.($d-1).' days'));
          $is_today = ($dd === $today);
          $is_done = in_array($dd, $week_done);
          $is_past = ($dd < $today);
          $state = 'future';
          if ($is_done) $state = 'done';
          elseif ($is_today) $state = 'active';
          elseif ($is_past) $state = 'missed';
        ?>
        <div class="day <?= $state ?>">
          <div class="day-dot">
            <?php if ($state === 'done'): ?>
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <?php elseif ($state === 'missed'): ?>
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            <?php elseif ($state === 'active'): ?>
            <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .8-4.4 4.2 1 6-5.6-3-5.6 3 1-6L3 9.8 9 9z"/></svg>
            <?php else: ?>
            <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="6" y="10" width="12" height="10" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 10V7a4 4 0 118 0v3"/></svg>
            <?php endif; ?>
          </div>
          <div class="day-label"><?= $day_short[$d-1] ?></div>
        </div>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div class="panel-title">
        <span><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h11M4 18h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 14l3 3-3 3"/></svg></span>
        Riwayat Klaim
      </div>
      <div class="week-badge"><?= $month_count ?> Bulan ini</div>
    </div>
    <div class="history-list">
      <?php if (!empty($history)): foreach ($history as $h): $h_date = date('d M Y', strtotime($h['tanggal'])); ?>
      <div class="history-item">
        <div class="history-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12v8H4v-8M2 7h20v5H2zM12 7v13M12 7H7.5a2.5 2.5 0 110-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 100-5C13 2 12 7 12 7z"/></svg></div>
        <div class="history-info">
          <strong>Bonus Harian</strong>
          <span><?= $h_date ?></span>
        </div>
        <div class="history-value">+Rp <?= number_format($h['amount'],0,',','.') ?></div>
      </div>
      <?php endforeach; else: ?>
      <div class="empty">Belum ada riwayat check-in.</div>
      <?php endif; ?>
    </div>
  </section>
</main>

<script>
(function(){
  var form = document.querySelector('.claim-form');
  if(!form) return;
  form.addEventListener('submit', function(){
    var button = form.querySelector('.claim-button');
    if(!button) return;
    button.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 109 9"/></svg> Memproses';
    button.style.pointerEvents = 'none';
  });
})();
</script>
<?php require __DIR__.'/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
