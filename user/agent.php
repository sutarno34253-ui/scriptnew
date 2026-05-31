<?php
require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/check_session.php';

$page_type = 'Referral';
$page_name = 'Referral';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$settingsQ = mysqli_query($db, "SELECT * FROM settings WHERE id='1' LIMIT 1");
$settings  = mysqli_fetch_assoc($settingsQ) ?: [];
$site_title = $settings['title'] ?? 'Platform';
$web_logo = trim((string)($settings['web_logo'] ?? ''));
$logo_src = $web_logo !== '' ? base_url('assets/images/' . $web_logo) : base_url('assets/logo.png');

$uplink_level   = strtolower($login['uplink_level'] ?? 'biasa');
$commission_l1  = ($uplink_level === 'promotor')
    ? (float)($settings['commission_promotor'] ?? 50)
    : (float)($settings['commission_biasa']    ?? 10);
$commission_l2  = (float)($settings['commission_lvl_2'] ?? 3);
$commission_l3  = (float)($settings['commission_lvl_3'] ?? 2);

$lvl2_on = ($settings['referral_lvl2_status'] ?? 'off') === 'on';
$lvl3_on = ($settings['referral_lvl3_status'] ?? 'off') === 'on';

$q = mysqli_query($db, "SELECT COUNT(*) AS total FROM users WHERE uplink='{$login['id']}'");
$total_l1 = (int)(mysqli_fetch_assoc($q)['total'] ?? 0);

$q = mysqli_query($db, "SELECT COUNT(u2.id) AS total FROM users u1 INNER JOIN users u2 ON u2.uplink = u1.id WHERE u1.uplink = '{$login['id']}'");
$total_l2 = (int)(mysqli_fetch_assoc($q)['total'] ?? 0);

$q = mysqli_query($db, "SELECT COUNT(u3.id) AS total FROM users u1 INNER JOIN users u2 ON u2.uplink = u1.id INNER JOIN users u3 ON u3.uplink = u2.id WHERE u1.uplink = '{$login['id']}'");
$total_l3 = (int)(mysqli_fetch_assoc($q)['total'] ?? 0);

$total_member = $total_l1 + ($lvl2_on ? $total_l2 : 0) + ($lvl3_on ? $total_l3 : 0);

$q = mysqli_query($db, "SELECT COALESCE(SUM(amount),0) AS total FROM refferals WHERE user_id='{$login['id']}'");
$total_komisi = (float)(mysqli_fetch_assoc($q)['total'] ?? 0);

$komisi_per_lvl = [];

$q1 = mysqli_query($db, "SELECT COUNT(DISTINCT r.from_id) AS total_users, COALESCE(SUM(r.amount),0) AS total_komisi FROM refferals r INNER JOIN users u ON u.id=r.from_id WHERE r.user_id='{$login['id']}' AND u.uplink='{$login['id']}'");
$komisi_per_lvl[1] = mysqli_fetch_assoc($q1) ?: ['total_users' => 0, 'total_komisi' => 0];

$q2 = mysqli_query($db, "SELECT COUNT(DISTINCT r.from_id) AS total_users, COALESCE(SUM(r.amount),0) AS total_komisi FROM refferals r INNER JOIN users u2 ON u2.id=r.from_id INNER JOIN users u1 ON u1.id=u2.uplink WHERE r.user_id='{$login['id']}' AND u1.uplink='{$login['id']}'");
$komisi_per_lvl[2] = mysqli_fetch_assoc($q2) ?: ['total_users' => 0, 'total_komisi' => 0];

$q3 = mysqli_query($db, "SELECT COUNT(DISTINCT r.from_id) AS total_users, COALESCE(SUM(r.amount),0) AS total_komisi FROM refferals r INNER JOIN users u3 ON u3.id=r.from_id INNER JOIN users u2 ON u2.id=u3.uplink INNER JOIN users u1 ON u1.id=u2.uplink WHERE r.user_id='{$login['id']}' AND u1.uplink='{$login['id']}'");
$komisi_per_lvl[3] = mysqli_fetch_assoc($q3) ?: ['total_users' => 0, 'total_komisi' => 0];

