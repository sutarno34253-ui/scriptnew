<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../app/config/mainconfig.php';
require_once __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/is_login.php';

$uid = $login['id'];
$uid_esc = $db->real_escape_string($uid);
$filter = $_GET['filter'] ?? 'deposit';
if (!in_array($filter, ['deposit', 'withdraw'], true)) $filter = 'deposit';

$page = max(1, (int)($_GET['page'] ?? 1));
$perpage = 15;
$offset = ($page - 1) * $perpage;

$deposits = [];
if ($filter === 'deposit') {
    $q = mysqli_query($db, "SELECT 'deposit' as jenis,trxtopup as ref,method,amount,status,created_at,COALESCE(pay_url,'') as pay_url FROM topups WHERE user_id='$uid_esc' ORDER BY created_at DESC LIMIT 200");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $deposits[] = $r;
}

$withdrawals = [];
if ($filter === 'withdraw') {
    $ref_col = 'id';
    $cols_q = mysqli_query($db, "SHOW COLUMNS FROM withdraws");
    if ($cols_q) {
        $col_names = [];
        while ($c = mysqli_fetch_assoc($cols_q)) $col_names[] = $c['Field'];
        if (in_array('plat_order_num', $col_names, true)) $ref_col = 'plat_order_num';
        elseif (in_array('order_num', $col_names, true)) $ref_col = 'order_num';
        elseif (in_array('trxwithdraw', $col_names, true)) $ref_col = 'trxwithdraw';
        elseif (in_array('trx_id', $col_names, true)) $ref_col = 'trx_id';
        elseif (in_array('reference', $col_names, true)) $ref_col = 'reference';
    }
    $q = mysqli_query($db, "SELECT 'withdraw' as jenis,$ref_col as ref,method,amount,status,created_at,'' as pay_url FROM withdraws WHERE user_id='$uid_esc' ORDER BY created_at DESC LIMIT 200");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $withdrawals[] = $r;
}

