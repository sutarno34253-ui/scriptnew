<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/check_session.php';
require __DIR__ . '/../app/middlewares/flash_message.php';
require __DIR__ . '/../app/middlewares/is_login.php';

if (!function_exists('protect')) {
    function protect($s) { return is_scalar($s) ? trim((string)$s) : ''; }
}

if (isset($_SESSION['user_id']) && isset($_SESSION['x_uniqueid'])) {
    $check_user = $model->db_query(
        $db,
        "*",
        "users",
        "id = '" . protect($_SESSION['user_id']) . "' AND x_uniqueid = '" . protect($_SESSION['x_uniqueid']) . "'"
    );
    if ($check_user['count'] !== 1 || $check_user['rows']['status'] != 'Active') {
        logout();
        exit(header("Location: " . base_url('auth/login')));
    }
} else {
    exit(header("Location: " . base_url('auth/login')));
}

$user_id = $db->real_escape_string($check_user['rows']['id']);
$login   = $check_user['rows'];

$q_set    = $model->db_query($db, "*", "settings", "id=1");
$cfg      = $q_set['rows'] ?? [];
$nama_web = htmlspecialchars($cfg['title'] ?? 'Platform');
$web_logo = $cfg['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url() . 'assets/images/' . htmlspecialchars($web_logo) : base_url() . 'assets/logo.png';

if (!isset($_GET['produk_id'])) {
    $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Produk tidak ditemukan.'];
    exit(header("Location: " . base_url('')));
}

$produk_id = (int)$_GET['produk_id'];
$qp = mysqli_query($db, "
    SELECT p.*, k.nama as kat_nama, k.is_locked, k.syarat,
           tb.nama_produk as to_buy_nama, tb.id as to_buy_real_id
    FROM produk_investasi p
    LEFT JOIN produk_kategori k ON k.id = p.kategori_id
    LEFT JOIN produk_investasi tb ON tb.id = p.to_buy
    WHERE p.id='$produk_id'
");
if (!$qp || mysqli_num_rows($qp) === 0) {
    $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Produk tidak ditemukan.'];
    exit(header("Location: " . base_url('')));
}
$produk = mysqli_fetch_assoc($qp);

$max_buy        = (int)($produk['max_buy'] ?? 0);
$service_price  = (int)$produk['harga'];
$profit_harian  = (int)$produk['profit_harian'];
$masa_aktif     = (int)$produk['masa_aktif'];
$total_profit   = $profit_harian * $masa_aktif;
$roi_pct        = $service_price > 0 ? round(($total_profit / $service_price) * 100, 1) : 0;
$roi_harian     = $service_price > 0 ? round(($profit_harian / $service_price) * 100, 2) : 0;
$ubal           = (int)$login['saldo'];
$saldo_after    = $ubal - $service_price;
$shortfall      = max(0, $service_price - $ubal);
$cukup          = $ubal >= $service_price;
$saldo_meter    = $service_price > 0 ? min(100, max(5, ($ubal / max($service_price, 1)) * 100)) : 100;
$produk_name    = htmlspecialchars($produk['nama_produk']);
$kategori_name  = htmlspecialchars($produk['kat_nama'] ?? 'Paket');

$user_buy_count = 0;
if ($max_buy > 0) {
    $q_order   = mysqli_query($db, "SELECT COUNT(*) AS total FROM orders WHERE user_id='{$user_id}' AND produk_id='{$produk['id']}' AND status IN ('Active','Completed')");
    $row_order = mysqli_fetch_assoc($q_order);
    $user_buy_count = (int)$row_order['total'];
}
$remaining_buy = $max_buy > 0 ? max($max_buy - $user_buy_count, 0) : null;

$is_locked   = (bool)($produk['is_locked'] ?? false);
$is_syarat   = (bool)($produk['syarat']    ?? false);
$to_buy_id   = (int)($produk['to_buy']     ?? 0);
$to_buy_nama = htmlspecialchars($produk['to_buy_nama'] ?? '');
$locked_ok   = true;
if (!$is_syarat && $to_buy_id > 0) {
    $chk = mysqli_fetch_assoc(mysqli_query(
        $db,
        "SELECT COUNT(*) AS c FROM orders WHERE user_id='$user_id' AND produk_id='$to_buy_id' AND status='Active'"
    ));
    $locked_ok = ((int)$chk['c']) > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_input($_POST, ['csrf_token'])) {
        $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Data tidak lengkap.'];
        exit(header("Location: ".$_SERVER['PHP_SELF'].'?produk_id='.$produk_id));
    }
    if (!hash_equals(csrf_token(), $_POST['csrf_token'])) {
        $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Token tidak valid.'];
        exit(header("Location: ".$_SERVER['PHP_SELF'].'?produk_id='.$produk_id));
    }
    if ($max_buy > 0 && $user_buy_count >= $max_buy) {
        $_SESSION['result'] = ['response'=>'warning','title'=>'Batas Pembelian!','msg'=>'Maks. '.$max_buy.' kali beli.'];
        exit(header("Location: ".$_SERVER['PHP_SELF'].'?produk_id='.$produk_id));
    }
    if ($ubal - $service_price < 0) {
        $_SESSION['result'] = ['response'=>'error','title'=>'Saldo Tidak Cukup!','msg'=>'Saldo tidak mencukupi.'];
        exit(header("Location: ".$_SERVER['PHP_SELF'].'?produk_id='.$produk_id));
    }
    if (!$is_syarat && $to_buy_id > 0 && !$locked_ok) {
        $_SESSION['result'] = [
            'response'=>'warning',
            'title'=>'Syarat Terkunci!',
            'msg'=>'Kamu harus memiliki order aktif dari "'.$to_buy_nama.'" dulu.'
        ];
        exit(header("Location: ".$_SERVER['PHP_SELF'].'?produk_id='.$produk_id));
    }

    $new_point  = $ubal - $service_price;
    $trx_number = 'ORD'.date('YmdHis').rand(100,999);
    $model->db_insert($db, 'orders', [
        'user_id'=>$login['id'],
        'produk_id'=>$produk['id'],
        'is_locked'=>$produk['is_locked'],
        'nama_produk'=>$produk['nama_produk'],
        'harga'=>$produk['harga'],
        'profit_harian'=>$produk['profit_harian'],
        'masa_aktif'=>$produk['masa_aktif'],
        'persentase'=>$produk['persentase'],
        'total_profit'=>$total_profit,
        'status'=>'Active',
        'created_at'=>date('Y-m-d H:i:s')
    ]);
    $model->db_update($db, 'users', ['saldo'=>$new_point], "id='{$login['id']}'");
    $model->db_insert($db, 'point_logs', [
        'user_id'=>$login['id'],
        'type'=>'minus',
        'amount'=>$service_price,
        'description'=>'Beli: '.$produk['nama_produk'].' ('.$trx_number.')',
        'created_at'=>date('Y-m-d H:i:s')
    ]);
    $_SESSION['result'] = ['response'=>'success','title'=>'Berhasil!','msg'=>'Paket berhasil diaktifkan!'];
    exit(header("Location: ".base_url('user/product')));
}

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta name="ui-version" content="buy-radical-pass-20260521">
<link rel="apple-touch-icon" href="<?= $logo_src ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= $logo_src ?>">
<title>Aktivasi Paket | <?= $produk_name ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef7ff;--paper:#fff;--ink:#061a38;--muted:#6f819a;--blue:#0787ff;--blue2:#055fd0;--navy:#061a38;--line:#dbeeff;--ok:#12b981;--danger:#e11d48;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#dff4ff 0%,#f8fcff 44%,#edf7ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 12% 0%,rgba(39,200,255,.32),transparent 30%),radial-gradient(circle at 96% 14%,rgba(7,135,255,.18),transparent 34%),linear-gradient(90deg,rgba(4,91,188,.035) 1px,transparent 1px),linear-gradient(rgba(4,91,188,.035) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 56%,transparent 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.pass-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 132px}
.pass-top{position:relative;overflow:hidden;border-radius:34px;padding:12px;background:linear-gradient(135deg,#071d3b 0%,#075fca 55%,#08a9ff 112%);box-shadow:0 28px 70px rgba(4,91,188,.24)}
.pass-top::before{content:"";position:absolute;right:-78px;top:-92px;width:242px;height:242px;border-radius:50%;border:38px solid rgba(255,255,255,.13)}
.topbar{position:relative;z-index:2;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}
.top-btn,.logo-ring{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.22)}
.logo-ring{overflow:hidden;background:#fff;padding:4px}.logo-ring img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.top-copy small{display:block;color:rgba(255,255,255,.68);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;color:#fff;font-size:18px;line-height:1.05;font-weight:900;letter-spacing:-.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.product-pass{position:relative;z-index:1;margin-top:17px;padding:15px;border-radius:28px;color:#fff;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.pass-kicker{width:max-content;max-width:100%;height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}
.product-pass h1{margin-top:13px;font-size:27px;line-height:1.06;font-weight:900;letter-spacing:-.06em}.product-pass p{margin-top:8px;color:rgba(255,255,255,.72);font-size:12px;line-height:1.5;font-weight:750}
.price-line{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;margin-top:16px}.price-line span{display:block;color:rgba(255,255,255,.62);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.price-line strong{display:block;margin-top:4px;font-size:29px;line-height:1;font-weight:900;letter-spacing:-.06em}.roi-badge{min-height:42px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:16px;color:#071d3b;background:#fff;font-size:12px;font-weight:900;box-shadow:0 15px 28px rgba(0,0,0,.14)}
.status-card{display:grid;grid-template-columns:42px 1fr;gap:11px;margin-top:12px;padding:12px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.1)}.status-card.ok{border-color:#b8f7dd;background:#f1fff9}.status-card.danger{border-color:#ffd2dc;background:#fff5f7}.status-card.warn{border-color:#fde7b4;background:#fff9eb}.status-ico{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.status-card.ok .status-ico{background:linear-gradient(145deg,#26dba9,#059669)}.status-card.danger .status-ico{background:linear-gradient(145deg,#fb7185,#e11d48)}.status-card.warn .status-ico{background:linear-gradient(145deg,#fbbf24,#f59e0b)}.status-card h2{font-size:14px;font-weight:900;letter-spacing:-.02em}.status-card p{margin-top:4px;color:#657b94;font-size:11px;line-height:1.45;font-weight:750}.status-card b{color:#061a38}
.ledger{margin-top:12px;display:grid;gap:10px}.ledger-card{position:relative;overflow:hidden;border-radius:26px;background:#fff;border:1px solid var(--line);box-shadow:0 20px 46px rgba(6,74,160,.09)}.ledger-card::after{content:"";position:absolute;right:-38px;top:-42px;width:118px;height:118px;border-radius:50%;background:linear-gradient(135deg,rgba(39,200,255,.26),rgba(7,135,255,.06))}.ledger-head{position:relative;z-index:1;padding:14px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.ledger-head span{display:block;color:#7890aa;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.ledger-head strong{display:block;margin-top:5px;font-size:22px;font-weight:900;letter-spacing:-.05em}.after-chip{min-width:104px;padding:10px;border-radius:18px;background:#071d3b;color:#fff;text-align:right}.after-chip small{display:block;color:#9adfff;font-size:9px;font-weight:900;text-transform:uppercase}.after-chip b{display:block;margin-top:4px;font-size:12px;font-weight:900}
.meter{position:relative;z-index:1;height:12px;margin:0 14px 14px;border-radius:999px;background:#e8f4ff;overflow:hidden}.meter i{display:block;width:<?= $saldo_meter ?>%;height:100%;border-radius:999px;background:linear-gradient(90deg,#22b9ff,#0878f3,#071d3b);animation:grow .8s cubic-bezier(.22,1,.36,1) both}@keyframes grow{from{width:0}}
.review-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-top:12px}.review-box{padding:12px;border-radius:22px;background:#fff;border:1px solid var(--line);box-shadow:0 14px 32px rgba(6,74,160,.06)}.review-box span{display:block;color:#7890aa;font-size:9px;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.review-box strong{display:block;margin-top:7px;color:#061a38;font-size:13px;line-height:1.2;font-weight:900;word-break:break-word}.review-box strong.ok{color:#059669}
.timeline{margin-top:12px;padding:13px;border-radius:26px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.08)}.timeline-title{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}.timeline-title b{font-size:15px;font-weight:900;letter-spacing:-.03em}.timeline-title span{height:28px;display:inline-flex;align-items:center;padding:0 9px;border-radius:999px;background:#eaf7ff;color:#0875e8;font-size:9px;font-weight:900}.step{display:grid;grid-template-columns:34px 1fr auto;gap:9px;align-items:center;padding:10px;border-radius:18px;background:#f7fcff}.step+.step{margin-top:8px}.step-num{width:34px;height:34px;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);font-size:11px;font-weight:900}.step strong{display:block;font-size:12px;font-weight:900}.step span{display:block;margin-top:3px;color:#71839b;font-size:10px;line-height:1.35;font-weight:750}.step-value{color:#0875e8;font-size:11px;font-weight:900;text-align:right;white-space:nowrap}
.dock{position:fixed;left:50%;bottom:0;z-index:200;width:min(480px,100%);transform:translateX(-50%);padding:12px 12px calc(14px + env(safe-area-inset-bottom));background:linear-gradient(180deg,rgba(238,247,255,0),rgba(238,247,255,.94) 24%,#f8fcff 100%)}.dock-panel{padding:8px;border-radius:27px;background:rgba(255,255,255,.88);border:1px solid rgba(255,255,255,.9);box-shadow:0 -18px 48px rgba(6,74,160,.16);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.main-btn{width:100%;min-height:58px;display:flex;align-items:center;justify-content:center;gap:10px;border-radius:21px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 32px rgba(7,135,255,.28);font-size:14px;font-weight:900;cursor:pointer}.main-btn:disabled,.main-btn.disabled{color:#8fa6bf;background:#e8f2fb;box-shadow:none;cursor:not-allowed}.main-btn.warn{color:#071d3b;background:linear-gradient(135deg,#fde68a,#fbbf24);box-shadow:0 14px 28px rgba(245,158,11,.22)}.dock-note{margin-top:8px;color:#71839b;text-align:center;font-size:10px;font-weight:800}
.confirm-modal{position:fixed;inset:0;z-index:500;display:none;align-items:flex-end;justify-content:center;background:rgba(4,18,38,.46);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}.confirm-modal.show{display:flex}.confirm-sheet{width:min(480px,100%);padding:12px;background:#fff;border-radius:30px 30px 0 0;box-shadow:0 -26px 70px rgba(4,18,38,.3);animation:sheetUp .25s cubic-bezier(.22,1,.36,1)}@keyframes sheetUp{from{transform:translateY(100%)}to{transform:none}}.sheet-head{display:grid;grid-template-columns:44px 1fr;gap:11px;align-items:center;padding:4px 4px 12px}.sheet-icon{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.sheet-head h3{font-size:17px;font-weight:900;letter-spacing:-.03em}.sheet-head p{margin-top:3px;color:#71839b;font-size:11px;line-height:1.4;font-weight:750}.sheet-ledger{display:grid;gap:8px;padding:12px;border-radius:22px;background:#f5fbff;border:1px solid var(--line)}.sheet-ledger div{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#71839b;font-size:11px;font-weight:850}.sheet-ledger b{color:#061a38;text-align:right}.sheet-actions{display:grid;grid-template-columns:1fr 1.2fr;gap:9px;margin-top:10px}.cancel-btn,.submit-btn{min-height:52px;border-radius:19px;font-size:13px;font-weight:900;cursor:pointer}.cancel-btn{color:#0875e8;background:#eef8ff;border:1px solid #d8edff}.submit-btn{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4)}
@media(min-width:700px){.pass-app{padding-top:28px}.confirm-modal{align-items:center}.confirm-sheet{border-radius:30px;width:min(420px,calc(100% - 28px))}}@media(max-width:380px){.pass-app{padding-left:10px;padding-right:10px}.price-line,.ledger-head,.review-grid,.step,.sheet-actions{grid-template-columns:1fr}.roi-badge,.after-chip{justify-self:flex-start;text-align:left}.step-value{text-align:left}.product-pass h1{font-size:24px}}
</style>
</head>
<body>
<main class="pass-app">
  <section class="pass-top">
    <header class="topbar">
      <a href="javascript:history.back()" class="top-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-copy">
        <small>Checkout Paket</small>
        <strong><?= $nama_web ?></strong>
      </div>
      <a href="<?= base_url('') ?>" class="logo-ring" aria-label="Beranda">
        <img src="<?= $logo_src ?>" alt="<?= $nama_web ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="product-pass">
      <span class="pass-kicker">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-2.8 7.7-7 9-4.2-1.3-7-4.5-7-9V7l7-4z"/></svg>
        <?= $kategori_name ?>
      </span>
      <h1><?= $produk_name ?></h1>
      <p>Review saldo, estimasi profit, dan durasi paket sebelum aktivasi diproses.</p>
      <div class="price-line">
        <div>
          <span>Modal Aktivasi</span>
          <strong>Rp <?= number_format($service_price, 0, ',', '.') ?></strong>
        </div>
        <div class="roi-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16v-5M12 16V7M17 16v-8"/></svg>
          <?= number_format($roi_pct, 1) ?>% ROI
        </div>
      </div>
    </div>
  </section>

  <?php if (!$cukup): ?>
    <section class="status-card danger">
      <div class="status-ico"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V7z"/><path stroke-linecap="round" d="M16 13h3"/></svg></div>
      <div><h2>Saldo Belum Cukup</h2><p>Anda masih membutuhkan <b>Rp <?= number_format($shortfall, 0, ',', '.') ?></b> untuk membeli paket ini.</p></div>
    </section>
  <?php elseif (!$locked_ok): ?>
    <section class="status-card warn">
      <div class="status-ico"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg></div>
      <div><h2>Paket Masih Terkunci</h2><p>Aktifkan <b><?= htmlspecialchars($to_buy_nama) ?></b> terlebih dahulu untuk membuka akses paket ini.</p></div>
    </section>
  <?php elseif ($max_buy > 0 && $user_buy_count >= $max_buy): ?>
    <section class="status-card warn">
      <div class="status-ico"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9 9l6 6M15 9l-6 6"/></svg></div>
      <div><h2>Limit Pembelian Penuh</h2><p>Paket ini dibatasi maksimal <b><?= $max_buy ?> kali</b> untuk setiap akun.</p></div>
    </section>
  <?php else: ?>
    <section class="status-card ok">
      <div class="status-ico"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div>
      <div><h2>Siap Diaktifkan</h2><p>Saldo cukup dan paket bisa langsung masuk ke portofolio aktif setelah konfirmasi.</p></div>
    </section>
  <?php endif; ?>

  <section class="ledger-card">
    <div class="ledger-head">
      <div>
        <span>Saldo Saat Ini</span>
        <strong>Rp <?= number_format($ubal, 0, ',', '.') ?></strong>
      </div>
      <div class="after-chip">
        <small>Sisa Saldo</small>
        <b>Rp <?= number_format(max($saldo_after, 0), 0, ',', '.') ?></b>
      </div>
    </div>
    <div class="meter"><i></i></div>
  </section>

  <section class="review-grid">
    <div class="review-box"><span>Profit Harian</span><strong class="ok">Rp <?= number_format($profit_harian, 0, ',', '.') ?></strong></div>
    <div class="review-box"><span>Total Profit</span><strong>Rp <?= number_format($total_profit, 0, ',', '.') ?></strong></div>
    <div class="review-box"><span>Durasi</span><strong><?= $masa_aktif ?> Hari</strong></div>
    <div class="review-box"><span>ROI Harian</span><strong class="ok"><?= number_format($roi_harian, 2) ?>%</strong></div>
  </section>

  <section class="timeline">
    <div class="timeline-title">
      <b>Ringkasan Aktivasi</b>
      <span>#<?= str_pad((string)$produk_id, 3, '0', STR_PAD_LEFT) ?></span>
    </div>
    <div class="step">
      <div class="step-num">01</div>
      <div><strong>Paket Dipilih</strong><span><?= $produk_name ?> siap diproses.</span></div>
      <div class="step-value"><?= $kategori_name ?></div>
    </div>
    <div class="step">
      <div class="step-num">02</div>
      <div><strong>Kuota Akun</strong><span>Jumlah pembelian yang masih tersedia.</span></div>
      <div class="step-value"><?= $max_buy > 0 ? $remaining_buy . 'x' : 'Bebas' ?></div>
    </div>
    <div class="step">
      <div class="step-num">03</div>
      <div><strong>Portofolio</strong><span>Paket masuk aktif setelah saldo terpotong.</span></div>
      <div class="step-value">Otomatis</div>
    </div>
  </section>
</main>

<div class="dock">
  <div class="dock-panel">
    <form method="POST" id="buyForm">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <?php if (!$is_syarat && !$locked_ok && $to_buy_id > 0): ?>
        <a href="<?= base_url('user/buy?produk_id=' . $to_buy_id) ?>" class="main-btn warn">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg>
          Buka Paket Syarat
        </a>
      <?php elseif (!$cukup): ?>
        <a href="<?= base_url('user/deposit') ?>" class="main-btn">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
          Top Up Saldo
        </a>
      <?php elseif ($max_buy > 0 && $user_buy_count >= $max_buy): ?>
        <button type="button" class="main-btn" disabled>
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9 9l6 6M15 9l-6 6"/></svg>
          Limit Penuh
        </button>
      <?php else: ?>
        <button type="button" class="main-btn" id="openConfirm">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2L3 14h8l-1 8 11-14h-8l0-6z"/></svg>
          Aktivasi Sekarang
        </button>
      <?php endif; ?>
    </form>
    <div class="dock-note">Saldo akan dipotong setelah konfirmasi final.</div>
  </div>
</div>

<div class="confirm-modal" id="confirmModal" aria-hidden="true">
  <div class="confirm-sheet">
    <div class="sheet-head">
      <div class="sheet-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div>
      <div>
        <h3>Konfirmasi Aktivasi</h3>
        <p>Pastikan detail paket sudah benar sebelum saldo dipotong.</p>
      </div>
    </div>
    <div class="sheet-ledger">
      <div><span>Paket</span><b><?= $produk_name ?></b></div>
      <div><span>Nominal</span><b>Rp <?= number_format($service_price, 0, ',', '.') ?></b></div>
      <div><span>Sisa saldo</span><b>Rp <?= number_format(max($saldo_after, 0), 0, ',', '.') ?></b></div>
    </div>
    <div class="sheet-actions">
      <button type="button" class="cancel-btn" id="closeConfirm">Batal</button>
      <button type="button" class="submit-btn" id="btnSubmitBuy">Ya, Aktifkan</button>
    </div>
  </div>
</div>

<script>
const openConfirm = document.getElementById('openConfirm');
const closeConfirm = document.getElementById('closeConfirm');
const modal = document.getElementById('confirmModal');
const submitBuy = document.getElementById('btnSubmitBuy');
const form = document.getElementById('buyForm');

function setModal(open){
  if(!modal) return;
  modal.classList.toggle('show', open);
  modal.setAttribute('aria-hidden', open ? 'false' : 'true');
}
if(openConfirm) openConfirm.addEventListener('click', () => setModal(true));
if(closeConfirm) closeConfirm.addEventListener('click', () => setModal(false));
if(modal) modal.addEventListener('click', function(e){ if(e.target === modal) setModal(false); });
if(submitBuy) {
  submitBuy.addEventListener('click', function(){
    this.disabled = true;
    this.textContent = 'Memproses...';
    form.submit();
  });
}
</script>
</body>
</html>
