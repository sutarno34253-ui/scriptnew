<?php
require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/is_login.php';
require __DIR__ . '/../app/middlewares/flash_message.php';

$page_type = 'order';
$page_name = 'Produk Aktif Saya';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (empty($check_user) || empty($check_user['rows']['id'])) {
    header("Location: " . base_url('auth/login'));
    exit;
}

$user_id = $check_user['rows']['id'];

$q_set = $model->db_query($db, "*", "settings", "id=1");
$cfg = $q_set['rows'] ?? [];
$nama_web_raw = $cfg['title'] ?? 'Platform';
$nama_web = htmlspecialchars($nama_web_raw);
$web_logo = trim((string)($cfg['web_logo'] ?? ''));
$logo_src = $web_logo !== '' ? base_url('assets/images/' . $web_logo) : base_url('assets/logo.png');

$uq = mysqli_fetch_assoc(mysqli_query($db, "SELECT saldo,point,profit FROM users WHERE id='$user_id'"));
$topup = $uq['saldo'] ?? 0;
$ubal = $uq['point'] ?? 0;
$uprofit = $uq['profit'] ?? 0;

$wdq = mysqli_fetch_assoc(mysqli_query($db, "SELECT COALESCE(SUM(amount),0) t FROM withdraws WHERE user_id='$user_id' AND status='Success'"));
$total_wd = $wdq['t'] ?? 0;

$all_kat = [];
$qk = mysqli_query($db, "SELECT * FROM produk_kategori ORDER BY urutan ASC, id ASC");
while ($r = mysqli_fetch_assoc($qk)) $all_kat[] = $r;

