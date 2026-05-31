<?php

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'topups';
$page_name = 'Data Top Up';

$q_status_raw = trim((string)($_GET['status'] ?? ''));
$q_status_key = strtolower(protect($q_status_raw));
$allowed_status = ['pending' => 'Pending', 'success' => 'Success', 'expired' => 'Expired', 'failed' => 'Failed'];
$q_status = $allowed_status[$q_status_key] ?? '';
$q_row = protect((string)($_GET['row'] ?? ''));
$q_start_date = protect((string)($_GET['start_date'] ?? ''));
$q_end_date = protect((string)($_GET['end_date'] ?? ''));
$q_search = protect((string)($_GET['search'] ?? ''));
$q_view = strtolower(protect((string)($_GET['view'] ?? '')));
$is_top_deposit = $q_view === 'top_deposit';

// Mode Top Deposit otomatis menampilkan deposit sukses agar totalnya benar-benar saldo yang masuk.
if ($is_top_deposit && $q_status === '') {
    $q_status_key = 'success';
    $q_status = 'Success';
}
$records_per_page = in_array($q_row, ['10', '25', '50', '100'], true) ? (int)$q_row : 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE topups.id <> ''";
if ($q_status !== '') {
    $where .= " AND topups.status = '" . $db->real_escape_string($q_status) . "'";
}
if ($q_start_date !== '' && $q_end_date !== '') {
    $where .= " AND DATE(topups.created_at) BETWEEN '" . $db->real_escape_string($q_start_date) . "' AND '" . $db->real_escape_string($q_end_date) . "'";
} elseif ($q_start_date !== '') {
    $where .= " AND DATE(topups.created_at) = '" . $db->real_escape_string($q_start_date) . "'";
} elseif ($q_end_date !== '') {
    $where .= " AND DATE(topups.created_at) = '" . $db->real_escape_string($q_end_date) . "'";
}
if ($q_search !== '') {
    $safe_search = $db->real_escape_string($q_search);
    $where .= " AND (
        topups.id LIKE '%{$safe_search}%'
        OR topups.trxtopup LIKE '%{$safe_search}%'
        OR topups.payment_ref LIKE '%{$safe_search}%'
        OR topups.provider_ref LIKE '%{$safe_search}%'
        OR topups.method LIKE '%{$safe_search}%'
        OR users.phone LIKE '%{$safe_search}%'
    )";
}

$from_sql = "FROM topups INNER JOIN users ON topups.user_id = users.id {$where}";

if ($is_top_deposit) {
    $count_sql = "SELECT COUNT(*) AS total FROM (
        SELECT topups.user_id
        {$from_sql}
        GROUP BY topups.user_id
    ) AS grouped_topups";
} else {
    $count_sql = "SELECT COUNT(*) AS total, COALESCE(SUM(topups.amount),0) AS invoice_total, COALESCE(SUM(topups.post_amount),0) AS credit_total {$from_sql}";
}
$count_row = mysqli_fetch_assoc(mysqli_query($db, $count_sql)) ?: ['total' => 0, 'invoice_total' => 0, 'credit_total' => 0];
$total_no_of_records = (int)$count_row['total'];
$total_no_of_pages = max(1, (int)ceil($total_no_of_records / $records_per_page));
$current_page = min($current_page, $total_no_of_pages);
$starting_position = ($current_page - 1) * $records_per_page;

if ($is_top_deposit) {
    $query_rows = "SELECT
                    users.id AS user_id,
                    users.phone,
                    COUNT(topups.id) AS total_transaksi,
                    COALESCE(SUM(topups.amount),0) AS invoice_total,
                    COALESCE(SUM(topups.post_amount),0) AS deposit_total,
                    MIN(topups.created_at) AS first_deposit,
                    MAX(topups.created_at) AS last_deposit
                   {$from_sql}
                   GROUP BY users.id, users.phone
                   ORDER BY deposit_total DESC, total_transaksi DESC
                   LIMIT {$starting_position}, {$records_per_page}";
} else {
    $query_rows = "SELECT topups.*, users.phone
                   {$from_sql}
                   ORDER BY topups.id DESC
                   LIMIT {$starting_position}, {$records_per_page}";
}
$row_result = mysqli_query($db, $query_rows);
$topups = [];
if ($row_result) {
    while ($row = mysqli_fetch_assoc($row_result)) {
        $topups[] = $row;
    }
}

