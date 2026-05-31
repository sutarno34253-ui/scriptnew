<?php

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'refferals';
$page_name = 'Referral';

$q_row = protect((string)($_GET['row'] ?? ''));
$q_start_date = protect((string)($_GET['start_date'] ?? ''));
$q_end_date = protect((string)($_GET['end_date'] ?? ''));
$q_search = protect((string)($_GET['search'] ?? ''));
$q_level_key = strtolower(protect((string)($_GET['level'] ?? '')));
$allowed_levels = ['level1' => 'Level 1', 'level2' => 'Level 2', 'level3' => 'Level 3'];

$aksi = trim((string)($_POST['action'] ?? ''));
if ($aksi === 'add_manual' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = (int)($_POST['user_id'] ?? 0);
    $from_id = (int)($_POST['from_id'] ?? 0);
    $manual_level_key = strtolower(protect((string)($_POST['level'] ?? 'level1')));
    $manual_level = $allowed_levels[$manual_level_key] ?? '';
    $amount = (int)preg_replace('/[^0-9]/', '', (string)($_POST['amount'] ?? '0'));
    $from_identity = preg_replace('/[^0-9]/', '', (string)($_POST['from_identity'] ?? ''));
    $note_map = [
        'level1' => 'Bonus referral L1 manual',
        'level2' => 'Bonus referral L2 manual',
        'level3' => 'Bonus referral L3 manual',
    ];
    $note = $note_map[$manual_level_key] ?? 'Bonus referral manual';
    $credit_point = isset($_POST['credit_point']) && (string)$_POST['credit_point'] === '1';

    if ($from_id <= 0 && $from_identity !== '') {
        $safe_identity = $db->real_escape_string($from_identity);
        $source_lookup = mysqli_fetch_assoc(mysqli_query($db, "SELECT id FROM users WHERE phone='{$safe_identity}' OR id='{$safe_identity}' LIMIT 1"));
        $from_id = (int)($source_lookup['id'] ?? 0);
    }

    if ($receiver_id <= 0 || $from_id <= 0 || $receiver_id === $from_id || $manual_level === '' || $amount <= 0) {
        $_SESSION['result'] = ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Data referral manual belum lengkap atau tidak valid.'];
    } else {
        $receiver = mysqli_fetch_assoc(mysqli_query($db, "SELECT id, phone FROM users WHERE id='{$receiver_id}' LIMIT 1"));
        $downline = mysqli_fetch_assoc(mysqli_query($db, "SELECT id, phone FROM users WHERE id='{$from_id}' LIMIT 1"));

        if (!$receiver || !$downline) {
            $_SESSION['result'] = ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Pengguna penerima atau downline tidak ditemukan.'];
        } else {
            $safe_note = $db->real_escape_string($note);
            $safe_level = $db->real_escape_string($manual_level);

            try {
                $db->begin_transaction();

                $insert_ref = $db->query("INSERT INTO refferals (user_id, from_id, level, amount, keterangan, created_at)
                    VALUES ('{$receiver_id}', '{$from_id}', '{$safe_level}', '{$amount}', '{$safe_note}', NOW())");
                if (!$insert_ref) {
                    throw new Exception($db->error);
                }

                $ref_id = (int)$db->insert_id;
                if ($credit_point) {
                    $update_point = $db->query("UPDATE users SET point = point + {$amount} WHERE id='{$receiver_id}'");
                    if (!$update_point) {
                        throw new Exception($db->error);
                    }

                    $point_desc = $db->real_escape_string($note . ' #' . $ref_id);
                    $insert_log = $db->query("INSERT INTO point_logs (user_id, type, amount, description, created_at)
                        VALUES ('{$receiver_id}', 'plus', '{$amount}', '{$point_desc}', NOW())");
                    if (!$insert_log) {
                        throw new Exception($db->error);
                    }
                }

                $db->commit();
                $_SESSION['result'] = ['response' => 'success', 'title' => 'Berhasil!', 'msg' => 'Referral manual berhasil ditambahkan.'];
            } catch (Throwable $e) {
                $db->rollback();
                $_SESSION['result'] = ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Referral manual gagal disimpan.'];
            }
        }
    }

    header('Location: ' . admin_url('refferal/'));
    exit;
}

$q_level = $allowed_levels[$q_level_key] ?? '';
$records_per_page = in_array($q_row, ['10', '25', '50', '100'], true) ? (int)$q_row : 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE a.id <> ''";
if ($q_level !== '') {
    $where .= " AND a.level = '" . $db->real_escape_string($q_level) . "'";
}
if ($q_start_date !== '' && $q_end_date !== '') {
    $where .= " AND DATE(a.created_at) BETWEEN '" . $db->real_escape_string($q_start_date) . "' AND '" . $db->real_escape_string($q_end_date) . "'";
} elseif ($q_start_date !== '') {
    $where .= " AND DATE(a.created_at) = '" . $db->real_escape_string($q_start_date) . "'";
} elseif ($q_end_date !== '') {
    $where .= " AND DATE(a.created_at) = '" . $db->real_escape_string($q_end_date) . "'";
}
if ($q_search !== '') {
    $safe_search = $db->real_escape_string($q_search);
    $where .= " AND (
        a.id LIKE '%{$safe_search}%'
        OR a.level LIKE '%{$safe_search}%'
        OR a.amount LIKE '%{$safe_search}%'
        OR a.keterangan LIKE '%{$safe_search}%'
        OR b.phone LIKE '%{$safe_search}%'
        OR c.phone LIKE '%{$safe_search}%'
        OR b.username LIKE '%{$safe_search}%'
        OR c.username LIKE '%{$safe_search}%'
    )";
}

$from_sql = "FROM refferals AS a
             INNER JOIN users AS b ON a.user_id = b.id
             INNER JOIN users AS c ON a.from_id = c.id
             {$where}";
$count_sql = "SELECT COUNT(*) AS total, COALESCE(SUM(a.amount),0) AS amount_total {$from_sql}";
$count_row = mysqli_fetch_assoc(mysqli_query($db, $count_sql)) ?: ['total' => 0, 'amount_total' => 0];
$total_no_of_records = (int)$count_row['total'];
$total_no_of_pages = max(1, (int)ceil($total_no_of_records / $records_per_page));
$current_page = min($current_page, $total_no_of_pages);
$starting_position = ($current_page - 1) * $records_per_page;

$query_rows = "SELECT a.*, b.phone AS phone, b.username AS username, c.phone AS from_user, c.username AS from_username
               {$from_sql}
               ORDER BY a.id DESC
               LIMIT {$starting_position}, {$records_per_page}";
$row_result = mysqli_query($db, $query_rows);
$referrals = [];
if ($row_result) {
    while ($row = mysqli_fetch_assoc($row_result)) {
        $referrals[] = $row;
    }
}

$metric_row = mysqli_fetch_assoc(mysqli_query($db, "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(amount),0) AS amount_total,
    COALESCE(SUM(CASE WHEN level='Level 1' THEN amount ELSE 0 END),0) AS level1_amount,
    COALESCE(SUM(CASE WHEN level='Level 2' THEN amount ELSE 0 END),0) AS level2_amount,
    COALESCE(SUM(CASE WHEN level='Level 3' THEN amount ELSE 0 END),0) AS level3_amount,
    SUM(CASE WHEN level='Level 1' THEN 1 ELSE 0 END) AS level1_count,
    SUM(CASE WHEN level='Level 2' THEN 1 ELSE 0 END) AS level2_count,
    SUM(CASE WHEN level='Level 3' THEN 1 ELSE 0 END) AS level3_count,
    COUNT(DISTINCT user_id) AS receiver_total,
    COUNT(DISTINCT from_id) AS downline_total
    FROM refferals")) ?: [];

$level_counts = [
    'Level 1' => (int)($metric_row['level1_count'] ?? 0),
    'Level 2' => (int)($metric_row['level2_count'] ?? 0),
    'Level 3' => (int)($metric_row['level3_count'] ?? 0),
];

$level_amounts = [
    'Level 1' => (float)($metric_row['level1_amount'] ?? 0),
    'Level 2' => (float)($metric_row['level2_amount'] ?? 0),
    'Level 3' => (float)($metric_row['level3_amount'] ?? 0),
];

$manual_users = [];
$manual_user_result = mysqli_query($db, "SELECT id, phone, username, uplink_level, point FROM users ORDER BY id DESC");
if ($manual_user_result) {
    while ($manual_user = mysqli_fetch_assoc($manual_user_result)) {
        $manual_users[] = $manual_user;
    }
}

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

function referral_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function referral_date_label(?string $date): string
{
    if (!$date) return '-';
    $tanggal = substr($date, 0, 10);
    $jam = substr($date, 11, 5);
    return format_date($tanggal, true, true) . ' ' . $jam;
}

function referral_level_class(string $level): string
{
    return match ($level) {
        'Level 2' => 'level-two',
        'Level 3' => 'level-three',
        default => 'level-one',
    };
}

$page_params = [];
if ($q_level_key !== '' && isset($allowed_levels[$q_level_key])) $page_params['level'] = $q_level_key;
if ($q_row !== '') $page_params['row'] = $q_row;
if ($q_start_date !== '') $page_params['start_date'] = $q_start_date;
if ($q_end_date !== '') $page_params['end_date'] = $q_end_date;
if ($q_search !== '') $page_params['search'] = $q_search;
$make_page_url = function (int $page) use ($page_params): string {
    $params = $page_params;
    $params['page'] = $page;
    return admin_url('refferal/') . '?' . http_build_query($params);
};

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.ref-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 86% 12%,rgba(124,58,237,.24),transparent 34%),radial-gradient(circle at 12% 82%,rgba(14,165,233,.15),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}.ref-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.ref-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 44%,#071d35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}.ref-hero:before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.12) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}.ref-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.ref-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.ref-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.ref-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-live{display:flex;align-items:center;gap:12px;min-width:240px;padding:15px;border-radius:24px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.hero-live-icon{width:52px;height:52px;border-radius:19px;display:grid;place-items:center;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 36px rgba(37,99,235,.34);color:#fff}.hero-live-icon svg{width:24px;height:24px}.hero-live span{display:block;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.hero-live b{display:block;margin-top:5px;color:#fff;font-size:20px;font-weight:950}.ref-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.level-strip{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:16px}.level-card{position:relative;overflow:hidden;min-height:120px;padding:16px;border-radius:26px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);box-shadow:0 24px 70px rgba(0,0,0,.24)}.level-card:before{content:"";position:absolute;inset:auto -20% -65% 35%;height:150px;border-radius:50%;background:radial-gradient(circle,rgba(56,189,248,.22),transparent 62%)}.level-card span{position:relative;display:inline-flex;height:31px;align-items:center;padding:0 10px;border-radius:999px;background:rgba(255,255,255,.08);color:#dbeafe;font-size:11px;font-weight:950}.level-card b{position:relative;display:block;margin-top:16px;color:#fff;font-size:24px;font-weight:950}.level-card small{position:relative;display:block;margin-top:5px;color:#93a4c2;font-size:12px;font-weight:850}.ref-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.level-tabs{display:flex;flex-wrap:wrap;gap:8px}.level-tabs a{height:36px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.level-tabs a:hover,.level-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.level-tabs i{min-width:22px;height:22px;padding:0 7px;border-radius:999px;display:grid;place-items:center;background:rgba(255,255,255,.08);font-style:normal;font-size:10px}.ref-filter{display:grid;grid-template-columns:150px 180px 1fr 1fr 1.3fr auto;gap:10px;padding:16px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}.filter-submit svg{width:19px;height:19px}.ref-table-wrap{padding:16px 18px 0;overflow:auto}.ref-table{width:100%;min-width:1120px;border-collapse:separate;border-spacing:0 10px;color:#fff}.ref-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.ref-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.ref-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.ref-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.ref-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.network-flow{display:flex;align-items:center;gap:10px;min-width:360px}.person-pill{height:42px;display:inline-flex;align-items:center;gap:9px;padding:0 11px;border-radius:15px;color:#fff!important;background:rgba(124,58,237,.16);border:1px solid rgba(167,139,250,.18);font-weight:900}.person-pill svg{width:18px;height:18px}.flow-arrow{width:38px;height:38px;border-radius:14px;display:grid;place-items:center;color:#7dd3fc;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.18)}.flow-arrow svg{width:18px;height:18px}.level-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.level-one{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.level-two{background:rgba(56,189,248,.15);color:#bae6fd;border:1px solid rgba(56,189,248,.23)}.level-three{background:rgba(167,139,250,.16);color:#ddd6fe;border:1px solid rgba(167,139,250,.24)}.desc-cell b{display:block;color:#fff;font-size:14px;font-weight:950;max-width:360px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.desc-cell small,.date-cell small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.money-stack b{display:block;color:#86efac;font-size:15px;font-weight:950}.money-stack span{display:block;color:#8da1c4;font-size:11px;font-weight:850;margin-top:4px}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-detail{background:rgba(14,165,233,.16)}.action-user{background:rgba(124,58,237,.18)}.empty-ref{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-ref b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.ref-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.ref-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.ref-modal-box{width:460px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#071b33);border:1px solid rgba(125,211,252,.18);box-shadow:0 42px 120px rgba(0,0,0,.66),0 0 0 1px rgba(255,255,255,.06)}.ref-modal-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.35)}.ref-modal-icon svg{width:28px;height:28px}.ref-modal-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.ref-modal-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}.modal-grid div{padding:11px;border-radius:16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09)}.modal-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.modal-grid b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950;word-break:break-word}.modal-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.modal-actions button,.modal-actions a{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950}.modal-cancel{background:rgba(255,255,255,.09)}.modal-blue{background:linear-gradient(135deg,#38bdf8,#2563eb)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.ref-shell{padding:0}.ref-hero{border-radius:24px;padding:18px}.ref-hero-inner{display:block}.ref-hero h1{font-size:30px}.hero-live{margin-top:16px;min-width:0}.ref-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.level-strip{grid-template-columns:1fr;gap:10px}.stat-card{min-height:128px;border-radius:22px}.ref-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.level-tabs{margin-top:13px}.ref-table-wrap{padding:14px 14px 0}.ref-pagination{padding:14px}.network-flow{min-width:320px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal-grid,.modal-actions{grid-template-columns:1fr}}
@media(max-width:520px){.ref-stats{grid-template-columns:1fr}.ref-hero h1{font-size:28px}.level-tabs a{flex:1;justify-content:center}.ref-modal-box{border-radius:24px}}
</style>

<style>
.hero-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:16px}.hero-action{height:46px;border:0;border-radius:17px;display:inline-flex;align-items:center;gap:10px;padding:0 16px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.34);font-size:13px;font-weight:950;transition:.2s}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:18px;height:18px}.manual-ref-box{width:760px;max-width:calc(100vw - 24px)}.manual-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.premium-field{display:block;margin:0;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.premium-field span{display:block;margin-bottom:9px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.premium-field small{display:block;margin-top:7px;color:#8da1c4;font-size:12px;font-weight:750}.premium-field strong{display:flex;align-items:center;min-height:46px;padding:0 13px;border-radius:15px;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.18);color:#bae6fd;font-size:15px;font-weight:950;word-break:break-word}.premium-field input,.premium-field select,.premium-field textarea{width:100%;max-width:100%;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important;outline:0!important;box-sizing:border-box}.premium-field input,.premium-field select{height:46px!important}.premium-field textarea{min-height:98px!important;padding:12px!important;resize:vertical}.premium-field select option{background:#0b1022;color:#fff}.field-wide{grid-column:1/-1}.manual-check{grid-column:1/-1;display:flex;align-items:center;gap:12px;padding:13px;border-radius:19px;background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.18);color:#d1fae5;font-size:13px;font-weight:900}.manual-check input{width:19px;height:19px;accent-color:#22c55e;flex:0 0 19px}.manual-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}.manual-actions button{height:46px;border:0;border-radius:15px;color:#fff;font-weight:950}.manual-actions .modal-cancel{background:rgba(255,255,255,.09)}.manual-actions .modal-blue{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed)}
@media(max-width:991px){html,body{max-width:100%;overflow-x:hidden}.hero-action{width:100%;justify-content:center}.ref-modal{align-items:flex-start!important;justify-content:center!important;padding:10px!important;overflow-y:auto!important;overflow-x:hidden!important;-webkit-overflow-scrolling:touch}.ref-modal-box{width:100%!important;max-width:100%!important;max-height:none!important;overflow:visible!important;box-sizing:border-box}.manual-ref-box{width:100%!important;max-width:100%!important;min-height:auto;margin:0!important;padding:14px!important;border-radius:22px!important}.manual-form-grid{grid-template-columns:1fr!important;gap:10px!important;margin-top:12px!important}.field-wide,.manual-check{grid-column:auto!important}.premium-field{padding:11px!important;border-radius:16px!important}.premium-field span{font-size:11px!important;margin-bottom:7px!important}.premium-field small{font-size:11px!important;line-height:1.35}.premium-field input,.premium-field select{height:44px!important;font-size:13px!important;padding:0 10px!important}.premium-field strong{min-height:44px;font-size:13px!important;padding:9px 10px}.manual-check{align-items:flex-start;font-size:12px!important;line-height:1.35;padding:11px!important}.manual-actions{grid-template-columns:1fr!important;gap:8px!important;position:sticky;bottom:0;margin:12px -14px -14px!important;padding:10px 14px 14px!important;background:linear-gradient(180deg,rgba(7,9,20,.82),#070914 72%)!important;border-top:1px solid rgba(255,255,255,.08);z-index:20}.manual-actions button{height:44px!important}.ref-modal-icon{width:48px!important;height:48px!important;border-radius:17px!important}.ref-modal-icon svg{width:23px!important;height:23px!important}.ref-modal-box h3{font-size:19px!important;margin-top:10px!important}.ref-modal-box p{font-size:12px!important;line-height:1.45!important;margin-top:6px!important}}
@media(max-width:480px){.ref-modal{padding:0!important;background:rgba(2,4,13,.92)!important}.manual-ref-box{min-height:100dvh!important;width:100vw!important;max-width:100vw!important;border-radius:0!important;border-left:0!important;border-right:0!important;padding:12px!important}.manual-form-grid{gap:9px!important}.premium-field{padding:10px!important}.premium-field input,.premium-field select{height:42px!important;font-size:12px!important}.premium-field small{display:none}.manual-actions{margin:10px -12px -12px!important;padding:10px 12px calc(12px + env(safe-area-inset-bottom))!important}.manual-actions button{height:43px!important;border-radius:13px!important}.ref-modal-box h3{font-size:18px!important}.ref-modal-box p{font-size:12px!important}.manual-check{font-size:12px!important}}
</style>

<div class="ref-bg-grid"></div>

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

<main class="ref-shell">
    <section class="ref-hero">
        <div class="ref-hero-inner">
            <div>
                <span class="ref-kicker"><i></i> Network Ledger</span>
                <h1>Referral Control</h1>
                <div class="hero-meta">
                    <span><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?> Bonus</span>
                    <span><?= number_format((int)($metric_row['receiver_total'] ?? 0), 0, ',', '.'); ?> Penerima</span>
                    <span><?= number_format((int)($metric_row['downline_total'] ?? 0), 0, ',', '.'); ?> Downline</span>
                </div>
                <div class="hero-actions">
                    <button type="button" class="hero-action" onclick="bukaReferralManual()">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Tambah Referral Manual
                    </button>
                </div>
            </div>
            <div class="hero-live">
                <div class="hero-live-icon">
                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
                </div>
                <div>
                    <span>Total Komisi</span>
                    <b><?= referral_rupiah($metric_row['amount_total'] ?? 0); ?></b>
                </div>
            </div>
        </div>
    </section>

    <section class="ref-stats">
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span>Total Bonus</span>
            <strong><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M17 8a4 4 0 00-5-2 3 3 0 000 6 3 3 0 010 6 4 4 0 01-5-2"/></svg></span>
            <span>Nilai Komisi</span>
            <strong><?= referral_rupiah($metric_row['amount_total'] ?? 0); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" d="M3 21a6 6 0 0112 0"/></svg></span>
            <span>Penerima</span>
            <strong><?= number_format((int)($metric_row['receiver_total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="15" cy="7" r="4"/><path stroke-linecap="round" d="M9 21a6 6 0 0112 0"/></svg></span>
            <span>Downline</span>
            <strong><?= number_format((int)($metric_row['downline_total'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
    </section>

    <section class="level-strip">
        <?php foreach ($allowed_levels as $level_slug => $level_label): ?>
            <a class="level-card" href="<?= admin_url('refferal/?level=' . $level_slug); ?>">
                <span><?= htmlspecialchars($level_label); ?></span>
                <b><?= referral_rupiah($level_amounts[$level_label] ?? 0); ?></b>
                <small><?= number_format($level_counts[$level_label] ?? 0, 0, ',', '.'); ?> transaksi bonus</small>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="ref-board">
        <div class="board-head">
            <div class="board-title">
                <b>Referral Ledger</b>
                <span>Uplink, downline, level, bonus</span>
            </div>
            <div class="level-tabs">
                <a href="<?= admin_url('refferal/'); ?>" class="<?= $q_level_key === '' || !isset($allowed_levels[$q_level_key]) ? 'active' : ''; ?>">Semua <i><?= number_format((int)($metric_row['total'] ?? 0), 0, ',', '.'); ?></i></a>
                <?php foreach ($allowed_levels as $level_slug => $level_label): ?>
                    <a href="<?= admin_url('refferal/?level=' . $level_slug); ?>" class="<?= $q_level_key === $level_slug ? 'active' : ''; ?>">
                        <?= htmlspecialchars($level_label); ?> <i><?= number_format($level_counts[$level_label] ?? 0, 0, ',', '.'); ?></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <form method="get" class="ref-filter">
            <label class="filter-field" aria-label="Jumlah baris">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                <select name="row" id="table-row">
                    <?php foreach (['10', '25', '50', '100'] as $row_option): ?>
                        <option value="<?= $row_option; ?>" <?= $records_per_page === (int)$row_option ? 'selected' : ''; ?>><?= $row_option; ?> baris</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field" aria-label="Level referral">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg>
                <select name="level" id="table-level">
                    <option value="">Semua level</option>
                    <?php foreach ($allowed_levels as $level_slug => $level_label): ?>
                        <option value="<?= $level_slug; ?>" <?= $q_level_key === $level_slug ? 'selected' : ''; ?>><?= htmlspecialchars($level_label); ?></option>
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
            <label class="filter-field" aria-label="Cari referral">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= htmlspecialchars($q_search); ?>" placeholder="Cari nomor, level, nominal...">
            </label>
            <button type="submit" class="filter-submit" aria-label="Filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
            </button>
        </form>

        <?php if (count($referrals) > 0): ?>
            <div class="ref-table-wrap">
                <table class="ref-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Network</th>
                            <th>Level</th>
                            <th>Keterangan</th>
                            <th>Bonus</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($referrals as $log):
                        $level = (string)($log['level'] ?? 'Level 1');
                        $payload = [
                            'id' => (int)$log['id'],
                            'receiver' => (string)$log['phone'],
                            'downline' => (string)$log['from_user'],
                            'level' => $level,
                            'amount' => referral_rupiah($log['amount']),
                            'note' => (string)$log['keterangan'],
                            'date' => referral_date_label($log['created_at'] ?? null),
                        ];
                    ?>
                        <tr>
                            <td><span class="ref-id">#<?= (int)$log['id']; ?></span></td>
                            <td>
                                <div class="network-flow">
                                    <a href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $log['user_id']); ?>');" class="person-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        <?= htmlspecialchars($log['phone']); ?>
                                    </a>
                                    <span class="flow-arrow">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
                                    </span>
                                    <a href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $log['from_id']); ?>');" class="person-pill">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                        <?= htmlspecialchars($log['from_user']); ?>
                                    </a>
                                </div>
                            </td>
                            <td><span class="level-pill <?= referral_level_class($level); ?>"><?= htmlspecialchars($level); ?></span></td>
                            <td class="desc-cell">
                                <b><?= htmlspecialchars($log['keterangan']); ?></b>
                                <small><?= htmlspecialchars($log['username'] ?: '-') . ' menerima dari ' . htmlspecialchars($log['from_username'] ?: '-'); ?></small>
                            </td>
                            <td>
                                <div class="money-stack">
                                    <b>+ <?= referral_rupiah($log['amount']); ?></b>
                                    <span>Bonus referral</span>
                                </div>
                            </td>
                            <td class="date-cell">
                                <b><?= referral_date_label($log['created_at'] ?? null); ?></b>
                                <small>WIB</small>
                            </td>
                            <td>
                                <div class="action-row">
                                    <button type="button" class="action-btn action-detail" title="Detail Bonus" onclick='bukaReferralDetail(<?= json_encode($payload, JSON_HEX_QUOT | JSON_HEX_APOS); ?>)'>
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12h14M5 6h14M5 18h8"/></svg>
                                    </button>
                                    <a class="action-btn action-user" title="Detail Penerima" href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $log['user_id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 21a8 8 0 0116 0"/></svg>
                                    </a>
                                    <a class="action-btn action-user" title="Detail Downline" href="javascript:;" onclick="modal_open('detail','md','<?= admin_url('user/detail?id=' . $log['from_id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-ref"><b>Data kosong</b>Tidak ada bonus referral pada filter ini.</div>
        <?php endif; ?>

        <div class="ref-pagination">
            <span class="total-chip">Total: <?= number_format($total_no_of_records, 0, ',', '.'); ?> data</span>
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

<div class="ref-modal" id="ref-manual-modal">
    <form class="ref-modal-box manual-ref-box" method="POST" action="<?= admin_url('refferal/'); ?>">
        <input type="hidden" name="action" value="add_manual">
        <div class="ref-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
        </div>
        <h3>Tambah Referral Manual</h3>
        <p>Tambahkan bonus referral langsung ke ledger. Centang kredit point jika saldo point penerima juga harus bertambah.</p>
        <div class="manual-form-grid">
            <label class="premium-field">
                <span>Penerima Bonus</span>
                <select name="user_id" required>
                    <option value="">Pilih penerima</option>
                    <?php foreach ($manual_users as $manual_user): ?>
                        <?php if (strtolower($manual_user['uplink_level'] ?? '') !== 'promotor') continue; ?>
                        <option value="<?= (int)$manual_user['id']; ?>">
                            #<?= (int)$manual_user['id']; ?> - <?= htmlspecialchars($manual_user['phone']); ?><?= $manual_user['username'] ? ' / ' . htmlspecialchars($manual_user['username']) : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>User yang menerima bonus referral.</small>
            </label>
            <label class="premium-field">
                <span>Downline / Sumber</span>
                <input type="text" name="from_identity" list="manual-downline-list" inputmode="numeric" placeholder="628xxxxxxxxxx" required>
                <datalist id="manual-downline-list">
                    <?php foreach ($manual_users as $manual_user): ?>
                        <option value="<?= htmlspecialchars($manual_user['phone']); ?>">#<?= (int)$manual_user['id']; ?><?= $manual_user['username'] ? ' / ' . htmlspecialchars($manual_user['username']) : ''; ?></option>
                    <?php endforeach; ?>
                </datalist>
                <small>Ketik nomor HP downline, atau pilih dari saran.</small>
            </label>
            <label class="premium-field">
                <span>Level</span>
                <select name="level" id="manual-ref-level" required>
                    <?php foreach ($allowed_levels as $level_slug => $level_label): ?>
                        <option value="<?= $level_slug; ?>"><?= htmlspecialchars($level_label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="premium-field">
                <span>Jumlah Bonus</span>
                <input type="number" name="amount" min="1" step="1" placeholder="50000" required>
            </label>
            <div class="premium-field field-wide">
                <span>Keterangan Otomatis</span>
                <strong id="manual-ref-note">Bonus referral L1 manual</strong>
                <small>Keterangan dibuat otomatis mengikuti level yang dipilih.</small>
            </div>
            <label class="manual-check">
                <input type="checkbox" name="credit_point" value="1">
                Kredit juga ke saldo point penerima
            </label>
        </div>
        <div class="manual-actions">
            <button type="button" class="modal-cancel" onclick="tutupReferralManual()">Batal</button>
            <button type="submit" class="modal-blue">Simpan Referral</button>
        </div>
    </form>
</div>

<div class="ref-modal" id="ref-detail-modal">
    <div class="ref-modal-box">
        <div class="ref-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
        </div>
        <h3>Detail Bonus</h3>
        <p id="ref-modal-note">Ringkasan bonus referral.</p>
        <div class="modal-grid">
            <div><span>ID</span><b id="ref-modal-id">-</b></div>
            <div><span>Level</span><b id="ref-modal-level">-</b></div>
            <div><span>Penerima</span><b id="ref-modal-receiver">-</b></div>
            <div><span>Downline</span><b id="ref-modal-downline">-</b></div>
            <div><span>Bonus</span><b id="ref-modal-amount">-</b></div>
            <div><span>Waktu</span><b id="ref-modal-date">-</b></div>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" onclick="tutupReferralDetail()">Tutup</button>
            <button type="button" class="modal-blue" onclick="tutupReferralDetail()">Selesai</button>
        </div>
    </div>
</div>

<script type="text/javascript">
function bukaReferralManual(){
    document.getElementById('ref-manual-modal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    updateManualReferralNote();
}
function tutupReferralManual(){
    document.getElementById('ref-manual-modal').style.display = 'none';
    document.body.style.overflow = '';
}
function updateManualReferralNote(){
    var level = document.getElementById('manual-ref-level');
    var note = document.getElementById('manual-ref-note');
    var labels = {
        level1: 'Bonus referral L1 manual',
        level2: 'Bonus referral L2 manual',
        level3: 'Bonus referral L3 manual'
    };
    if(note && level) note.textContent = labels[level.value] || labels.level1;
}
function bukaReferralDetail(data){
    data = data || {};
    document.getElementById('ref-modal-id').textContent = '#' + (data.id || '-');
    document.getElementById('ref-modal-level').textContent = data.level || '-';
    document.getElementById('ref-modal-receiver').textContent = data.receiver || '-';
    document.getElementById('ref-modal-downline').textContent = data.downline || '-';
    document.getElementById('ref-modal-amount').textContent = data.amount || '-';
    document.getElementById('ref-modal-date').textContent = data.date || '-';
    document.getElementById('ref-modal-note').textContent = data.note || 'Ringkasan bonus referral.';
    document.getElementById('ref-detail-modal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function tutupReferralDetail(){document.getElementById('ref-detail-modal').style.display='none';document.body.style.overflow=''}
var refManualModal = document.getElementById('ref-manual-modal');
if(refManualModal){refManualModal.addEventListener('click', function(e){if(e.target === this)tutupReferralManual()})}
var refModal = document.getElementById('ref-detail-modal');
if(refModal){refModal.addEventListener('click', function(e){if(e.target === this)tutupReferralDetail()})}
$(function(){
    $('#manual-ref-level').on('change', updateManualReferralNote);
    updateManualReferralNote();
    $('#table-row').on('change', function(){
        var params = new URLSearchParams();
        if($('#table-level').val()) params.set('level', $('#table-level').val());
        params.set('row', $('#table-row').val());
        if($('#table-start-date').val()) params.set('start_date', $('#table-start-date').val());
        if($('#table-end-date').val()) params.set('end_date', $('#table-end-date').val());
        if($('#table-search').val()) params.set('search', $('#table-search').val());
        window.location = "<?= admin_url('refferal/'); ?>?" + params.toString();
    });
    $('form').on('submit', function(){$(this).find('[type="submit"]').prop('disabled', true)});
});
$(window).keypress(function(event){
    if(event.which == '13' && !$(event.target).is('textarea')) event.preventDefault();
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
