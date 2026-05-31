<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/check_session_admin.php';

$page_type = 'dashboard';
$page_name = 'Dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'run_pindah_profit') {
    header('Content-Type: application/json; charset=utf-8');

    if (!$csrf_token) {
        echo json_encode(['ok' => false, 'msg' => 'Token tidak valid. Silakan refresh halaman.']);
        exit;
    }

    ob_start();
    try {
        require __DIR__ . '/../cron/pindah.php';
        $output = trim(ob_get_clean());
        echo json_encode([
            'ok' => true,
            'msg' => $output !== '' ? nl2br(htmlspecialchars($output, ENT_QUOTES, 'UTF-8')) : 'Profit berhasil dipindahkan ke saldo.',
        ]);
    } catch (Throwable $e) {
        ob_end_clean();
        echo json_encode(['ok' => false, 'msg' => 'Gagal menjalankan update profit: ' . $e->getMessage()]);
    }
    exit;
}

$point       = $model->db_query($db, "SUM(point) AS total", "users", "status != 'admin'")['rows']['total'] ?? 0;
$total_users = $model->db_query($db, "COUNT(*) AS total", "users")['rows']['total'] ?? 0;
$topup_success_stats = $model->db_query($db, "COUNT(*) AS total_trx, COALESCE(SUM(post_amount),0) AS total", "topups", "status = 'Success'")['rows'] ?? [];
$total_topup_success = (float)($topup_success_stats['total'] ?? 0);
$total_topup_success_trx = (int)($topup_success_stats['total_trx'] ?? 0);

$sett = $model->db_query($db, "*", "settings", "id = 1")['rows'];
$balance_idr = 0;

if (!empty($sett['api_key']) && !empty($sett['secret_key'])) {
    $ch = curl_init('https://asteelass.icu/api/saldo.php');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([]),
        CURLOPT_HTTPHEADER     => [
            "X-API-KEY: " . $sett['api_key'],
            "X-SECRET-KEY: " . $sett['secret_key'],
            "Content-Type: application/json"
        ],
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $response = curl_exec($ch);
    if (!curl_errno($ch)) {
        $res = json_decode($response, true);
        if (!empty($res['status'])) $balance_idr = $res['data']['balance'] ?? 0;
    }
    curl_close($ch);
}

$query_promotor = "
    SELECT
        u.id AS user_id,
        u.phone,
        u.point,
        u.profit,
        u.status,
        COALESCE(SUM(CASE WHEN w.status = 'Success' THEN w.amount ELSE 0 END), 0) AS total_withdraw,
        COALESCE(SUM(CASE WHEN w.status = 'Success' THEN w.komisi ELSE 0 END), 0) AS total_komisi_wd,
        (SELECT COALESCE(SUM(rf.amount), 0) FROM refferals rf WHERE rf.user_id = u.id) AS total_komisi_reff,
        (SELECT COUNT(*) FROM users d WHERE d.uplink = u.id) AS total_downline,
        (SELECT COUNT(DISTINCT d.id) FROM users d
         INNER JOIN topups t ON t.user_id = d.id AND t.status = 'Success'
         WHERE d.uplink = u.id) AS total_downline_aktif
    FROM users u
    LEFT JOIN withdraws w ON w.user_id = u.id AND (w.description != 'WD FAKE' OR w.description IS NULL)
    WHERE u.uplink_level = 'promotor'
    GROUP BY u.id, u.phone, u.point, u.profit, u.status
    ORDER BY (u.point + COALESCE(SUM(CASE WHEN w.status = 'Success' THEN w.amount ELSE 0 END), 0)) DESC
";
$result_promotor = mysqli_query($db, $query_promotor);
$promotor_count  = $result_promotor ? mysqli_num_rows($result_promotor) : 0;

