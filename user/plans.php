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

$page_type = 'plans';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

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

$uid = $db->real_escape_string($check_user['rows']['id']);

$cfg_q = $model->db_query($db, "*", "settings", "id=1");
$cfg = $cfg_q['rows'] ?? [];
$nama_web = htmlspecialchars($cfg['title'] ?? 'Platform');
$web_logo = $cfg['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url() . 'assets/images/' . htmlspecialchars($web_logo) : base_url() . 'assets/logo.png';

$bq = mysqli_query($db, "SELECT saldo,point,profit FROM users WHERE id='$uid'");
$bd = $bq ? mysqli_fetch_assoc($bq) : [];
$saldo_akun = (float)($bd['saldo'] ?? 0);
$pendapatan = (float)($bd['point'] ?? 0);

$all_kat = [];
$qk = mysqli_query($db, "SELECT * FROM produk_kategori WHERE is_hidden=0 ORDER BY urutan ASC,id ASC");
while ($qk && $r = mysqli_fetch_assoc($qk)) {
    $all_kat[] = $r;
}

$all_produk = [];
$qp = mysqli_query($db, "SELECT p.*,k.nama as kat_nama,k.is_locked,k.syarat FROM produk_investasi p LEFT JOIN produk_kategori k ON k.id=p.kategori_id ORDER BY k.urutan ASC,p.harga ASC");
while ($qp && $r = mysqli_fetch_assoc($qp)) {
    $all_produk[] = $r;
}

$pby = [];
foreach ($all_produk as $p) {
    $pby[$p['kategori_id']][] = $p;
}

$owned = [];
$qo = mysqli_query($db, "SELECT produk_id,COUNT(*) as cnt FROM orders WHERE user_id='$uid' AND status='Active' GROUP BY produk_id");
while ($qo && $r = mysqli_fetch_assoc($qo)) {
    $owned[$r['produk_id']] = (int)$r['cnt'];
}

$inv_q = mysqli_fetch_assoc(mysqli_query($db, "SELECT COALESCE(SUM(harga),0) AS total FROM orders WHERE user_id='$uid' AND status='Active'"));
$total_inv = (float)($inv_q['total'] ?? 0);
$pact_q = mysqli_fetch_assoc(mysqli_query($db, "SELECT COALESCE(SUM(profit_harian),0) AS ph FROM orders WHERE user_id='$uid' AND status='Active'"));
$profit_ph = (float)($pact_q['ph'] ?? 0);
$total_produk = count($all_produk);

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta name="ui-version" content="plans-ticket-market-20260521">
<link rel="apple-touch-icon" href="<?= $logo_src ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= $logo_src ?>">
<title>Pusat Paket | <?= $nama_web ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--blue:#0787ff;--blue2:#0568dc;--navy:#061a38;--ink:#071d3b;--muted:#71839b;--paper:#fff;--soft:#edf8ff;--line:#dbeeff;--ok:#12b981;--danger:#e11d48}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:#eff7ff;overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:linear-gradient(180deg,#dbf2ff 0,#f7fbff 46%,#eef7ff 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.market-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 122px}
.market-top{position:relative;overflow:hidden;padding:12px;border-radius:30px;background:linear-gradient(135deg,#078dff 0%,#0672e9 50%,#044ea8 100%);box-shadow:0 24px 56px rgba(4,91,188,.22)}
.market-top::after{content:"";position:absolute;right:-64px;top:-78px;width:210px;height:210px;border-radius:50%;border:34px solid rgba(255,255,255,.16)}
.topbar{position:relative;z-index:1;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}
.top-icon,.logo-ring{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.17);box-shadow:inset 0 0 0 1px rgba(255,255,255,.22)}
.logo-ring{overflow:hidden;background:#fff;padding:4px}.logo-ring img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.top-title small{display:block;color:rgba(255,255,255,.7);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-title strong{display:block;margin-top:4px;color:#fff;font-size:20px;line-height:1;font-weight:900;letter-spacing:-.04em}
.wallet-strip{position:relative;z-index:1;margin-top:15px;padding:13px;border-radius:24px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.wallet-main{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;color:#fff}.wallet-main span{display:block;color:rgba(255,255,255,.68);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.wallet-main strong{display:block;margin-top:5px;font-size:25px;font-weight:900;letter-spacing:-.05em}.wallet-badge{height:32px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;white-space:nowrap}
.wallet-metrics{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}.wallet-mini{min-height:58px;padding:9px;border-radius:18px;background:rgba(255,255,255,.13);color:#fff}.wallet-mini span{display:block;color:rgba(255,255,255,.64);font-size:8px;font-weight:900;letter-spacing:.09em;text-transform:uppercase}.wallet-mini b{display:block;margin-top:5px;font-size:11px;line-height:1.2;font-weight:900;word-break:break-word}.wallet-mini b.ok{color:#b8ffe6}
.action-dock{display:grid;grid-template-columns:repeat(3,1fr);gap:9px;margin:10px 0 0}.action-dock a{min-height:54px;display:flex;align-items:center;justify-content:center;gap:7px;border-radius:18px;background:#fff;color:#0875e8;font-size:11px;font-weight:900;box-shadow:0 14px 30px rgba(4,91,188,.12)}
.catalog-head{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;margin:17px 2px 10px}.catalog-head small{display:block;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.catalog-head h1{margin-top:3px;font-size:22px;line-height:1;font-weight:900;letter-spacing:-.05em}.catalog-head .count{min-width:58px;min-height:42px;display:grid;place-items:center;padding:7px 10px;border-radius:18px;background:#fff;color:#0875e8;box-shadow:0 12px 24px rgba(6,74,160,.08);font-size:12px;font-weight:900}
.cat-switch{display:flex;gap:8px;overflow-x:auto;padding:1px 1px 12px;scrollbar-width:none}.cat-switch::-webkit-scrollbar{display:none}.cat-pill{flex:0 0 auto;min-height:38px;padding:0 14px;border-radius:15px;background:#fff;color:#73869c;border:1px solid #dbeeff;box-shadow:0 10px 20px rgba(6,74,160,.05);font-size:11px;font-weight:900;cursor:pointer}.cat-pill.active{color:#fff;background:#071d3b;border-color:#071d3b;box-shadow:0 16px 26px rgba(7,29,59,.2)}
.category-panel{display:none;gap:12px}.category-panel.active{display:grid}.empty-box{padding:20px;border-radius:24px;background:#fff;border:1px solid #dbeeff;color:#71839b;text-align:center;font-size:12px;font-weight:800}
.ticket{position:relative;overflow:hidden;border-radius:28px;background:#fff;border:1px solid #dbeeff;box-shadow:0 22px 48px rgba(6,74,160,.1)}
.ticket::before,.ticket::after{content:"";position:absolute;top:104px;width:28px;height:28px;border-radius:50%;background:#eff7ff;border:1px solid #dbeeff;z-index:2}.ticket::before{left:-15px}.ticket::after{right:-15px}.ticket.soldout{opacity:.68}
.ticket-top{position:relative;padding:14px 14px 12px;color:#fff;background:linear-gradient(135deg,#071d3b 0%,#075fca 66%,#08a9ff 100%)}
.ticket-top::after{content:"";position:absolute;right:-30px;top:-44px;width:112px;height:112px;border-radius:50%;border:22px solid rgba(255,255,255,.14)}
.ticket-head{position:relative;z-index:1;display:grid;grid-template-columns:1fr auto;gap:10px;align-items:start}.ticket-head small{display:block;color:rgba(255,255,255,.68);font-size:9px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.ticket-head h2{margin-top:5px;font-size:18px;line-height:1.15;font-weight:900;letter-spacing:-.04em}.roi-tag{min-height:31px;display:inline-flex;align-items:center;justify-content:center;padding:0 10px;border-radius:999px;background:#fff;color:#0875e8;font-size:9px;font-weight:900;white-space:nowrap}.roi-tag.off{color:#e11d48;background:#fff1f2}
.ticket-price{position:relative;z-index:1;margin-top:16px}.ticket-price span{display:block;color:rgba(255,255,255,.66);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.ticket-price strong{display:block;margin-top:4px;font-size:28px;line-height:1;font-weight:900;letter-spacing:-.06em}
.ticket-body{padding:13px 14px 14px}.mini-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.mini-cell{min-height:60px;padding:9px;border-radius:17px;background:#f5fbff;border:1px solid #e2f1ff}.mini-cell span{display:block;color:#7890aa;font-size:8px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}.mini-cell b{display:block;margin-top:5px;color:#071d3b;font-size:11px;line-height:1.18;font-weight:900;word-break:break-word}.mini-cell b.ok{color:#059669}
.ticket-actions{display:grid;grid-template-columns:1fr 1.38fr;gap:9px;margin-top:11px}.ghost-btn,.solid-btn{min-height:49px;display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:17px;font-size:12px;font-weight:900}.ghost-btn{color:#0875e8;background:#eef8ff;border:1px solid #d8edff;cursor:pointer}.solid-btn{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 14px 28px rgba(7,135,255,.23)}.solid-btn.disabled{color:#8fa6bf;background:#e8f2fb;box-shadow:none}
.ticket-detail{display:none;margin-top:11px;padding:12px;border-radius:19px;background:#f7fcff;border:1px dashed #cde7ff}.ticket-detail.open{display:block;animation:dropIn .22s cubic-bezier(.22,1,.36,1)}@keyframes dropIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}.detail-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}.detail-box{padding:9px;border-radius:15px;background:#fff;border:1px solid #e2f1ff}.detail-box span{display:block;color:#7890aa;font-size:8px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}.detail-box b{display:block;margin-top:5px;color:#071d3b;font-size:11px;line-height:1.2;font-weight:900}.detail-box b.ok{color:#059669}.detail-note{margin-top:9px;padding:10px;border-radius:15px;background:#eaf7ff;color:#0875e8;font-size:10px;line-height:1.45;font-weight:850}
@media(min-width:700px){.market-app{padding-top:28px}}@media(max-width:380px){.market-app{padding-left:10px;padding-right:10px}.wallet-metrics,.mini-grid,.ticket-actions{grid-template-columns:1fr}.detail-grid{grid-template-columns:1fr}.wallet-main{display:grid}.wallet-badge{justify-self:start}.ticket::before,.ticket::after{top:118px}}
</style>
</head>
<body>
<main class="market-app">
  <section class="market-top">
    <header class="topbar">
      <a href="<?= base_url('/') ?>" class="top-icon" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-title">
        <small>Pusat Paket</small>
        <strong>Investasi</strong>
      </div>
      <a href="<?= base_url('user/profile') ?>" class="logo-ring" aria-label="Profil">
        <img src="<?= $logo_src ?>" alt="<?= $nama_web ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="wallet-strip">
      <div class="wallet-main">
        <div>
          <span>Saldo Tersedia</span>
          <strong>Rp <?= number_format($saldo_akun, 0, ',', '.') ?></strong>
        </div>
        <div class="wallet-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
          Aktif
        </div>
      </div>
      <div class="wallet-metrics">
        <div class="wallet-mini"><span>Modal Aktif</span><b>Rp <?= number_format($total_inv, 0, ',', '.') ?></b></div>
        <div class="wallet-mini"><span>Profit/Hari</span><b class="ok">Rp <?= number_format($profit_ph, 0, ',', '.') ?></b></div>
        <div class="wallet-mini"><span>Paket</span><b><?= number_format($total_produk, 0, ',', '.') ?> Produk</b></div>
      </div>
    </div>
  </section>

  <nav class="action-dock" aria-label="Aksi cepat">
    <a href="<?= base_url('user/deposit') ?>"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V7z"/><path stroke-linecap="round" d="M16 13h3"/></svg>Top Up</a>
    <a href="<?= base_url('user/product') ?>"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/></svg>Aset</a>
    <a href="<?= base_url('user/withdraw') ?>"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg>Tarik</a>
  </nav>

  <section class="catalog-head">
    <div>
      <small>Katalog Produk</small>
      <h1>Pilih Paket</h1>
    </div>
    <div class="count"><?= number_format($total_produk, 0, ',', '.') ?></div>
  </section>

  <?php if (!empty($all_kat)): ?>
  <section class="cat-switch" aria-label="Kategori paket">
    <?php foreach ($all_kat as $i => $kat): ?>
      <button class="cat-pill <?= $i === 0 ? 'active' : '' ?>" onclick="swKat('k<?= (int)$kat['id'] ?>', this)" type="button"><?= htmlspecialchars($kat['nama']) ?></button>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if (empty($all_kat)): ?>
    <div class="empty-box">Belum ada kategori paket yang tersedia saat ini.</div>
  <?php endif; ?>

  <?php foreach ($all_kat as $ki => $kat):
      $prods = $pby[$kat['id']] ?? [];
  ?>
  <section class="category-panel <?= $ki === 0 ? 'active' : '' ?>" id="k<?= (int)$kat['id'] ?>">
    <?php if (empty($prods)): ?>
      <div class="empty-box">Kategori ini belum memiliki paket aktif.</div>
    <?php else: ?>
      <?php foreach ($prods as $p):
          $bought = $owned[$p['id']] ?? 0;
          $max_buy = (int)($p['max_buy'] ?? 5);
          $remaining = max($max_buy - $bought, 0);
          $soldout = ($remaining <= 0);
          $harga = (int)$p['harga'];
          $ph = (int)($p['profit_harian'] ?? 0);
          $tp = (int)($p['total_profit'] ?? 0);
          $dur = (int)($p['masa_aktif'] ?? 0);
          $roi_harian = ($harga > 0) ? ($ph / $harga) * 100 : 0;
          $total_roi = ($harga > 0) ? ($tp / $harga) * 100 : 0;
          $on_click = $soldout ? '' : base_url('user/buy?produk_id=' . $p['id']);
          $det_id = 'det-' . (int)$p['id'] . '-' . (int)$ki;
      ?>
      <article class="ticket <?= $soldout ? 'soldout' : '' ?>">
        <div class="ticket-top">
          <div class="ticket-head">
            <div>
              <small><?= htmlspecialchars($kat['nama']) ?></small>
              <h2><?= htmlspecialchars($p['nama_produk']) ?></h2>
            </div>
            <div class="roi-tag <?= $soldout ? 'off' : '' ?>"><?= $soldout ? 'Habis' : number_format($total_roi, 1) . '% ROI' ?></div>
          </div>
          <div class="ticket-price">
            <span>Modal Paket</span>
            <strong>Rp <?= number_format($harga, 0, ',', '.') ?></strong>
          </div>
        </div>

        <div class="ticket-body">
          <div class="mini-grid">
            <div class="mini-cell"><span>Profit/Hari</span><b class="ok">Rp <?= number_format($ph, 0, ',', '.') ?></b></div>
            <div class="mini-cell"><span>Total Profit</span><b>Rp <?= number_format($tp, 0, ',', '.') ?></b></div>
            <div class="mini-cell"><span>Durasi</span><b><?= $dur ?> Hari</b></div>
          </div>

          <div class="ticket-actions">
            <button class="ghost-btn" type="button" onclick="toggleDet('<?= $det_id ?>', this)">
              <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
              Detail
            </button>
            <?php if ($soldout): ?>
              <button class="solid-btn disabled" type="button">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9 9l6 6M15 9l-6 6"/></svg>
                Kuota Habis
              </button>
            <?php else: ?>
              <a href="<?= $on_click ?>" class="solid-btn">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                Beli Paket
              </a>
            <?php endif; ?>
          </div>

          <div class="ticket-detail" id="<?= $det_id ?>">
            <div class="detail-grid">
              <div class="detail-box"><span>ROI Harian</span><b class="ok"><?= number_format($roi_harian, 2) ?>%</b></div>
              <div class="detail-box"><span>Total ROI</span><b><?= number_format($total_roi, 2) ?>%</b></div>
              <div class="detail-box"><span>Profit/Jam</span><b>Rp <?= number_format($ph / 24, 0, ',', '.') ?></b></div>
              <div class="detail-box"><span>Sisa Kuota</span><b><?= $remaining ?>x</b></div>
              <div class="detail-box"><span>Dibeli</span><b><?= (int)$bought ?>x</b></div>
              <div class="detail-box"><span>Status</span><b><?= $soldout ? 'Habis' : 'Tersedia' ?></b></div>
            </div>
            <div class="detail-note">Estimasi total profit paket ini Rp <?= number_format($tp, 0, ',', '.') ?>. Pastikan saldo cukup sebelum membeli paket.</div>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</main>

<script>
function swKat(id, el){
  document.querySelectorAll('.cat-pill').forEach(function(b){ b.classList.remove('active'); });
  document.querySelectorAll('.category-panel').forEach(function(w){ w.classList.remove('active'); });
  if (el) el.classList.add('active');
  var wrap = document.getElementById(id);
  if (wrap) wrap.classList.add('active');
}
function toggleDet(id, btn){
  var el = document.getElementById(id);
  if (!el) return;
  var open = el.classList.contains('open');
  document.querySelectorAll('.ticket-detail.open').forEach(function(d){ d.classList.remove('open'); });
  document.querySelectorAll('.ghost-btn.active').forEach(function(b){ b.classList.remove('active'); });
  if (!open) {
    el.classList.add('open');
    if (btn) btn.classList.add('active');
  }
}
</script>
<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