$orders_by_kat = [];
foreach ($all_kat as $kat) {
    $kid = (int)$kat['id'];
    $q = mysqli_query($db, "
          SELECT 
        o.*, 
        p.masa_aktif AS masa_aktif_produk,
        k.nama AS kat_nama, 
        k.is_locked
        FROM orders o
        LEFT JOIN produk_investasi p ON o.produk_id = p.id
        LEFT JOIN produk_kategori k ON k.id = p.kategori_id
        WHERE o.user_id='$user_id' AND o.status='Active' AND p.kategori_id='$kid'
        ORDER BY o.created_at DESC");
    $orders_by_kat[$kid] = [];
    if ($q) while ($r = mysqli_fetch_assoc($q)) $orders_by_kat[$kid][] = $r;
}

$orders_done = [];
$q_done = mysqli_query($db, "
    SELECT o.*, k.nama as kat_nama
    FROM orders o
    LEFT JOIN produk_investasi p ON o.produk_id = p.id
    LEFT JOIN produk_kategori k ON k.id = p.kategori_id
    WHERE o.user_id='$user_id' AND o.status != 'Active'
    ORDER BY o.created_at DESC LIMIT 30");
if ($q_done) while ($r = mysqli_fetch_assoc($q_done)) $orders_done[] = $r;

$all_active = [];
foreach ($orders_by_kat as $list) $all_active = array_merge($all_active, $list);

$total_aktif = count($all_active);
$total_investasi = array_sum(array_column($all_active, 'harga'));
$total_profit_harian = array_sum(array_column($all_active, 'profit_harian'));
$total_profit_all = array_sum(array_column($all_active, 'total_profit'));
$profit_done_all = array_sum(array_column($orders_done, 'total_profit'));

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta name="ui-version" content="product-premium-control-20260522">
<title>Produk Aktif - <?= $nama_web ?></title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#71839b;--blue:#0878f3;--blue2:#21c2ff;--deep:#061a38;--line:#d9edff;--ok:#10b981;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#e4f7ff 0%,#f8fcff 42%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.54) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.product-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 126px}
.topbar{display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center;margin-bottom:12px}.nav-btn,.logo-btn{width:44px;height:44px;display:grid;place-items:center;border-radius:16px;color:#0878f3;background:rgba(255,255,255,.84);border:1px solid rgba(255,255,255,.95);box-shadow:0 14px 30px rgba(6,74,160,.1);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.logo-btn{overflow:hidden;padding:4px}.logo-btn img{width:100%;height:100%;border-radius:12px;object-fit:cover}.top-copy small{display:block;color:#0878f3;font-size:10px;font-weight:950;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;font-size:20px;line-height:1.05;font-weight:950;letter-spacing:-.05em}
.portfolio-hero{position:relative;overflow:hidden;border-radius:24px;background:#fff;border:1px solid rgba(255,255,255,.95);box-shadow:0 24px 60px rgba(6,74,160,.14)}
.hero-blue{position:relative;min-height:132px;padding:16px;color:#fff;background:linear-gradient(135deg,#061a38 0%,#0760ce 58%,#10b7ff 120%);overflow:hidden}.hero-blue::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 52%,rgba(255,255,255,.13) 52% 67%,transparent 67%)}.hero-blue::after{content:"";position:absolute;left:16px;right:16px;bottom:0;height:1px;background:rgba(255,255,255,.2)}.hero-copy{position:relative;z-index:1;max-width:100%}.hero-kicker{height:31px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:12px;background:#fff;color:#0878f3;font-size:10px;font-weight:950;letter-spacing:.12em;text-transform:uppercase}.hero-copy p{margin-top:11px;color:rgba(255,255,255,.86);font-size:14px;line-height:1.36;font-weight:900;letter-spacing:-.03em}
.hero-ledger{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;padding:14px;background:#fff}.hero-ledger span{display:block;color:#71839b;font-size:10px;font-weight:950;letter-spacing:.12em;text-transform:uppercase}.hero-ledger strong{display:block;margin-top:5px;font-size:27px;line-height:1;font-weight:950;letter-spacing:-.05em}.ledger-chip{height:39px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:14px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:11px;font-weight:950}
.overview{display:grid;grid-template-columns:1fr;gap:9px;margin-top:12px}.overview-card{display:grid;grid-template-columns:46px 1fr;gap:10px;align-items:center;padding:11px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 16px 34px rgba(6,74,160,.08)}.overview-icon{width:46px;height:46px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf);box-shadow:0 12px 22px rgba(7,120,243,.2)}.overview-copy b{display:block;font-size:15px;line-height:1.1;font-weight:950;letter-spacing:-.03em}.overview-copy span{display:block;margin-top:5px;color:#71839b;font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.08em}
.action-row{display:grid;grid-template-columns:1fr;gap:9px;margin-top:12px}.action-btn{min-height:54px;display:flex;align-items:center;justify-content:center;gap:8px;padding:0 10px;border-radius:18px;background:#fff;border:1px solid var(--line);box-shadow:0 16px 34px rgba(6,74,160,.08);font-size:12px;font-weight:950}.action-btn.primary{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);border-color:#0878f3}
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:18px 2px 11px}.section-head span{display:block;color:#71839b;font-size:10px;font-weight:950;letter-spacing:.13em;text-transform:uppercase}.section-head h2{margin-top:4px;font-size:22px;line-height:1;font-weight:950;letter-spacing:-.06em}.section-head a{height:36px;display:flex;align-items:center;gap:7px;padding:0 12px;border-radius:999px;color:#0878f3;background:#eef8ff;border:1px solid #d8edff;font-size:11px;font-weight:950}
.category-shell{position:sticky;top:8px;z-index:30;margin:0 -12px 13px;padding:0 12px}.filter-rail{display:flex;gap:8px;padding:7px;border-radius:18px;background:rgba(255,255,255,.76);border:1px solid rgba(255,255,255,.95);box-shadow:0 16px 34px rgba(6,74,160,.1);overflow:auto;scrollbar-width:none;backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.filter-rail::-webkit-scrollbar{display:none}.filter-btn{flex:0 0 auto;height:38px;padding:0 14px;border-radius:13px;color:#71839b;background:transparent;font-size:12px;font-weight:950;cursor:pointer}.filter-btn.active{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 10px 20px rgba(7,135,255,.22)}
.asset-desk{display:none;gap:12px;flex-direction:column}.asset-desk.show{display:flex;animation:deskIn .24s cubic-bezier(.22,1,.36,1)}@keyframes deskIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.empty-card{min-height:252px;padding:24px 16px;display:flex;align-items:center;justify-content:center;flex-direction:column;text-align:center;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 22px 52px rgba(6,74,160,.1)}.empty-icon{width:74px;height:74px;border-radius:24px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 18px 32px rgba(7,120,243,.2)}.empty-card h3{max-width:270px;margin-top:14px;font-size:19px;line-height:1.1;font-weight:950;letter-spacing:-.05em}.empty-card p{max-width:290px;margin:9px auto 16px;color:#71839b;font-size:12px;line-height:1.55;font-weight:760}.empty-card a{height:47px;display:inline-flex;align-items:center;gap:8px;padding:0 17px;border-radius:15px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:12px;font-weight:950}
.contract{position:relative;overflow:hidden;border-radius:22px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.09)}.contract-head{position:relative;padding:12px;color:#fff;background:linear-gradient(135deg,#061a38 0%,#075fca 68%,#09b6ff 126%);overflow:hidden}.contract-head::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 56%,rgba(255,255,255,.13) 56% 70%,transparent 70%)}.contract-top{position:relative;z-index:1;display:grid;grid-template-columns:1fr auto;gap:10px;align-items:start}.contract-tag{display:inline-flex;align-items:center;gap:6px;color:rgba(255,255,255,.72);font-size:9px;font-weight:950;letter-spacing:.1em;text-transform:uppercase}.contract-title{margin-top:6px;font-size:16px;line-height:1.08;font-weight:950;letter-spacing:-.035em}.status-pill{height:27px;display:inline-flex;align-items:center;gap:6px;margin-top:8px;padding:0 9px;border-radius:999px;color:#071d3b;background:#fff;font-size:9px;font-weight:950}.status-dot{width:7px;height:7px;border-radius:50%;background:#10b981}.progress-ring{--p:0;width:58px;height:58px;border-radius:18px;display:grid;place-items:center;background:conic-gradient(#fff calc(var(--p) * 1%),rgba(255,255,255,.18) 0);box-shadow:inset 0 0 0 1px rgba(255,255,255,.2)}.progress-ring span{width:43px;height:43px;border-radius:14px;display:grid;place-items:center;background:#061a38;color:#fff;font-size:12px;font-weight:950}
.contract-body{padding:10px}.compact-grid{display:grid;grid-template-columns:1fr 1fr 72px;gap:7px}.compact-data{min-height:54px;padding:9px;border-radius:16px;background:#f6fbff;border:1px solid #dcefff}.compact-data span{display:block;color:#71839b;font-size:8px;font-weight:950;letter-spacing:.08em;text-transform:uppercase}.compact-data b{display:block;margin-top:6px;font-size:12px;line-height:1.12;font-weight:950;word-break:break-word}.compact-data b.green{color:#059669}.compact-data.days{display:grid;align-content:center;text-align:center;background:#eef8ff}.date-line{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:8px;padding:8px 10px;border-radius:15px;background:#f6fbff;border:1px solid #dcefff;color:#71839b;font-size:10px;font-weight:850}.date-line b{color:#061a38;font-weight:950}
.history-stack{display:grid;gap:9px}.history-card{display:grid;grid-template-columns:42px 1fr auto;gap:10px;align-items:center;padding:12px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 14px 32px rgba(6,74,160,.07)}.history-icon{width:42px;height:42px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#26dba9,#059669)}.history-copy{min-width:0}.history-copy b{display:block;font-size:12px;font-weight:950;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.history-copy span{display:block;margin-top:3px;color:#71839b;font-size:10px;font-weight:760}.history-amount{color:#059669;font-size:11px;font-weight:950;text-align:right}
@media(min-width:700px){.product-app{padding-top:28px}}
@media(max-width:390px){.product-app{padding-left:10px;padding-right:10px}.hero-ledger{grid-template-columns:1fr}.ledger-chip{justify-self:start}.compact-grid{grid-template-columns:1fr 1fr}.compact-data.days{grid-column:1 / -1}.history-card{grid-template-columns:42px 1fr}.history-amount{grid-column:2;text-align:left}}
</style>
</head>
<body>
<main class="product-app">
  <header class="topbar">
    <a href="<?= base_url('/') ?>" class="nav-btn" aria-label="Beranda">
      <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l9-8 9 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 10v10h14V10"/></svg>
    </a>
    <div class="top-copy">
      <small>Produk Saya</small>
      <strong>Ruang Investasi</strong>
    </div>
    <a href="<?= base_url('user/plans') ?>" class="logo-btn" aria-label="Produk">
      <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= $nama_web ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
    </a>
  </header>

  <section class="portfolio-hero">
    <div class="hero-blue">
      <div class="hero-copy">
        <span class="hero-kicker">
          <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
          Portofolio Aktif
        </span>
        <p>Pantau produk aktif, profit harian, target hasil, dan sisa kontrak dalam satu tampilan ringkas.</p>
      </div>
    </div>
    <div class="hero-ledger">
      <div>
        <span>Total Modal Berjalan</span>
        <strong>Rp <?= number_format($total_investasi, 0, ',', '.') ?></strong>
      </div>
      <div class="ledger-chip">
        <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg>
        Live
      </div>
    </div>
  </section>

  <section class="overview">
    <article class="overview-card wide">
      <span class="overview-icon"><svg fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></span>
      <span class="overview-copy"><b>Rp <?= number_format($total_profit_harian, 0, ',', '.') ?></b><span>Estimasi profit harian</span></span>
    </article>
    <article class="overview-card">
      <span class="overview-icon"><svg fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></span>
      <span class="overview-copy"><b>Rp <?= number_format($total_profit_all, 0, ',', '.') ?></b><span>Total target hasil aktif</span></span>
    </article>
    <article class="overview-card">
      <span class="overview-icon"><svg fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg></span>
      <span class="overview-copy"><b>Rp <?= number_format($total_wd, 0, ',', '.') ?></b><span>Withdraw berhasil</span></span>
    </article>
  </section>

  <nav class="action-row" aria-label="Aksi produk">
    <a href="<?= base_url('user/plans') ?>" class="action-btn primary"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>Tambah Produk</a>
  </nav>

  <div class="section-head">
    <div>
      <span>Kontrak Berjalan</span>
      <h2>Produk Aktif</h2>
    </div>
    <a href="<?= base_url('user/plans') ?>">
      <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      Beli
    </a>
  </div>

  <?php if (!empty($all_kat)): ?>
  <div class="category-shell">
    <div class="filter-rail">
      <?php foreach ($all_kat as $idx => $kat): ?>
      <button type="button" class="filter-btn <?= $idx === 0 ? 'active' : '' ?>" onclick="switchDesk('<?= (int)$kat['id'] ?>', this)">
        <?= htmlspecialchars($kat['nama']) ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <section id="deskContainer">
    <?php if (empty($all_kat)): ?>
      <div class="empty-card">
        <div class="empty-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h10"/></svg></div>
        <h3>Kategori belum tersedia</h3>
        <p>Produk aktif akan tampil di sini setelah kategori investasi tersedia di sistem.</p>
      </div>
    <?php endif; ?>

    <?php foreach ($all_kat as $idx => $kat):
      $kid = (int)$kat['id'];
      $rows = $orders_by_kat[$kid] ?? [];
    ?>
    <div class="asset-desk <?= $idx === 0 ? 'show' : '' ?>" id="desk-<?= $kid ?>">
      <?php if (empty($rows)): ?>
      <div class="empty-card">
        <div class="empty-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></div>
        <h3>Belum ada produk aktif</h3>
        <p>Kategori ini masih kosong. Pilih produk baru untuk mulai membentuk portofolio Anda.</p>
        <a href="<?= base_url('user/plans') ?>">
          <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M9 7h8v8"/></svg>
          Buka Produk
        </a>
      </div>
      <?php else: ?>
        <?php foreach ($rows as $row):
          $masa = max(1, (int)($row['masa_aktif_produk'] ?? 1));
          $jalan = max(0, floor((time() - strtotime($row['created_at'])) / 86400));
          if ($jalan > $masa) $jalan = $masa;
          $prog = min(100, round(($jalan / $masa) * 100));
          $sisa = max(0, $masa - $jalan);
          $h_fmt = number_format($row['harga'], 0, ',', '.');
          $p_fmt = number_format($row['profit_harian'], 0, ',', '.');
          $t_fmt = number_format($row['total_profit'], 0, ',', '.');
        ?>
        <article class="contract">
          <div class="contract-head">
            <div class="contract-top">
              <div>
                <div class="contract-tag">
                  <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                  <?= htmlspecialchars($kat['nama'] ?? 'Investasi') ?>
                </div>
                <h3 class="contract-title"><?= htmlspecialchars($row['nama_produk']) ?></h3>
                <div class="status-pill"><span class="status-dot"></span>Kontrak aktif</div>
              </div>
              <div class="progress-ring" style="--p:<?= (int)$prog ?>"><span><?= (int)$prog ?>%</span></div>
            </div>
          </div>

          <div class="contract-body">
            <div class="compact-grid">
              <div class="compact-data"><span>Modal</span><b>Rp <?= $h_fmt ?></b></div>
              <div class="compact-data"><span>Profit/Hari</span><b class="green">+Rp <?= $p_fmt ?></b></div>
              <div class="compact-data days"><span>Sisa</span><b><?= $sisa ?> Hari</b></div>
            </div>
            <div class="date-line">
              <span><?= date('d M Y', strtotime($row['created_at'])) ?></span>
              <b>Target Rp <?= $t_fmt ?></b>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </section>

  <?php if (!empty($orders_done)): ?>
  <div class="section-head">
    <div>
      <span>Arsip Produk</span>
      <h2>Riwayat Selesai</h2>
    </div>
  </div>
  <section class="history-stack">
    <?php foreach (array_slice($orders_done, 0, 5) as $done): ?>
    <div class="history-card">
      <div class="history-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div>
      <div class="history-copy">
        <b><?= htmlspecialchars($done['nama_produk']) ?></b>
        <span><?= htmlspecialchars($done['kat_nama'] ?? 'Investasi') ?> &middot; <?= date('d M Y', strtotime($done['created_at'])) ?></span>
      </div>
      <div class="history-amount">+Rp <?= number_format($done['total_profit'], 0, ',', '.') ?></div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
</main>

<script>
function switchDesk(kid, btn) {
  document.querySelectorAll('.filter-btn').forEach(function(item) { item.classList.remove('active'); });
  btn.classList.add('active');
  document.querySelectorAll('.asset-desk').forEach(function(pane) { pane.classList.remove('show'); });
  var pane = document.getElementById('desk-' + kid);
  if (pane) pane.classList.add('show');
}
</script>

<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
