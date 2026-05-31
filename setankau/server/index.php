<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'server';
$page_name = 'Data Orders';
require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';

$q_row        = isset($_GET['row'])        ? protect($_GET['row'])        : '';
$q_search     = isset($_GET['search'])     ? protect($_GET['search'])     : '';
$q_masa_aktif = isset($_GET['masa_aktif']) ? protect($_GET['masa_aktif']) : '';
$q_status     = isset($_GET['status'])     ? protect($_GET['status'])     : '';
$q_start_date = isset($_GET['start_date']) ? protect($_GET['start_date']) : '';
$q_end_date   = isset($_GET['end_date'])   ? protect($_GET['end_date'])   : '';

$records_per_page = in_array($q_row, ['10','25','50','100']) ? (int)$q_row : 10;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$starting_position = ($current_page - 1) * $records_per_page;

$user_count = [];
$count_query_all = mysqli_query($db, "SELECT user_id, COUNT(*) AS total FROM orders GROUP BY user_id HAVING total > 1");
while ($row_count = mysqli_fetch_assoc($count_query_all)) {
    $user_count[$row_count['user_id']] = $row_count['total'];
}

$query_list = "SELECT 
                    o.*, 
                    p.masa_aktif AS masa_aktif_produk,
                    u.phone, 
                    u.username
               FROM orders o
               LEFT JOIN users u ON o.user_id = u.id
               LEFT JOIN produk_investasi p ON o.produk_id = p.id
               WHERE o.id <> ''";

if (!empty($q_status) && in_array($q_status, ['Active','Inactive'])) {
    $query_list .= " AND o.status = '$q_status'";
}

if (!empty($q_masa_aktif) && in_array($q_masa_aktif, ['90','30'])) {
    $query_list .= " AND p.masa_aktif = '$q_masa_aktif'";
}

if (!empty($q_start_date) && !empty($q_end_date)) {
    $query_list .= " AND DATE(o.created_at) BETWEEN '$q_start_date' AND '$q_end_date'";
} elseif (!empty($q_start_date)) {
    $query_list .= " AND DATE(o.created_at) = '$q_start_date'";
} elseif (!empty($q_end_date)) {
    $query_list .= " AND DATE(o.created_at) = '$q_end_date'";
}

if (!empty($q_search)) {
    $esc = mysqli_real_escape_string($db, $q_search);
    $query_list .= " AND (o.nama_produk LIKE '%$esc%'
                    OR o.user_id LIKE '%$esc%'
                    OR o.produk_id LIKE '%$esc%'
                    OR u.phone LIKE '%$esc%'
                    OR u.username LIKE '%$esc%')";
}

$count_result = mysqli_query($db, $query_list);
$total_no_of_records = $count_result ? mysqli_num_rows($count_result) : 0;
$total_no_of_pages = $total_no_of_records > 0 ? (int)ceil($total_no_of_records / $records_per_page) : 1;

$query_list .= " ORDER BY (o.user_id IN (SELECT user_id FROM orders GROUP BY user_id HAVING COUNT(*) > 1)) DESC, o.id DESC";
$result = mysqli_query($db, $query_list . " LIMIT $starting_position, $records_per_page");

$post_data = '';
if (!empty($q_status))     $post_data .= '&status=' . urlencode($q_status);
if (!empty($q_masa_aktif)) $post_data .= '&masa_aktif=' . urlencode($q_masa_aktif);
if (!empty($q_row))        $post_data .= '&row=' . urlencode($q_row);
if (!empty($q_start_date)) $post_data .= '&start_date=' . urlencode($q_start_date);
if (!empty($q_end_date))   $post_data .= '&end_date=' . urlencode($q_end_date);
if (!empty($q_search))     $post_data .= '&search=' . urlencode($q_search);

$total_orders  = (int)($model->db_query($db, "COUNT(*) AS total", "orders", "id <> ''")['rows']['total'] ?? 0);
$active_orders = (int)($model->db_query($db, "COUNT(*) AS total", "orders", "status = 'Active'")['rows']['total'] ?? 0);
$total_volume  = (float)($model->db_query($db, "SUM(harga) AS total", "orders", "id <> ''")['rows']['total'] ?? 0);
$total_profit  = (float)($model->db_query($db, "SUM(total_profit) AS total", "orders", "id <> ''")['rows']['total'] ?? 0);