$all = array_merge($deposits, $withdrawals);
usort($all, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
$total = count($all);
$items = array_slice($all, $offset, $perpage);
$has_more = ($offset + $perpage) < $total;

$total_dep = array_sum(array_column($deposits, 'amount'));
$total_wd = array_sum(array_column($withdrawals, 'amount'));
$success_dep = 0;
foreach ($deposits as $row) {
    if (in_array(strtolower($row['status'] ?? ''), ['success', 'paid', 'completed', 'active'], true)) $success_dep++;
}
$success_wd = 0;
foreach ($withdrawals as $row) {
    if (in_array(strtolower($row['status'] ?? ''), ['success', 'paid', 'completed', 'active'], true)) $success_wd++;
}

$sq = mysqli_query($db, "SELECT title,web_logo FROM settings LIMIT 1");
$st = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name_raw = $st['title'] ?? 'Platform';
$site_name = htmlspecialchars($site_name_raw);
$web_logo = trim((string)($st['web_logo'] ?? ''));
$logo_src = $web_logo !== '' ? base_url('assets/images/' . $web_logo) : base_url('assets/logo.png');

$summary_amount = $filter === 'deposit' ? $total_dep : $total_wd;
$summary_success = $filter === 'deposit' ? $success_dep : $success_wd;
$summary_label = $filter === 'deposit' ? 'Total Deposit' : 'Total Penarikan';
$summary_copy = $filter === 'deposit' ? 'Dana masuk yang pernah dibuat.' : 'Dana keluar yang pernah diajukan.';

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
<meta name="ui-version" content="history-blue-ledger-20260522">
<title>Riwayat Transaksi - <?= $site_name ?></title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#60748e;--soft:#f6fbff;--line:#d9edff;--blue:#0878f3;--blue2:#21c2ff;--deep:#061a38;--ok:#059669;--warn:#b7790c;--bad:#dc2626}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#e4f7ff 0%,#f8fcff 44%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.52) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.history-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 126px}
.topbar{display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center;margin-bottom:12px}.nav-btn,.logo-btn{width:44px;height:44px;display:grid;place-items:center;border-radius:16px;color:#0878f3;background:rgba(255,255,255,.84);border:1px solid rgba(255,255,255,.95);box-shadow:0 14px 30px rgba(6,74,160,.1);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.logo-btn{overflow:hidden;padding:4px}.logo-btn img{width:100%;height:100%;border-radius:12px;object-fit:cover}.top-copy small{display:block;color:#0878f3;font-size:10px;font-weight:950;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;font-size:20px;line-height:1.05;font-weight:950}
.hero-card{position:relative;overflow:hidden;border-radius:24px;background:#fff;border:1px solid rgba(255,255,255,.95);box-shadow:0 24px 60px rgba(6,74,160,.14)}.hero-blue{position:relative;min-height:132px;padding:16px;color:#fff;background:linear-gradient(135deg,#061a38 0%,#0760ce 58%,#10b7ff 120%);overflow:hidden}.hero-blue::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 52%,rgba(255,255,255,.13) 52% 67%,transparent 67%)}.hero-content{position:relative;z-index:1}.hero-kicker{height:31px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:12px;background:#fff;color:#0878f3;font-size:10px;font-weight:950;text-transform:uppercase}.hero-content h1{margin-top:12px;font-size:28px;line-height:1.02;font-weight:950}.hero-content p{margin-top:9px;color:rgba(255,255,255,.88);font-size:13px;line-height:1.45;font-weight:780}.hero-ledger{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;padding:14px;background:#fff}.hero-ledger span{display:block;color:#60748e;font-size:10px;font-weight:950;text-transform:uppercase}.hero-ledger strong{display:block;margin-top:5px;font-size:27px;line-height:1;font-weight:950}.ledger-chip{height:39px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:14px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:11px;font-weight:950}
.summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:12px}.summary-card{position:relative;min-width:0;min-height:112px;padding:11px 9px;border-radius:22px;background:linear-gradient(180deg,#fff 0%,#f9fdff 100%);border:1px solid rgba(216,237,255,.98);box-shadow:0 18px 38px rgba(6,74,160,.09);overflow:hidden}.summary-card::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:linear-gradient(90deg,#20b8ff,#0878f3,#044fb4)}.summary-icon{position:relative;width:42px;height:42px;margin-bottom:10px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#23c2ff,#0878f3 58%,#0457bf);box-shadow:0 13px 24px rgba(7,120,243,.22),inset 0 1px 0 rgba(255,255,255,.35)}.summary-icon::after{content:"";position:absolute;inset:6px;border-radius:12px;border:1px solid rgba(255,255,255,.28);pointer-events:none}.summary-icon svg{position:relative;z-index:1;width:20px;height:20px;stroke:#fff}.summary-card span:not(.summary-icon){display:block;color:#60748e;font-size:9px;line-height:1.2;font-weight:950;text-transform:uppercase}.summary-card b{display:block;margin-top:6px;color:#061a38;font-size:12px;line-height:1.15;font-weight:950;word-break:break-word;overflow-wrap:anywhere}
.filter-shell{position:sticky;top:8px;z-index:20;margin:12px -12px 12px;padding:0 12px}.seg-tabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:7px;border-radius:18px;background:rgba(255,255,255,.78);border:1px solid rgba(255,255,255,.95);box-shadow:0 16px 34px rgba(6,74,160,.1);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.seg-tab{height:42px;display:flex;align-items:center;justify-content:center;gap:8px;border-radius:13px;color:#60748e;font-size:12px;font-weight:950}.seg-tab.active{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 10px 20px rgba(7,135,255,.22)}
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:18px 2px 11px}.section-head span{display:block;color:#60748e;font-size:10px;font-weight:950;text-transform:uppercase}.section-head h2{margin-top:4px;font-size:22px;line-height:1;font-weight:950}.count-badge{height:34px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;color:#0878f3;background:#eef8ff;border:1px solid #d8edff;font-size:10px;font-weight:950}
.ledger-list{display:grid;gap:10px}.tx-card{position:relative;overflow:hidden;border-radius:22px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.09)}.tx-card::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#20b8ff,#0878f3,#044fb4)}.tx-body{display:grid;grid-template-columns:44px 1fr;gap:10px;padding:13px}.tx-icon{width:44px;height:44px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf);box-shadow:0 12px 22px rgba(7,120,243,.18)}.tx-icon.withdraw{background:linear-gradient(145deg,#23d3a4,#059669)}.tx-main{min-width:0}.tx-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}.tx-title{min-width:0}.tx-title b{display:block;color:#061a38;font-size:14px;line-height:1.15;font-weight:950;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tx-title span{display:block;margin-top:4px;color:#60748e;font-size:10px;line-height:1.35;font-weight:780;word-break:break-all}.tx-amount{text-align:right;color:#061a38;font-size:13px;line-height:1.1;font-weight:950}.tx-amount.minus{color:#059669}.tx-meta{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:11px}.tx-time{color:#60748e;font-size:10px;font-weight:850}.status-pill,.pay-btn{min-height:28px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;font-size:10px;font-weight:950}.st-success{background:#e8fff5;color:#059669}.st-pending{background:#fff7e8;color:#b7790c}.st-failed{background:#fff0f0;color:#dc2626}.pay-btn{margin-top:8px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4)}
.empty-card{min-height:250px;padding:24px 16px;display:flex;align-items:center;justify-content:center;flex-direction:column;text-align:center;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 22px 52px rgba(6,74,160,.1)}.empty-icon{width:74px;height:74px;border-radius:24px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 18px 32px rgba(7,120,243,.2)}.empty-card h3{margin-top:14px;font-size:19px;line-height:1.1;font-weight:950}.empty-card p{max-width:290px;margin-top:9px;color:#60748e;font-size:12px;line-height:1.55;font-weight:760}.btn-more{min-height:54px;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:12px;border-radius:18px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 30px rgba(7,120,243,.22);font-size:12px;font-weight:950}
body *{letter-spacing:0!important}
@media(min-width:700px){.history-app{padding-top:28px}}
@media(max-width:390px){.history-app{padding-left:10px;padding-right:10px}.hero-ledger{grid-template-columns:1fr}.ledger-chip{justify-self:start}.summary-grid{gap:7px}.summary-card{padding:9px 6px}.section-head{display:block}.count-badge{margin-top:10px}.tx-body{grid-template-columns:42px 1fr}.tx-top{display:block}.tx-amount{text-align:left;margin-top:8px}.tx-meta{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<main class="history-app">
  <header class="topbar">
    <a href="javascript:history.back()" class="nav-btn" aria-label="Kembali">
      <svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
    </a>
    <div class="top-copy">
      <small>Riwayat</small>
      <strong>Transaksi</strong>
    </div>
    <a href="<?= base_url('/') ?>" class="logo-btn" aria-label="<?= $site_name ?>">
      <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= $site_name ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
    </a>
  </header>

  <section class="hero-card">
    <div class="hero-blue">
      <div class="hero-content">
        <span class="hero-kicker">
          <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5h14v14H5z"/><path stroke-linecap="round" d="M8 9h8M8 13h5"/></svg>
          <?= $filter === 'deposit' ? 'Deposit Ledger' : 'Withdraw Ledger' ?>
        </span>
        <h1><?= $filter === 'deposit' ? 'Riwayat deposit' : 'Riwayat penarikan' ?></h1>
        <p><?= htmlspecialchars($summary_copy) ?></p>
      </div>
    </div>
    <div class="hero-ledger">
      <div>
        <span><?= htmlspecialchars($summary_label) ?></span>
        <strong>Rp <?= number_format((float)$summary_amount, 0, ',', '.') ?></strong>
      </div>
      <div class="ledger-chip">
        <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg>
        Live
      </div>
    </div>
  </section>

  <section class="summary-grid" aria-label="Ringkasan riwayat">
    <article class="summary-card">
      <span class="summary-icon"><svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="16" rx="3"/><path stroke-linecap="round" d="M8 9h8M8 13h6M8 17h4"/></svg></span>
      <span>Total</span>
      <b><?= $total ?> Transaksi</b>
    </article>
    <article class="summary-card">
      <span class="summary-icon"><svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/></svg></span>
      <span>Berhasil</span>
      <b><?= $summary_success ?> Sukses</b>
    </article>
    <article class="summary-card">
      <span class="summary-icon"><svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 4h7l4 4v12H8a3 3 0 01-3-3V7a3 3 0 013-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 4v5h4"/><path stroke-linecap="round" d="M9 13h6M9 17h4"/></svg></span>
      <span>Halaman</span>
      <b><?= $page ?></b>
    </article>
  </section>

  <nav class="filter-shell" aria-label="Filter riwayat">
    <div class="seg-tabs">
      <a href="?filter=deposit" class="seg-tab <?= $filter === 'deposit' ? 'active' : '' ?>">
        <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg>
        Deposit
      </a>
      <a href="?filter=withdraw" class="seg-tab <?= $filter === 'withdraw' ? 'active' : '' ?>">
        <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/></svg>
        Penarikan
      </a>
    </div>
  </nav>

  <div class="section-head">
    <div>
      <span>Aktivitas terbaru</span>
      <h2>Ledger</h2>
    </div>
    <div class="count-badge">
      <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg>
      <?= $total ?> Data
    </div>
  </div>

  <?php if (empty($items)): ?>
    <section class="empty-card">
      <div class="empty-icon"><svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/></svg></div>
      <h3>Belum ada riwayat</h3>
      <p>Transaksi <?= $filter === 'deposit' ? 'deposit' : 'penarikan' ?> akan tampil otomatis setelah ada aktivitas baru.</p>
    </section>
  <?php else: ?>
    <section class="ledger-list">
      <?php foreach ($items as $item):
        $type = $item['jenis'] ?? 'deposit';
        $is_withdraw = $type === 'withdraw';
        $method = htmlspecialchars($item['method'] ?? ($is_withdraw ? 'Penarikan' : 'Deposit'));
        $ref = (string)($item['ref'] ?? '-');
        $ref_safe = htmlspecialchars($ref);
        $time_str = !empty($item['created_at']) ? date('d M Y, H:i', strtotime($item['created_at'])) : '-';
        $amount = 'Rp ' . number_format((float)($item['amount'] ?? 0), 0, ',', '.');
        $st_lower = strtolower($item['status'] ?? '');
        $badge_tx = ucfirst($item['status'] ?? '-');
        $badge_cl = 'st-pending';
        if (in_array($st_lower, ['success', 'paid', 'completed', 'active'], true)) {
            $badge_cl = 'st-success';
            $badge_tx = 'Berhasil';
        } elseif (in_array($st_lower, ['failed', 'expired', 'rejected'], true)) {
            $badge_cl = 'st-failed';
            $badge_tx = 'Gagal';
        } elseif ($st_lower === 'pending') {
            $badge_tx = 'Tertunda';
        }
      ?>
      <article class="tx-card">
        <div class="tx-body">
          <div class="tx-icon <?= $is_withdraw ? 'withdraw' : '' ?>">
            <?php if ($is_withdraw): ?>
              <svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/></svg>
            <?php else: ?>
              <svg fill="none" stroke="currentColor" stroke-width="2.45" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg>
            <?php endif; ?>
          </div>
          <div class="tx-main">
            <div class="tx-top">
              <div class="tx-title">
                <b><?= $method ?></b>
                <span>Ref <?= $ref_safe ?></span>
              </div>
              <div class="tx-amount <?= $is_withdraw ? 'minus' : '' ?>"><?= $is_withdraw ? '-' : '+' ?><?= $amount ?></div>
            </div>
            <div class="tx-meta">
              <div class="tx-time"><?= $time_str ?></div>
              <div class="status-pill <?= $badge_cl ?>"><?= htmlspecialchars($badge_tx) ?></div>
            </div>
            <?php if (!$is_withdraw && $st_lower === 'pending'): ?>
              <a href="<?= base_url('user/pay?trxid=' . rawurlencode($ref)) ?>" class="pay-btn">
                Lanjut bayar
                <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <?php if ($has_more): ?>
    <a href="?filter=<?= htmlspecialchars($filter) ?>&page=<?= $page + 1 ?>" class="btn-more">
      <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
      Tampilkan lebih banyak
    </a>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
