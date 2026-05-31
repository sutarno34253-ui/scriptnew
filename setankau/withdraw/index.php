<?php

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'withdraws';
$page_name = 'Data Withdraw';

$q_status_raw = trim((string)($_GET['status'] ?? ''));
$q_status_key = strtolower(protect($q_status_raw));
$allowed_status = [
    'pending' => 'Pending',
    'processing' => 'Processing',
    'success' => 'Success',
    'canceled' => 'Canceled',
    'failed' => 'Failed',
];
$q_status = $allowed_status[$q_status_key] ?? '';
$q_row = protect((string)($_GET['row'] ?? ''));
$q_start_date = protect((string)($_GET['start_date'] ?? ''));
$q_end_date = protect((string)($_GET['end_date'] ?? ''));
$q_search = protect((string)($_GET['search'] ?? ''));
$records_per_page = in_array($q_row, ['10', '25', '50', '100'], true) ? (int)$q_row : 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE withdraws.id <> ''";
if ($q_status !== '') {
    $where .= " AND withdraws.status = '" . $db->real_escape_string($q_status) . "'";
}
if ($q_start_date !== '' && $q_end_date !== '') {
    $where .= " AND DATE(withdraws.created_at) BETWEEN '" . $db->real_escape_string($q_start_date) . "' AND '" . $db->real_escape_string($q_end_date) . "'";
} elseif ($q_start_date !== '') {
    $where .= " AND DATE(withdraws.created_at) = '" . $db->real_escape_string($q_start_date) . "'";
} elseif ($q_end_date !== '') {
    $where .= " AND DATE(withdraws.created_at) = '" . $db->real_escape_string($q_end_date) . "'";
}
if ($q_search !== '') {
    $safe_search = $db->real_escape_string($q_search);
    $where .= " AND (
        withdraws.id LIKE '%{$safe_search}%'
        OR withdraws.method LIKE '%{$safe_search}%'
        OR withdraws.no_rek LIKE '%{$safe_search}%'
        OR withdraws.name_rek LIKE '%{$safe_search}%'
        OR withdraws.komisi LIKE '%{$safe_search}%'
        OR withdraws.amount LIKE '%{$safe_search}%'
        OR withdraws.description LIKE '%{$safe_search}%'
        OR withdraws.provider_ref LIKE '%{$safe_search}%'
        OR users.phone LIKE '%{$safe_search}%'
        OR users.username LIKE '%{$safe_search}%'
    )";
}

$from_sql = "FROM withdraws INNER JOIN users ON withdraws.user_id = users.id {$where}";
$count_sql = "SELECT COUNT(*) AS total, COALESCE(SUM(withdraws.amount),0) AS amount_total, COALESCE(SUM(withdraws.komisi),0) AS komisi_total {$from_sql}";
$count_row = mysqli_fetch_assoc(mysqli_query($db, $count_sql)) ?: ['total' => 0, 'amount_total' => 0, 'komisi_total' => 0];
$total_no_of_records = (int)$count_row['total'];
$total_no_of_pages = max(1, (int)ceil($total_no_of_records / $records_per_page));
$current_page = min($current_page, $total_no_of_pages);
$starting_position = ($current_page - 1) * $records_per_page;

$query_rows = "SELECT withdraws.*, users.phone, users.username
               {$from_sql}
               ORDER BY withdraws.id DESC
               LIMIT {$starting_position}, {$records_per_page}";
$row_result = mysqli_query($db, $query_rows);
$withdraws = [];
if ($row_result) {
    while ($row = mysqli_fetch_assoc($row_result)) {
        $withdraws[] = $row;
    }
}

