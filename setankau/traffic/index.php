<?php

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';
require __DIR__ . '/../../app/middlewares/file_integrity.php';

$page_type = 'traffic';
$page_name = 'Traffic & Security Monitor';

$action_msg = null;
$post_action = (string)($_POST['action'] ?? '');
if ($post_action === 'set_baseline') {
    $baseline_result = fim_set_baseline($db);
    $ok_count = count(array_filter($baseline_result, fn($item) => ($item['status'] ?? '') === 'OK'));
    $action_msg = ['type' => 'success', 'title' => 'Baseline Disimpan', 'msg' => "Baseline berhasil disetel untuk {$ok_count} file."];
}
if ($post_action === 'clear_traffic') {
    $days = max(1, (int)($_POST['days'] ?? 7));
    mysqli_query($db, "DELETE FROM traffic_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)");
    $action_msg = ['type' => 'warning', 'title' => 'Log Dibersihkan', 'msg' => "Log traffic lebih dari {$days} hari berhasil dihapus."];
}
if ($post_action === 'reset_traffic') {
    mysqli_query($db, "TRUNCATE TABLE traffic_logs");
    $action_msg = ['type' => 'danger', 'title' => 'Traffic Direset', 'msg' => 'Semua log traffic telah dikosongkan.'];
}

$range = (int)($_GET['range'] ?? 7);
if (!in_array($range, [1, 7, 30], true)) {
    $range = 7;
}

$filter = protect((string)($_GET['filter'] ?? 'all'));
$allowed_filters = ['all', 'suspicious', 'pay', 'high_risk', 'bot'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'all';
}

$fim_check_results = null;
if (isset($_GET['check_fim'])) {
    $fim_check_results = fim_check_integrity($db);
}

