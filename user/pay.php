<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../app/config/mainconfig.php';
require_once __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/is_login.php';
require_once __DIR__ . '/../app/middlewares/traffic_logger.php';

$sq = $model->db_query($db, "*", "settings", "id='1'");
$settings = $sq['rows'] ?? [];

if (($_GET['action'] ?? '') === 'qr_image') {
    $trxtopup = preg_replace('/[^A-Za-z0-9_\-]/', '', $_GET['trxid'] ?? '');
    if (!$trxtopup) exit;

    $qrow = $model->db_query(
        $db,
        "qris_url",
        "topups",
        "trxtopup='".$db->real_escape_string($trxtopup)."' AND user_id='".$db->real_escape_string($login['id'])."'"
    );

    if (!$qrow['count']) exit;

    $img_url = $qrow['rows']['qris_url'];
    if (!filter_var($img_url, FILTER_VALIDATE_URL)) {
        $api_domain = "https://asteelass.icu/";
        $img_url = $api_domain . ltrim($img_url, '/');
    }

    $ch = curl_init($img_url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
    ]);
    $imgdata = curl_exec($ch);
    $ctype = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($imgdata && strpos((string)$ctype, 'image') !== false) {
        header('Content-Type: ' . $ctype);
        echo $imgdata;
    }
    exit;
}

$trxtopup = preg_replace('/[^A-Za-z0-9_\-]/', '', $_GET['trxid'] ?? '');
if (!$trxtopup) {
    header('Location: '.base_url('user/deposit'));
    exit;
}

$q = $model->db_query(
    $db,
    "trxtopup, method, amount, post_amount, status, qris_url, qris_image, qris_text, pay_url, created_at, provider, remark, provider_meta",
    "topups",
    "trxtopup='".$db->real_escape_string($trxtopup)."' AND user_id='".$db->real_escape_string($login['id'])."'"
);
if (!$q['count']) {
    header('Location: '.base_url('user/deposit'));
    exit;
}

$trx       = $q['rows'];
$status    = $trx['status'];
$method    = $trx['method'];
$amount    = (float)$trx['amount'];
$qris_url  = $trx['qris_url'] ?? '';
$qris_img  = $trx['qris_image'] ?? '';
$pay_url   = $trx['pay_url'] ?? '';
$is_qris   = ($method === 'QRIS');
$is_manual = ($trx['provider'] === 'Manual');

$pm          = json_decode($trx['provider_meta'] ?? '{}', true) ?: [];
$rek_number  = $pm['rekening'] ?? '';
$rek_owner   = $pm['rekening_owner'] ?? '';
$unique_code = (int)($pm['unique_code'] ?? 0);
$base_amount = (int)($pm['base_amount'] ?? $amount);
$bank_note   = $pm['note'] ?? '';

if (empty($rek_number)) {
    $remark_raw = trim($trx['remark'] ?? '');
    if (preg_match('/rekening\s+(?:[A-Z\s]+\s+)?([\d]+)\s+atas\s+nama\s+(.+)/i', $remark_raw, $m)) {
        $rek_number = trim($m[1]);
        $rek_owner  = trim($m[2]);
    }
}

$expired_ts = $trx['created_at'] ? (strtotime($trx['created_at']) + 15 * 60) : (time() + 15 * 60);

$uq = mysqli_query($db, "SELECT username, phone FROM users WHERE id='".$db->real_escape_string($login['id'])."' LIMIT 1");
$urow = $uq ? mysqli_fetch_assoc($uq) : [];
$u_name = $urow['username'] ?? ($urow['phone'] ?? 'user');

if (!empty($urow['phone']) && empty($_SESSION['user']['phone'])) {
    $_SESSION['user']['phone'] = $urow['phone'];
}

