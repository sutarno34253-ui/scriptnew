<?php
require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/flash_message.php';

$page_type = 'profile';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$user_query = $model->db_query(
    $db,
    "id,phone,point,profit,saldo,status,rekening,no_rek,pemilik,bank_code,created_at,uplink_level,x_uniqueid,username",
    "users",
    "id='" . $db->real_escape_string($login['id']) . "'"
);
$user = $user_query['rows'];
$saldo = (float)($user['saldo'] ?? 0);
$point = (float)($user['point'] ?? 0);
$profit = (float)($user['profit'] ?? 0);
$phone = $user['phone'] ?? '-';
$display_name = $user['username'] ?? substr($phone, 0, 8) . '...';
$settings = $model->db_query($db, "*", "settings", "id='1'");
$app_name = $settings['rows']['title'] ?? 'InvestApp';
$tg_link = $settings['rows']['link_telegram'] ?? '#';
$tg_admin = $settings['rows']['telegram_admin'] ?? '#';
$web_logo = $settings['rows']['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url() . 'assets/images/' . $web_logo : base_url() . 'assets/logo.png';
$error = '';
$success = '';
$open_modal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'change_password') {
        $uid = $login['id'];
        $old_p = trim($_POST['old_password'] ?? '');
        $new_p = trim($_POST['new_password'] ?? '');
        $con_p = trim($_POST['confirm_password'] ?? '');
        if (!$old_p || !$new_p || !$con_p) {
            $error = 'Semua kolom wajib diisi.';
        } elseif (strlen($new_p) < 6) {
            $error = 'Sandi baru minimal 6 karakter.';
        } elseif ($new_p !== $con_p) {
            $error = 'Konfirmasi sandi tidak cocok.';
        } else {
            $cur = ($model->db_query($db, "password", "users", "id='{$uid}'"))['rows']['password'] ?? '';
            if (!password_verify($old_p, $cur)) {
                $error = 'Kata sandi lama salah.';
            } else {
                mysqli_query($db, "UPDATE users SET password='" . password_hash($new_p, PASSWORD_BCRYPT) . "' WHERE id='{$uid}'");
                $success = 'Kata sandi berhasil diubah.';
            }
        }
        $open_modal = 'password';
    } elseif ($action === 'edit_balances') {
        if (strtolower($user['uplink_level'] ?? '') === 'demo') {
            $es = (float)($_POST['edit_saldo'] ?? 0);
            $ep = (float)($_POST['edit_point'] ?? 0);
            $epr = (float)($_POST['edit_profit'] ?? 0);
            mysqli_query($db, "UPDATE users SET saldo='$es',point='$ep',profit='$epr' WHERE id='{$login['id']}'");
            $success = 'Balance diperbarui!';
            $saldo = $es;
            $point = $ep;
            $profit = $epr;
        } else {
            $error = 'Akses ditolak.';
        }
    }
}

if (!function_exists('profileHasLock')) {
    function profileHasLock($db, $uid) {
        $u = (int)$uid;
        $r = mysqli_query($db, "SELECT 1 FROM orders o JOIN produk_investasi p ON p.id=o.produk_id JOIN produk_kategori k ON k.id=p.kategori_id WHERE o.user_id='$u' AND o.status='Active' AND k.is_locked=1 LIMIT 1");
        return $r && mysqli_num_rows($r) > 0;
    }
}
$ppLock = profileHasLock($db, $login['id']);

