<?php

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'point_logs';
$page_name = 'Log Saldo';

$q_type_raw = trim((string)($_GET['type'] ?? ''));
$q_type_key = strtolower(protect($q_type_raw));
$allowed_types = [
    'plus' => 'plus',
    'minus' => 'minus',
    'hasil' => 'hasil',
    'komisi' => 'komisi',
];
$q_type = $allowed_types[$q_type_key] ?? '';
$q_row = protect((string)($_GET['row'] ?? ''));
$q_start_date = protect((string)($_GET['start_date'] ?? ''));
$q_end_date = protect((string)($_GET['end_date'] ?? ''));
$q_search = protect((string)($_GET['search'] ?? ''));
$records_per_page = in_array($q_row, ['10', '25', '50', '100'], true) ? (int)$q_row : 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE point_logs.id <> ''";
if ($q_type !== '') {
    $where .= " AND point_logs.type = '" . $db->real_escape_string($q_type) . "'";
}
if ($q_start_date !== '' && $q_end_date !== '') {
    $where .= " AND DATE(point_logs.created_at) BETWEEN '" . $db->real_escape_string($q_start_date) . "' AND '" . $db->real_escape_string($q_end_date) . "'";
} elseif ($q_start_date !== '') {
    $where .= " AND DATE(point_logs.created_at) = '" . $db->real_escape_string($q_start_date) . "'";
} elseif ($q_end_date !== '') {
    $where .= " AND DATE(point_logs.created_at) = '" . $db->real_escape_string($q_end_date) . "'";
}
if ($q_search !== '') {
    $safe_search = $db->real_escape_string($q_search);
    $where .= " AND (
        point_logs.id LIKE '%{$safe_search}%'
        OR point_logs.amount LIKE '%{$safe_search}%'
        OR point_logs.description LIKE '%{$safe_search}%'
        OR point_logs.type LIKE '%{$safe_search}%'
        OR users.phone LIKE '%{$safe_search}%'
        OR users.username LIKE '%{$safe_search}%'
    )";
}

$from_sql = "FROM point_logs INNER JOIN users ON point_logs.user_id = users.id {$where}";
$count_sql = "SELECT COUNT(*) AS total, COALESCE(SUM(point_logs.amount),0) AS amount_total {$from_sql}";
$count_row = mysqli_fetch_assoc(mysqli_query($db, $count_sql)) ?: ['total' => 0, 'amount_total' => 0];
$total_no_of_records = (int)$count_row['total'];
$total_no_of_pages = max(1, (int)ceil($total_no_of_records / $records_per_page));
$current_page = min($current_page, $total_no_of_pages);
$starting_position = ($current_page - 1) * $records_per_page;

$query_rows = "SELECT point_logs.*, users.phone, users.username
               {$from_sql}
               ORDER BY point_logs.id DESC
               LIMIT {$starting_position}, {$records_per_page}";
$row_result = mysqli_query($db, $query_rows);
$point_logs = [];
if ($row_result) {
    while ($row = mysqli_fetch_assoc($row_result)) {
        $point_logs[] = $row;
    }
}