$metric_row = mysqli_fetch_assoc(mysqli_query($db, "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(amount),0) AS invoice_total,
    COALESCE(SUM(CASE WHEN status='Success' THEN post_amount ELSE 0 END),0) AS success_total,
    SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) AS pending_total,
    SUM(CASE WHEN status='Success' THEN 1 ELSE 0 END) AS success_count,
    SUM(CASE WHEN status='Expired' THEN 1 ELSE 0 END) AS expired_count,
    SUM(CASE WHEN status='Failed' THEN 1 ELSE 0 END) AS failed_count
    FROM topups")) ?: [];

$status_counts = [
    'Pending' => (int)($metric_row['pending_total'] ?? 0),
    'Success' => (int)($metric_row['success_count'] ?? 0),
    'Expired' => (int)($metric_row['expired_count'] ?? 0),
    'Failed' => (int)($metric_row['failed_count'] ?? 0),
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

function topup_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function topup_date_label(?string $date): string
{
    if (!$date) return '-';
    $tanggal = substr($date, 0, 10);
    $jam = substr($date, 11, 5);
    return format_date($tanggal, true, true) . ' ' . $jam;
}

function topup_status_class(string $status): string
{
    return match ($status) {
        'Success' => 'status-success',
        'Expired' => 'status-expired',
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
if ($is_top_deposit) $page_params['view'] = 'top_deposit';
$make_page_url = function (int $page) use ($page_params): string {
    $params = $page_params;
    $params['page'] = $page;
    return admin_url('topup/') . '?' . http_build_query($params);
};

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.topup-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 90% 10%,rgba(37,99,235,.24),transparent 34%),radial-gradient(circle at 8% 88%,rgba(14,165,233,.15),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}.topup-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.topup-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 44%,#071d35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}.topup-hero:before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.12) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}.topup-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.topup-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.topup-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.topup-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-live{display:flex;align-items:center;gap:12px;min-width:230px;padding:15px;border-radius:24px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.hero-live-icon{width:52px;height:52px;border-radius:19px;display:grid;place-items:center;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 36px rgba(37,99,235,.34);color:#fff}.hero-live-icon svg{width:24px;height:24px}.hero-live span{display:block;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.hero-live b{display:block;margin-top:5px;color:#fff;font-size:20px;font-weight:950}.topup-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.topup-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.status-tabs{display:flex;flex-wrap:wrap;gap:8px}.status-tabs a{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.status-tabs a:hover,.status-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.status-tabs i{min-width:22px;height:22px;padding:0 7px;border-radius:999px;display:grid;place-items:center;background:rgba(255,255,255,.08);font-style:normal;font-size:10px}.topup-filter{display:grid;grid-template-columns:150px 180px 1fr 1fr 1.25fr auto;gap:10px;padding:16px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}.filter-submit svg{width:19px;height:19px}.topup-table-wrap{padding:16px 18px 0;overflow:auto}.topup-table{width:100%;min-width:1140px;border-collapse:separate;border-spacing:0 10px;color:#fff}.topup-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.topup-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.topup-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.topup-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.trx-pill{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.trx-cell b,.gateway-cell b{display:block;color:#fff;font-size:14px;font-weight:950}.trx-cell small,.date-cell small,.gateway-cell small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.user-pill{height:38px;display:inline-flex;align-items:center;gap:8px;padding:0 11px;border-radius:14px;color:#fff!important;background:rgba(124,58,237,.16);border:1px solid rgba(167,139,250,.18);font-weight:900}.user-pill svg{width:17px;height:17px}.money-stack b{display:block;color:#e0f2fe;font-size:14px;font-weight:950}.money-stack span{display:block;color:#86efac;font-size:11px;font-weight:850;margin-top:4px}.status-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.status-success{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.status-pending{background:rgba(245,158,11,.15);color:#fde68a;border:1px solid rgba(245,158,11,.23)}.status-expired,.status-failed{background:rgba(244,63,94,.14);color:#fda4af;border:1px solid rgba(244,63,94,.22)}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-status{background:rgba(14,165,233,.16)}.action-user{background:rgba(124,58,237,.18)}.action-delete{background:rgba(244,63,94,.16)}.action-muted{opacity:.42;cursor:not-allowed}.empty-topup{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-topup b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.topup-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.topup-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.topup-modal-box{width:430px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#071b33);border:1px solid rgba(125,211,252,.18);box-shadow:0 42px 120px rgba(0,0,0,.66),0 0 0 1px rgba(255,255,255,.06)}.topup-modal-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.35)}.topup-modal-icon svg{width:28px;height:28px}.topup-modal-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.topup-modal-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.modal-invoice{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}.modal-invoice div{padding:11px;border-radius:16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09)}.modal-invoice span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.modal-invoice b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950;word-break:break-word}.modal-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.modal-actions button,.modal-actions a{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950}.modal-cancel{background:rgba(255,255,255,.09)}.modal-blue{background:linear-gradient(135deg,#38bdf8,#2563eb)}.modal-red{background:linear-gradient(135deg,#fb7185,#e11d48)}.status-choice{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.status-choice button{height:50px;border:0;border-radius:16px;color:#fff;font-weight:950}.choice-success{background:linear-gradient(135deg,#22c55e,#06b6d4)}.choice-expired{background:linear-gradient(135deg,#fb7185,#e11d48)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.swal2-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-title{color:#fff!important;font-weight:950!important}.swal2-html-container{color:#a8b3cf!important;font-weight:750!important}.swal2-confirm{border-radius:15px!important;background:linear-gradient(135deg,#38bdf8,#2563eb)!important;box-shadow:0 16px 34px rgba(37,99,235,.34)!important}.swal2-cancel{border-radius:15px!important;background:rgba(255,255,255,.1)!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.topup-shell{padding:0}.topup-hero{border-radius:24px;padding:18px}.topup-hero-inner{display:block}.topup-hero h1{font-size:30px}.hero-live{margin-top:16px;min-width:0}.topup-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.topup-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.status-tabs{margin-top:13px}.topup-table-wrap{padding:14px 14px 0}.topup-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal-invoice,.modal-actions,.status-choice{grid-template-columns:1fr}}
@media(max-width:520px){.topup-stats{grid-template-columns:1fr}.topup-hero h1{font-size:28px}.status-tabs a{flex:1;justify-content:center}.topup-modal-box{border-radius:24px}}
</style>

<div class="topup-bg-grid"></div>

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

<main class="topup-shell">
    <div id="body-result"></div>

    <section class="topup-hero">
        <div class="topup-hero-inner">
            <div>
                <span class="topup-kicker"><i></i> Gateway Ledger</span>
                <h1>Top Up Control</h1>
                <div class="hero-meta">
                    <span><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?> Invoice</span>
                    <span><?= number_format($status_counts['Pending'], 0, ',', '.'); ?> Pending</span>
                    <span><?= number_format($status_counts['Expired'], 0, ',', '.'); ?> Expired</span>
                </div>
            </div>
            <div class="hero-live">
                <div class="hero-live-icon">
                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16v10H4z"/><path stroke-linecap="round" d="M7 11h5M7 15h10"/></svg>
                </div>
                <div>
                    <span>Saldo Masuk</span>
                    <b><?= topup_rupiah($metric_row['success_total'] ?? 0); ?></b>
                </div>
            </div>
        </div>
    </section>

    <section class="topup-stats">
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span>Total Invoice</span>
            <strong><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg></span>
            <span>Nilai Invoice</span>
            <strong><?= topup_rupiah($metric_row['invoice_total'] ?? 0); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span>
            <span>Berhasil</span>
            <strong><?= number_format($status_counts['Success'], 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg></span>
            <span>Menunggu</span>
            <strong><?= number_format($status_counts['Pending'], 0, ',', '.'); ?></strong>
        </div>
    </section>

    <section class="topup-board">
        <div class="board-head">
            <div class="board-title">
                <b><?= $is_top_deposit ? 'Top Deposit Terbanyak' : 'Riwayat Top Up'; ?></b>
                <span><?= $is_top_deposit ? 'Urutan nomor berdasarkan total deposit' : 'Invoice, user, gateway, nominal'; ?></span>
            </div>
            <div class="status-tabs">
                <a href="<?= admin_url('topup/'); ?>" class="<?= $q_status_key === '' || !isset($allowed_status[$q_status_key]) ? 'active' : ''; ?>">Semua <i><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('topup/?status=pending'); ?>" class="<?= $q_status_key === 'pending' ? 'active' : ''; ?>">Pending <i><?= number_format($status_counts['Pending'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('topup/?status=success'); ?>" class="<?= $q_status_key === 'success' ? 'active' : ''; ?>">Success <i><?= number_format($status_counts['Success'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('topup/?status=expired'); ?>" class="<?= $q_status_key === 'expired' ? 'active' : ''; ?>">Expired <i><?= number_format($status_counts['Expired'], 0, ',', '.'); ?></i></a>
                <a href="<?= admin_url('topup/?view=top_deposit&status=success'); ?>" class="<?= $is_top_deposit ? 'active' : ''; ?>">Top Deposit <i>TOP</i></a>
            </div>
        </div>

        <form method="get" class="topup-filter">
            <?php if ($is_top_deposit): ?>
                <input type="hidden" name="view" value="top_deposit">
            <?php endif; ?>
            <label class="filter-field" aria-label="Jumlah baris">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                <select name="row" id="table-row">
                    <?php foreach (['10', '25', '50', '100'] as $row_option): ?>
                        <option value="<?= $row_option; ?>" <?= $records_per_page === (int)$row_option ? 'selected' : ''; ?>><?= $row_option; ?> baris</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field" aria-label="Filter status">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 6h14l-5 6v5l-4 2v-7L5 6z"/></svg>
                <select name="status" id="table-status">
                    <option value="">Semua status</option>
                    <?php foreach ($allowed_status as $key => $label): ?>
                        <option value="<?= $key; ?>" <?= $q_status_key === $key ? 'selected' : ''; ?>><?= $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field" aria-label="Tanggal mulai">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="start_date" id="table-start-date" value="<?= htmlspecialchars($q_start_date); ?>">
            </label>
            <label class="filter-field" aria-label="Tanggal akhir">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="end_date" id="table-end-date" value="<?= htmlspecialchars($q_end_date); ?>">
            </label>
            <label class="filter-field" aria-label="Cari invoice">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= htmlspecialchars($q_search); ?>" placeholder="Cari ID, trx, nomor...">
            </label>
            <button type="submit" class="filter-submit" aria-label="Filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
            </button>
        </form>

        <?php if (count($topups) > 0): ?>
            <div class="topup-table-wrap">
                <table class="topup-table">
                    <thead>
                        <?php if ($is_top_deposit): ?>
                            <tr>
                                <th>Rank</th>
                                <th>Nomor</th>
                                <th>Total Deposit</th>
                                <th>Total Invoice</th>
                                <th>Jumlah Transaksi</th>
                                <th>Deposit Terakhir</th>
                                <th>Aksi</th>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <th>ID</th>
                                <th>Dibuat</th>
                                <th>Pengguna</th>
                                <th>Gateway</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                    <?php foreach ($topups as $index => $tu): ?>
                        <?php if ($is_top_deposit): ?>
                            <?php $rank = $starting_position + $index + 1; ?>
                            <tr>
                                <td><span class="trx-pill">#<?= number_format($rank, 0, ',', '.'); ?></span></td>
                                <td>
                                    <a href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $tu['user_id']); ?>');" class="user-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/></svg>
                                        <?= htmlspecialchars($tu['phone']); ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="money-stack">
                                        <b><?= topup_rupiah($tu['deposit_total']); ?></b>
                                        <span>Saldo masuk sukses</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="money-stack">
                                        <b><?= topup_rupiah($tu['invoice_total']); ?></b>
                                        <span>Nilai invoice</span>
                                    </div>
                                </td>
                                <td><span class="status-pill status-success"><?= number_format((int)$tu['total_transaksi'], 0, ',', '.'); ?>x Deposit</span></td>
                                <td class="date-cell">
                                    <b><?= topup_date_label($tu['last_deposit'] ?? null); ?></b>
                                    <small>Pertama: <?= topup_date_label($tu['first_deposit'] ?? null); ?></small>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <a class="action-btn action-user" title="Detail User" href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $tu['user_id']); ?>');">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        </a>
                                        <a class="action-btn action-status" title="Lihat Transaksi" href="<?= admin_url('topup/?status=success&search=' . urlencode($tu['phone'])); ?>">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $status = (string)($tu['status'] ?? 'Pending');
                            $trx = $tu['trxtopup'] ?: ('TOP-' . $tu['id']);
                            $provider = trim((string)($tu['provider'] ?? ''));
                            $method = trim((string)($tu['method'] ?? ''));
                            $ref = trim((string)($tu['payment_ref'] ?: ($tu['provider_ref'] ?: $trx)));
                            $status_payload = [
                                'id' => (int)$tu['id'],
                                'phone' => (string)$tu['phone'],
                                'amount' => topup_rupiah($tu['amount']),
                                'credit' => topup_rupiah($tu['post_amount']),
                                'status' => $status,
                                'pendingUrl' => admin_url('topup/status?id=' . $tu['id'] . '&status=pending'),
                                'successUrl' => admin_url('topup/status?id=' . $tu['id'] . '&status=success'),
                                'expiredUrl' => admin_url('topup/status?id=' . $tu['id'] . '&status=expired'),
                                'failedUrl' => admin_url('topup/status?id=' . $tu['id'] . '&status=failed'),
                            ];
                            $delete_payload = [
                                'id' => (int)$tu['id'],
                                'phone' => (string)$tu['phone'],
                                'amount' => topup_rupiah($tu['amount']),
                                'status' => $status,
                                'canDelete' => $status === 'Expired',
                                'url' => admin_url('topup/delete?id=' . $tu['id']),
                            ];
                            ?>
                            <tr>
                                <td><span class="trx-pill">#<?= (int)$tu['id']; ?></span></td>
                                <td class="date-cell">
                                    <b><?= topup_date_label($tu['created_at'] ?? null); ?></b>
                                    <small><?= htmlspecialchars($trx); ?></small>
                                </td>
                                <td>
                                    <a href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $tu['user_id']); ?>');" class="user-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/></svg>
                                        <?= htmlspecialchars($tu['phone']); ?>
                                    </a>
                                </td>
                                <td class="gateway-cell">
                                    <b><?= htmlspecialchars($method ?: 'QRIS'); ?></b>
                                    <small><?= htmlspecialchars(($provider ? $provider . ' / ' : '') . $ref); ?></small>
                                </td>
                                <td>
                                    <div class="money-stack">
                                        <b><?= topup_rupiah($tu['amount']); ?></b>
                                        <span>Masuk: <?= topup_rupiah($tu['post_amount']); ?></span>
                                    </div>
                                </td>
                                <td><span class="status-pill <?= topup_status_class($status); ?>"><?= htmlspecialchars($status); ?></span></td>
                                <td>
                                    <div class="action-row">
                                        <button type="button" class="action-btn action-status" title="Ubah Status" onclick='bukaTopupStatus(<?= json_encode($status_payload, JSON_HEX_QUOT | JSON_HEX_APOS); ?>)'>
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
                                        </button>
                                        <a class="action-btn action-user" title="Detail User" href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $tu['user_id']); ?>');">
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        </a>
                                        <button type="button" class="action-btn action-delete" title="Hapus" onclick='bukaTopupDelete(<?= json_encode($delete_payload, JSON_HEX_QUOT | JSON_HEX_APOS); ?>)'>
                                            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-topup"><b>Data kosong</b>Belum ada invoice pada filter ini.</div>
        <?php endif; ?>

        <div class="topup-pagination">
            <span class="total-chip"><?= $is_top_deposit ? 'Total nomor' : 'Total'; ?>: <?= number_format($total_no_of_records, 0, ',', '.'); ?> data</span>
            <?php if ($total_no_of_pages > 1): ?>
                <div class="page-links">
                    <?php if ($current_page > 1): ?>
                        <a href="<?= $make_page_url(1); ?>">First</a>
                        <a href="<?= $make_page_url($current_page - 1); ?>">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_no_of_pages, $current_page + 2); $i++): ?>
                        <?= $i === $current_page ? '<span class="active">' . $i . '</span>' : '<a href="' . $make_page_url($i) . '">' . $i . '</a>'; ?>
                    <?php endfor; ?>
                    <?php if ($current_page < $total_no_of_pages): ?>
                        <a href="<?= $make_page_url($current_page + 1); ?>">&raquo;</a>
                        <a href="<?= $make_page_url($total_no_of_pages); ?>">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<style>