$omset_per_lvl = [];

$omset_per_lvl[1] = (float)($komisi_per_lvl[1]['total_komisi'] ?? 0);
$omset_per_lvl[2] = (float)($komisi_per_lvl[2]['total_komisi'] ?? 0);
$omset_per_lvl[3] = (float)($komisi_per_lvl[3]['total_komisi'] ?? 0);

$total_omset = $omset_per_lvl[1]
    + ($lvl2_on ? $omset_per_lvl[2] : 0)
    + ($lvl3_on ? $omset_per_lvl[3] : 0);

$active_per_lvl = [];

$active_per_lvl[1] = (int)($komisi_per_lvl[1]['total_users'] ?? 0);
$active_per_lvl[2] = (int)($komisi_per_lvl[2]['total_users'] ?? 0);
$active_per_lvl[3] = (int)($komisi_per_lvl[3]['total_users'] ?? 0);

$total_active = $active_per_lvl[1]
    + ($lvl2_on ? $active_per_lvl[2] : 0)
    + ($lvl3_on ? $active_per_lvl[3] : 0);
    
$referral_code = !empty($login['referral_code']) ? $login['referral_code'] : $login['id'];
$referral_link = base_url('auth/register?reff=' . $referral_code);

$tier_label = $uplink_level === 'promotor' ? 'Promotor' : 'Member';
$join_date  = $login['created_at'] ?? null;
$join_fmt   = $join_date ? date('d M Y', strtotime($join_date)) : 'Hari Ini';