$web_logo = $settings['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url().'assets/images/'.htmlspecialchars($web_logo) : base_url().'assets/logo.png';

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<link rel="apple-touch-icon" href="<?= $logo_src ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= $logo_src ?>">
<title>Pembayaran | <?= htmlspecialchars($settings['title'] ?? 'Platform') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--blue:#0787ff;--blue2:#0666d8;--blue3:#034ba6;--cyan:#27c8ff;--ink:#061a38;--muted:#71849d;--soft:#eaf6ff;--line:#dcecff;--paper:#fff;--danger:#ef4444;--ok:#15b981;--warning:#f59e0b;--shadow:0 24px 60px rgba(4,91,188,.16)}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#f6fbff 0%,#eaf5ff 45%,#f9fcff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 18% 0%,rgba(39,200,255,.28),transparent 28%),radial-gradient(circle at 82% 8%,rgba(7,135,255,.18),transparent 30%),linear-gradient(90deg,rgba(4,91,188,.035) 1px,transparent 1px),linear-gradient(rgba(4,91,188,.035) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 52%,transparent 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;cursor:pointer}svg{width:20px;height:20px;display:block}.pay-app{position:relative;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(14px + env(safe-area-inset-top)) 14px 126px}.pay-shell{position:relative;overflow:hidden;border-radius:38px;background:rgba(255,255,255,.75);border:1px solid rgba(255,255,255,.88);box-shadow:0 30px 80px rgba(6,74,160,.13);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.pay-shell::before{content:"";position:absolute;inset:0 0 auto 0;height:270px;background:linear-gradient(135deg,#07a6ff 0%,#077eff 44%,#0453b7 100%);z-index:0}.pay-shell::after{content:"";position:absolute;right:-76px;top:-86px;width:238px;height:238px;border-radius:50%;border:38px solid rgba(255,255,255,.14);z-index:0}.pay-content{position:relative;z-index:1;padding:14px}.topbar{display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}.icon-btn,.logo-btn{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;background:rgba(255,255,255,.18);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.22)}.logo-btn{overflow:hidden;border-radius:50%;background:#fff;padding:4px}.logo-btn img{width:100%;height:100%;border-radius:50%;object-fit:cover}.top-title small{display:block;color:rgba(255,255,255,.72);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-title strong{display:block;margin-top:4px;color:#fff;font-size:18px;font-weight:900;letter-spacing:-.03em}.hero{margin-top:18px;color:#fff}.hero-kicker{display:inline-flex;align-items:center;gap:8px;height:31px;padding:0 11px;border-radius:999px;background:rgba(255,255,255,.16);font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.hero h1{margin-top:14px;max-width:330px;font-size:30px;line-height:1.04;font-weight:900;letter-spacing:-.06em}.hero p{margin-top:9px;max-width:330px;color:rgba(255,255,255,.74);font-size:12px;line-height:1.55;font-weight:700}.amount-card{position:relative;overflow:hidden;margin-top:18px;padding:15px;border-radius:28px;background:#fff;box-shadow:0 18px 46px rgba(4,91,188,.2)}.amount-card::after{content:"";position:absolute;right:-35px;top:-38px;width:120px;height:120px;border-radius:50%;background:linear-gradient(135deg,rgba(39,200,255,.3),rgba(7,135,255,.06))}.amount-row{position:relative;z-index:1;display:grid;grid-template-columns:1fr auto;gap:12px;align-items:center}.amount-row span{display:block;color:#7890aa;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.amount-row strong{display:block;margin-top:5px;font-size:29px;font-weight:900;letter-spacing:-.05em}.status-pill{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#eaf7ff;color:#0875e8;font-size:10px;font-weight:900}.status-pill.ok{background:#e7fff6;color:#059669}.status-pill.no{background:#fff1f2;color:#e11d48}.stack{display:grid;gap:13px;margin-top:14px}.card{position:relative;overflow:hidden;border-radius:28px;background:#fff;border:1px solid rgba(220,236,255,.9);box-shadow:0 20px 50px rgba(6,74,160,.08)}.card-pad{padding:16px}.panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:13px}.panel-head h2{font-size:16px;font-weight:900;letter-spacing:-.03em}.panel-head p{margin-top:4px;color:var(--muted);font-size:11px;line-height:1.45;font-weight:700}.mini-pill{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 10px;border-radius:999px;background:#eef8ff;color:#0875e8;font-size:10px;font-weight:900;white-space:nowrap}.timer-card{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:center;padding:13px;border-radius:22px;background:linear-gradient(180deg,#f4fbff,#edf7ff);border:1px solid #dcecff}.timer-copy strong{display:block;font-size:13px;font-weight:900}.timer-copy span{display:block;margin-top:4px;color:#7086a0;font-size:11px;line-height:1.45;font-weight:700}.timer-badge{min-width:84px;text-align:center;padding:10px;border-radius:18px;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 12px 24px rgba(7,135,255,.22)}.timer-badge small{display:block;font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;opacity:.8}.timer-badge b{display:block;margin-top:3px;font-size:17px}.qris-panel{margin-top:13px;display:grid;gap:12px}.qris-frame{position:relative;margin:0 auto;width:min(292px,100%);padding:12px;border-radius:30px;background:linear-gradient(145deg,#22b9ff,#0673ef 54%,#044fb4);box-shadow:0 18px 42px rgba(7,135,255,.26)}.qris-frame::before{content:"QRIS";position:absolute;left:18px;top:16px;color:rgba(255,255,255,.68);font-size:10px;font-weight:900;letter-spacing:.18em}.qris-box{aspect-ratio:1/1;margin-top:20px;border-radius:23px;background:#fff;display:grid;place-items:center;padding:13px;overflow:hidden}.qris-box img{width:100%;height:100%;object-fit:contain}.qris-note{text-align:center;color:#6d849e;font-size:11px;line-height:1.45;font-weight:750}.action-row{display:grid;grid-template-columns:1fr 1fr;gap:9px}.btn-primary,.btn-secondary,.copy-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;border-radius:18px;font-weight:900}.btn-primary{min-height:48px;color:#fff;background:linear-gradient(135deg,#21b9ff,#0879f2 52%,#044fb4);box-shadow:0 14px 28px rgba(7,135,255,.25);font-size:13px}.btn-secondary{min-height:48px;color:#0875e8;background:#eef8ff;border:1px solid #d8edff;font-size:13px}.copy-btn{width:40px;height:40px;color:#0875e8;background:#eef8ff;border:1px solid #d8edff}.ledger{display:grid;gap:9px}.ledger-item{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;padding:12px;border-radius:18px;background:#f5fbff;border:1px solid #e2f1ff}.ledger-item span{display:block;color:#7890aa;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.ledger-item strong{display:block;margin-top:4px;color:#061a38;font-size:13px;font-weight:900;word-break:break-word}.ledger-sub{display:block;margin-top:3px;color:#7590ad;font-size:10px;font-weight:750}.guide-list{display:grid;gap:9px}.guide-item{display:grid;grid-template-columns:38px 1fr;gap:10px;align-items:center;padding:10px;border-radius:18px;background:#f4fbff}.guide-icon{width:38px;height:38px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#23b8ff,#0666d8)}.guide-item div:last-child{color:#617895;font-size:11px;line-height:1.45;font-weight:750}.state{padding:22px 16px;text-align:center}.state-icon{width:70px;height:70px;margin:0 auto 14px;border-radius:26px;display:grid;place-items:center;color:#fff;box-shadow:0 18px 34px rgba(7,135,255,.18)}.state-icon.ok{background:linear-gradient(145deg,#20d7a1,#059669)}.state-icon.no{background:linear-gradient(145deg,#fb7185,#e11d48)}.state-icon svg{width:33px;height:33px}.state h2{font-size:20px;font-weight:900;letter-spacing:-.04em}.state p{margin:8px auto 0;max-width:310px;color:#6d849e;font-size:12px;line-height:1.55;font-weight:750}.cta-stack{display:grid;gap:9px;margin-top:16px}.toast{position:fixed;left:50%;top:calc(14px + env(safe-area-inset-top));z-index:9999;transform:translateX(-50%) translateY(-120%);width:min(420px,calc(100% - 28px));transition:.3s;pointer-events:none}.toast.show{transform:translateX(-50%) translateY(0)}.toast-card{display:flex;align-items:center;gap:10px;padding:13px 14px;border-radius:20px;background:rgba(255,255,255,.9);border:1px solid rgba(255,255,255,.92);box-shadow:0 20px 50px rgba(6,74,160,.16);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);color:#061a38;font-size:12px;font-weight:850}.toast-card span:first-child{width:32px;height:32px;border-radius:13px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}@media(min-width:700px){.pay-app{padding-top:28px}.pay-content{padding:16px}}@media(max-width:380px){.pay-app{padding-left:10px;padding-right:10px}.pay-content{padding:12px}.hero h1{font-size:27px}.amount-row,.timer-card,.action-row{grid-template-columns:1fr}.status-pill,.timer-badge{justify-self:flex-start}.qris-frame{width:100%}}
.tutorial-grid{display:grid;gap:9px}.tutorial-btn{width:100%;min-height:54px;display:grid;grid-template-columns:40px 1fr auto;gap:10px;align-items:center;padding:8px 10px;border-radius:20px;background:linear-gradient(180deg,#f7fcff,#edf8ff);border:1px solid #dcecff;color:#061a38;text-align:left;box-shadow:0 12px 24px rgba(6,74,160,.06);transition:.22s}.tutorial-btn:active{transform:scale(.98)}.tutorial-btn.active{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);border-color:transparent;box-shadow:0 16px 30px rgba(7,135,255,.25)}.tutorial-icon{width:40px;height:40px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);font-size:12px;font-weight:900;letter-spacing:-.02em}.tutorial-btn.active .tutorial-icon{color:#0875e8;background:#fff}.tutorial-copy b{display:block;font-size:12px;font-weight:900}.tutorial-copy span{display:block;margin-top:3px;color:#7086a0;font-size:10px;font-weight:750;line-height:1.35}.tutorial-btn.active .tutorial-copy span{color:rgba(255,255,255,.76)}.tutorial-arrow{width:28px;height:28px;border-radius:12px;display:grid;place-items:center;color:#0875e8;background:#fff}.tutorial-btn.active .tutorial-arrow{transform:rotate(90deg);color:#fff;background:rgba(255,255,255,.18)}.tutorial-panel{display:none;margin-top:10px;padding:13px;border-radius:20px;background:#f5fbff;border:1px solid #dcecff}.tutorial-panel.active{display:block}.tutorial-panel ol{display:grid;gap:8px;list-style:none;counter-reset:tutorial}.tutorial-panel li{position:relative;min-height:32px;padding-left:41px;color:#5f7894;font-size:11px;line-height:1.45;font-weight:750}.tutorial-panel li::before{counter-increment:tutorial;content:counter(tutorial);position:absolute;left:0;top:0;width:28px;height:28px;border-radius:11px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);font-size:11px;font-weight:900}.tutorial-note{margin-top:11px;padding:10px 11px;border-radius:16px;background:#eaf7ff;color:#0875e8;font-size:10px;line-height:1.45;font-weight:850}
</style>
</head>
<body>
<main class="pay-app">
  <div class="pay-shell">
    <div class="pay-content">
      <header class="topbar">
        <a href="<?= base_url('user/deposit') ?>" class="icon-btn" aria-label="Kembali ke deposit">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="top-title">
          <small>Pusat Pembayaran</small>
          <strong>Invoice QRIS</strong>
        </div>
        <a href="<?= base_url('/') ?>" class="logo-btn" aria-label="Beranda">
          <img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($settings['title'] ?? 'Platform') ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
        </a>
      </header>

      <?php if ($status === 'Success'): ?>
        <section class="hero">
          <span class="hero-kicker"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg> Berhasil</span>
          <h1>Pembayaran sudah masuk ke akun.</h1>
          <p>Transaksi untuk akun <?= htmlspecialchars($u_name) ?> sudah terverifikasi dan saldo diproses otomatis oleh sistem.</p>
        </section>
        <section class="amount-card">
          <div class="amount-row">
            <div><span>Total Berhasil</span><strong>Rp <?= number_format($amount,0,',','.') ?></strong></div>
            <div class="status-pill ok"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg> Sukses</div>
          </div>
        </section>
        <section class="stack">
          <article class="card"><div class="card-pad state"><div class="state-icon ok"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div><h2>Deposit Terkonfirmasi</h2><p>Anda bisa lanjut melihat riwayat atau kembali ke dompet utama.</p><div class="cta-stack"><a href="<?= base_url('user/history') ?>" class="btn-primary"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10a2 2 0 012 2v16l-4-2-3 2-3-2-4 2V5a2 2 0 012-2z"/></svg> Lihat Riwayat</a><a href="<?= base_url('/') ?>" class="btn-secondary"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l9-8 9 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v10h14V10"/></svg> Dompet Utama</a></div></div></article>
        </section>

      <?php elseif ($status !== 'Pending'): ?>
        <section class="hero">
          <span class="hero-kicker"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 4.3a2 2 0 00-3.4 0z"/></svg> Tidak Aktif</span>
          <h1>Invoice ini tidak bisa diproses lagi.</h1>
          <p>Silakan buat invoice baru agar QRIS dan nominal pembayaran kembali aktif.</p>
        </section>
        <section class="amount-card">
          <div class="amount-row">
            <div><span>Nominal Invoice</span><strong>Rp <?= number_format($amount,0,',','.') ?></strong></div>
            <div class="status-pill no"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg> Gagal</div>
          </div>
        </section>
        <section class="stack">
          <article class="card"><div class="card-pad state"><div class="state-icon no"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg></div><h2>Pembayaran Tidak Valid</h2><p>Nominal mungkin tidak sesuai, waktu habis, atau transaksi ditolak sistem.</p><div class="cta-stack"><a href="<?= base_url('user/deposit') ?>" class="btn-primary"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v6h6M20 20v-6h-6"/><path stroke-linecap="round" stroke-linejoin="round" d="M20 9A8 8 0 006.2 4.7M4 15a8 8 0 0013.8 4.3"/></svg> Buat Deposit Baru</a></div></div></article>
        </section>

      <?php else: ?>
        <section class="hero">
          <span class="hero-kicker"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg> Menunggu</span>
        </section>
        <section class="amount-card">
          <div class="amount-row">
            <div><span>Total Tagihan</span><strong>Rp <?= number_format($amount,0,',','.') ?></strong></div>
            <button class="copy-btn" type="button" onclick="cp('<?= $amount ?>','Nominal tagihan disalin')" aria-label="Salin nominal"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><rect x="4" y="4" width="11" height="11" rx="2"/></svg></button>
          </div>
        </section>

        <section class="stack">
          <article class="card">
            <div class="card-pad">
              <div class="panel-head"><div><h2>Status Pembayaran</h2><p>Invoice aktif untuk akun <?= htmlspecialchars($u_name) ?>.</p></div><span class="mini-pill">Aktif</span></div>
              <div class="timer-card">
                <div class="timer-copy"><strong>Scan QRIS lalu bayar dari aplikasi Anda.</strong><span>Halaman ini akan tetap menampilkan sisa waktu pembayaran.</span></div>
                <div class="timer-badge"><small>Sisa</small><b id="countdown">--:--</b></div>
              </div>
              <?php if ($is_qris && ($qris_img || $qris_url)): ?>
                <div class="qris-panel">
                  <div class="qris-frame">
                    <div class="qris-box">
                      <img id="qris_image" src="<?= base_url('user/pay') ?>?action=qr_image&trxid=<?= urlencode($trxtopup) ?>" alt="QRIS" onerror="this.parentNode.innerHTML='<span style=&quot;font-size:12px;color:#e11d48;font-weight:900;text-align:center;&quot;>QRIS gagal dimuat</span>'">
                    </div>
                  </div>
                  <div class="qris-note">Simpan gambar QRIS atau scan langsung dari layar ini.</div>
                  <div class="action-row">
                    <button class="btn-primary" type="button" onclick="downloadQR()"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 21h14"/></svg> Simpan QRIS</button>
                    <?php if (!empty($pay_url)): ?>
                      <a href="<?= htmlspecialchars($pay_url) ?>" target="_blank" class="btn-secondary"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/></svg> Buka Link</a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </article>

          <article class="card">
            <div class="card-pad">
              <div class="panel-head"><div><h2>Tutorial QRIS</h2><p>Pilih aplikasi yang Anda pakai.</p></div></div>
              <div class="tutorial-grid">
                <?php if ($is_qris): ?>
                  <button class="tutorial-btn active" type="button" onclick="openPayGuide('bri', this)">
                    <span class="tutorial-icon">BRI</span><span class="tutorial-copy"><b>Bayar dari BRI / BRImo</b><span>Tutorial transfer dari BRImo ke QRIS.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel active" data-guide="bri"><ol><li>Buka aplikasi BRImo dan login.</li><li>Pilih menu QRIS atau scan QR pada beranda.</li><li>Scan QRIS di layar ini, atau simpan QRIS lalu pilih gambar dari galeri jika tersedia.</li><li>Cek nama merchant dan nominal tagihan, lalu lanjutkan pembayaran.</li><li>Masukkan PIN BRImo sampai transaksi berhasil.</li></ol><div class="tutorial-note">Setelah berhasil, tunggu sistem membaca pembayaran QRIS secara otomatis.</div></div>

                  <button class="tutorial-btn" type="button" onclick="openPayGuide('bca', this)">
                    <span class="tutorial-icon">BCA</span><span class="tutorial-copy"><b>Bayar dari BCA</b><span>Untuk myBCA atau BCA mobile yang mendukung QRIS.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel" data-guide="bca"><ol><li>Buka myBCA atau BCA mobile, lalu masuk ke akun.</li><li>Pilih menu QRIS atau QR Bayar.</li><li>Arahkan kamera ke QRIS, atau gunakan fitur unggah QR dari galeri bila QRIS sudah disimpan.</li><li>Pastikan detail pembayaran dan nominal sudah benar.</li><li>Konfirmasi pembayaran dengan PIN atau autentikasi aplikasi.</li></ol><div class="tutorial-note">Jangan ubah nominal jika aplikasi menampilkan nominal otomatis dari invoice.</div></div>

                  <button class="tutorial-btn" type="button" onclick="openPayGuide('dana', this)">
                    <span class="tutorial-icon">DANA</span><span class="tutorial-copy"><b>Bayar dari DANA</b><span>Gunakan fitur Pay atau Scan QRIS.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel" data-guide="dana"><ol><li>Buka aplikasi DANA.</li><li>Tekan Pay atau Scan di halaman utama.</li><li>Scan QRIS dari layar lain, atau pilih ikon galeri untuk mengambil QRIS yang sudah disimpan.</li><li>Cek nominal dan detail pembayaran.</li><li>Tekan Bayar dan masukkan PIN DANA.</li></ol><div class="tutorial-note">Jika QRIS dibuka di HP yang sama, simpan gambar QRIS lebih dulu lalu unggah dari galeri DANA.</div></div>

                  <button class="tutorial-btn" type="button" onclick="openPayGuide('gopay', this)">
                    <span class="tutorial-icon">GP</span><span class="tutorial-copy"><b>Bayar dari GoPay</b><span>Bisa lewat aplikasi GoPay atau Gojek.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel" data-guide="gopay"><ol><li>Buka aplikasi GoPay atau Gojek.</li><li>Pilih menu Bayar atau Scan QR.</li><li>Scan QRIS, atau unggah gambar QRIS dari galeri.</li><li>Periksa nominal dan tujuan pembayaran.</li><li>Konfirmasi lalu masukkan PIN GoPay.</li></ol><div class="tutorial-note">Pastikan saldo GoPay cukup sebelum menekan konfirmasi pembayaran.</div></div>

                  <button class="tutorial-btn" type="button" onclick="openPayGuide('mandiri', this)">
                    <span class="tutorial-icon">MDR</span><span class="tutorial-copy"><b>Bayar dari Mandiri / Livin'</b><span>Tutorial QRIS melalui Livin' by Mandiri.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel" data-guide="mandiri"><ol><li>Buka Livin' by Mandiri dan login.</li><li>Pilih QR Bayar atau Scan QRIS.</li><li>Scan kode QRIS, atau pilih QR dari galeri jika QRIS sudah disimpan.</li><li>Cek detail transaksi dan nominal pembayaran.</li><li>Konfirmasi menggunakan PIN Livin'.</li></ol><div class="tutorial-note">Tunggu sampai status pembayaran berhasil sebelum menutup aplikasi.</div></div>

                  <button class="tutorial-btn" type="button" onclick="openPayGuide('lainnya', this)">
                    <span class="tutorial-icon">DLL</span><span class="tutorial-copy"><b>Bank & E-wallet Lainnya</b><span>BNI, OVO, ShopeePay, LinkAja, dan aplikasi QRIS lain.</span></span><span class="tutorial-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
                  </button>
                  <div class="tutorial-panel" data-guide="lainnya"><ol><li>Buka aplikasi bank atau e-wallet yang mendukung QRIS.</li><li>Pilih menu Scan, Bayar, QRIS, atau QR Pay.</li><li>Scan QRIS di halaman ini, atau simpan QRIS lalu unggah dari galeri.</li><li>Periksa nominal dan nama merchant sebelum membayar.</li><li>Konfirmasi transaksi dengan PIN, password, atau biometrik aplikasi.</li></ol><div class="tutorial-note">Setiap aplikasi bisa punya nama menu berbeda, tetapi alurnya tetap scan QRIS, cek nominal, lalu bayar.</div></div>
                <?php else: ?>
                  <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V9l7-5 7 5v12"/></svg></span><div>Buka aplikasi bank, lalu pilih transfer ke rekening tujuan yang tertera.</div></div>
                  <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 1v22M17 5H9.5a3.5 3.5 0 000 7H14a3.5 3.5 0 010 7H6"/></svg></span><div>Masukkan nominal sesuai invoice sampai digit terakhir.</div></div>
                  <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10a2 2 0 012 2v16l-4-2-3 2-3-2-4 2V5a2 2 0 012-2z"/></svg></span><div>Simpan bukti transfer sampai status pembayaran berhasil.</div></div>
                  <?php if ($bank_note): ?>
                    <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></span><div><?= htmlspecialchars($bank_note) ?></div></div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          </article>
        </section>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>

<div id="toast" class="toast">
  <div class="toast-card"><span><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span><span id="toastMsg"></span></div>
</div>

<script>
function showToast(msg){
  const t = document.getElementById('toast');
  document.getElementById('toastMsg').innerText = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
}
function cp(txt, msg){
  if(navigator.clipboard && navigator.clipboard.writeText){
    navigator.clipboard.writeText(txt).then(() => showToast(msg)).catch(() => showToast('Tidak bisa menyalin otomatis'));
  } else { showToast('Browser tidak mendukung salin otomatis'); }
}
function openPayGuide(key, btn){
  document.querySelectorAll('.tutorial-btn').forEach(function(el){ el.classList.remove('active'); });
  document.querySelectorAll('.tutorial-panel').forEach(function(el){ el.classList.remove('active'); });
  if(btn) btn.classList.add('active');
  var panel = document.querySelector('.tutorial-panel[data-guide="'+ key +'"]');
  if(panel) panel.classList.add('active');
}
const EXPIRED_TS = <?= $expired_ts * 1000 ?>;
const el = document.getElementById('countdown');
if (el) {
  function tick() {
    let rem = Math.max(0, Math.floor((EXPIRED_TS - Date.now()) / 1000));
    let m = String(Math.floor(rem / 60)).padStart(2, '0');
    let s = String(rem % 60).padStart(2, '0');
    el.textContent = m + ':' + s;
    if (rem === 0) return;
    setTimeout(tick, 1000);
  }
  tick();
}
function downloadQR() {
  let url = <?= json_encode(base_url('user/pay') . '?action=qr_image&trxid=' . urlencode($trxtopup)) ?>;
  let link = document.createElement('a');
  link.href = url;
  link.download = 'QRIS_<?= htmlspecialchars($trxtopup) ?>.png';
  document.body.appendChild(link);
  link.click();
  link.remove();
  showToast('Mengunduh kode QRIS');
}
</script>
</body>
</html>