$metric_row = mysqli_fetch_assoc(mysqli_query($db, "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(amount),0) AS amount_total,
    COALESCE(SUM(komisi),0) AS komisi_total,
    SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) AS pending_total,
    SUM(CASE WHEN status='Processing' THEN 1 ELSE 0 END) AS processing_total,
    SUM(CASE WHEN status='Success' THEN 1 ELSE 0 END) AS success_total,
    SUM(CASE WHEN status='Canceled' THEN 1 ELSE 0 END) AS canceled_total,
    SUM(CASE WHEN status='Failed' THEN 1 ELSE 0 END) AS failed_total,
    COALESCE(SUM(CASE WHEN status='Success' THEN amount ELSE 0 END),0) AS success_amount,
    COALESCE(SUM(CASE WHEN status IN ('Pending','Processing') THEN amount ELSE 0 END),0) AS queue_amount,
    COUNT(DISTINCT user_id) AS user_total
    FROM withdraws")) ?: [];

$status_counts = [
    'Pending' => (int)($metric_row['pending_total'] ?? 0),
    'Processing' => (int)($metric_row['processing_total'] ?? 0),
    'Success' => (int)($metric_row['success_total'] ?? 0),
    'Canceled' => (int)($metric_row['canceled_total'] ?? 0),
    'Failed' => (int)($metric_row['failed_total'] ?? 0),
];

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

function withdraw_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function withdraw_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function withdraw_date_label(?string $date): string
{
    if (!$date) return '-';
    $tanggal = substr($date, 0, 10);
    $jam = substr($date, 11, 5);
    return format_date($tanggal, true, true) . ' ' . $jam;
}

function withdraw_status_class(string $status): string
{
    return match ($status) {
        'Success' => 'status-success',
        'Processing' => 'status-processing',
        'Canceled' => 'status-canceled',
        'Failed' => 'status-failed',
        default => 'status-pending',
    };
}

$page_params = [];
if ($q_status_key !== '' && isset($allowed_status[$q_status_key])) $page_params['status'] = $q_status_key;
if ($q_row !== '') $page_params['row'] = $q_row;
if ($q_start_date !== '') $page_params['start_date'] = $q_start_date;
if ($q_end_date !== '') $page_params['end_date'] = $q_end_date;
if ($q_search !== '') $page_params['search'] = $q_search;
$make_page_url = function (int $page) use ($page_params): string {
    $params = $page_params;
    $params['page'] = $page;
    return admin_url('withdraw/') . '?' . http_build_query($params);
};

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.withdraw-bg{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 82% 10%,rgba(37,99,235,.26),transparent 35%),radial-gradient(circle at 12% 85%,rgba(14,165,233,.16),transparent 35%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%,100% 100%}.withdraw-bg:before,.withdraw-bg:after{content:"";position:absolute;width:330px;height:330px;border-radius:999px;filter:blur(30px);opacity:.38}.withdraw-bg:before{right:7%;top:6%;background:radial-gradient(circle,rgba(59,130,246,.48),transparent 65%)}.withdraw-bg:after{left:8%;bottom:4%;background:radial-gradient(circle,rgba(124,58,237,.36),transparent 66%)}.withdraw-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.withdraw-hero{position:relative;overflow:hidden;padding:24px;border-radius:32px;background:linear-gradient(135deg,#070914 0%,#0d1630 44%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.withdraw-hero:before{content:"";position:absolute;inset:-1px;background:linear-gradient(126deg,transparent 0 49%,rgba(56,189,248,.12) 49% 62%,transparent 62%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.33),transparent 29%);pointer-events:none}.withdraw-hero-inner{position:relative;z-index:1;display:grid;grid-template-columns:1.1fr .9fr;gap:16px;align-items:stretch}.withdraw-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.withdraw-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.withdraw-hero h1{margin:15px 0 0;color:#fff;font-size:40px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:18px}.hero-action{border:0;height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 56%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:19px;height:19px}.hero-vault{display:grid;gap:10px;padding:14px;border-radius:26px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(18px)}.vault-top{display:flex;align-items:center;justify-content:space-between;gap:12px}.vault-icon{width:58px;height:58px;border-radius:21px;display:grid;place-items:center;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.36);color:#fff}.vault-icon svg{width:28px;height:28px}.vault-top span{display:block;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;text-align:right}.vault-top b{display:block;margin-top:5px;color:#fff;font-size:26px;line-height:1;font-weight:950;text-align:right}.vault-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.vault-grid div{padding:12px;border-radius:18px;background:rgba(4,8,20,.55);border:1px solid rgba(255,255,255,.09)}.vault-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.vault-grid b{display:block;margin-top:6px;color:#e0f2fe;font-size:15px;font-weight:950}.withdraw-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:142px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:25px;line-height:1;font-weight:950}.status-lane{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:16px}.lane-card{position:relative;overflow:hidden;min-height:96px;padding:14px;border-radius:24px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);box-shadow:0 22px 62px rgba(0,0,0,.22)}.lane-card:after{content:"";position:absolute;right:-35px;bottom:-52px;width:120px;height:120px;border-radius:999px;background:radial-gradient(circle,rgba(56,189,248,.25),transparent 66%)}.lane-card span{position:relative;display:block;color:#9fb0cf;font-size:10px;font-weight:950;text-transform:uppercase}.lane-card b{position:relative;display:block;margin-top:10px;color:#fff;font-size:24px;font-weight:950}.lane-card small{position:relative;display:block;margin-top:4px;color:#7dd3fc;font-size:11px;font-weight:900}.withdraw-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.status-tabs{display:flex;flex-wrap:wrap;gap:8px}.status-tabs a{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.status-tabs a:hover,.status-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.status-tabs i{min-width:22px;height:22px;padding:0 7px;border-radius:999px;display:grid;place-items:center;background:rgba(255,255,255,.08);font-style:normal;font-size:10px}.withdraw-filter{display:grid;grid-template-columns:150px 180px 1fr 1fr 1.25fr auto;gap:10px;padding:16px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}.filter-submit svg{width:19px;height:19px}.withdraw-table-wrap{padding:16px 18px 0;overflow:auto}.withdraw-table{width:100%;min-width:1200px;border-collapse:separate;border-spacing:0 10px;color:#fff}.withdraw-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.withdraw-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.withdraw-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.withdraw-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.withdraw-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.date-cell b,.bank-cell b,.rekening-cell b,.amount-cell b{display:block;color:#fff;font-size:14px;font-weight:950}.date-cell small,.bank-cell small,.rekening-cell small,.amount-cell small,.user-cell small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.user-pill{height:40px;display:inline-flex;align-items:center;gap:9px;padding:0 12px;border-radius:15px;color:#fff!important;background:rgba(124,58,237,.16);border:1px solid rgba(167,139,250,.18);font-weight:900}.user-pill svg{width:18px;height:18px}.account-mono{font-family:Consolas,Menlo,monospace;color:#bae6fd!important}.amount-cell b{color:#e0f2fe}.amount-cell small{color:#86efac}.status-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.status-success{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.status-pending,.status-processing{background:rgba(245,158,11,.15);color:#fde68a;border:1px solid rgba(245,158,11,.23)}.status-canceled,.status-failed{background:rgba(244,63,94,.14);color:#fda4af;border:1px solid rgba(244,63,94,.22)}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-status{background:rgba(14,165,233,.16)}.action-proof{background:rgba(34,197,94,.15)}.action-user{background:rgba(124,58,237,.18)}.action-delete{background:rgba(244,63,94,.16)}.empty-withdraw{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-withdraw b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.withdraw-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.withdraw-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.withdraw-modal-box{width:480px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#071b33);border:1px solid rgba(125,211,252,.18);box-shadow:0 42px 120px rgba(0,0,0,.66),0 0 0 1px rgba(255,255,255,.06)}.withdraw-modal-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.35)}.withdraw-modal-icon.danger{background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 18px 38px rgba(225,29,72,.34)}.withdraw-modal-icon svg{width:28px;height:28px}.withdraw-modal-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.withdraw-modal-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}.modal-grid div{padding:11px;border-radius:16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09)}.modal-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.modal-grid b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950;word-break:break-word}.modal-actions,.status-choice{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.modal-actions button,.status-choice button{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950}.modal-cancel{background:rgba(255,255,255,.09)}.modal-red{background:linear-gradient(135deg,#fb7185,#e11d48)}.choice-success{background:linear-gradient(135deg,#22c55e,#06b6d4)}.choice-canceled{background:linear-gradient(135deg,#fb7185,#e11d48)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}.swal2-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-title{color:#fff!important;font-weight:950!important}.swal2-html-container{color:#a8b3cf!important;font-weight:750!important}.swal2-confirm{border-radius:15px!important;background:linear-gradient(135deg,#38bdf8,#2563eb)!important;box-shadow:0 16px 34px rgba(37,99,235,.34)!important}.swal2-cancel{border-radius:15px!important;background:rgba(255,255,255,.1)!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.withdraw-shell{padding:0}.withdraw-hero{border-radius:24px;padding:18px}.withdraw-hero-inner{grid-template-columns:1fr}.withdraw-hero h1{font-size:30px}.hero-action{width:100%;justify-content:center}.withdraw-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.status-lane{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.withdraw-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.status-tabs{margin-top:13px}.withdraw-table-wrap{padding:14px 14px 0}.withdraw-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal-grid,.modal-actions,.status-choice,.vault-grid{grid-template-columns:1fr}}
@media(max-width:520px){.withdraw-stats,.status-lane{grid-template-columns:1fr}.withdraw-hero h1{font-size:28px}.status-tabs a{flex:1;justify-content:center}.withdraw-modal-box{border-radius:24px}}
</style>

<div class="withdraw-bg"></div>

<aside class="admin-side-panel" aria-label="Admin sidebar">
    <div class="side-brand">
        <div class="side-logo">
            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/></svg>
        </div>
        <div>
            <b>Admin Core</b>
            <span><?= htmlspecialchars(base_title()); ?></span>
        </div>
    </div>
    <nav class="side-menu">
        <?php foreach ($nav_items as $item): ?>
            <a class="side-link <?= $page_type === $item[2] ? 'active' : ''; ?>" href="<?= $item[1]; ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><?= $item[3]; ?></svg>
                <?= $item[0]; ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<main class="withdraw-shell">
    <div id="body-result"></div>

    <section class="withdraw-hero">
        <div class="withdraw-hero-inner">
            <div>
                <span class="withdraw-kicker"><i></i> Withdraw Command</span>
                <h1>Payout Control</h1>
                <div class="hero-meta">
                    <span><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?> Request</span>
                    <span><?= number_format($status_counts['Pending'] + $status_counts['Processing'], 0, ',', '.'); ?> Antrean</span>
                    <span><?= number_format((int)($metric_row['user_total'] ?? 0), 0, ',', '.'); ?> Pengguna</span>
                </div>
                <div class="hero-actions">
                    <a href="javascript:;" class="hero-action" onclick="modal_open('add', 'md', '<?= admin_url('withdraw/add'); ?>');">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Tambah Withdraw
                    </a>
                </div>
            </div>
            <div class="hero-vault">
                <div class="vault-top">
                    <div class="vault-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/></svg>
                    </div>
                    <div>
                        <span>Total Payout</span>
                        <b><?= withdraw_rupiah($metric_row['amount_total'] ?? 0); ?></b>
                    </div>
                </div>
                <div class="vault-grid">
                    <div>
                        <span>Sukses Cair</span>
                        <b><?= withdraw_rupiah($metric_row['success_amount'] ?? 0); ?></b>
                    </div>
                    <div>
                        <span>Dalam Antrean</span>
                        <b><?= withdraw_rupiah($metric_row['queue_amount'] ?? 0); ?></b>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="withdraw-stats">
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span>Total Request</span>
            <strong><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/></svg></span>
            <span>Nilai Withdraw</span>
            <strong><?= withdraw_rupiah($metric_row['amount_total'] ?? 0); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg></span>
            <span>Menunggu</span>
            <strong><?= number_format($status_counts['Pending'] + $status_counts['Processing'], 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span>
            <span>Berhasil</span>
            <strong><?= number_format($status_counts['Success'], 0, ',', '.'); ?></strong>
        </div>
    </section>

    <section class="status-lane">
        <?php foreach ($allowed_status as $key => $label): ?>
            <a class="lane-card" href="<?= admin_url('withdraw/?status=' . $key); ?>">
                <span><?= $label; ?></span>
                <b><?= number_format($status_counts[$label] ?? 0, 0, ',', '.'); ?></b>
                <small>Lihat data</small>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="withdraw-board">
        <div class="board-head">
            <div class="board-title">
                <b>Ledger Withdraw</b>
                <span>Bank, rekening, nominal, status</span>
            </div>
            <div class="status-tabs">
                <a href="<?= admin_url('withdraw/'); ?>" class="<?= $q_status_key === '' || !isset($allowed_status[$q_status_key]) ? 'active' : ''; ?>">Semua <i><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('withdraw/?status=pending'); ?>" class="<?= $q_status_key === 'pending' ? 'active' : ''; ?>">Pending <i><?= number_format($status_counts['Pending'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('withdraw/?status=processing'); ?>" class="<?= $q_status_key === 'processing' ? 'active' : ''; ?>">Proses <i><?= number_format($status_counts['Processing'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('withdraw/?status=success'); ?>" class="<?= $q_status_key === 'success' ? 'active' : ''; ?>">Success <i><?= number_format($status_counts['Success'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('withdraw/?status=canceled'); ?>" class="<?= $q_status_key === 'canceled' ? 'active' : ''; ?>">Canceled <i><?= number_format($status_counts['Canceled'], 0, ',', '.'); ?></i></a>
            </div>
        </div>

        <form method="get" class="withdraw-filter">
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M8 12h8M10 17h4"/></svg>
                <select name="row" id="table-row" aria-label="Jumlah baris">
                    <option value="10" <?= ($records_per_page === 10) ? 'selected' : ''; ?>>10 baris</option>
                    <option value="25" <?= ($records_per_page === 25) ? 'selected' : ''; ?>>25 baris</option>
                    <option value="50" <?= ($records_per_page === 50) ? 'selected' : ''; ?>>50 baris</option>
                    <option value="100" <?= ($records_per_page === 100) ? 'selected' : ''; ?>>100 baris</option>
                </select>
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M8 3v4m8-4v4"/><rect x="4" y="5" width="16" height="16" rx="3"/></svg>
                <select name="status" id="table-status" aria-label="Status">
                    <option value="" <?= $q_status === '' ? 'selected' : ''; ?>>Semua status</option>
                    <?php foreach ($allowed_status as $key => $label): ?>
                        <option value="<?= $key; ?>" <?= $q_status_key === $key ? 'selected' : ''; ?>><?= $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7V3m8 4V3M4 11h16"/><rect x="4" y="5" width="16" height="16" rx="3"/></svg>
                <input type="date" name="start_date" id="table-start-date" value="<?= withdraw_h($q_start_date); ?>">
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7V3m8 4V3M4 11h16"/><rect x="4" y="5" width="16" height="16" rx="3"/></svg>
                <input type="date" name="end_date" id="table-end-date" value="<?= withdraw_h($q_end_date); ?>">
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= withdraw_h($q_search); ?>" placeholder="Cari ID, nomor, bank, nama...">
            </div>
            <button class="filter-submit" type="submit" aria-label="Filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16l-6 7v5l-4 2v-7L4 5z"/></svg>
            </button>
        </form>

        <?php if (count($withdraws) === 0): ?>
            <div class="empty-withdraw">
                <b>Data withdraw belum tersedia.</b>
                Ubah filter atau tambahkan data withdraw baru.
            </div>
        <?php else: ?>
            <div class="withdraw-table-wrap">
                <table class="withdraw-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Dibuat</th>
                            <th>Pengguna</th>
                            <th>Bank</th>
                            <th>Rekening</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($withdraws as $wd): ?>
                            <?php
                            $phone = $wd['phone'] ?: '-';
                            $username = $wd['username'] ?: 'User #' . $wd['user_id'];
                            $method = $wd['method'] ?: '-';
                            $rekening = trim((string)$wd['no_rek']);
                            $pemilik = trim((string)$wd['name_rek']);
                            $amount_label = withdraw_rupiah($wd['amount']);
                            $success_url = admin_url('withdraw/status?id=' . $wd['id'] . '&status=success');
                            $cancel_url = admin_url('withdraw/status?id=' . $wd['id'] . '&status=canceled');
                            $delete_url = admin_url('withdraw/delete?id=' . $wd['id']);
                            ?>
                            <tr>
                                <td><span class="withdraw-id">#<?= withdraw_h($wd['id']); ?></span></td>
                                <td class="date-cell">
                                    <b><?= withdraw_date_label($wd['created_at']); ?></b>
                                    <small><?= $wd['updated_at'] ? 'Update ' . withdraw_date_label($wd['updated_at']) : 'Belum diubah'; ?></small>
                                </td>
                                <td class="user-cell">
                                    <a href="javascript:;" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $wd['user_id']); ?>');" class="user-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/></svg>
                                        <?= withdraw_h($phone); ?>
                                    </a>
                                    <small><?= withdraw_h($username); ?></small>
                                </td>
                                <td class="bank-cell">
                                    <b><?= withdraw_h($method); ?></b>
                                    <small><?= $wd['provider_ref'] ? withdraw_h($wd['provider_ref']) : 'Manual payout'; ?></small>
                                </td>
                                <td class="rekening-cell">
                                    <b class="account-mono"><?= withdraw_h($rekening); ?></b>
                                    <small><?= withdraw_h($pemilik); ?></small>
                                </td>
                                <td class="amount-cell">
                                    <b><?= $amount_label; ?></b>
                                    <small>Komisi <?= withdraw_rupiah($wd['komisi']); ?></small>
                                </td>
                                <td>
                                    <span class="status-pill <?= withdraw_status_class($wd['status']); ?>"><?= withdraw_h($wd['status']); ?></span>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <button type="button" class="action-btn action-status" title="Ubah status" onclick="openWithdrawStatus(this)"
                                            data-id="<?= withdraw_h($wd['id']); ?>"
                                            data-phone="<?= withdraw_h($phone); ?>"
                                            data-bank="<?= withdraw_h($method); ?>"
                                            data-rekening="<?= withdraw_h($rekening . ' - ' . $pemilik); ?>"
                                            data-amount="<?= withdraw_h($amount_label); ?>"
                                            data-status="<?= withdraw_h($wd['status']); ?>"
                                            data-success-url="<?= withdraw_h($success_url); ?>"
                                            data-cancel-url="<?= withdraw_h($cancel_url); ?>">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
                                        </button>
                                        <a href="javascript:;" class="action-btn action-user" title="Detail pengguna" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $wd['user_id']); ?>');">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        </a>
                                        <button type="button" class="action-btn action-delete" title="Hapus" onclick="openWithdrawDelete(this)"
                                            data-id="<?= withdraw_h($wd['id']); ?>"
                                            data-phone="<?= withdraw_h($phone); ?>"
                                            data-bank="<?= withdraw_h($method); ?>"
                                            data-amount="<?= withdraw_h($amount_label); ?>"
                                            data-delete-url="<?= withdraw_h($delete_url); ?>">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M9 7V5h6v2"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="withdraw-pagination">
            <span class="total-chip">Total data <b><?= number_format($total_no_of_records, 0, ',', '.'); ?></b></span>
            <div class="page-links">
                <?php if ($total_no_of_records > 0): ?>
                    <?php if ($current_page > 1): ?>
                        <a href="<?= $make_page_url(1); ?>">First</a>
                        <a href="<?= $make_page_url($current_page - 1); ?>">Prev</a>
                    <?php endif; ?>
                    <?php
                    $jumlah_number = 2;
                    $start_number = ($current_page > $jumlah_number) ? $current_page - $jumlah_number : 1;
                    $end_number = ($current_page < ($total_no_of_pages - $jumlah_number)) ? $current_page + $jumlah_number : $total_no_of_pages;
                    for ($i = $start_number; $i <= $end_number; $i++):
                    ?>
                        <?php if ($i === $current_page): ?>
                            <span class="active"><?= $i; ?></span>
                        <?php else: ?>
                            <a href="<?= $make_page_url($i); ?>"><?= $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($current_page < $total_no_of_pages): ?>
                        <a href="<?= $make_page_url($current_page + 1); ?>">Next</a>
                        <a href="<?= $make_page_url($total_no_of_pages); ?>">Last</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<div class="withdraw-modal" id="withdraw-status-modal" aria-hidden="true">
    <div class="withdraw-modal-box">
        <div class="withdraw-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
        </div>
        <h3>Ubah Status Withdraw</h3>
        <p>Pilih keputusan payout untuk data ini. Status canceled akan mengembalikan saldo point pengguna sesuai proses sistem.</p>
        <div class="modal-grid">
            <div><span>ID</span><b id="status-id">-</b></div>
            <div><span>Pengguna</span><b id="status-phone">-</b></div>
            <div><span>Nominal</span><b id="status-amount">-</b></div>
            <div><span>Status Saat Ini</span><b id="status-current">-</b></div>
            <div><span>Bank</span><b id="status-bank">-</b></div>
            <div><span>Rekening</span><b id="status-rekening">-</b></div>
        </div>
        <div class="status-choice">
            <button type="button" class="choice-success" id="withdraw-success-confirm">Jadikan Success</button>
            <button type="button" class="choice-canceled" id="withdraw-cancel-confirm">Batalkan</button>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" data-withdraw-close>Tutup</button>
            <button type="button" class="modal-cancel" data-withdraw-close>Batal</button>
        </div>
    </div>
</div>

<div class="withdraw-modal" id="withdraw-delete-modal" aria-hidden="true">
    <div class="withdraw-modal-box">
        <div class="withdraw-modal-icon danger">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M9 7V5h6v2"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14"/></svg>
        </div>
        <h3>Hapus Data Withdraw</h3>
        <p>Data yang dihapus tidak tampil lagi di ledger admin. Pastikan data ini memang sudah tidak diperlukan.</p>
        <div class="modal-grid">
            <div><span>ID</span><b id="delete-id">-</b></div>
            <div><span>Pengguna</span><b id="delete-phone">-</b></div>
            <div><span>Bank</span><b id="delete-bank">-</b></div>
            <div><span>Nominal</span><b id="delete-amount">-</b></div>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" data-withdraw-close>Tutup</button>
            <button type="button" class="modal-red" id="withdraw-delete-confirm">Hapus</button>
        </div>
    </div>
</div>

<script type="text/javascript">
    (function() {
        var statusModal = document.getElementById('withdraw-status-modal');
        var deleteModal = document.getElementById('withdraw-delete-modal');
        var successButton = document.getElementById('withdraw-success-confirm');
        var cancelButton = document.getElementById('withdraw-cancel-confirm');
        var deleteButton = document.getElementById('withdraw-delete-confirm');

        function fillText(id, value) {
            var node = document.getElementById(id);
            if (node) node.textContent = value || '-';
        }

        function openModal(modal) {
            if (!modal) return;
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modal) {
            if (!modal) return;
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        window.openWithdrawStatus = function(button) {
            fillText('status-id', '#' + button.dataset.id);
            fillText('status-phone', button.dataset.phone);
            fillText('status-bank', button.dataset.bank);
            fillText('status-rekening', button.dataset.rekening);
            fillText('status-amount', button.dataset.amount);
            fillText('status-current', button.dataset.status);
            successButton.dataset.url = button.dataset.successUrl;
            cancelButton.dataset.url = button.dataset.cancelUrl;
            openModal(statusModal);
        };

        window.openWithdrawDelete = function(button) {
            fillText('delete-id', '#' + button.dataset.id);
            fillText('delete-phone', button.dataset.phone);
            fillText('delete-bank', button.dataset.bank);
            fillText('delete-amount', button.dataset.amount);
            deleteButton.dataset.url = button.dataset.deleteUrl;
            openModal(deleteModal);
        };

        document.querySelectorAll('[data-withdraw-close]').forEach(function(button) {
            button.addEventListener('click', function() {
                closeModal(statusModal);
                closeModal(deleteModal);
            });
        });

        [statusModal, deleteModal].forEach(function(modal) {
            if (!modal) return;
            modal.addEventListener('click', function(event) {
                if (event.target === modal) closeModal(modal);
            });
        });

        successButton.addEventListener('click', function() {
            var url = successButton.dataset.url;
            closeModal(statusModal);
            if (url) get_data(url);
        });

        cancelButton.addEventListener('click', function() {
            var url = cancelButton.dataset.url;
            closeModal(statusModal);
            if (url) get_data(url);
        });

        deleteButton.addEventListener('click', function() {
            var url = deleteButton.dataset.url;
            closeModal(deleteModal);
            if (url) get_data(url);
        });
    })();

    $(function() {
        $('#table-row').on('change', function() {
            $('.withdraw-filter').trigger('submit');
        });
        $('#table-status').on('change', function() {
            $('.withdraw-filter').trigger('submit');
        });
    });
    $(window).keypress(function(event) {
        if (event.which == '13' && !$(event.target).is('textarea')) {
            event.preventDefault();
        }
    });
    $('.withdraw-filter').submit(function() {
        $(this).find(':submit').attr("disabled", true);
    });
</script>

<?php
require __DIR__ . '/../../app/views/layouts/footer_admin.php';
?>