$joined_at = !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : 'Hari ini';
$membership = strtolower($user['uplink_level'] ?? 'member');
$membership_label = $membership === 'promotor' ? 'Promotor' : ($membership === 'demo' ? 'Demo' : 'Member');
$rekening_text = !empty($user['no_rek']) ? $user['no_rek'] : 'Belum ada rekening';
$rekening_method = !empty($user['rekening']) ? strtoupper($user['rekening']) : 'Belum diatur';
$initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string)$display_name) ?: 'A', 0, 1));
$member_id = '#' . str_pad((string)($user['id'] ?? 0), 4, '0', STR_PAD_LEFT);
$has_rekening = !empty($user['no_rek']);
$can_edit_balance = $membership === 'demo';
$can_fake_tools = in_array($membership, ['promotor', 'demo'], true);

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta name="ui-version" content="profile-radical-dana-20260521">
<title>Profil Akun - <?= htmlspecialchars($app_name) ?></title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#71839b;--blue:#0878f3;--cyan:#21c2ff;--navy:#061a38;--line:#d9edff;--ok:#10b981;--danger:#ef4444;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#dff5ff 0%,#f8fcff 48%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 8% 0%,rgba(33,194,255,.32),transparent 30%),radial-gradient(circle at 95% 12%,rgba(8,120,243,.18),transparent 32%),linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button,input{font:inherit}button{border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.profile-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 126px}
.hero{position:relative;overflow:hidden;border-radius:34px;padding:12px;background:linear-gradient(135deg,#0789ff 0%,#0667da 54%,#06409c 112%);box-shadow:0 28px 70px rgba(6,96,210,.25)}
.hero::before{content:"";position:absolute;right:-78px;top:-92px;width:248px;height:248px;border-radius:50%;border:40px solid rgba(255,255,255,.15)}.hero::after{content:"";position:absolute;left:-42px;bottom:-72px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.08)}
.topbar{position:relative;z-index:2;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}.top-btn,.brand-logo{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.24)}.brand-logo{overflow:hidden;background:#fff;padding:4px}.brand-logo img{width:100%;height:100%;border-radius:50%;object-fit:cover}.top-copy small{display:block;color:rgba(255,255,255,.72);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;color:#fff;font-size:19px;line-height:1.05;font-weight:900;letter-spacing:-.04em}
.identity{position:relative;z-index:1;margin-top:17px;padding:15px;border-radius:28px;color:#fff;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.member-pill{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.identity-line{display:grid;grid-template-columns:68px 1fr;gap:12px;align-items:center;margin-top:14px}.profile-mark{width:68px;height:68px;border-radius:25px;display:grid;place-items:center;color:#0875e8;background:#fff;font-size:27px;font-weight:950;box-shadow:0 18px 32px rgba(0,0,0,.14)}.identity h1{font-size:27px;line-height:1.05;font-weight:950;letter-spacing:-.06em;word-break:break-word}.identity p{margin-top:7px;color:rgba(255,255,255,.76);font-size:12px;line-height:1.5;font-weight:750}.identity-meta{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:15px}.meta-box{padding:11px;border-radius:19px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18)}.meta-box span{display:block;color:rgba(255,255,255,.62);font-size:9px;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.meta-box b{display:block;margin-top:6px;font-size:12px;line-height:1.25;font-weight:900}
.flash{display:grid;grid-template-columns:42px 1fr;gap:11px;margin-top:12px;padding:12px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.1)}.flash.ok{border-color:#b8f7dd;background:#f1fff9}.flash.err{border-color:#ffd2dc;background:#fff5f7}.flash-icon{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.flash.ok .flash-icon{background:linear-gradient(145deg,#26dba9,#059669)}.flash.err .flash-icon{background:linear-gradient(145deg,#fb7185,#e11d48)}.flash b{font-size:14px;font-weight:900}.flash p{margin-top:4px;color:#657b94;font-size:11px;line-height:1.45;font-weight:750}
.wallet-card{position:relative;overflow:hidden;margin-top:12px;padding:15px;border-radius:30px;color:#fff;background:linear-gradient(135deg,#071d3b 0%,#075fca 66%,#08a9ff 120%);box-shadow:0 24px 52px rgba(6,96,210,.22)}.wallet-card::before{content:"";position:absolute;right:-60px;top:-78px;width:190px;height:190px;border-radius:50%;border:34px solid rgba(255,255,255,.12)}.wallet-card>*{position:relative;z-index:1}.wallet-head{display:flex;align-items:center;justify-content:space-between;gap:12px}.wallet-head span{display:block;color:rgba(255,255,255,.65);font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.wallet-head b{display:block;margin-top:6px;font-size:30px;line-height:1;font-weight:950;letter-spacing:-.05em}.wallet-chip{height:34px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;color:#071d3b;background:#fff;font-size:10px;font-weight:900}.wallet-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:15px}.wallet-box{padding:11px;border-radius:18px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18)}.wallet-box span{display:block;color:rgba(255,255,255,.62);font-size:9px;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.wallet-box b{display:block;margin-top:6px;font-size:13px;line-height:1.25;font-weight:900}
.quick-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:12px}.quick-btn{min-height:92px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;padding:9px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 38px rgba(6,74,160,.08);text-align:center}.quick-icon{width:42px;height:42px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 12px 22px rgba(7,120,243,.2)}.quick-btn span{font-size:10px;line-height:1.2;font-weight:900}
.panel{margin-top:12px;border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 20px 46px rgba(6,74,160,.09);overflow:hidden}.panel-pad{padding:14px}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}.panel-title span{display:block;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.panel-title b{display:block;margin-top:3px;font-size:16px;font-weight:900;letter-spacing:-.03em}.mini-badge{height:31px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;color:#0875e8;background:#eef8ff;font-size:10px;font-weight:900}
.info-list{display:grid;gap:9px}.info-row{width:100%;display:grid;grid-template-columns:46px 1fr auto;gap:11px;align-items:center;padding:10px;border-radius:21px;background:linear-gradient(135deg,#fff,#f3fbff);border:1px solid #dbeeff;text-align:left;cursor:pointer}.info-icon{width:46px;height:46px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 13px 23px rgba(7,120,243,.2)}.info-copy b{display:block;font-size:13px;font-weight:900}.info-copy small{display:block;margin-top:3px;color:#71839b;font-size:11px;line-height:1.35;font-weight:750}.row-chip{height:30px;display:inline-flex;align-items:center;justify-content:center;padding:0 10px;border-radius:999px;color:#0875e8;background:#eef8ff;font-size:10px;font-weight:900;white-space:nowrap}.row-arrow{width:30px;height:30px;border-radius:13px;display:grid;place-items:center;color:#0875e8;background:#eef8ff}
.support-card{display:grid;grid-template-columns:50px 1fr auto;gap:11px;align-items:center;padding:12px;border-radius:23px;background:linear-gradient(135deg,#e9f8ff,#fff);border:1px solid #dbeeff}.support-icon{width:50px;height:50px;border-radius:19px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.support-card b{display:block;font-size:14px;font-weight:900}.support-card small{display:block;margin-top:4px;color:#71839b;font-size:11px;line-height:1.35;font-weight:750}.support-go{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:15px;color:#fff;background:#0878f3;font-size:11px;font-weight:900}
.logout-card{margin-top:12px;width:100%;display:grid;grid-template-columns:46px 1fr auto;gap:11px;align-items:center;padding:12px;border-radius:24px;background:#fff5f7;border:1px solid #ffd2dc;text-align:left;color:#061a38;box-shadow:0 18px 38px rgba(225,29,72,.07);cursor:pointer}.logout-card .info-icon{background:linear-gradient(145deg,#fb7185,#e11d48)}.logout-card b{color:#e11d48}
.modal{position:fixed;inset:0;z-index:1000;display:none;align-items:flex-end;justify-content:center;background:rgba(4,18,38,.46);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}.modal.show{display:flex}.sheet{width:min(480px,100%);padding:12px;background:#fff;border-radius:30px 30px 0 0;box-shadow:0 -26px 70px rgba(4,18,38,.3);animation:sheetUp .25s cubic-bezier(.22,1,.36,1)}@keyframes sheetUp{from{transform:translateY(100%)}to{transform:none}}.sheet-head{display:grid;grid-template-columns:44px 1fr 36px;gap:11px;align-items:center;padding:4px 4px 12px}.sheet-icon{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.sheet-head h3{font-size:17px;font-weight:900;letter-spacing:-.03em}.sheet-head p{margin-top:3px;color:#71839b;font-size:11px;line-height:1.4;font-weight:750}.sheet-close{width:36px;height:36px;border-radius:14px;display:grid;place-items:center;color:#0878f3;background:#eef8ff;cursor:pointer}.form-grid{display:grid;gap:10px}.field{display:grid;gap:7px}.field label{color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.field input{width:100%;min-height:52px;border:1px solid #dbeeff;outline:0;border-radius:18px;background:#f5fbff;color:#061a38;padding:0 13px;font-size:14px;font-weight:850}.field input:focus{border-color:#0878f3;box-shadow:0 0 0 4px rgba(8,120,243,.08)}.submit-btn,.ghost-btn,.danger-btn{min-height:52px;border-radius:18px;font-size:13px;font-weight:900;cursor:pointer}.submit-btn{width:100%;margin-top:2px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 14px 28px rgba(7,135,255,.24)}.sheet-actions{display:grid;grid-template-columns:1fr 1.2fr;gap:9px;margin-top:10px}.ghost-btn{color:#0878f3;background:#eef8ff;border:1px solid #d8edff}.danger-btn{color:#fff;background:linear-gradient(145deg,#fb7185,#e11d48)}
@media(min-width:700px){.profile-app{padding-top:28px}.modal{align-items:center}.sheet{border-radius:30px;width:min(420px,calc(100% - 28px))}}@media(max-width:390px){.profile-app{padding-left:10px;padding-right:10px}.identity-line,.identity-meta,.wallet-grid,.quick-grid{grid-template-columns:1fr}.profile-mark{width:62px;height:62px}.quick-btn{min-height:82px}.support-card,.info-row,.logout-card{grid-template-columns:44px 1fr}.support-go,.row-arrow,.row-chip{grid-column:2;justify-self:flex-start}}
</style>
</head>
<body>
<main class="profile-app">
  <section class="hero">
    <header class="topbar">
      <a href="<?= base_url('index') ?>" class="top-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-copy">
        <small>Ruang Akun</small>
        <strong>Profil Premium</strong>
      </div>
      <a href="<?= base_url('index') ?>" class="brand-logo" aria-label="<?= htmlspecialchars($app_name) ?>">
        <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= htmlspecialchars($app_name) ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="identity">
      <span class="member-pill">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg>
        <?= htmlspecialchars($membership_label) ?>
      </span>
      <div class="identity-line">
        <div class="profile-mark"><?= htmlspecialchars($initial) ?></div>
        <div>
          <h1><?= htmlspecialchars($display_name) ?></h1>
          <p><?= htmlspecialchars($phone) ?> &middot; bergabung <?= htmlspecialchars($joined_at) ?></p>
        </div>
      </div>
      <div class="identity-meta">
        <div class="meta-box"><span>ID Akun</span><b><?= htmlspecialchars($member_id) ?></b></div>
        <div class="meta-box"><span>Status</span><b><?= htmlspecialchars($user['status'] ?? 'Active') ?></b></div>
      </div>
    </div>
  </section>

  <?php if ($error): ?>
    <section class="flash err"><div class="flash-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg></div><div><b>Gagal Diproses</b><p><?= htmlspecialchars($error) ?></p></div></section>
  <?php endif; ?>
  <?php if ($success): ?>
    <section class="flash ok"><div class="flash-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div><div><b>Berhasil</b><p><?= htmlspecialchars($success) ?></p></div></section>
  <?php endif; ?>

  <section class="wallet-card">
    <div class="wallet-head">
      <div>
        <span>Saldo Withdraw</span>
        <b>Rp <?= number_format($point, 0, ',', '.') ?></b>
      </div>
      <div class="wallet-chip">
        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/><circle cx="12" cy="12" r="9"/></svg>
        Aktif
      </div>
    </div>
    <div class="wallet-grid">
      <div class="wallet-box"><span>Saldo Beli</span><b>Rp <?= number_format($saldo, 0, ',', '.') ?></b></div>
      <div class="wallet-box"><span>Profit</span><b>Rp <?= number_format($profit, 0, ',', '.') ?></b></div>
    </div>
  </section>

  <section class="quick-grid">
    <a href="<?= base_url('user/deposit') ?>" class="quick-btn"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg></span><span>Top Up</span></a>
    <a href="<?= base_url('user/withdraw') ?>" class="quick-btn"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg></span><span>Tarik</span></a>
    <a href="<?= base_url('user/bank') ?>" class="quick-btn"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="3"/><path stroke-linecap="round" d="M8 11h8M8 15h5"/></svg></span><span>Bank</span></a>
    <button type="button" class="quick-btn" onclick="openModal('passwordModal')"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg></span><span>Sandi</span></button>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title"><span>Detail Akun</span><b>Informasi Profil</b></div>
        <span class="mini-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg>
          Aman
        </span>
      </div>
      <div class="info-list">
        <a href="<?= base_url('user/product') ?>" class="info-row">
          <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></span>
          <span class="info-copy"><b>Aset Aktif</b><small>Pantau produk berjalan dan progres kontrak.</small></span>
          <span class="row-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
        </a>
        <a href="<?= base_url('user/bank') ?>" class="info-row">
          <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="3"/><path stroke-linecap="round" d="M8 11h8M8 15h5"/></svg></span>
          <span class="info-copy"><b>Rekening Pencairan</b><small><?= htmlspecialchars($has_rekening ? $rekening_method . ' - ' . $rekening_text : $rekening_text) ?></small></span>
          <span class="row-chip"><?= $has_rekening ? 'Aktif' : 'Atur' ?></span>
        </a>
        <a href="<?= base_url('user/history') ?>" class="info-row">
          <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8M8 12h8M8 17h5"/><rect x="5" y="3" width="14" height="18" rx="2"/></svg></span>
          <span class="info-copy"><b>Riwayat Transaksi</b><small>Deposit, withdraw, dan aktivitas finansial.</small></span>
          <span class="row-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
        </a>
        <a href="<?= base_url('user/agent') ?>" class="info-row">
          <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .9-4.5 4.3 1.1 6.1L12 17.4 6.4 20.3l1.1-6.1L3 9.9 9 9l3-6z"/></svg></span>
          <span class="info-copy"><b>Partner Desk</b><small>Referral, komisi, dan jaringan mitra.</small></span>
          <span class="row-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
        </a>
        <a href="<?= base_url('user/about') ?>" class="info-row">
          <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 11v5m0-8h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
          <span class="info-copy"><b>Tentang <?= htmlspecialchars($app_name) ?></b><small>Informasi layanan dan identitas platform.</small></span>
          <span class="row-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
        </a>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title"><span>Bantuan</span><b>Pusat Dukungan</b></div>
      </div>
      <div class="info-list">
        <a href="<?= htmlspecialchars($tg_link) ?>" target="_blank" class="support-card">
          <span class="support-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg></span>
          <span><b>Grup Resmi</b><small>Update layanan dan informasi akun.</small></span>
          <span class="support-go">Buka</span>
        </a>
        <a href="<?= htmlspecialchars($tg_admin) ?>" target="_blank" class="support-card">
          <span class="support-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13a8 8 0 0116 0v3a3 3 0 01-3 3h-2"/><path stroke-linecap="round" d="M7 14v2m10-2v2"/></svg></span>
          <span><b>Hubungi Admin</b><small>Bantuan rekening, deposit, dan akun.</small></span>
          <span class="support-go">Chat</span>
        </a>
        <?php if ($can_edit_balance): ?>
          <button type="button" class="info-row" onclick="openModal('editBalModal')">
            <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></span>
            <span class="info-copy"><b>Edit Balance</b><small>Panel khusus akun level demo.</small></span>
            <span class="row-chip">Tools</span>
          </button>
        <?php endif; ?>
        <?php if ($can_fake_tools): ?>
          <a href="<?= base_url('user/wd_palsu') ?>" class="info-row">
            <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v10H4z"/><path stroke-linecap="round" d="M8 11h4m4 0h.01M8 15h8"/></svg></span>
            <span class="info-copy"><b>WD Palsu</b><small>Buat data penarikan simulasi untuk kebutuhan tampilan.</small></span>
            <span class="row-chip">Promotor</span>
          </a>
          <a href="<?= base_url('user/testi_palsu') ?>" class="info-row">
            <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 19l3-3h11a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2v3z"/></svg></span>
            <span class="info-copy"><b>Testimoni Palsu</b><small>Kelola testimoni simulasi untuk promosi dan preview.</small></span>
            <span class="row-chip">Fake</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <button type="button" class="logout-card" onclick="openModal('logoutModal')">
    <span class="info-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5M21 12H9"/><path stroke-linecap="round" d="M13 5H6a2 2 0 00-2 2v10a2 2 0 002 2h7"/></svg></span>
    <span class="info-copy"><b>Akhiri Sesi</b><small>Keluar dari akun pada perangkat ini.</small></span>
    <span class="row-arrow"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg></span>
  </button>
</main>

<?php if ($can_edit_balance): ?>
<div class="modal" id="editBalModal" aria-hidden="true">
  <div class="sheet">
    <div class="sheet-head">
      <div class="sheet-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></div>
      <div><h3>Edit Balance</h3><p>Panel khusus akun level demo.</p></div>
      <button type="button" class="sheet-close" onclick="closeModal('editBalModal')" aria-label="Tutup"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg></button>
    </div>
    <form method="POST" class="form-grid">
      <input type="hidden" name="action" value="edit_balances">
      <div class="field"><label>Saldo Beli</label><input type="number" step="any" name="edit_saldo" value="<?= $saldo ?>" required></div>
      <div class="field"><label>Point Penarikan</label><input type="number" step="any" name="edit_point" value="<?= $point ?>" required></div>
      <div class="field"><label>Profit</label><input type="number" step="any" name="edit_profit" value="<?= $profit ?>" required></div>
      <button type="submit" class="submit-btn">Simpan Perubahan</button>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="modal <?= ($open_modal === 'password') ? 'show' : '' ?>" id="passwordModal" aria-hidden="<?= ($open_modal === 'password') ? 'false' : 'true' ?>">
  <div class="sheet">
    <div class="sheet-head">
      <div class="sheet-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg></div>
      <div><h3>Ubah Sandi</h3><p>Gunakan sandi baru minimal 6 karakter.</p></div>
      <button type="button" class="sheet-close" onclick="closeModal('passwordModal')" aria-label="Tutup"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg></button>
    </div>
    <form method="POST" class="form-grid">
      <input type="hidden" name="action" value="change_password">
      <div class="field"><label>Sandi Lama</label><input type="password" name="old_password" placeholder="Sandi saat ini" required></div>
      <div class="field"><label>Sandi Baru</label><input type="password" name="new_password" placeholder="Minimal 6 karakter" required></div>
      <div class="field"><label>Konfirmasi Sandi</label><input type="password" name="confirm_password" placeholder="Ulangi sandi baru" required></div>
      <button type="submit" class="submit-btn">Perbarui Sandi</button>
    </form>
  </div>
</div>

<div class="modal" id="logoutModal" aria-hidden="true">
  <div class="sheet">
    <div class="sheet-head">
      <div class="sheet-icon" style="background:linear-gradient(145deg,#fb7185,#e11d48)"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5M21 12H9"/><path stroke-linecap="round" d="M13 5H6a2 2 0 00-2 2v10a2 2 0 002 2h7"/></svg></div>
      <div><h3>Akhiri Sesi?</h3><p>Anda perlu login kembali untuk membuka dashboard.</p></div>
      <button type="button" class="sheet-close" onclick="closeModal('logoutModal')" aria-label="Tutup"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg></button>
    </div>
    <div class="sheet-actions">
      <button type="button" class="ghost-btn" onclick="closeModal('logoutModal')">Batal</button>
      <button type="button" class="danger-btn" onclick="window.location.href='<?= base_url('user/logout') ?>'">Keluar</button>
    </div>
  </div>
</div>

<script>
function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add('show');
  modal.setAttribute('aria-hidden', 'false');
}
function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.remove('show');
  modal.setAttribute('aria-hidden', 'true');
}
document.querySelectorAll('.modal').forEach(modal => {
  modal.addEventListener('click', event => {
    if (event.target === modal) closeModal(modal.id);
  });
});
<?php if ($open_modal === 'password'): ?>setTimeout(function(){ openModal('passwordModal'); }, 100);<?php endif; ?>
</script>
<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