$nav_items = [
    ['Dashboard', admin_url(''), 'dashboard', '<path stroke-linecap="round" d="M4 13h6V4H4v9zm10 7h6V4h-6v16zM4 20h6v-4H4v4z"/>'],
    ['Pengguna', admin_url('user/'), 'users', '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M21 21v-2a4 4 0 00-3-3.87"/>'],
    ['Orders', admin_url('server/'), 'server', '<rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/>'],
    ['Produk', admin_url('service/'), 'products', '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>'],
    ['Top Up', admin_url('topup/'), 'topups', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/>'],
    ['Referral', admin_url('refferal/'), 'refferals', '<path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/>'],
    ['Withdraw', admin_url('withdraw/'), 'withdraws', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/>'],
    ['Logs', admin_url('point_log/'), 'point_logs', '<path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/>'],
    ['Traffic', admin_url('traffic/'), 'traffic', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/>'],
    ['Pengaturan', admin_url('web/'), 'web_settings', '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.8 1.8 0 00.36 1.98l.04.04a2 2 0 01-2.82 2.82l-.04-.04A1.8 1.8 0 0015 19.4a1.8 1.8 0 00-1 .6 1.8 1.8 0 00-.4 1.1V21a2 2 0 01-4 0v-.1a1.8 1.8 0 00-.4-1.1 1.8 1.8 0 00-1-.6 1.8 1.8 0 00-1.98.36l-.04.04a2 2 0 01-2.82-2.82l.04-.04A1.8 1.8 0 004.6 15a1.8 1.8 0 00-.6-1 1.8 1.8 0 00-1.1-.4H3a2 2 0 010-4h.1a1.8 1.8 0 001.1-.4 1.8 1.8 0 00.6-1 1.8 1.8 0 00-.36-1.98l-.04-.04a2 2 0 012.82-2.82l.04.04A1.8 1.8 0 009 4.6a1.8 1.8 0 001-.6 1.8 1.8 0 00.4-1.1V3a2 2 0 014 0v.1a1.8 1.8 0 00.4 1.1 1.8 1.8 0 001 .6 1.8 1.8 0 001.98-.36l.04-.04a2 2 0 012.82 2.82l-.04.04A1.8 1.8 0 0019.4 9a1.8 1.8 0 00.6 1 1.8 1.8 0 001.1.4h.1a2 2 0 010 4h-.1a1.8 1.8 0 00-1.1.4 1.8 1.8 0 00-.6 1z"/>'],
];

require __DIR__ . '/../app/views/layouts/header_admin.php';
require __DIR__ . '/../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}
.content-wrapper-before{display:none!important}
.admin-dark-shell{position:relative;min-height:calc(100vh - 120px);color:#fff}
.admin-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(56,189,248,.045) 1px,transparent 1px),linear-gradient(rgba(139,92,246,.035) 1px,transparent 1px);background-size:42px 42px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.72) 64%,transparent 100%)}
.admin-side-panel{display:none}
.admin-main-panel{position:relative;z-index:2}
.admin-hero{position:relative;overflow:hidden;padding:22px;border-radius:28px;background:linear-gradient(135deg,#0b1022 0%,#111936 44%,#071b33 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 28px 80px rgba(0,0,0,.38)}
.admin-hero::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 54%,rgba(56,189,248,.12) 54% 67%,transparent 67%),radial-gradient(circle at 86% 10%,rgba(37,99,235,.35),transparent 32%);pointer-events:none}
.admin-hero-copy{position:relative;z-index:1;max-width:760px}.admin-kicker{display:inline-flex;align-items:center;gap:8px;height:34px;padding:0 12px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.18);font-size:11px;font-weight:900;text-transform:uppercase}.admin-hero h1{margin:16px 0 0;color:#fff;font-size:34px;line-height:1;font-weight:950;letter-spacing:-.04em}.admin-hero p{max-width:650px;margin:12px 0 0;color:#a8b3cf;font-size:14px;line-height:1.62;font-weight:650}
.admin-live{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}.admin-live span{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 12px;border-radius:999px;color:#e5faff;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:11px;font-weight:850}.live-dot{width:7px;height:7px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 5px rgba(34,197,94,.14)}.admin-live .status-mark{width:26px;height:26px;padding:0;display:grid;place-items:center;flex:0 0 26px;border-radius:11px;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);border:1px solid rgba(255,255,255,.18);box-shadow:0 10px 22px rgba(37,99,235,.28),inset 0 1px 0 rgba(255,255,255,.28)}.admin-live .status-mark svg{width:15px;height:15px}.profit-run-btn{height:36px;display:inline-flex;align-items:center;gap:8px;padding:0 14px;border:0;border-radius:999px;color:#07111f;background:linear-gradient(135deg,#67e8f9,#22c55e);font-size:11px;font-weight:950;cursor:pointer;box-shadow:0 14px 28px rgba(34,197,94,.2)}.profit-run-btn svg{width:15px;height:15px}.profit-run-btn:disabled{opacity:.62;cursor:not-allowed;box-shadow:none}
.metric-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:16px}.metric-card{position:relative;overflow:hidden;min-height:154px;padding:16px;border-radius:24px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 24px 64px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.09);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.metric-card::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.metric-top{display:flex;align-items:center;justify-content:space-between;gap:12px}.metric-icon{width:46px;height:46px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 16px 30px rgba(37,99,235,.28)}.metric-icon svg{width:22px;height:22px}.metric-label{display:block;margin-top:18px;color:#94a3b8;font-size:11px;font-weight:900;text-transform:uppercase}.metric-card strong{display:block;margin-top:7px;color:#fff;font-size:24px;line-height:1;font-weight:950;letter-spacing:-.035em}.metric-card small{display:block;margin-top:12px;color:#a8b3cf;font-size:12px;font-weight:650;line-height:1.45}
.admin-panel{margin-top:16px;border-radius:26px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 24px 64px rgba(0,0,0,.24);overflow:hidden}.panel-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;padding:18px 18px 0}.panel-title span{display:block;color:#38bdf8;font-size:11px;font-weight:900;text-transform:uppercase}.panel-title h2{margin:5px 0 0;color:#fff;font-size:24px;line-height:1;font-weight:950}.panel-title p{margin:8px 0 0;color:#94a3b8;font-size:13px;line-height:1.5}.promotor-badge{height:36px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;color:#e0f2fe;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.18);font-size:12px;font-weight:900}
.profit-check-card{margin-top:16px;border-radius:26px;background:linear-gradient(135deg,rgba(56,189,248,.1),rgba(34,197,94,.08));border:1px solid rgba(125,211,252,.16);box-shadow:0 24px 64px rgba(0,0,0,.22);padding:18px}.profit-check-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap}.profit-check-title span{display:block;color:#67e8f9;font-size:11px;font-weight:950;text-transform:uppercase}.profit-check-title h2{margin:5px 0 0;color:#fff;font-size:22px;line-height:1.1;font-weight:950}.profit-check-title p{margin:8px 0 0;color:#94a3b8;font-size:13px;font-weight:650;line-height:1.5}.profit-check-form{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.profit-percent-wrap{height:44px;display:flex;align-items:center;overflow:hidden;border-radius:15px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.12)}.profit-percent-wrap input{width:112px;height:44px;border:0;background:transparent;color:#fff;padding:0 12px;font-size:15px;font-weight:950;outline:0}.profit-percent-wrap span{height:44px;display:grid;place-items:center;padding:0 13px;color:#bae6fd;background:rgba(255,255,255,.08);font-weight:950}.profit-check-btn{height:44px;border:0;border-radius:15px;padding:0 16px;color:#06111f;background:linear-gradient(135deg,#67e8f9,#22c55e);font-size:13px;font-weight:950;cursor:pointer;box-shadow:0 14px 28px rgba(34,197,94,.2)}.profit-result-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}.profit-result-box{padding:14px;border-radius:18px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1)}.profit-result-box span{display:block;color:#94a3b8;font-size:11px;font-weight:900;text-transform:uppercase}.profit-result-box strong{display:block;margin-top:7px;color:#fff;font-size:20px;font-weight:950}.profit-result-box small{display:block;margin-top:6px;color:#a8b3cf;font-size:12px;font-weight:700}
.dark-table-wrap{padding:16px;overflow:auto}.dark-table{width:100%;min-width:860px;border-collapse:separate;border-spacing:0 9px;color:#fff}.dark-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:900;text-transform:uppercase;border:0}.dark-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:700;vertical-align:middle}.dark-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:16px 0 0 16px}.dark-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 16px 16px 0}.rank-pill{display:inline-flex;align-items:center;gap:8px;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.phone-cell{color:#fff;font-weight:900}.money-blue{color:#7dd3fc}.money-green{color:#86efac}.money-red{color:#fca5a5}.dark-badge{display:inline-flex;align-items:center;height:30px;padding:0 10px;border-radius:999px;font-size:11px;font-weight:900}.badge-ok{color:#86efac;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.2)}.badge-info{color:#93c5fd;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.22)}.empty-admin{padding:42px 18px;text-align:center;color:#94a3b8}.empty-admin b{display:block;color:#fff;font-size:18px;margin-bottom:6px}
.admin-total-row td{background:rgba(56,189,248,.1)!important;border-color:rgba(56,189,248,.16)!important;color:#e0f2fe!important}
.swal2-popup.premium-popup{border:1px solid rgba(255,255,255,.14);border-radius:24px;padding:28px;background:linear-gradient(135deg,#0b1022,#111936 55%,#071b33)!important;box-shadow:0 28px 90px rgba(0,0,0,.5);color:#fff}.swal2-popup.premium-popup .swal2-title{color:#fff;font-size:24px;font-weight:950}.swal2-popup.premium-popup .swal2-html-container{color:#a8b3cf}.premium-confirm,.premium-cancel{border:0!important;border-radius:15px!important;padding:11px 18px!important;font-weight:950!important}.premium-confirm{background:linear-gradient(135deg,#38bdf8,#2563eb)!important;color:#fff!important}.premium-cancel{background:rgba(255,255,255,.1)!important;color:#fff!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.admin-dark-shell{padding:0}.admin-hero h1{font-size:28px}.metric-grid,.profit-result-grid{grid-template-columns:1fr}.panel-head{display:block}.promotor-badge{margin-top:12px}.dark-table-wrap{padding:12px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.content-header{display:none}}
body *{letter-spacing:0!important}
</style>

<div class="admin-bg-grid"></div>
<aside class="admin-side-panel" aria-label="Admin sidebar">
    <div class="side-brand">
        <div class="side-logo">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 4.5-3.1 7-8 8-4.9-1-8-3.5-8-8V7l8-4z"/></svg>
        </div>
        <div>
            <b>Admin Core</b>
            <span><?= htmlspecialchars(base_title()); ?></span>
        </div>
    </div>
    <nav class="side-menu">
        <?php foreach ($nav_items as [$label, $href, $type, $icon_svg]): ?>
            <a href="<?= $href; ?>" class="side-link <?= $page_type === $type ? 'active' : ''; ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><?= $icon_svg; ?></svg>
                <?= htmlspecialchars($label); ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<main class="admin-dark-shell">
    <section class="admin-main-panel">
        <div class="admin-hero">
            <div class="admin-hero-copy">
                <span class="admin-kicker">
                    <span class="live-dot"></span>
                    Admin Dashboard
                </span>
            </div>
            <div class="admin-live">
                <span><span class="status-mark"><svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span> Sistem aktif</span>
                <span><?= number_format($promotor_count, 0, ',', '.'); ?> promotor</span>
                <span><?= date('d M Y H:i'); ?> WIB</span>
                <button type="button" class="profit-run-btn" id="btnRunPindahProfit" onclick="runPindahProfit()">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10v10"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 7L6 18"/><path stroke-linecap="round" d="M5 6h.01M18 19h.01"/></svg>
                    Update Profit ke Saldo
                </button>
            </div>
        </div>

        <section class="metric-grid" aria-label="Ringkasan dashboard">
            <article class="metric-card">
                <div class="metric-top">
                    <div class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M3 10h18M17 15h1"/></svg></div>
                </div>
                <span class="metric-label">Saldo Payment Gateway</span>
                <strong>Rp <?= number_format((float)$balance_idr, 0, ',', '.'); ?></strong>
                <small>Gateway aktif dan siap menerima transaksi.</small>
            </article>
            <article class="metric-card">
                <div class="metric-top">
                    <div class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></div>
                </div>
                <span class="metric-label">Total Saldo User</span>
                <strong>Rp <?= number_format((float)$point, 0, ',', '.'); ?></strong>
                <small>Akumulasi saldo seluruh pengguna non-admin.</small>
            </article>
            <article class="metric-card">
                <div class="metric-top">
                    <div class="metric-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M21 21v-2a4 4 0 00-3-3.87"/></svg></div>
                </div>
                <span class="metric-label">Total Pengguna</span>
                <strong><?= number_format((float)$total_users, 0, ',', '.'); ?></strong>
                <small><?= number_format($promotor_count, 0, ',', '.'); ?> akun berada pada level promotor.</small>
            </article>
        </section>

        <section class="profit-check-card" aria-label="Kalkulator keuntungan admin">
            <div class="profit-check-head">
                <div class="profit-check-title">
                    <span>Admin Profit</span>
                    <h2>Periksa Keuntungan Topups</h2>
                    <p>Hitung total topups pengguna berstatus Success, lalu potong persentase biaya sesuai input admin.</p>
                </div>
                <div class="profit-check-form">
                    <div class="profit-percent-wrap">
                        <input type="number" id="adminProfitPercent" min="0" max="100" step="0.01" value="0" placeholder="0">
                        <span>%</span>
                    </div>
                    <button type="button" class="profit-check-btn" onclick="checkAdminProfit()">Periksa Keuntungan</button>
                </div>
            </div>
            <div class="profit-result-grid">
                <div class="profit-result-box">
                    <span>Total Keuntungan Kotor</span>
                    <strong id="profitGross">Rp <?= number_format($total_topup_success, 0, ',', '.'); ?></strong>
                    <small><?= number_format($total_topup_success_trx, 0, ',', '.'); ?> topups Success</small>
                </div>
                <div class="profit-result-box">
                    <span>Potongan</span>
                    <strong id="profitCut">Rp 0</strong>
                    <small id="profitCutLabel">0% dari total kotor</small>
                </div>
                <div class="profit-result-box">
                    <span>Keuntungan Bersih</span>
                    <strong id="profitNet">Rp <?= number_format($total_topup_success, 0, ',', '.'); ?></strong>
                    <small>Setelah dipotong persentase</small>
                </div>
            </div>
        </section>

        <section class="admin-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <span>Promotor Ranking</span>
                    <h2>Peringkat Promotor</h2>
                    <p>Berdasarkan saldo, total withdraw sukses, komisi referral, dan aktivitas downline.</p>
                </div>
                <div class="promotor-badge">
                    <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .9-4.5 4.3 1.1 6.1L12 17.4l-5.6 2.9 1.1-6.1L3 9.9 9 9l3-6z"/></svg>
                    <?= number_format($promotor_count, 0, ',', '.'); ?> Promotor
                </div>
            </div>

            <div class="dark-table-wrap">
                <?php if ($promotor_count > 0): ?>
                    <table class="dark-table">
                        <thead>
                            <tr>
                                <th>Peringkat</th>
                                <th>Nomor Akun</th>
                                <th>Saldo</th>
                                <th>Total WD</th>
                                <th>Komisi Referral</th>
                                <th>Downline Aktif</th>
                                <th>Downline</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            $sum_point = 0;
                            $sum_wd = 0;
                            $sum_komisi = 0;
                            $total_bonus_10 = 0;
                            while ($row = mysqli_fetch_assoc($result_promotor)):
                                
                                $bonus_10 = 0;
                                
                                if ((float)$row['total_withdraw'] >= 1000000) {
                                    $bonus_10 = ((float)$row['total_withdraw'] * 10 / 100);
                                    $total_bonus_10 += $bonus_10;
                                }

                                $sum_point += (float)$row['point'];
                                $sum_wd += (float)$row['total_withdraw'];
                                $sum_komisi += (float)$row['total_komisi_reff'];
                                $status_class = $row['status'] === 'Active' ? 'badge-ok' : 'badge-info';
                                $status_text = $row['status'] === 'Active' ? 'Aktif' : ($row['status'] === 'Inactive' ? 'Nonaktif' : 'Unverified');
                            ?>
                            <tr>
                                <td><span class="rank-pill">TOP <?= $rank; ?></span></td>
                                <td class="phone-cell"><?= htmlspecialchars($row['phone']); ?></td>
                                <td class="money-blue">Rp <?= number_format((float)$row['point'], 0, ',', '.'); ?></td>
                                <td class="money-red">
                                    Rp <?= number_format((float)$row['total_withdraw'], 0, ',', '.'); ?>
                                
                                    <?php if ((float)$row['total_withdraw'] >= 1000000): ?>
                                        <div style="margin-top:4px;font-size:11px;color:#86efac;font-weight:800;">
                                            Bonus 10%:
                                            Rp <?= number_format(((float)$row['total_withdraw'] * 10 / 100), 0, ',', '.'); ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="margin-top:4px;font-size:11px;color:#fca5a5;font-weight:800;">
                                            Belum dapat bonus
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="money-green">Rp <?= number_format((float)$row['total_komisi_reff'], 0, ',', '.'); ?></td>
                                <td><span class="dark-badge badge-ok"><?= number_format((float)$row['total_downline_aktif'], 0, ',', '.'); ?> aktif</span></td>
                                <td><span class="dark-badge badge-info"><?= number_format((float)$row['total_downline'], 0, ',', '.'); ?> user</span></td>
                                <td><span class="dark-badge <?= $status_class; ?>"><?= htmlspecialchars($status_text); ?></span></td>
                            </tr>
                            <?php $rank++; endwhile; ?>
                            <tr class="admin-total-row">
                                <td colspan="2"><strong>Total</strong></td>
                                <td><strong>Rp <?= number_format($sum_point, 0, ',', '.'); ?></strong></td>
                                  <td>
                                    <strong>Rp <?= number_format($sum_wd, 0, ',', '.'); ?></strong>
                                
                                    <div style="margin-top:4px;font-size:11px;color:#86efac;font-weight:800;">
                                        Total Bonus 10%:
                                        Rp <?= number_format($total_bonus_10, 0, ',', '.'); ?>
                                    </div>
                                </td>
                                <td><strong>Rp <?= number_format($sum_komisi, 0, ',', '.'); ?></strong></td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-admin">
                        <b>Belum ada promotor</b>
                        Ubah uplink_level user menjadi promotor di menu Kelola Pengguna.
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </section>
</main>

<script>
const adminProfitGross = <?= json_encode($total_topup_success); ?>;

function formatRupiah(value) {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID');
}

function checkAdminProfit() {
    const input = document.getElementById('adminProfitPercent');
    let percent = parseFloat(input.value || '0');
    if (Number.isNaN(percent) || percent < 0) percent = 0;
    if (percent > 100) percent = 100;
    input.value = percent;

    const cut = adminProfitGross * (percent / 100);
    const net = Math.max(0, adminProfitGross - cut);

    document.getElementById('profitGross').textContent = formatRupiah(adminProfitGross);
    document.getElementById('profitCut').textContent = formatRupiah(cut);
    document.getElementById('profitCutLabel').textContent = percent.toLocaleString('id-ID') + '% dari total kotor';
    document.getElementById('profitNet').textContent = formatRupiah(net);

    Swal.fire({
        icon: 'success',
        title: 'Keuntungan Dihitung',
        html: 'Kotor: <strong>' + formatRupiah(adminProfitGross) + '</strong><br>Potongan: <strong>' + formatRupiah(cut) + '</strong><br>Bersih: <strong>' + formatRupiah(net) + '</strong>',
        customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm' },
        buttonsStyling: false
    });
}

function runPindahProfit() {
    const btn = document.getElementById('btnRunPindahProfit');
    const doRun = function() {
        btn.disabled = true;
        btn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3v3m0 12v3M4.2 4.2l2.1 2.1m11.4 11.4l2.1 2.1M3 12h3m12 0h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg> Memproses...';

        const fd = new FormData();
        fd.append('action', 'run_pindah_profit');
        fd.append('csrf_token', '<?= htmlspecialchars($_SESSION['token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>');

        fetch('<?= admin_url(''); ?>', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            Swal.fire({
                icon: data.ok ? 'success' : 'error',
                title: data.ok ? 'Berhasil!' : 'Gagal!',
                html: data.msg || 'Tidak ada respon dari sistem.',
                customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm' },
                buttonsStyling: false
            }).then(() => {
                if (data.ok) location.reload();
            });
        })
        .catch(() => {
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: 'Koneksi ke server gagal.',
                customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm' },
                buttonsStyling: false
            });
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10v10"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 7L6 18"/><path stroke-linecap="round" d="M5 6h.01M18 19h.01"/></svg> Update Profit ke Saldo';
        });
    };

    Swal.fire({
        icon: 'question',
        title: 'Update profit ke saldo?',
        html: 'Script <strong>cron/pindah.php</strong> akan dijalankan sekarang. Profit user akan dipindahkan ke saldo point sesuai aturan script.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Jalankan',
        cancelButtonText: 'Batal',
        customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm', cancelButton: 'premium-cancel' },
        buttonsStyling: false
    }).then(result => {
        if (result.isConfirmed) doRun();
    });
}
</script>

<?php require __DIR__ . '/../app/views/layouts/footer_admin.php'; ?>