$lvl_members = [1 => $total_l1, 2 => $total_l2, 3 => $total_l3];
$saldo_komisi = $komisi_per_lvl[1]['total_komisi'] ?? 0;
$uid_safe = mysqli_real_escape_string($db, (string)$login['id']);

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta name="ui-version" content="agent-product-blue-20260522">
<title>Mitra Referral - <?= htmlspecialchars($site_title) ?></title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#71839b;--blue:#0878f3;--blue2:#21c2ff;--deep:#061a38;--line:#d9edff;--ok:#10b981;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#e4f7ff 0%,#f8fcff 42%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.54) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button,input{font:inherit}button{border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.agent-shell{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 126px}.layout{display:block}.side-rail{display:none}.main{min-width:0}
.topbar{display:grid;grid-template-columns:44px 1fr auto;gap:10px;align-items:center;margin-bottom:12px}.back-btn,.profile-chip{width:44px;height:44px;display:grid;place-items:center;border-radius:16px;color:#0878f3;background:rgba(255,255,255,.84);border:1px solid rgba(255,255,255,.95);box-shadow:0 14px 30px rgba(6,74,160,.1);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.top-copy small{display:block;color:#0878f3;font-size:10px;font-weight:950;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;font-size:20px;line-height:1.05;font-weight:950;letter-spacing:-.05em}.live-pill{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;color:#0878f3;background:#eef8ff;border:1px solid #d8edff;font-size:10px;font-weight:950;box-shadow:0 12px 24px rgba(6,74,160,.08)}.live-dot{width:7px;height:7px;border-radius:50%;background:#10b981;box-shadow:0 0 0 5px rgba(16,185,129,.12)}
.hero-grid{display:grid;grid-template-columns:1fr;gap:12px}.hero-card,.glass-card{position:relative;overflow:hidden;border-radius:24px;background:#fff;border:1px solid rgba(255,255,255,.95);box-shadow:0 24px 60px rgba(6,74,160,.14)}.hero-card{padding:0;color:#fff;background:linear-gradient(135deg,#061a38 0%,#0760ce 58%,#10b7ff 120%)}.hero-card::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 52%,rgba(255,255,255,.13) 52% 67%,transparent 67%)}.hero-content{position:relative;z-index:1;padding:16px}.tier-badge{height:31px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:12px;background:#fff;color:#0878f3;font-size:10px;font-weight:950;letter-spacing:.12em;text-transform:uppercase}.hero-card h1{margin-top:12px;font-size:28px;line-height:1.02;font-weight:950;letter-spacing:-.06em}.hero-card p{margin-top:9px;color:rgba(255,255,255,.86);font-size:13px;line-height:1.5;font-weight:820}.commission-block{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end;margin-top:16px;padding:12px;border-radius:20px;background:rgba(255,255,255,.96);color:#061a38}.commission-block span{display:block;color:#71839b;font-size:10px;font-weight:950;letter-spacing:.12em;text-transform:uppercase}.commission-block strong{display:block;margin-top:5px;font-size:27px;line-height:1;font-weight:950;letter-spacing:-.05em}.member-chip{height:39px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:14px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:11px;font-weight:950}
.invite-panel{padding:14px}.invite-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}.invite-head span{color:#71839b;font-size:10px;font-weight:950;letter-spacing:.13em;text-transform:uppercase}.qr-sim{width:54px;height:54px;border-radius:18px;display:grid;grid-template-columns:repeat(3,1fr);gap:3px;padding:9px;background:#eef8ff;border:1px solid #d8edff}.qr-sim i{border-radius:3px;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf)}
.field-stack{display:grid;gap:10px}.ref-field{display:grid;grid-template-columns:40px 1fr auto;gap:9px;align-items:center;padding:9px;border-radius:18px;background:#f6fbff;border:1px solid #dcefff}.field-icon{width:40px;height:40px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf);box-shadow:0 12px 22px rgba(7,120,243,.18)}.ref-field label{display:block;color:#71839b;font-size:9px;font-weight:950;letter-spacing:.1em;text-transform:uppercase}.ref-field input{width:100%;min-width:0;margin-top:3px;border:0;outline:0;background:transparent;color:#061a38;font-size:12px;font-weight:850}.copy-btn{height:36px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:13px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:10px;font-weight:950;cursor:pointer}.share-actions{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:12px}.share-btn{height:48px;display:flex;align-items:center;justify-content:center;gap:8px;border-radius:17px;font-size:12px;font-weight:950;cursor:pointer}.share-main{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 30px rgba(7,120,243,.22)}.share-soft{color:#0878f3;background:#eef8ff;border:1px solid #d8edff}
.stats-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:12px}.stat-card{min-width:0;min-height:108px;padding:10px 8px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 16px 34px rgba(6,74,160,.08)}.stat-card::before{display:none}.stat-icon{width:36px;height:36px;margin-bottom:9px;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf);box-shadow:0 12px 22px rgba(7,120,243,.2)}.stat-icon svg{width:18px;height:18px}.stat-card span:not(.stat-icon){display:block;color:#60748e;font-size:9px;line-height:1.2;font-weight:950;text-transform:uppercase}.stat-card b{display:block;margin-top:6px;color:#061a38;font-size:13px;line-height:1.15;font-weight:950;word-break:break-word;overflow-wrap:anywhere}.stats-grid .stat-card:nth-child(3) b{font-size:10.5px}
.ops-grid{display:grid;grid-template-columns:1fr;gap:12px;margin-top:14px}.panel{border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 22px 52px rgba(6,74,160,.1);overflow:hidden}.panel-pad{padding:14px}.panel-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:12px}.panel-title span{display:block;color:#71839b;font-size:10px;font-weight:950;letter-spacing:.13em;text-transform:uppercase}.panel-title h2{margin-top:4px;font-size:22px;line-height:1;font-weight:950;letter-spacing:-.06em}.total-badge{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:999px;color:#0878f3;background:#eef8ff;border:1px solid #d8edff;font-size:11px;font-weight:950}
.tabbar{display:flex;gap:8px;padding:7px;margin-bottom:10px;border-radius:18px;background:rgba(255,255,255,.76);border:1px solid rgba(255,255,255,.95);box-shadow:0 16px 34px rgba(6,74,160,.1);overflow:auto;scrollbar-width:none}.tabbar::-webkit-scrollbar{display:none}.level-tab{flex:1;min-width:max-content;height:38px;padding:0 14px;border-radius:13px;color:#71839b;background:transparent;font-size:12px;font-weight:950;cursor:pointer;transition:.22s ease}.level-tab.active{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 10px 20px rgba(7,135,255,.22)}
.search-card{display:grid;grid-template-columns:38px 1fr auto;gap:9px;align-items:center;margin-bottom:12px;padding:8px;border-radius:18px;background:#f6fbff;border:1px solid #dcefff}.search-card .search-icon{width:38px;height:38px;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf)}.search-card input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:#061a38;font-size:12px;font-weight:850}.search-card input::placeholder{color:#8ea0b5}.filter-chip{height:32px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;color:#0878f3;background:#eef8ff;border:1px solid #d8edff;font-size:10px;font-weight:950}
.member-panel{display:none}.member-panel.show{display:block;animation:panelIn .24s cubic-bezier(.22,1,.36,1)}@keyframes panelIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.level-ledger{position:relative;overflow:hidden;margin-bottom:10px;padding:12px;border-radius:22px;color:#fff;background:linear-gradient(135deg,#061a38 0%,#075fca 68%,#09b6ff 126%)}.level-ledger::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 56%,rgba(255,255,255,.13) 56% 70%,transparent 70%)}.level-top{position:relative;z-index:1;display:grid;grid-template-columns:46px 1fr;gap:10px;align-items:center}.level-badge{width:46px;height:46px;border-radius:17px;display:grid;place-items:center;color:#0878f3;background:#fff;font-weight:950}.level-top h3{font-size:15px;font-weight:950;letter-spacing:-.03em}.level-top p{margin-top:3px;color:rgba(255,255,255,.78);font-size:11px;line-height:1.4;font-weight:760}.level-mini{position:relative;z-index:1;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:11px}.level-mini div{min-height:58px;padding:9px;border-radius:16px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.18)}.level-mini span{display:block;color:rgba(255,255,255,.72);font-size:8px;font-weight:950;letter-spacing:.1em;text-transform:uppercase}.level-mini b{display:block;margin-top:6px;font-size:11px;line-height:1.18;font-weight:950}
.member-toggle-row{display:grid;margin:10px 0}.view-members-btn{min-height:48px;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:0 13px;border-radius:17px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 30px rgba(7,120,243,.2);font-size:12px;font-weight:950;cursor:pointer}.view-members-btn span{display:inline-flex;align-items:center;height:28px;padding:0 9px;border-radius:999px;color:#0878f3;background:#fff;font-size:10px;font-weight:950}.member-list-wrap{display:none;margin-top:10px}.member-list-wrap.open{display:block;animation:panelIn .22s cubic-bezier(.22,1,.36,1)}.member-list-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:9px;padding:10px 11px;border-radius:18px;background:#f6fbff;border:1px solid #dcefff}.member-list-head b{display:block;color:#061a38;font-size:13px;font-weight:950}.member-list-head span{display:block;margin-top:3px;color:#71839b;font-size:10px;font-weight:800}.close-members-btn{height:34px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;color:#0878f3;background:#fff;border:1px solid #d8edff;font-size:10px;font-weight:950;cursor:pointer}.member-list{display:grid;gap:9px}.member-card{display:grid;grid-template-columns:44px 1fr auto;gap:10px;align-items:center;padding:11px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 14px 32px rgba(6,74,160,.07);transition:.22s ease}.member-card:hover{transform:translateY(-1px)}.avatar{width:44px;height:44px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf);font-weight:950}.member-copy{min-width:0}.member-copy b{display:block;color:#061a38;font-size:13px;font-weight:950;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.member-copy span{display:block;margin-top:3px;color:#71839b;font-size:10px;font-weight:760}.member-commission{color:#059669;font-size:11px;font-weight:950;text-align:right}
.activity-panel .activity-list{display:grid;gap:9px}.activity-card{display:grid;grid-template-columns:42px 1fr;gap:10px;align-items:center;padding:12px;border-radius:20px;background:#fff;border:1px solid var(--line);box-shadow:0 14px 32px rgba(6,74,160,.07)}.activity-icon{width:42px;height:42px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff,#0878f3 56%,#0457bf)}.activity-card b{display:block;font-size:12px;font-weight:950}.activity-card p{margin-top:3px;color:#71839b;font-size:10px;line-height:1.45;font-weight:760}.status-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:10px;padding:11px;border-radius:18px;background:#f6fbff;border:1px solid #dcefff}.status-row span{color:#71839b;font-size:10px;font-weight:950;letter-spacing:.1em;text-transform:uppercase}.status-row b{color:#059669;font-size:12px;font-weight:950}
.empty-state{min-height:230px;padding:24px 16px;display:flex;align-items:center;justify-content:center;flex-direction:column;text-align:center;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 22px 52px rgba(6,74,160,.1)}.empty-icon{width:74px;height:74px;border-radius:24px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 18px 32px rgba(7,120,243,.2)}.empty-state b{display:block;margin-top:14px;font-size:19px;line-height:1.1;font-weight:950;letter-spacing:-.05em}.empty-state p{max-width:290px;margin:9px auto 0;color:#71839b;font-size:12px;line-height:1.55;font-weight:760}
.toast{position:fixed;left:50%;bottom:96px;z-index:99999;min-height:48px;display:flex;align-items:center;gap:9px;padding:0 16px;border-radius:18px;color:#061a38;background:rgba(255,255,255,.94);border:1px solid #d8edff;box-shadow:0 18px 44px rgba(6,74,160,.16);transform:translateX(-50%) translateY(18px);opacity:0;pointer-events:none;transition:.25s ease;font-size:12px;font-weight:950;white-space:nowrap;backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
body *{letter-spacing:0!important}.top-copy strong,.hero-card h1,.panel-title h2{color:inherit}.panel-title h2,.overview-title{color:#061a38}.hero-card h1{color:#fff}.hero-card p{color:rgba(255,255,255,.88)}.ref-field label,.panel-title span,.invite-head span,.stat-card span:not(.stat-icon),.status-row span{color:#60748e}
@media(min-width:700px){.agent-shell{padding-top:28px}}
@media(max-width:390px){.agent-shell{padding-left:10px;padding-right:10px}.topbar{grid-template-columns:44px 1fr}.live-pill{grid-column:2;width:max-content}.commission-block{grid-template-columns:1fr}.member-chip{width:max-content}.share-actions{grid-template-columns:1fr}.ref-field{grid-template-columns:40px 1fr}.copy-btn{grid-column:2;width:max-content}.stats-grid{gap:7px}.stat-card{min-height:104px;padding:9px 6px}.stat-card b{font-size:12px}.stats-grid .stat-card:nth-child(3) b{font-size:9.5px}.level-mini{grid-template-columns:1fr}.member-card{grid-template-columns:44px 1fr}.member-commission{grid-column:2;text-align:left}.search-card{grid-template-columns:38px 1fr}.filter-chip{grid-column:2;width:max-content}}
</style>
</head>
<body>
<main class="agent-shell">
  <div class="layout">
    <aside class="side-rail" aria-label="Partner navigation">
      <a href="<?= base_url('/') ?>" class="rail-logo" aria-label="<?= htmlspecialchars($site_title) ?>">
        <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= htmlspecialchars($site_title) ?>" onerror="this.style.display='none'">
      </a>
      <a href="#overview" class="rail-item active" aria-label="Overview">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
      </a>
      <a href="#invite" class="rail-item" aria-label="Invite">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
      </a>
      <a href="#network" class="rail-item" aria-label="Network">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      </a>
      <a href="<?= base_url('user/profile') ?>" class="rail-item" aria-label="Profile">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      </a>
    </aside>

    <section class="main">
      <header class="topbar">
        <a href="javascript:history.back()" class="back-btn" aria-label="Kembali">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="top-copy">
          <small>Mitra Saya</small>
          <strong>Ruang Referral</strong>
        </div>
        <div class="live-pill"><span class="live-dot"></span>Online</div>
      </header>

      <section class="hero-grid" id="overview">
        <article class="hero-card">
          <div class="hero-content">
            <span class="tier-badge">
              <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .9-4.5 4.3 1.1 6.1L12 17.4 6.4 20.3l1.1-6.1L3 9.9 9 9l3-6z"/></svg>
              <?= htmlspecialchars($tier_label) ?> sejak <?= htmlspecialchars($join_fmt) ?>
            </span>
            <p>Pantau kode undangan, komisi, mitra aktif, dan pertumbuhan tim dalam satu layar bergaya premium.</p>
            <div class="commission-block">
              <div>
                <span>Total Komisi</span>
                <strong>Rp <?= number_format($total_komisi, 0, ',', '.') ?></strong>
              </div>
              <div class="member-chip">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                <?= $total_member ?> Mitra
              </div>
            </div>
          </div>
        </article>

        <article class="glass-card invite-panel" id="invite">
          <div class="invite-head">
            <span>Kode Undangan</span>
            <div class="qr-sim" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
          </div>
          <div class="field-stack">
            <div class="ref-field">
              <div class="field-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 11v5m0-8h.01"/><circle cx="12" cy="12" r="9"/></svg></div>
              <div>
                <label>Kode Referral</label>
                <input type="text" id="refCode" value="<?= htmlspecialchars($referral_code) ?>" readonly>
              </div>
              <button type="button" class="copy-btn" onclick="copyCode()">Salin</button>
            </div>
            <div class="ref-field">
              <div class="field-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg></div>
              <div>
                <label>Link Undangan</label>
                <input type="text" id="refLink" value="<?= htmlspecialchars($referral_link) ?>" readonly>
              </div>
              <button type="button" class="copy-btn" onclick="copyLink()">Salin</button>
            </div>
          </div>
          <div class="share-actions">
            <button type="button" class="share-btn share-main" onclick="shareLink()">
              <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
              Bagikan
            </button>
            <button type="button" class="share-btn share-soft" onclick="copyLink()">
              <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/></svg>
              Salin Link
            </button>
          </div>
        </article>
      </section>

      <section class="stats-grid">
        <article class="stat-card">
          <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span>
          <span>Total Mitra</span>
          <b><?= $total_member ?> Akun</b>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span>
          <span>Mitra Aktif</span>
          <b><?= $total_active ?> Akun</b>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></span>
          <span>Volume Tim</span>
          <b>Rp <?= number_format($total_omset, 0, ',', '.') ?></b>
        </article>
      </section>

      <section class="ops-grid" id="network">
        <article class="panel">
          <div class="panel-pad">
            <div class="panel-head">
              <div class="panel-title">
                <span>Daftar Jaringan</span>
                <h2>Peta Mitra</h2>
              </div>
              <div class="total-badge">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                <?= $total_member ?>
              </div>
            </div>

            <div class="tabbar">
              <button type="button" class="level-tab active" onclick="switchTab(1,this)">Ring 1</button>
              <?php if ($lvl2_on): ?><button type="button" class="level-tab" onclick="switchTab(2,this)">Ring 2</button><?php endif; ?>
              <?php if ($lvl3_on): ?><button type="button" class="level-tab" onclick="switchTab(3,this)">Ring 3</button><?php endif; ?>
            </div>

            <div class="search-card">
              <div class="search-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg></div>
              <input type="text" id="srchInput" onkeyup="filterTable()" placeholder="Cari nama atau nomor mitra...">
              <div class="filter-chip">Filter</div>
            </div>

            <?php for ($lvl = 1; $lvl <= 3; $lvl++):
              if ($lvl == 2 && !$lvl2_on) continue;
              if ($lvl == 3 && !$lvl3_on) continue;

              if ($lvl == 1) {
                  $mq = mysqli_query($db, "SELECT u.id,u.username,u.phone,u.created_at,u.status,COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u.id),0) AS total_komisi FROM users u WHERE u.uplink='$uid_safe' ORDER BY u.created_at DESC LIMIT 100");
              } elseif ($lvl == 2) {
                  $mq = mysqli_query($db, "SELECT u2.id,u2.username,u2.phone,u2.created_at,u2.status,COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u2.id),0) AS total_komisi FROM users u1 INNER JOIN users u2 ON u2.uplink=u1.id WHERE u1.uplink='$uid_safe' ORDER BY u2.created_at DESC LIMIT 100");
              } else {
                  $mq = mysqli_query($db, "SELECT u3.id,u3.username,u3.phone,u3.created_at,u3.status,COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u3.id),0) AS total_komisi FROM users u1 INNER JOIN users u2 ON u2.uplink=u1.id INNER JOIN users u3 ON u3.uplink=u2.id WHERE u1.uplink='$uid_safe' ORDER BY u3.created_at DESC LIMIT 100");
              }

              $members = [];
              if ($mq) while ($mr = mysqli_fetch_assoc($mq)) $members[] = $mr;

              $k_lvl = $lvl == 1 ? $commission_l1 : ($lvl == 2 ? $commission_l2 : $commission_l3);
              $t_lvl = $lvl == 1 ? $total_l1 : ($lvl == 2 ? $total_l2 : $total_l3);
              $title_lvl = $lvl == 1 ? 'Ring Utama' : ($lvl == 2 ? 'Ring Kedua' : 'Ring Ketiga');
              $desc_lvl = $lvl == 1 ? 'Mitra langsung dari akses personal Anda.' : ($lvl == 2 ? 'Mitra turunan dari ring pertama.' : 'Mitra lanjutan dari ring kedua.');
            ?>
            <section class="member-panel <?= $lvl == 1 ? 'show' : '' ?>" id="mem-lvl<?= $lvl ?>">
              <div class="level-ledger">
                <div class="level-top">
                  <div class="level-badge">L<?= $lvl ?></div>
                  <div>
                    <h3><?= $title_lvl ?></h3>
                    <p><?= $desc_lvl ?></p>
                  </div>
                </div>
                <div class="level-mini">
                  <div><span>Rate</span><b><?= number_format($k_lvl, 0) ?>%</b></div>
                  <div><span>Active/Total</span><b><?= (int)($komisi_per_lvl[$lvl]['total_users'] ?? 0) ?>/<?= $t_lvl ?></b></div>
                  <div><span>Reward</span><b>Rp <?= number_format((float)($komisi_per_lvl[$lvl]['total_komisi'] ?? 0), 0, ',', '.') ?></b></div>
                </div>
              </div>

              <div class="member-toggle-row">
                <button type="button" class="view-members-btn" onclick="toggleMembers(<?= $lvl ?>, true)">
                  Lihat pengguna
                  <span><?= count($members) ?> akun</span>
                </button>
              </div>

              <div class="member-list-wrap" id="members-wrap-<?= $lvl ?>">
                <div class="member-list-head">
                  <div>
                    <b>Pengguna Ring <?= $lvl ?></b>
                    <span><?= count($members) ?> akun terundang</span>
                  </div>
                  <button type="button" class="close-members-btn" onclick="toggleMembers(<?= $lvl ?>, false)">Tutup</button>
                </div>
                <div class="member-list">
                <?php if (empty($members)): ?>
                <div class="empty-state">
                  <div class="empty-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg></div>
                  <b>Ring <?= $lvl ?> masih kosong</b>
                  <p>Bagikan royal link Anda dan mulai isi jaringan dari calon mitra yang paling siap bergerak.</p>
                </div>
                <?php else: foreach ($members as $m):
                  $phone = htmlspecialchars($m['phone'] ?? $m['username'] ?? '-');
                  $uname = htmlspecialchars($m['username'] ?? $m['phone'] ?? 'Member');
                  $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $uname) ?: 'M', 0, 1));
                ?>
                <article class="member-card mem-row">
                  <div class="avatar"><?= htmlspecialchars($initial) ?></div>
                  <div class="member-copy">
                    <b class="srch-name"><?= $uname ?></b>
                    <span class="srch-tgt"><?= $phone ?> &middot; <?= date('d M Y', strtotime($m['created_at'])) ?></span>
                  </div>
                  <div class="member-commission">Rp <?= number_format((float)($m['total_komisi'] ?? 0), 0, ',', '.') ?></div>
                </article>
                <?php endforeach; endif; ?>
                </div>
              </div>
            </section>
            <?php endfor; ?>
          </div>
        </article>

        <aside class="panel activity-panel">
          <div class="panel-pad">
            <div class="panel-head">
              <div class="panel-title">
                <span>Ringkasan</span>
                <h2>Aktivitas Mitra</h2>
              </div>
            </div>
            <div class="activity-list">
              <div class="activity-card">
                <div class="activity-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></div>
                <div><b>Volume Jaringan</b><p>Total omset jaringan saat ini Rp <?= number_format($total_omset, 0, ',', '.') ?>.</p></div>
              </div>
              <div class="activity-card">
                <div class="activity-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div>
                <div><b>Mitra Aktif</b><p><?= $total_active ?> mitra sudah memiliki aktivitas sukses.</p></div>
              </div>
              <div class="activity-card">
                <div class="activity-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg></div>
                <div><b>Undangan</b><p>Gunakan link undangan agar referral tercatat otomatis.</p></div>
              </div>
            </div>
            <div class="status-row"><span>Status Referral</span><b>Online</b></div>
            <div class="status-row"><span>Level Akun</span><b><?= htmlspecialchars($tier_label) ?></b></div>
          </div>
        </aside>
      </section>
    </section>
  </div>
</main>

<div class="toast" id="toast">
  <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" style="color:#21e6ff"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
  <span id="toast-msg"></span>
</div>

<script>
function copyTextFromInput(id, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  const val = el.value;
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(val).then(() => showToast(msg)).catch(() => fallbackCopy(el, msg));
  } else {
    fallbackCopy(el, msg);
  }
}
function fallbackCopy(el, msg) {
  el.focus();
  el.select();
  document.execCommand('copy');
  showToast(msg);
}
function copyCode() { copyTextFromInput('refCode', 'Kode undangan disalin'); }
function copyLink() { copyTextFromInput('refLink', 'Link undangan disalin'); }
function shareLink() {
  const url = document.getElementById('refLink').value;
  if (navigator.share) {
    navigator.share({ title: 'Undangan bergabung', url: url }).catch(() => {});
  } else {
    copyLink();
  }
}
function showToast(msg) {
  const box = document.getElementById('toast');
  document.getElementById('toast-msg').textContent = msg;
  box.classList.add('show');
  setTimeout(() => box.classList.remove('show'), 2400);
}
function toggleMembers(lvl, open) {
  const wrap = document.getElementById('members-wrap-' + lvl);
  if (!wrap) return;
  wrap.classList.toggle('open', !!open);
  if (open) {
    filterTable();
    wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
}
function switchTab(lvl, btn) {
  document.querySelectorAll('.member-panel').forEach(s => s.classList.remove('show'));
  document.querySelectorAll('.level-tab').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.member-list-wrap').forEach(w => w.classList.remove('open'));
  const target = document.getElementById('mem-lvl' + lvl);
  if (target) target.classList.add('show');
  btn.classList.add('active');
  filterTable();
}
function filterTable() {
  const input = document.getElementById('srchInput');
  const val = (input ? input.value : '').toLowerCase();
  const active = document.querySelector('.member-panel.show');
  if (!active) return;
  active.querySelectorAll('.mem-row').forEach(row => {
    const phone = (row.querySelector('.srch-tgt')?.textContent || '').toLowerCase();
    const name = (row.querySelector('.srch-name')?.textContent || '').toLowerCase();
    row.style.display = (phone.includes(val) || name.includes(val)) ? 'grid' : 'none';
  });
}
</script>
<?php
require __DIR__ . '/../app/views/layouts/footer_user.php';
?>
</body>
</html>