$metric_row = mysqli_fetch_assoc(mysqli_query($db, "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(amount),0) AS amount_total,
    COALESCE(SUM(CASE WHEN type='plus' THEN amount ELSE 0 END),0) AS plus_amount,
    COALESCE(SUM(CASE WHEN type='minus' THEN amount ELSE 0 END),0) AS minus_amount,
    COALESCE(SUM(CASE WHEN type='hasil' THEN amount ELSE 0 END),0) AS hasil_amount,
    COALESCE(SUM(CASE WHEN type='komisi' THEN amount ELSE 0 END),0) AS komisi_amount,
    SUM(CASE WHEN type='plus' THEN 1 ELSE 0 END) AS plus_count,
    SUM(CASE WHEN type='minus' THEN 1 ELSE 0 END) AS minus_count,
    SUM(CASE WHEN type='hasil' THEN 1 ELSE 0 END) AS hasil_count,
    SUM(CASE WHEN type='komisi' THEN 1 ELSE 0 END) AS komisi_count,
    COUNT(DISTINCT user_id) AS user_total
    FROM point_logs")) ?: [];

$type_counts = [
    'plus' => (int)($metric_row['plus_count'] ?? 0),
    'minus' => (int)($metric_row['minus_count'] ?? 0),
    'hasil' => (int)($metric_row['hasil_count'] ?? 0),
    'komisi' => (int)($metric_row['komisi_count'] ?? 0),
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

function log_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function log_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function log_date_label(?string $date): string
{
    if (!$date) return '-';
    $tanggal = substr($date, 0, 10);
    $jam = substr($date, 11, 5);
    return format_date($tanggal, true, true) . ' ' . $jam;
}

function log_type_label(string $type): string
{
    return match ($type) {
        'plus' => 'Penambahan',
        'minus' => 'Pengurangan',
        'hasil' => 'Profit',
        'komisi' => 'Komisi',
        default => ucfirst($type),
    };
}

function log_type_class(string $type): string
{
    return match ($type) {
        'plus' => 'type-plus',
        'minus' => 'type-minus',
        'hasil' => 'type-hasil',
        'komisi' => 'type-komisi',
        default => 'type-neutral',
    };
}

$page_params = [];
if ($q_type_key !== '' && isset($allowed_types[$q_type_key])) $page_params['type'] = $q_type_key;
if ($q_row !== '') $page_params['row'] = $q_row;
if ($q_start_date !== '') $page_params['start_date'] = $q_start_date;
if ($q_end_date !== '') $page_params['end_date'] = $q_end_date;
if ($q_search !== '') $page_params['search'] = $q_search;
$make_page_url = function (int $page) use ($page_params): string {
    $params = $page_params;
    $params['page'] = $page;
    return admin_url('point_log/') . '?' . http_build_query($params);
};

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.log-bg{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 88% 12%,rgba(37,99,235,.25),transparent 34%),radial-gradient(circle at 13% 82%,rgba(124,58,237,.16),transparent 36%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%,100% 100%}.log-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.log-hero{position:relative;overflow:hidden;padding:24px;border-radius:32px;background:linear-gradient(135deg,#070914 0%,#101735 48%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.log-hero:before{content:"";position:absolute;inset:-1px;background:linear-gradient(126deg,transparent 0 50%,rgba(56,189,248,.12) 50% 64%,transparent 64%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 30%);pointer-events:none}.log-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:16px}.log-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.log-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.log-hero h1{margin:15px 0 0;color:#fff;font-size:40px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-vault{display:flex;align-items:center;gap:13px;min-width:270px;padding:15px;border-radius:25px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(18px)}.vault-icon{width:58px;height:58px;border-radius:21px;display:grid;place-items:center;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.36);color:#fff}.vault-icon svg{width:28px;height:28px}.hero-vault span{display:block;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.hero-vault b{display:block;margin-top:5px;color:#fff;font-size:24px;line-height:1;font-weight:950}.log-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:142px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:25px;line-height:1;font-weight:950}.type-lane{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:16px}.lane-card{position:relative;overflow:hidden;min-height:112px;padding:14px;border-radius:24px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);box-shadow:0 22px 62px rgba(0,0,0,.22)}.lane-card:after{content:"";position:absolute;right:-35px;bottom:-52px;width:120px;height:120px;border-radius:999px;background:radial-gradient(circle,rgba(56,189,248,.24),transparent 66%)}.lane-card span{position:relative;display:block;color:#9fb0cf;font-size:10px;font-weight:950;text-transform:uppercase}.lane-card b{position:relative;display:block;margin-top:10px;color:#fff;font-size:23px;font-weight:950}.lane-card small{position:relative;display:block;margin-top:4px;color:#7dd3fc;font-size:11px;font-weight:900}.log-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.type-tabs{display:flex;flex-wrap:wrap;gap:8px}.type-tabs a{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.type-tabs a:hover,.type-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.type-tabs i{min-width:22px;height:22px;padding:0 7px;border-radius:999px;display:grid;place-items:center;background:rgba(255,255,255,.08);font-style:normal;font-size:10px}.log-filter{display:grid;grid-template-columns:150px 180px 1fr 1fr 1.25fr auto;gap:10px;padding:16px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}.filter-submit svg{width:19px;height:19px}.log-table-wrap{padding:16px 18px 0;overflow:auto}.log-table{width:100%;min-width:1120px;border-collapse:separate;border-spacing:0 10px;color:#fff}.log-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.log-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.log-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.log-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.log-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.user-pill{height:40px;display:inline-flex;align-items:center;gap:9px;padding:0 12px;border-radius:15px;color:#fff!important;background:rgba(124,58,237,.16);border:1px solid rgba(167,139,250,.18);font-weight:900}.user-pill svg{width:18px;height:18px}.user-cell small,.date-cell small,.desc-cell small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.amount-stack b{display:block;font-size:15px;font-weight:950}.amount-stack.plus b,.amount-stack.hasil b,.amount-stack.komisi b{color:#86efac}.amount-stack.minus b{color:#fda4af}.amount-stack small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.type-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.type-plus{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.type-minus{background:rgba(244,63,94,.14);color:#fda4af;border:1px solid rgba(244,63,94,.22)}.type-hasil{background:rgba(56,189,248,.15);color:#bae6fd;border:1px solid rgba(56,189,248,.23)}.type-komisi{background:rgba(167,139,250,.16);color:#ddd6fe;border:1px solid rgba(167,139,250,.24)}.type-neutral{background:rgba(255,255,255,.1);color:#dbeafe;border:1px solid rgba(255,255,255,.14)}.desc-cell b{display:block;color:#fff;font-size:14px;font-weight:950;max-width:420px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.date-cell b{display:block;color:#fff;font-size:14px;font-weight:950}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-detail{background:rgba(14,165,233,.16)}.action-user{background:rgba(124,58,237,.18)}.empty-log{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-log b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.log-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.log-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.log-modal-box{width:520px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#071b33);border:1px solid rgba(125,211,252,.18);box-shadow:0 42px 120px rgba(0,0,0,.66),0 0 0 1px rgba(255,255,255,.06)}.log-modal-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.35)}.log-modal-icon svg{width:28px;height:28px}.log-modal-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.log-modal-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}.modal-grid div{padding:11px;border-radius:16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09)}.modal-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.modal-grid b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950;word-break:break-word}.modal-desc{margin-top:10px;padding:13px;border-radius:17px;background:rgba(4,8,20,.65);border:1px solid rgba(255,255,255,.09);color:#dbeafe;font-size:13px;font-weight:800;line-height:1.55;word-break:break-word}.modal-actions{display:grid;grid-template-columns:1fr;gap:10px;margin-top:16px}.modal-actions button{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950;background:rgba(255,255,255,.09)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.swal2-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-title{color:#fff!important;font-weight:950!important}.swal2-html-container{color:#a8b3cf!important;font-weight:750!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.log-shell{padding:0}.log-hero{border-radius:24px;padding:18px}.log-hero-inner{display:block}.log-hero h1{font-size:30px}.hero-vault{margin-top:16px;min-width:0}.log-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.type-lane{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.log-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.type-tabs{margin-top:13px}.log-table-wrap{padding:14px 14px 0}.log-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal-grid{grid-template-columns:1fr}}
@media(max-width:520px){.log-stats,.type-lane{grid-template-columns:1fr}.log-hero h1{font-size:28px}.type-tabs a{flex:1;justify-content:center}.log-modal-box{border-radius:24px}}
</style>

<div class="log-bg"></div>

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

<main class="log-shell">
    <section class="log-hero">
        <div class="log-hero-inner">
            <div>
                <span class="log-kicker"><i></i> Balance Ledger</span>
                <h1>Saldo Log</h1>
                <div class="hero-meta">
                    <span><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?> Catatan</span>
                    <span><?= number_format((int)($metric_row['user_total'] ?? 0), 0, ',', '.'); ?> Pengguna</span>
                    <span><?= number_format($type_counts['hasil'], 0, ',', '.'); ?> Profit</span>
                </div>
            </div>
            <div class="hero-vault">
                <div class="vault-icon">
                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/></svg>
                </div>
                <div>
                    <span>Total Nilai Log</span>
                    <b><?= log_rupiah($metric_row['amount_total'] ?? 0); ?></b>
                </div>
            </div>
        </div>
    </section>

    <section class="log-stats">
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span>Total Log</span>
            <strong><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l-4-4m4 4l4-4"/></svg></span>
            <span>Penambahan</span>
            <strong><?= log_rupiah($metric_row['plus_amount'] ?? 0); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-4 4m4-4l4 4"/></svg></span>
            <span>Pengurangan</span>
            <strong><?= log_rupiah($metric_row['minus_amount'] ?? 0); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18l6-6 4 4 6-10"/></svg></span>
            <span>Profit</span>
            <strong><?= log_rupiah($metric_row['hasil_amount'] ?? 0); ?></strong>
        </div>
    </section>

    <section class="type-lane">
        <?php foreach ($allowed_types as $key => $type_value): ?>
            <a class="lane-card" href="<?= admin_url('point_log/?type=' . $key); ?>">
                <span><?= log_type_label($type_value); ?></span>
                <b><?= number_format($type_counts[$type_value] ?? 0, 0, ',', '.'); ?></b>
                <small><?= log_rupiah($metric_row[$type_value . '_amount'] ?? 0); ?></small>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="log-board">
        <div class="board-head">
            <div class="board-title">
                <b>Ledger Saldo</b>
                <span>User, nominal, tipe, deskripsi</span>
            </div>
            <div class="type-tabs">
                <a href="<?= admin_url('point_log/'); ?>" class="<?= $q_type_key === '' || !isset($allowed_types[$q_type_key]) ? 'active' : ''; ?>">Semua <i><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('point_log/?type=plus'); ?>" class="<?= $q_type_key === 'plus' ? 'active' : ''; ?>">Tambah <i><?= number_format($type_counts['plus'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('point_log/?type=minus'); ?>" class="<?= $q_type_key === 'minus' ? 'active' : ''; ?>">Kurang <i><?= number_format($type_counts['minus'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('point_log/?type=hasil'); ?>" class="<?= $q_type_key === 'hasil' ? 'active' : ''; ?>">Profit <i><?= number_format($type_counts['hasil'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('point_log/?type=komisi'); ?>" class="<?= $q_type_key === 'komisi' ? 'active' : ''; ?>">Komisi <i><?= number_format($type_counts['komisi'], 0, ',', '.'); ?></i></a>
            </div>
        </div>

        <form method="get" class="log-filter">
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
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M7 12h10M10 17h4"/></svg>
                <select name="type" id="table-type" aria-label="Tipe">
                    <option value="" <?= $q_type === '' ? 'selected' : ''; ?>>Semua tipe</option>
                    <?php foreach ($allowed_types as $key => $type_value): ?>
                        <option value="<?= $key; ?>" <?= $q_type_key === $key ? 'selected' : ''; ?>><?= log_type_label($type_value); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7V3m8 4V3M4 11h16"/><rect x="4" y="5" width="16" height="16" rx="3"/></svg>
                <input type="date" name="start_date" id="table-start-date" value="<?= log_h($q_start_date); ?>">
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M8 7V3m8 4V3M4 11h16"/><rect x="4" y="5" width="16" height="16" rx="3"/></svg>
                <input type="date" name="end_date" id="table-end-date" value="<?= log_h($q_end_date); ?>">
            </div>
            <div class="filter-field">
                <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= log_h($q_search); ?>" placeholder="Cari nomor, nominal, deskripsi...">
            </div>
            <button class="filter-submit" type="submit" aria-label="Filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16l-6 7v5l-4 2v-7L4 5z"/></svg>
            </button>
        </form>

        <?php if (count($point_logs) === 0): ?>
            <div class="empty-log">
                <b>Data log belum tersedia.</b>
                Ubah filter atau cek transaksi saldo berikutnya.
            </div>
        <?php else: ?>
            <div class="log-table-wrap">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pengguna</th>
                            <th>Tipe</th>
                            <th>Nominal</th>
                            <th>Deskripsi</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($point_logs as $log): ?>
                            <?php
                            $phone = $log['phone'] ?: '-';
                            $username = $log['username'] ?: 'User #' . $log['user_id'];
                            $type_label = log_type_label($log['type']);
                            $type_class = log_type_class($log['type']);
                            $amount_prefix = in_array($log['type'], ['plus', 'hasil', 'komisi'], true) ? '+' : '-';
                            $amount_label = $amount_prefix . ' ' . log_rupiah($log['amount']);
                            $description = (string)$log['description'];
                            ?>
                            <tr>
                                <td><span class="log-id">#<?= log_h($log['id']); ?></span></td>
                                <td class="user-cell">
                                    <a href="javascript:;" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $log['user_id']); ?>');" class="user-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/></svg>
                                        <?= log_h($phone); ?>
                                    </a>
                                    <small><?= log_h($username); ?></small>
                                </td>
                                <td><span class="type-pill <?= $type_class; ?>"><?= log_h($type_label); ?></span></td>
                                <td class="amount-stack <?= log_h($log['type']); ?>">
                                    <b><?= log_h($amount_label); ?></b>
                                    <small><?= log_h($log['type']); ?></small>
                                </td>
                                <td class="desc-cell">
                                    <b><?= log_h($description); ?></b>
                                    <small><?= strlen($description) > 52 ? 'Klik detail untuk catatan penuh' : 'Catatan ledger'; ?></small>
                                </td>
                                <td class="date-cell">
                                    <b><?= log_date_label($log['created_at']); ?></b>
                                    <small><?= log_h(substr($log['created_at'], 0, 10)); ?></small>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <button type="button" class="action-btn action-detail" title="Detail log" onclick="openLogDetail(this)"
                                            data-id="<?= log_h($log['id']); ?>"
                                            data-phone="<?= log_h($phone); ?>"
                                            data-user="<?= log_h($username); ?>"
                                            data-type="<?= log_h($type_label); ?>"
                                            data-amount="<?= log_h($amount_label); ?>"
                                            data-date="<?= log_h(log_date_label($log['created_at'])); ?>"
                                            data-description="<?= log_h($description); ?>">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8h.01M11 12h1v5h1"/></svg>
                                        </button>
                                        <a href="javascript:;" class="action-btn action-user" title="Detail pengguna" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $log['user_id']); ?>');">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="log-pagination">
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

<div class="log-modal" id="log-detail-modal" aria-hidden="true">
    <div class="log-modal-box">
        <div class="log-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/></svg>
        </div>
        <h3>Detail Log Saldo</h3>
        <p>Ringkasan catatan saldo untuk audit admin.</p>
        <div class="modal-grid">
            <div><span>ID</span><b id="detail-id">-</b></div>
            <div><span>Pengguna</span><b id="detail-phone">-</b></div>
            <div><span>Nama</span><b id="detail-user">-</b></div>
            <div><span>Tipe</span><b id="detail-type">-</b></div>
            <div><span>Nominal</span><b id="detail-amount">-</b></div>
            <div><span>Tanggal</span><b id="detail-date">-</b></div>
        </div>
        <div class="modal-desc" id="detail-description">-</div>
        <div class="modal-actions">
            <button type="button" data-log-close>Tutup</button>
        </div>
    </div>
</div>

<script type="text/javascript">
    (function() {
        var detailModal = document.getElementById('log-detail-modal');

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

        window.openLogDetail = function(button) {
            fillText('detail-id', '#' + button.dataset.id);
            fillText('detail-phone', button.dataset.phone);
            fillText('detail-user', button.dataset.user);
            fillText('detail-type', button.dataset.type);
            fillText('detail-amount', button.dataset.amount);
            fillText('detail-date', button.dataset.date);
            fillText('detail-description', button.dataset.description);
            openModal(detailModal);
        };

        document.querySelectorAll('[data-log-close]').forEach(function(button) {
            button.addEventListener('click', function() {
                closeModal(detailModal);
            });
        });

        if (detailModal) {
            detailModal.addEventListener('click', function(event) {
                if (event.target === detailModal) closeModal(detailModal);
            });
        }
    })();

    document.addEventListener('DOMContentLoaded', function() {
        var logFilter = document.querySelector('.log-filter');
        var rowSelect = document.getElementById('table-row');
        var typeSelect = document.getElementById('table-type');
        if (rowSelect && logFilter) {
            rowSelect.addEventListener('change', function() {
                logFilter.submit();
            });
        }
        if (typeSelect && logFilter) {
            typeSelect.addEventListener('change', function() {
                logFilter.submit();
            });
        }
        window.addEventListener('keypress', function(event) {
            if ((event.which || event.keyCode) === 13 && event.target.tagName !== 'TEXTAREA') {
                event.preventDefault();
            }
        });
        if (logFilter) {
            logFilter.addEventListener('submit', function() {
                var submit = logFilter.querySelector('[type="submit"]');
                if (submit) submit.setAttribute('disabled', 'disabled');
            });
        }
    });
</script>

<?php
require __DIR__ . '/../../app/views/layouts/footer_admin.php';
?>