$metric = mysqli_fetch_assoc(mysqli_query($db, "SELECT
    COUNT(*) AS total_hits,
    COALESCE(SUM(is_suspicious),0) AS suspicious_hits,
    COUNT(DISTINCT ip) AS unique_ips,
    COALESCE(SUM(CASE WHEN page_file='pay.php' THEN 1 ELSE 0 END),0) AS pay_hits,
    COALESCE(SUM(CASE WHEN page_file='pay.php' AND is_suspicious=1 THEN 1 ELSE 0 END),0) AS pay_suspicious,
    COALESCE(SUM(CASE WHEN risk_score >= 50 THEN 1 ELSE 0 END),0) AS high_risk_hits,
    COALESCE(SUM(is_bot),0) AS bot_hits,
    COALESCE(AVG(risk_score),0) AS avg_risk,
    COALESCE(MAX(risk_score),0) AS max_risk
    FROM traffic_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)")) ?: [];

$total_hits = (int)($metric['total_hits'] ?? 0);
$suspicious_hits = (int)($metric['suspicious_hits'] ?? 0);
$unique_ips = (int)($metric['unique_ips'] ?? 0);
$pay_hits = (int)($metric['pay_hits'] ?? 0);
$pay_suspicious = (int)($metric['pay_suspicious'] ?? 0);
$risk_rate = $total_hits > 0 ? round(($suspicious_hits / $total_hits) * 100, 1) : 0;

$baseline_count = (int)(mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS c FROM file_integrity_baseline"))['c'] ?? 0);
$tampered_count = (int)(mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS c FROM file_integrity_log WHERE is_tampered=1 AND checked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"))['c'] ?? 0);

$traffic_where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)";
if ($filter === 'suspicious') $traffic_where .= " AND is_suspicious=1";
if ($filter === 'pay') $traffic_where .= " AND page_file='pay.php'";
if ($filter === 'high_risk') $traffic_where .= " AND risk_score >= 50";
if ($filter === 'bot') $traffic_where .= " AND is_bot=1";

$recent_result = mysqli_query($db, "SELECT id, created_at, page_uri, page_file, method, ip, ip_country, ip_city,
        user_agent, referer, user_id, user_phone, query_string, post_keys, is_bot, is_suspicious,
        suspicious_reason, risk_score, response_code, exec_time_ms
    FROM traffic_logs
    {$traffic_where}
    ORDER BY created_at DESC
    LIMIT 100");
$recent_traffic = [];
if ($recent_result) {
    while ($row = mysqli_fetch_assoc($recent_result)) {
        $recent_traffic[] = $row;
    }
}

$top_attackers_result = mysqli_query($db, "SELECT ip, COUNT(*) AS hits, MAX(risk_score) AS max_risk,
        GROUP_CONCAT(DISTINCT suspicious_reason ORDER BY risk_score DESC SEPARATOR ' | ') AS reasons,
        MAX(created_at) AS last_seen
    FROM traffic_logs
    WHERE is_suspicious=1 AND created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)
    GROUP BY ip
    ORDER BY hits DESC, max_risk DESC
    LIMIT 20");
$top_attackers = [];
if ($top_attackers_result) {
    while ($row = mysqli_fetch_assoc($top_attackers_result)) {
        $top_attackers[] = $row;
    }
}

$top_pages_result = mysqli_query($db, "SELECT page_file, COUNT(*) AS hits, COALESCE(SUM(is_suspicious),0) AS suspicious_count,
        COUNT(DISTINCT ip) AS unique_ips, COALESCE(MAX(risk_score),0) AS max_risk
    FROM traffic_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL {$range} DAY)
    GROUP BY page_file
    ORDER BY hits DESC
    LIMIT 12");
$top_pages = [];
if ($top_pages_result) {
    while ($row = mysqli_fetch_assoc($top_pages_result)) {
        $top_pages[] = $row;
    }
}

$hourly_data = [];
for ($i = 0; $i < 24; $i++) {
    $hourly_data[$i] = ['hits' => 0, 'suspicious' => 0];
}
$hourly_result = mysqli_query($db, "SELECT HOUR(created_at) AS h, COUNT(*) AS hits, COALESCE(SUM(is_suspicious),0) AS suspicious
    FROM traffic_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY HOUR(created_at)
    ORDER BY h");
if ($hourly_result) {
    while ($row = mysqli_fetch_assoc($hourly_result)) {
        $hourly_data[(int)$row['h']] = ['hits' => (int)$row['hits'], 'suspicious' => (int)$row['suspicious']];
    }
}
$max_hour_hits = max(1, max(array_map(fn($item) => (int)$item['hits'], $hourly_data)));

$fim_status_result = mysqli_query($db, "SELECT b.file_path, b.file_hash AS baseline_hash, b.file_size, b.last_updated,
        l.current_hash, l.is_tampered, l.tamper_note, l.checked_at
    FROM file_integrity_baseline b
    LEFT JOIN file_integrity_log l ON b.file_path = l.file_path
        AND l.id = (SELECT MAX(id) FROM file_integrity_log WHERE file_path = b.file_path)
    ORDER BY b.file_path ASC");
$fim_status = [];
if ($fim_status_result) {
    while ($row = mysqli_fetch_assoc($fim_status_result)) {
        $fim_status[] = $row;
    }
}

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

function traffic_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function traffic_date(?string $date): string
{
    if (!$date) return '-';
    return date('d/m/Y H:i:s', strtotime($date));
}

function traffic_short($value, int $limit = 70): string
{
    $value = trim((string)$value);
    if ($value === '') return '-';
    return strlen($value) > $limit ? substr($value, 0, $limit - 3) . '...' : $value;
}

function traffic_risk_class($score): string
{
    $score = (int)$score;
    if ($score >= 50) return 'risk-high';
    if ($score >= 20) return 'risk-mid';
    return 'risk-low';
}

function traffic_filter_url(int $range, string $filter): string
{
    return admin_url('traffic/') . '?' . http_build_query(['range' => $range, 'filter' => $filter]);
}

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.traffic-bg{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 86% 10%,rgba(37,99,235,.26),transparent 34%),radial-gradient(circle at 12% 84%,rgba(124,58,237,.17),transparent 36%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%,100% 100%}.traffic-bg:before,.traffic-bg:after{content:"";position:absolute;width:330px;height:330px;border-radius:999px;filter:blur(30px);opacity:.38}.traffic-bg:before{right:8%;top:4%;background:radial-gradient(circle,rgba(56,189,248,.45),transparent 66%)}.traffic-bg:after{left:8%;bottom:5%;background:radial-gradient(circle,rgba(124,58,237,.34),transparent 66%)}.traffic-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.traffic-hero{position:relative;overflow:hidden;padding:24px;border-radius:32px;background:linear-gradient(135deg,#070914 0%,#101735 48%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.traffic-hero:before{content:"";position:absolute;inset:-1px;background:linear-gradient(126deg,transparent 0 50%,rgba(56,189,248,.12) 50% 64%,transparent 64%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 30%);pointer-events:none}.traffic-hero-inner{position:relative;z-index:1;display:grid;grid-template-columns:1.1fr .9fr;gap:16px;align-items:stretch}.traffic-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.traffic-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.traffic-hero h1{margin:15px 0 0;color:#fff;font-size:40px;line-height:1;font-weight:950}.hero-meta,.range-tabs,.filter-tabs,.hero-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span,.range-tabs a,.filter-tabs a{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.range-tabs a.active,.range-tabs a:hover,.filter-tabs a.active,.filter-tabs a:hover{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.hero-vault{display:grid;gap:10px;padding:15px;border-radius:26px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(18px)}.vault-top{display:flex;align-items:center;justify-content:space-between;gap:13px}.vault-icon{width:58px;height:58px;border-radius:21px;display:grid;place-items:center;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.36);color:#fff}.vault-icon svg{width:28px;height:28px}.vault-copy{text-align:right}.vault-copy span,.vault-box span{display:block;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.vault-copy b{display:block;margin-top:5px;color:#fff;font-size:28px;line-height:1;font-weight:950}.vault-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.vault-box{padding:12px;border-radius:18px;background:rgba(4,8,20,.55);border:1px solid rgba(255,255,255,.09)}.vault-box b{display:block;margin-top:6px;color:#e0f2fe;font-size:15px;font-weight:950}.hero-action{border:0;height:44px;display:inline-flex;align-items:center;gap:9px;padding:0 14px;border-radius:16px;color:#fff!important;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.12);font-size:12px;font-weight:950;transition:.2s}.hero-action.primary{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34)}.hero-action.danger{background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 16px 34px rgba(225,29,72,.28)}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:18px;height:18px}.traffic-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:142px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:25px;line-height:1;font-weight:950}.traffic-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:16px;margin-top:16px}.traffic-board,.traffic-panel{border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.panel-head,.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.panel-title b,.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.panel-title span,.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.traffic-chart{display:grid;grid-template-columns:repeat(24,minmax(12px,1fr));gap:5px;align-items:end;height:210px;padding:16px 18px 18px}.bar{position:relative;min-height:8px;border-radius:999px 999px 7px 7px;background:linear-gradient(180deg,#38bdf8,#2563eb);box-shadow:0 10px 22px rgba(37,99,235,.25)}.bar i{position:absolute;left:0;right:0;bottom:0;border-radius:inherit;background:linear-gradient(180deg,#fb7185,#e11d48);opacity:.92}.bar span{position:absolute;bottom:-18px;left:50%;transform:translateX(-50%);color:#7789aa;font-size:9px;font-weight:900}.top-page-list,.attack-list,.fim-list{display:grid;gap:10px;padding:16px 18px 18px}.page-row,.attack-row,.fim-row{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:center;padding:13px;border-radius:19px;background:rgba(4,8,20,.62);border:1px solid rgba(255,255,255,.09)}.row-main b{display:block;color:#fff;font-size:14px;font-weight:950;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.row-main small{display:block;margin-top:5px;color:#8da1c4;font-size:11px;font-weight:800}.row-stat{text-align:right}.row-stat b{display:block;color:#e0f2fe;font-size:16px;font-weight:950}.row-stat small{display:block;margin-top:5px;color:#8da1c4;font-size:11px;font-weight:800}.risk-pill,.status-pill{height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;font-size:11px;font-weight:950}.risk-high{background:rgba(244,63,94,.14);color:#fda4af;border:1px solid rgba(244,63,94,.22)}.risk-mid{background:rgba(245,158,11,.15);color:#fde68a;border:1px solid rgba(245,158,11,.23)}.risk-low{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.status-ok{background:rgba(34,197,94,.14);color:#86efac;border:1px solid rgba(34,197,94,.22)}.status-warn{background:rgba(245,158,11,.15);color:#fde68a;border:1px solid rgba(245,158,11,.23)}.status-danger{background:rgba(244,63,94,.14);color:#fda4af;border:1px solid rgba(244,63,94,.22)}.traffic-table-wrap{padding:16px 18px 0;overflow:auto;max-height:620px}.traffic-table{width:100%;min-width:1180px;border-collapse:separate;border-spacing:0 10px;color:#fff}.traffic-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.traffic-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.traffic-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.traffic-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.ip-pill{height:34px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;color:#bae6fd;background:rgba(56,189,248,.14);border:1px solid rgba(56,189,248,.22);font-family:Consolas,Menlo,monospace;font-size:12px;font-weight:950}.ip-pill.danger{color:#fda4af;background:rgba(244,63,94,.14);border-color:rgba(244,63,94,.24)}.method-pill{height:30px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;color:#dbeafe;background:rgba(255,255,255,.08);font-size:10px;font-weight:950}.uri-cell b,.date-cell b,.file-cell b{display:block;color:#fff;font-size:13px;font-weight:950;max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.uri-cell small,.date-cell small,.file-cell small,.user-cell small{display:block;margin-top:5px;color:#8da1c4;font-size:11px;font-weight:800;max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(14,165,233,.16);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.empty-box{margin:16px 18px 18px;padding:38px 18px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-box b{display:block;color:#fff;font-size:18px;margin-bottom:6px}.message-card{margin-top:16px;padding:14px 16px;border-radius:22px;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.18);color:#dbeafe;font-size:13px;font-weight:850}.message-card.success{background:rgba(34,197,94,.12);border-color:rgba(34,197,94,.2);color:#dcfce7}.message-card.warning{background:rgba(245,158,11,.13);border-color:rgba(245,158,11,.22);color:#fde68a}.message-card.danger{background:rgba(244,63,94,.13);border-color:rgba(244,63,94,.22);color:#fecaca}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.traffic-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.traffic-modal-box{width:560px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#071b33);border:1px solid rgba(125,211,252,.18);box-shadow:0 42px 120px rgba(0,0,0,.66),0 0 0 1px rgba(255,255,255,.06)}.traffic-modal-box.wide{width:760px}.traffic-modal-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.35)}.traffic-modal-icon.danger{background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 18px 38px rgba(225,29,72,.34)}.traffic-modal-icon svg{width:28px;height:28px}.traffic-modal-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.traffic-modal-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}.modal-grid div{padding:11px;border-radius:16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.09)}.modal-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.modal-grid b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950;word-break:break-word}.modal-text{margin-top:10px;padding:13px;border-radius:17px;background:rgba(4,8,20,.65);border:1px solid rgba(255,255,255,.09);color:#dbeafe;font-size:13px;font-weight:800;line-height:1.55;word-break:break-word;max-height:180px;overflow:auto}.modal-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.modal-actions button{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950}.modal-cancel{background:rgba(255,255,255,.09)}.modal-blue{background:linear-gradient(135deg,#38bdf8,#2563eb)}.modal-red{background:linear-gradient(135deg,#fb7185,#e11d48)}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.traffic-shell{padding:0}.traffic-hero{border-radius:24px;padding:18px}.traffic-hero-inner,.traffic-grid{grid-template-columns:1fr}.traffic-hero h1{font-size:30px}.traffic-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.vault-copy{text-align:left}.hero-action{width:100%;justify-content:center}.traffic-chart{height:170px;gap:3px}.board-head,.panel-head{display:block}.filter-tabs{margin-top:13px}.traffic-table-wrap{padding:14px 14px 0}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal-grid,.modal-actions,.vault-grid{grid-template-columns:1fr}}
@media(max-width:520px){.traffic-stats{grid-template-columns:1fr}.traffic-hero h1{font-size:28px}.range-tabs a,.filter-tabs a{flex:1;justify-content:center}.traffic-modal-box{border-radius:24px}}
</style>

<div class="traffic-bg"></div>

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

<main class="traffic-shell">
    <section class="traffic-hero">
        <div class="traffic-hero-inner">
            <div>
                <span class="traffic-kicker"><i></i> Security Command</span>
                <h1>Traffic Monitor</h1>
                <div class="hero-meta">
                    <span><?= number_format($total_hits, 0, ',', '.'); ?> Hit</span>
                    <span><?= number_format($suspicious_hits, 0, ',', '.'); ?> Suspicious</span>
                    <span><?= number_format($unique_ips, 0, ',', '.'); ?> Unique IP</span>
                </div>
                <div class="range-tabs">
                    <?php foreach ([1 => '24 Jam', 7 => '7 Hari', 30 => '30 Hari'] as $day => $label): ?>
                        <a class="<?= $range === $day ? 'active' : ''; ?>" href="<?= traffic_filter_url($day, $filter); ?>"><?= $label; ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="hero-actions">
                    <button type="button" class="hero-action primary" onclick="openActionModal('set_baseline')">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M7 12h10M10 17h4"/><rect x="4" y="4" width="16" height="16" rx="4"/></svg>
                        <?= $baseline_count > 0 ? 'Update Baseline' : 'Set Baseline'; ?>
                    </button>
                    <a class="hero-action" href="<?= admin_url('traffic/?range=' . $range . '&filter=' . $filter . '&check_fim=1'); ?>">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                        Cek Integritas
                    </a>
                    <button type="button" class="hero-action" onclick="openGuideModal()">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 17h.01M12 13a3 3 0 10-3-3"/></svg>
                        Panduan
                    </button>
                    <button type="button" class="hero-action" onclick="openActionModal('clear_traffic')">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6m4-6v6M9 7V5h6v2"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14"/></svg>
                        Bersihkan Log
                    </button>
                    <button type="button" class="hero-action danger" onclick="openActionModal('reset_traffic')">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3v8"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.4 6.8A8 8 0 1017.6 6.8"/></svg>
                        Reset
                    </button>
                </div>
            </div>
            <div class="hero-vault">
                <div class="vault-top">
                    <div class="vault-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/></svg>
                    </div>
                    <div class="vault-copy">
                        <span>Threat Rate</span>
                        <b><?= $risk_rate; ?>%</b>
                    </div>
                </div>
                <div class="vault-grid">
                    <div class="vault-box">
                        <span>Risk Tertinggi</span>
                        <b><?= number_format((float)($metric['max_risk'] ?? 0), 0, ',', '.'); ?></b>
                    </div>
                    <div class="vault-box">
                        <span>Pay Guard</span>
                        <b><?= number_format($pay_suspicious, 0, ',', '.'); ?> / <?= number_format($pay_hits, 0, ',', '.'); ?></b>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($action_msg): ?>
        <div class="message-card <?= traffic_h($action_msg['type']); ?>">
            <b><?= traffic_h($action_msg['title']); ?></b><br>
            <?= traffic_h($action_msg['msg']); ?>
        </div>
    <?php endif; ?>

    <?php if ($fim_check_results !== null): ?>
        <div class="message-card <?= count($fim_check_results) > 0 ? 'danger' : 'success'; ?>">
            <b><?= count($fim_check_results) > 0 ? 'File Bermasalah Terdeteksi' : 'Integritas Aman'; ?></b><br>
            <?= count($fim_check_results) > 0 ? number_format(count($fim_check_results), 0, ',', '.') . ' file berubah dari baseline.' : 'Semua file yang dipantau cocok dengan baseline.'; ?>
        </div>
    <?php endif; ?>

    <section class="traffic-stats">
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></span>
            <span>Total Hit</span>
            <strong><?= number_format($total_hits, 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/></svg></span>
            <span>Suspicious</span>
            <strong><?= number_format($suspicious_hits, 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M8 12h8"/></svg></span>
            <span>Unique IP</span>
            <strong><?= number_format($unique_ips, 0, ',', '.'); ?></strong>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 18l6-6 4 4 6-10"/></svg></span>
            <span>High Risk</span>
            <strong><?= number_format((int)($metric['high_risk_hits'] ?? 0), 0, ',', '.'); ?></strong>
        </div>
    </section>

    <section class="traffic-grid">
        <div class="traffic-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <b>24H Pulse</b>
                    <span>Hit dan traffic mencurigakan per jam</span>
                </div>
            </div>
            <div class="traffic-chart">
                <?php foreach ($hourly_data as $hour => $data): ?>
                    <?php
                    $height = max(4, (int)round(($data['hits'] / $max_hour_hits) * 100));
                    $susp_height = $data['hits'] > 0 ? (int)round(($data['suspicious'] / $data['hits']) * 100) : 0;
                    ?>
                    <div class="bar" style="height:<?= $height; ?>%" title="<?= str_pad((string)$hour, 2, '0', STR_PAD_LEFT); ?>:00 - <?= $data['hits']; ?> hit">
                        <i style="height:<?= $susp_height; ?>%"></i>
                        <?php if ($hour % 4 === 0): ?><span><?= str_pad((string)$hour, 2, '0', STR_PAD_LEFT); ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="traffic-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <b>Top Pages</b>
                    <span>Halaman dengan request tertinggi</span>
                </div>
            </div>
            <?php if (count($top_pages) === 0): ?>
                <div class="empty-box"><b>Belum ada page hit.</b> Traffic akan muncul saat pengguna membuka halaman.</div>
            <?php else: ?>
                <div class="top-page-list">
                    <?php foreach ($top_pages as $page): ?>
                        <div class="page-row">
                            <div class="row-main">
                                <b><?= traffic_h($page['page_file'] ?: '-'); ?></b>
                                <small><?= number_format((int)$page['unique_ips'], 0, ',', '.'); ?> IP unik | risk <?= number_format((int)$page['max_risk'], 0, ',', '.'); ?></small>
                            </div>
                            <div class="row-stat">
                                <b><?= number_format((int)$page['hits'], 0, ',', '.'); ?></b>
                                <small><?= number_format((int)$page['suspicious_count'], 0, ',', '.'); ?> suspicious</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="traffic-board" style="margin-top:16px">
        <div class="board-head">
            <div class="board-title">
                <b>Live Traffic Ledger</b>
                <span>IP, halaman, user, risk, alasan</span>
            </div>
            <div class="filter-tabs">
                <a class="<?= $filter === 'all' ? 'active' : ''; ?>" href="<?= traffic_filter_url($range, 'all'); ?>">Semua</a>
                <a class="<?= $filter === 'suspicious' ? 'active' : ''; ?>" href="<?= traffic_filter_url($range, 'suspicious'); ?>">Suspicious</a>
                <a class="<?= $filter === 'pay' ? 'active' : ''; ?>" href="<?= traffic_filter_url($range, 'pay'); ?>">Pay</a>
                <a class="<?= $filter === 'high_risk' ? 'active' : ''; ?>" href="<?= traffic_filter_url($range, 'high_risk'); ?>">High Risk</a>
                <a class="<?= $filter === 'bot' ? 'active' : ''; ?>" href="<?= traffic_filter_url($range, 'bot'); ?>">Bot</a>
            </div>
        </div>
        <?php if (count($recent_traffic) === 0): ?>
            <div class="empty-box"><b>Traffic belum tersedia.</b> Data akan tampil saat request baru tercatat.</div>
        <?php else: ?>
            <div class="traffic-table-wrap">
                <table class="traffic-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>IP</th>
                            <th>Page</th>
                            <th>URI</th>
                            <th>User</th>
                            <th>Risk</th>
                            <th>Reason</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_traffic as $row): ?>
                            <?php
                            $risk_class = traffic_risk_class($row['risk_score']);
                            $ua = (string)($row['user_agent'] ?? '');
                            $referer = (string)($row['referer'] ?? '');
                            $reason = (string)($row['suspicious_reason'] ?? '');
                            ?>
                            <tr>
                                <td class="date-cell">
                                    <b><?= traffic_date($row['created_at']); ?></b>
                                    <small>ID #<?= traffic_h($row['id']); ?></small>
                                </td>
                                <td>
                                    <span class="ip-pill <?= (int)$row['is_suspicious'] === 1 ? 'danger' : ''; ?>"><?= traffic_h($row['ip']); ?></span>
                                </td>
                                <td class="file-cell">
                                    <b><?= traffic_h($row['page_file'] ?: '-'); ?></b>
                                    <small><span class="method-pill"><?= traffic_h($row['method']); ?></span> <?= (int)$row['is_bot'] === 1 ? 'Bot' : 'Human'; ?></small>
                                </td>
                                <td class="uri-cell">
                                    <b><?= traffic_h(traffic_short($row['page_uri'], 48)); ?></b>
                                    <small><?= traffic_h($row['query_string'] ?: '-'); ?></small>
                                </td>
                                <td class="user-cell">
                                    <b><?= traffic_h($row['user_phone'] ?: '-'); ?></b>
                                    <small><?= $row['user_id'] ? 'ID ' . traffic_h($row['user_id']) : 'Guest'; ?></small>
                                </td>
                                <td><span class="risk-pill <?= $risk_class; ?>"><?= number_format((int)$row['risk_score'], 0, ',', '.'); ?></span></td>
                                <td class="uri-cell">
                                    <b><?= traffic_h(traffic_short($reason, 44)); ?></b>
                                    <small><?= traffic_h($row['response_code'] ?: '-'); ?> | <?= traffic_h($row['exec_time_ms'] ?: '0'); ?> ms</small>
                                </td>
                                <td>
                                    <button type="button" class="action-btn" onclick="openTrafficDetail(this)"
                                        data-id="<?= traffic_h($row['id']); ?>"
                                        data-time="<?= traffic_h(traffic_date($row['created_at'])); ?>"
                                        data-ip="<?= traffic_h($row['ip']); ?>"
                                        data-location="<?= traffic_h(trim(($row['ip_city'] ?: '') . ' ' . ($row['ip_country'] ?: ''))); ?>"
                                        data-page="<?= traffic_h($row['page_file']); ?>"
                                        data-uri="<?= traffic_h($row['page_uri']); ?>"
                                        data-method="<?= traffic_h($row['method']); ?>"
                                        data-user="<?= traffic_h($row['user_phone'] ?: '-'); ?>"
                                        data-risk="<?= traffic_h($row['risk_score']); ?>"
                                        data-reason="<?= traffic_h($reason ?: '-'); ?>"
                                        data-ua="<?= traffic_h($ua ?: '-'); ?>"
                                        data-referer="<?= traffic_h($referer ?: '-'); ?>"
                                        data-post="<?= traffic_h($row['post_keys'] ?: '-'); ?>"
                                        data-query="<?= traffic_h($row['query_string'] ?: '-'); ?>">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8h.01M11 12h1v5h1"/></svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="traffic-grid">
        <div class="traffic-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <b>Attacker IP</b>
                    <span>IP suspicious paling aktif</span>
                </div>
            </div>
            <?php if (count($top_attackers) === 0): ?>
                <div class="empty-box"><b>Tidak ada attacker.</b> Belum ada traffic mencurigakan pada rentang ini.</div>
            <?php else: ?>
                <div class="attack-list">
                    <?php foreach ($top_attackers as $attacker): ?>
                        <div class="attack-row">
                            <div class="row-main">
                                <b><?= traffic_h($attacker['ip']); ?></b>
                                <small><?= traffic_h(traffic_short($attacker['reasons'] ?: '-', 80)); ?></small>
                            </div>
                            <div class="row-stat">
                                <b><?= number_format((int)$attacker['hits'], 0, ',', '.'); ?></b>
                                <small>Risk <?= number_format((int)$attacker['max_risk'], 0, ',', '.'); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="traffic-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <b>File Integrity</b>
                    <span>Baseline dan perubahan file penting</span>
                </div>
                <span class="status-pill <?= $tampered_count > 0 ? 'status-danger' : ($baseline_count > 0 ? 'status-ok' : 'status-warn'); ?>">
                    <?= $baseline_count > 0 ? number_format($baseline_count, 0, ',', '.') . ' file' : 'Belum baseline'; ?>
                </span>
            </div>
            <?php if ($baseline_count === 0): ?>
                <div class="empty-box"><b>Baseline belum disetel.</b> Klik tombol Set Baseline pada panel atas untuk mulai memantau file.</div>
            <?php else: ?>
                <div class="fim-list">
                    <?php foreach ($fim_status as $file): ?>
                        <?php
                        $status_class = 'status-warn';
                        $status_text = 'Belum dicek';
                        if ($file['current_hash'] !== null) {
                            if ((int)$file['is_tampered'] === 1) {
                                $status_class = 'status-danger';
                                $status_text = 'Berubah';
                            } else {
                                $status_class = 'status-ok';
                                $status_text = 'Aman';
                            }
                        }
                        ?>
                        <div class="fim-row">
                            <div class="row-main">
                                <b><?= traffic_h($file['file_path']); ?></b>
                                <small><?= number_format((int)$file['file_size'], 0, ',', '.'); ?> bytes | <?= traffic_h($file['checked_at'] ?: 'belum dicek'); ?></small>
                            </div>
                            <div class="row-stat">
                                <span class="status-pill <?= $status_class; ?>"><?= $status_text; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<form method="POST" id="traffic-action-form" style="display:none">
    <input type="hidden" name="action" id="traffic-action-input">
    <input type="hidden" name="days" id="traffic-days-input" value="7">
</form>

<div class="traffic-modal" id="traffic-detail-modal" aria-hidden="true">
    <div class="traffic-modal-box wide">
        <div class="traffic-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8h.01M11 12h1v5h1"/></svg>
        </div>
        <h3>Detail Traffic</h3>
        <p>Informasi request lengkap untuk audit keamanan.</p>
        <div class="modal-grid">
            <div><span>ID</span><b id="traffic-detail-id">-</b></div>
            <div><span>Waktu</span><b id="traffic-detail-time">-</b></div>
            <div><span>IP</span><b id="traffic-detail-ip">-</b></div>
            <div><span>Lokasi</span><b id="traffic-detail-location">-</b></div>
            <div><span>Page</span><b id="traffic-detail-page">-</b></div>
            <div><span>Method</span><b id="traffic-detail-method">-</b></div>
            <div><span>User</span><b id="traffic-detail-user">-</b></div>
            <div><span>Risk</span><b id="traffic-detail-risk">-</b></div>
        </div>
        <div class="modal-text" id="traffic-detail-uri">-</div>
        <div class="modal-text" id="traffic-detail-reason">-</div>
        <div class="modal-text" id="traffic-detail-ua">-</div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" data-traffic-close>Tutup</button>
            <button type="button" class="modal-blue" data-traffic-close>Selesai</button>
        </div>
    </div>
</div>

<div class="traffic-modal" id="traffic-action-modal" aria-hidden="true">
    <div class="traffic-modal-box">
        <div class="traffic-modal-icon danger" id="traffic-action-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 4.3a2 2 0 00-3.4 0z"/></svg>
        </div>
        <h3 id="traffic-action-title">Konfirmasi</h3>
        <p id="traffic-action-text">Pastikan aksi ini benar.</p>
        <div class="modal-grid" id="traffic-days-box">
            <div>
                <span>Rentang Hapus</span>
                <b>
                    <select id="traffic-days-select" style="width:100%;border:0;background:transparent;color:#fff;font-weight:950;outline:0">
                        <option value="7">Lebih dari 7 hari</option>
                        <option value="30">Lebih dari 30 hari</option>
                        <option value="1">Lebih dari 1 hari</option>
                    </select>
                </b>
            </div>
            <div><span>Status</span><b>Permanen</b></div>
        </div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" data-traffic-close>Batal</button>
            <button type="button" class="modal-red" id="traffic-action-confirm">Lanjutkan</button>
        </div>
    </div>
</div>

<div class="traffic-modal" id="traffic-guide-modal" aria-hidden="true">
    <div class="traffic-modal-box">
        <div class="traffic-modal-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 17h.01M12 13a3 3 0 10-3-3"/></svg>
        </div>
        <h3>Panduan Cepat</h3>
        <p>Gunakan panel ini untuk memantau request, IP berisiko, halaman target, dan perubahan file penting.</p>
        <div class="modal-text">Risk 0-19 dianggap normal, 20-49 perlu dicek, 50 ke atas masuk high risk. Cek integritas file setelah update kode penting atau saat ada indikasi perubahan tidak wajar.</div>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" data-traffic-close>Tutup</button>
            <button type="button" class="modal-blue" data-traffic-close>Mengerti</button>
        </div>
    </div>
</div>

<script>
var trafficPendingAction = '';
function trafficText(id, value) {
    var node = document.getElementById(id);
    if (node) node.textContent = value || '-';
}
function openTrafficModal(id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}
function closeTrafficModals() {
    document.querySelectorAll('.traffic-modal').forEach(function(modal) {
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
    });
    document.body.style.overflow = '';
}
function openTrafficDetail(button) {
    trafficText('traffic-detail-id', '#' + button.dataset.id);
    trafficText('traffic-detail-time', button.dataset.time);
    trafficText('traffic-detail-ip', button.dataset.ip);
    trafficText('traffic-detail-location', button.dataset.location);
    trafficText('traffic-detail-page', button.dataset.page);
    trafficText('traffic-detail-method', button.dataset.method);
    trafficText('traffic-detail-user', button.dataset.user);
    trafficText('traffic-detail-risk', button.dataset.risk);
    trafficText('traffic-detail-uri', 'URI: ' + button.dataset.uri + '\nQuery: ' + button.dataset.query + '\nPOST: ' + button.dataset.post);
    trafficText('traffic-detail-reason', 'Reason: ' + button.dataset.reason + '\nReferer: ' + button.dataset.referer);
    trafficText('traffic-detail-ua', 'User Agent: ' + button.dataset.ua);
    openTrafficModal('traffic-detail-modal');
}
function openGuideModal() {
    openTrafficModal('traffic-guide-modal');
}
function openActionModal(action) {
    trafficPendingAction = action;
    var title = 'Konfirmasi';
    var text = 'Pastikan aksi ini benar sebelum dilanjutkan.';
    var showDays = false;
    var confirm = document.getElementById('traffic-action-confirm');
    if (action === 'set_baseline') {
        title = 'Setel Baseline File';
        text = 'Kondisi file saat ini akan direkam sebagai baseline aman. Jalankan ini hanya saat file sudah bersih.';
        confirm.className = 'modal-blue';
        confirm.textContent = 'Set Baseline';
    }
    if (action === 'clear_traffic') {
        title = 'Bersihkan Log Traffic';
        text = 'Log lama sesuai rentang akan dihapus permanen dari database.';
        showDays = true;
        confirm.className = 'modal-red';
        confirm.textContent = 'Hapus Log';
    }
    if (action === 'reset_traffic') {
        title = 'Reset Semua Traffic';
        text = 'Semua log traffic akan dikosongkan permanen. Aksi ini tidak bisa dibatalkan.';
        confirm.className = 'modal-red';
        confirm.textContent = 'Reset Semua';
    }
    trafficText('traffic-action-title', title);
    trafficText('traffic-action-text', text);
    document.getElementById('traffic-days-box').style.display = showDays ? 'grid' : 'none';
    openTrafficModal('traffic-action-modal');
}
document.querySelectorAll('[data-traffic-close]').forEach(function(button) {
    button.addEventListener('click', closeTrafficModals);
});
document.querySelectorAll('.traffic-modal').forEach(function(modal) {
    modal.addEventListener('click', function(event) {
        if (event.target === modal) closeTrafficModals();
    });
});
document.getElementById('traffic-action-confirm').addEventListener('click', function() {
    var form = document.getElementById('traffic-action-form');
    document.getElementById('traffic-action-input').value = trafficPendingAction;
    document.getElementById('traffic-days-input').value = document.getElementById('traffic-days-select').value;
    closeTrafficModals();
    form.submit();
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