.choice-pending{background:linear-gradient(135deg,#f59e0b,#f97316)}
.choice-failed{background:linear-gradient(135deg,#fb7185,#e11d48)}
</style>

<div class="topup-modal" id="topup-status-modal">
    <div class="topup-modal-box">
        <div class="topup-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
        </div>
        <h3>Ubah Status Invoice</h3>
        <p id="status-desc">Pilih status baru untuk invoice ini.</p>
        <div class="modal-invoice">
            <div><span>ID</span><b id="status-id">-</b></div>
            <div><span>User</span><b id="status-phone">-</b></div>
            <div><span>Invoice</span><b id="status-amount">-</b></div>
            <div><span>Masuk Saldo</span><b id="status-credit">-</b></div>
        </div>
        <div class="status-choice">
            <button type="button" class="choice-pending" onclick="kirimTopupStatus('pending')">Pending</button>
            <button type="button" class="choice-success" onclick="kirimTopupStatus('success')">Success</button>
            <button type="button" class="choice-expired" onclick="kirimTopupStatus('expired')">Expired</button>
            <button type="button" class="choice-failed" onclick="kirimTopupStatus('failed')">Gagal</button>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" onclick="tutupTopupStatus()">Batal</button>
            <button type="button" class="modal-blue" onclick="tutupTopupStatus()">Tutup</button>
        </div>
    </div>
</div>

<div class="topup-modal" id="topup-delete-modal">
    <div class="topup-modal-box">
        <div class="topup-modal-icon" style="background:linear-gradient(135deg,#fb7185,#e11d48)">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
        </div>
        <h3>Hapus Invoice?</h3>
        <p id="delete-desc">Invoice expired dapat dihapus dari daftar.</p>
        <div class="modal-invoice">
            <div><span>ID</span><b id="delete-id">-</b></div>
            <div><span>User</span><b id="delete-phone">-</b></div>
            <div><span>Nominal</span><b id="delete-amount">-</b></div>
            <div><span>Status</span><b id="delete-status">-</b></div>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" onclick="tutupTopupDelete()">Batal</button>
            <button type="button" id="delete-confirm" class="modal-red" onclick="kirimTopupDelete()">Hapus</button>
        </div>
    </div>
</div>

<script type="text/javascript">
var topupStatusData = {};
var topupDeleteData = {};
function bukaTopupStatus(data){
    topupStatusData = data || {};
    document.getElementById('status-id').textContent = '#' + (topupStatusData.id || '-');
    document.getElementById('status-phone').textContent = topupStatusData.phone || '-';
    document.getElementById('status-amount').textContent = topupStatusData.amount || '-';
    document.getElementById('status-credit').textContent = topupStatusData.credit || '-';
    document.getElementById('status-desc').textContent = 'Status saat ini: ' + (topupStatusData.status || '-') + '. Pilih status baru: Pending, Success, Expired, atau Gagal.';
    document.getElementById('topup-status-modal').style.display = 'flex';
}
function tutupTopupStatus(){document.getElementById('topup-status-modal').style.display='none'}
function kirimTopupStatus(type){
    var urls = {
        pending: topupStatusData.pendingUrl,
        success: topupStatusData.successUrl,
        expired: topupStatusData.expiredUrl,
        failed: topupStatusData.failedUrl
    };
    var url = urls[type];
    if(!url) return;
    tutupTopupStatus();
    get_data(url);
}
function bukaTopupDelete(data){
    topupDeleteData = data || {};
    document.getElementById('delete-id').textContent = '#' + (topupDeleteData.id || '-');
    document.getElementById('delete-phone').textContent = topupDeleteData.phone || '-';
    document.getElementById('delete-amount').textContent = topupDeleteData.amount || '-';
    document.getElementById('delete-status').textContent = topupDeleteData.status || '-';
    document.getElementById('delete-desc').textContent = topupDeleteData.canDelete
        ? 'Invoice expired ini akan dihapus permanen dari daftar top up.'
        : 'Invoice hanya bisa dihapus jika statusnya sudah Expired.';
    var btn = document.getElementById('delete-confirm');
    btn.disabled = !topupDeleteData.canDelete;
    btn.style.opacity = topupDeleteData.canDelete ? '1' : '.42';
    btn.style.cursor = topupDeleteData.canDelete ? 'pointer' : 'not-allowed';
    document.getElementById('topup-delete-modal').style.display = 'flex';
}
function tutupTopupDelete(){document.getElementById('topup-delete-modal').style.display='none'}
function kirimTopupDelete(){
    if(!topupDeleteData.canDelete || !topupDeleteData.url) return;
    tutupTopupDelete();
    get_data(topupDeleteData.url);
}
['topup-status-modal','topup-delete-modal'].forEach(function(id){
    var el = document.getElementById(id);
    if(el){el.addEventListener('click', function(e){if(e.target === this){this.style.display='none'}})}
});
$(function(){
    $('#table-row').on('change', function(){
        var params = new URLSearchParams();
        <?php if ($is_top_deposit): ?>params.set('view', 'top_deposit');<?php endif; ?>
        var status = $('#table-status').val();
        if(status) params.set('status', status);
        params.set('row', $('#table-row').val());
        if($('#table-start-date').val()) params.set('start_date', $('#table-start-date').val());
        if($('#table-end-date').val()) params.set('end_date', $('#table-end-date').val());
        if($('#table-search').val()) params.set('search', $('#table-search').val());
        window.location = "<?= admin_url('topup/'); ?>?" + params.toString();
    });
    $('form').on('submit', function(){$(this).find('[type="submit"]').prop('disabled', true)});
});
$(window).keypress(function(event){
    if(event.which == '13' && !$(event.target).is('textarea')) event.preventDefault();
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