$nav_items = [
    ['Dashboard', admin_url(''), 'dashboard', '<path stroke-linecap="round" d="M4 13h6V4H4v9zm10 7h6V4h-6v16zM4 20h6v-4H4v4z"/>'],
    ['Pengguna', admin_url('user/'), 'users', '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M21 21v-2a4 4 0 00-3-3.87"/>'],
    ['Orders', admin_url('server/'), 'server', '<rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/>'],
    ['Produk', admin_url('service/'), 'products', '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>'],
    ['Top Up', admin_url('topup/'), 'topups', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/>'],
    ['Referral', admin_url('refferal/'), 'refferals', '<path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/>'],
    ['Banner', admin_url('banners/'), 'banner', '<rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 9h5M7 13h10M15 9h2"/>'],
    ['Popups', admin_url('popups/'), 'popup', '<rect x="5" y="4" width="14" height="16" rx="3"/><path stroke-linecap="round" d="M9 9h6M9 13h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 4l3 3"/>'],
    ['Withdraw', admin_url('withdraw/'), 'withdraws', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/>'],
    ['Logs', admin_url('point_log/'), 'point_logs', '<path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/>'],
    ['Traffic', admin_url('traffic/'), 'traffic', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/>'],
    ['Pengaturan', admin_url('web/'), 'web_settings', '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.8 1.8 0 00.36 1.98l.04.04a2 2 0 01-2.82 2.82l-.04-.04A1.8 1.8 0 0015 19.4a1.8 1.8 0 00-1 .6 1.8 1.8 0 00-.4 1.1V21a2 2 0 01-4 0v-.1a1.8 1.8 0 00-.4-1.1 1.8 1.8 0 00-1-.6 1.8 1.8 0 00-1.98.36l-.04.04a2 2 0 01-2.82-2.82l.04-.04A1.8 1.8 0 004.6 15a1.8 1.8 0 00-.6-1 1.8 1.8 0 00-1.1-.4H3a2 2 0 010-4h.1a1.8 1.8 0 001.1-.4 1.8 1.8 0 00.6-1 1.8 1.8 0 00-.36-1.98l-.04-.04a2 2 0 012.82-2.82l.04.04A1.8 1.8 0 009 4.6a1.8 1.8 0 001-.6 1.8 1.8 0 00.4-1.1V3a2 2 0 014 0v.1a1.8 1.8 0 00.4 1.1 1.8 1.8 0 001 .6 1.8 1.8 0 001.98-.36l.04-.04a2 2 0 012.82 2.82l-.04.04A1.8 1.8 0 0019.4 9a1.8 1.8 0 00.6 1 1.8 1.8 0 001.1.4h.1a2 2 0 010 4h-.1a1.8 1.8 0 00-1.1.4 1.8 1.8 0 00-.6 1z"/>'],
];
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.orders-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 90% 14%,rgba(37,99,235,.26),transparent 34%),radial-gradient(circle at 15% 78%,rgba(14,165,233,.14),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}.orders-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.orders-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 46%,#071c35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}.orders-hero::before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.13) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}.orders-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.orders-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.orders-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.orders-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.orders-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.orders-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.status-tabs{display:flex;flex-wrap:wrap;gap:8px}.status-tabs a{height:36px;display:inline-flex;align-items:center;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.status-tabs a:hover,.status-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.orders-filter{display:grid;grid-template-columns:150px 180px 1fr 1fr 1.25fr auto;gap:10px;padding:16px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}.filter-submit svg{width:19px;height:19px}.orders-table-wrap{padding:16px 18px 0;overflow:auto}.orders-table{width:100%;min-width:1120px;border-collapse:separate;border-spacing:0 10px;color:#fff}.orders-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.orders-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.orders-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.orders-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.order-id-pill{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.product-cell b{display:block;color:#fff;font-size:14px;font-weight:950}.product-cell small,.date-cell small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.user-pill{height:38px;display:inline-flex;align-items:center;gap:8px;padding:0 11px;border-radius:14px;color:#fff!important;background:rgba(124,58,237,.16);border:1px solid rgba(167,139,250,.18);font-weight:900}.repeat-chip{height:24px;display:inline-flex;align-items:center;padding:0 8px;border-radius:999px;background:rgba(245,158,11,.18);color:#fde68a;font-size:10px;font-weight:950}.money-stack b{display:block;color:#e0f2fe;font-size:13px;font-weight:950}.money-stack span{display:block;color:#86efac;font-size:11px;font-weight:850;margin-top:4px}.progress-box{min-width:140px}.progress-line{height:8px;border-radius:999px;background:rgba(255,255,255,.09);overflow:hidden}.progress-line i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#38bdf8,#22c55e)}.progress-box small{display:block;margin-top:6px;color:#94a3b8;font-size:11px;font-weight:800}.status-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.status-active{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.status-inactive{background:rgba(148,163,184,.13);color:#cbd5e1;border:1px solid rgba(148,163,184,.2)}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-order{background:rgba(14,165,233,.16)}.action-user{background:rgba(124,58,237,.18)}.empty-orders{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-orders b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.orders-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.orders-shell{padding:0}.orders-hero{border-radius:24px;padding:18px}.orders-hero-inner{display:block}.orders-hero h1{font-size:30px}.orders-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.orders-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.status-tabs{margin-top:13px}.orders-table-wrap{padding:14px 14px 0}.orders-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}}
@media(max-width:520px){.orders-stats{grid-template-columns:1fr}.orders-hero h1{font-size:28px}.board-title b{font-size:21px}.status-tabs a{flex:1;justify-content:center}.page-links a,.page-links span{min-width:34px;height:34px;border-radius:12px}}
</style>

<div class="orders-bg-grid"></div>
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

<main class="orders-shell">
    <section class="orders-hero">
        <div class="orders-hero-inner">
            <div>
                <span class="orders-kicker"><i></i> Order Control</span>
                <h1>Data Orders</h1>
                <div class="hero-meta">
                    <span><?= number_format($total_no_of_records, 0, ',', '.'); ?> data tampil</span>
                    <span><?= number_format($active_orders, 0, ',', '.'); ?> aktif</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
        </div>
    </section>

    <section class="orders-stats" aria-label="Ringkasan orders">
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></div>
            <span>Total Orders</span>
            <strong><?= number_format($total_orders, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/><circle cx="12" cy="12" r="9"/></svg></div>
            <span>Order Aktif</span>
            <strong><?= number_format($active_orders, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 15h7M7 10h10"/></svg></div>
            <span>Volume Paket</span>
            <strong>Rp <?= number_format($total_volume, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></div>
            <span>Total Profit</span>
            <strong>Rp <?= number_format($total_profit, 0, ',', '.'); ?></strong>
        </article>
    </section>

    <section class="orders-board">
        <div class="board-head">
            <div class="board-title">
                <b>Ledger Orders</b>
                <span>Produk, profit, durasi, status</span>
            </div>
            <div class="status-tabs">
                <a href="<?= admin_url('server/'); ?>" class="<?= empty($q_status) ? 'active' : ''; ?>">Semua</a>
                <a href="<?= admin_url('server/?status=Active'); ?>" class="<?= ($q_status == 'Active') ? 'active' : ''; ?>">Active</a>
                <a href="<?= admin_url('server/?status=Inactive'); ?>" class="<?= ($q_status == 'Inactive') ? 'active' : ''; ?>">Inactive</a>
            </div>
        </div>

        <form method="get" class="orders-filter">
            <?php if (!empty($q_status)): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($q_status); ?>">
            <?php endif; ?>
            <label class="filter-field" aria-label="Jumlah baris">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                <select name="row" id="table-row">
                    <option value="10" <?= ($records_per_page == 10) ? 'selected' : ''; ?>>10 baris</option>
                    <option value="25" <?= ($records_per_page == 25) ? 'selected' : ''; ?>>25 baris</option>
                    <option value="50" <?= ($records_per_page == 50) ? 'selected' : ''; ?>>50 baris</option>
                    <option value="100" <?= ($records_per_page == 100) ? 'selected' : ''; ?>>100 baris</option>
                </select>
            </label>
            <label class="filter-field" aria-label="Masa aktif">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                <select name="masa_aktif" id="masa-aktif">
                    <option value="">Semua durasi</option>
                    <option value="90" <?= ($q_masa_aktif == '90') ? 'selected' : ''; ?>>90 Hari</option>
                    <option value="30" <?= ($q_masa_aktif == '30') ? 'selected' : ''; ?>>30 Hari</option>
                </select>
            </label>
            <label class="filter-field" aria-label="Tanggal awal">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="start_date" id="table-start-date" value="<?= htmlspecialchars($q_start_date); ?>">
            </label>
            <label class="filter-field" aria-label="Tanggal akhir">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="end_date" id="table-end-date" value="<?= htmlspecialchars($q_end_date); ?>">
            </label>
            <label class="filter-field" aria-label="Pencarian">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= htmlspecialchars($q_search); ?>" placeholder="Cari produk, user, nomor...">
            </label>
            <button class="filter-submit" type="submit" aria-label="Terapkan filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16M7 12h10M10 19h4"/></svg>
            </button>
        </form>

        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <div class="orders-table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order</th>
                            <th>User</th>
                            <th>Produk</th>
                            <th>Nilai</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($order = mysqli_fetch_assoc($result)):
                        $created_ts = strtotime($order['created_at']);
                        $masa_aktif = max(0, (int)($order['masa_aktif_produk'] ?? 0));
                        $hari_jalan = $created_ts ? max(0, (int)floor((time() - $created_ts) / 86400)) : 0;
                        $progress_pct = min(100, $masa_aktif > 0 ? round($hari_jalan / $masa_aktif * 100) : 0);
                        $hari_sisa = max(0, $masa_aktif - $hari_jalan);
                        $status_text = $order['status'] ?? 'Active';
                        $status_class = $status_text === 'Inactive' ? 'status-inactive' : 'status-active';
                        $display_phone = htmlspecialchars($order['phone'] ?? '-');
                        $display_name = !empty($order['username']) ? htmlspecialchars($order['username']) : $display_phone;
                        $is_repeat = isset($user_count[$order['user_id']]);
                    ?>
                        <tr>
                            <td><span class="order-id-pill">#<?= htmlspecialchars($order['id']); ?></span></td>
                            <td class="date-cell">
                                <?= format_date(date: substr($order['created_at'], 0, 10), print_day: true, short_month: true); ?>
                                <small><?= substr($order['created_at'], 11, 5); ?> WIB</small>
                            </td>
                            <td>
                                <a href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id='.$order['user_id']); ?>');" class="user-pill">
                                    <?= $display_name; ?>
                                </a>
                                <?php if ($is_repeat): ?>
                                    <span class="repeat-chip"><?= (int)$user_count[$order['user_id']]; ?>x beli</span>
                                <?php endif; ?>
                            </td>
                            <td class="product-cell">
                                <b><?= htmlspecialchars($order['nama_produk']); ?></b>
                                <small>ID Produk: <?= htmlspecialchars($order['produk_id']); ?></small>
                            </td>
                            <td>
                                <div class="money-stack">
                                    <b>Rp <?= number_format((float)$order['harga'], 0, ',', '.'); ?></b>
                                    <span>Rp <?= number_format((float)$order['profit_harian'], 0, ',', '.'); ?>/hari</span>
                                    <span>Total Rp <?= number_format((float)$order['total_profit'], 0, ',', '.'); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="progress-box">
                                    <div class="progress-line"><i style="width:<?= $progress_pct; ?>%"></i></div>
                                    <small><?= $hari_jalan; ?>/<?= $masa_aktif; ?> hari | sisa <?= $hari_sisa; ?></small>
                                </div>
                            </td>
                            <td><span class="status-pill <?= $status_class; ?>"><?= htmlspecialchars($status_text); ?></span></td>
                            <td>
                                <div class="action-row">
                                    <a class="action-btn action-user" title="Detail User" href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id='.$order['user_id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                                    </a>
                                    <a class="action-btn action-order" title="Detail Order" href="javascript:;" onclick="modal_open('detail','lg','<?= admin_url('server/detail?id='.$order['id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-orders">
                <b>Data kosong</b>
                Tidak ada order pada filter ini.
            </div>
        <?php endif; ?>

        <div class="orders-pagination">
            <span class="total-chip">Total data: <?= number_format($total_no_of_records, 0, ',', '.'); ?></span>
            <?php if ($total_no_of_records > 0): ?>
                <div class="page-links">
                    <?php if ($current_page > 1): ?>
                        <a href="<?= admin_url('server/'); ?>?page=1<?= $post_data; ?>">First</a>
                        <a href="<?= admin_url('server/'); ?>?page=<?= $current_page - 1; ?><?= $post_data; ?>">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_no_of_pages, $current_page + 2); $i++): ?>
                        <?php if ($i == $current_page): ?>
                            <span class="active"><?= $i; ?></span>
                        <?php else: ?>
                            <a href="<?= admin_url('server/'); ?>?page=<?= $i; ?><?= $post_data; ?>"><?= $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($current_page < $total_no_of_pages): ?>
                        <a href="<?= admin_url('server/'); ?>?page=<?= $current_page + 1; ?><?= $post_data; ?>">&raquo;</a>
                        <a href="<?= admin_url('server/'); ?>?page=<?= $total_no_of_pages; ?><?= $post_data; ?>">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<script type="text/javascript">
$(function () {
    $('#table-row, #masa-aktif').on('change', function () {
        var row        = $('#table-row').val();
        var search     = $('#table-search').val();
        var masa_aktif = $('#masa-aktif').val();
        var start_date = $('#table-start-date').val();
        var end_date   = $('#table-end-date').val();
        var status     = '<?= $q_status; ?>';

        var url = '<?= admin_url('server/'); ?>?row=' + row
                + '&search=' + search
                + '&masa_aktif=' + masa_aktif
                + '&start_date=' + start_date
                + '&end_date=' + end_date;

        if (status) url += '&status=' + status;
        window.location = url;
    });
});

$(window).keypress(function (event) {
    if (event.which == '13' && !$(event.target).is('textarea')) {
        event.preventDefault();
    }
});

$('form').submit(function () {
    $(':submit').attr('disabled', true);
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
