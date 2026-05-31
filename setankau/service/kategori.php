<?php
/* ============================================================
   231198/service/kategori.php — Manajemen Kategori Premium UI
   ============================================================ */

require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'products';
$page_name = 'Manajemen Kategori';
$aksi = trim($_GET['action'] ?? $_POST['action'] ?? '');

/* ------------------------------------------------------------
   WRITE
   ------------------------------------------------------------ */

if ($aksi === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nm  = $db->real_escape_string(trim($_POST['nama']      ?? ''));
    $des = $db->real_escape_string(trim($_POST['deskripsi'] ?? ''));
    $lck = empty($_POST['is_locked']) ? 0 : 1;
    $syr = empty($_POST['syarat'])    ? 0 : 1;
    $urt = (int)($_POST['urutan']     ?? 0);
    $hid = empty($_POST['is_hidden'])  ? 0 : 1;

    if ($nm === '') {
        $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Nama wajib diisi.'];
    } else {
        $db->query("INSERT INTO produk_kategori (nama,deskripsi,is_locked,syarat,urutan,is_hidden) VALUES ('$nm','$des',$lck,$syr,$urt,$hid)");
        $_SESSION['result'] = ['response'=>'success','title'=>'Berhasil!','msg'=>'Kategori ditambahkan.'];
    }
    header('Location: '.admin_url('service/kategori.php')); exit;
}

if ($aksi === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['id'] ?? 0);
    $nm  = $db->real_escape_string(trim($_POST['nama']      ?? ''));
    $des = $db->real_escape_string(trim($_POST['deskripsi'] ?? ''));
    $lck = empty($_POST['is_locked']) ? 0 : 1;
    $syr = empty($_POST['syarat'])    ? 0 : 1;
    $urt = (int)($_POST['urutan']     ?? 0);
    $hid = empty($_POST['is_hidden'])  ? 0 : 1;

    if (!$id || $nm === '') {
        $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>'Data tidak valid.'];
    } else {
        $db->query("UPDATE produk_kategori SET nama='$nm',deskripsi='$des',is_locked=$lck,syarat=$syr,urutan=$urt,is_hidden=$hid WHERE id=$id");
        $db->query("UPDATE produk_investasi SET is_locked=$lck WHERE kategori_id=$id");
        $_SESSION['result'] = ['response'=>'success','title'=>'Berhasil!','msg'=>'Kategori diperbarui.'];
    }
    header('Location: '.admin_url('service/kategori.php')); exit;
}

// Hapus produk terpilih
if ($aksi === 'delete_produk' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = $_POST['produk_ids'] ?? [];
    $ids = array_map('intval', $ids);
    $ids = array_filter($ids);
    if (!empty($ids)) {
        $in = implode(',', $ids);
        $db->query("DELETE FROM produk_investasi WHERE id IN ($in)");
    }
    $_SESSION['result'] = ['response'=>'success','title'=>'Berhasil!','msg'=>count($ids).' produk dihapus.'];
    header('Location: '.admin_url('service/kategori.php')); exit;
}

// Hapus kategori (hanya jika sudah kosong)
if ($aksi === 'delete' && isset($_GET['id'])) {
    $id  = (int)$_GET['id'];
    $cek = (int)mysqli_fetch_assoc($db->query("SELECT COUNT(*) AS c FROM produk_investasi WHERE kategori_id=$id"))['c'];
    if ($cek > 0) {
        $_SESSION['result'] = ['response'=>'error','title'=>'Gagal!','msg'=>"Masih ada $cek produk. Hapus produknya dulu."];
    } else {
        $db->query("DELETE FROM produk_kategori WHERE id=$id");
        $_SESSION['result'] = ['response'=>'success','title'=>'Berhasil!','msg'=>'Kategori dihapus.'];
    }
    header('Location: '.admin_url('service/kategori.php')); exit;
}

/* ------------------------------------------------------------
   READ
   ------------------------------------------------------------ */
require __DIR__ . '/../../app/views/layouts/header_admin.php';

$semua = [];
$r = $db->query("SELECT * FROM produk_kategori ORDER BY urutan ASC, id ASC");
while ($row = mysqli_fetch_assoc($r)) {
    $pr = $db->query("SELECT id, nama_produk, harga FROM produk_investasi WHERE kategori_id={$row['id']} ORDER BY harga ASC");
    $row['produk'] = [];
    while ($p = mysqli_fetch_assoc($pr)) $row['produk'][] = $p;
    $row['jml'] = count($row['produk']);
    $semua[] = $row;
}

$total_kategori = count($semua);
$total_produk = 0;
$total_locked = 0;
$total_hidden = 0;
foreach ($semua as $k) {
    $total_produk += (int)$k['jml'];
    if (!empty($k['is_locked'])) $total_locked++;
    if (!empty($k['is_hidden'])) $total_hidden++;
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
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.category-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 88% 12%,rgba(37,99,235,.26),transparent 34%),radial-gradient(circle at 15% 78%,rgba(14,165,233,.14),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}.category-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.category-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 46%,#071c35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}.category-hero::before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.13) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}.category-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.category-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.category-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.category-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-actions{display:flex;gap:9px;flex-wrap:wrap}.hero-action{border:0;height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 56%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}.hero-action.secondary{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.12);box-shadow:none}.hero-action.danger{background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 20px 42px rgba(225,29,72,.25)}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:19px;height:19px}.category-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.category-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.category-tabs{display:flex;flex-wrap:wrap;gap:8px;padding:16px 18px 0}.category-tabs a{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.category-tabs a:hover,.category-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.category-table-wrap{padding:16px 18px 18px;overflow:auto}.category-table{width:100%;min-width:1060px;border-collapse:separate;border-spacing:0 10px;color:#fff}.category-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.category-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.category-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.category-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.category-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.category-name b{display:block;color:#fff;font-size:14px;font-weight:950}.category-name small{display:block;margin-top:5px;color:#8da1c4;font-size:11px;font-weight:800;line-height:1.45;max-width:320px}.status-pill{height:31px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;font-size:11px;font-weight:950;white-space:nowrap}.status-pill svg{width:14px;height:14px}.status-pill.locked{color:#fecaca;background:rgba(244,63,94,.14);border:1px solid rgba(244,63,94,.22)}.status-pill.free{color:#86efac;background:rgba(34,197,94,.14);border:1px solid rgba(34,197,94,.22)}.status-pill.hidden{color:#c4b5fd;background:rgba(139,92,246,.14);border:1px solid rgba(139,92,246,.22)}.status-pill.visible{color:#bae6fd;background:rgba(56,189,248,.14);border:1px solid rgba(56,189,248,.22)}.status-stack{display:flex;flex-wrap:wrap;gap:7px}.order-chip,.product-chip{height:31px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;font-size:11px;font-weight:950}.order-chip{color:#fde68a;background:rgba(245,158,11,.14);border:1px solid rgba(245,158,11,.22)}.product-chip{color:#bae6fd;background:rgba(56,189,248,.14);border:1px solid rgba(56,189,248,.22)}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:inline-flex;align-items:center;justify-content:center;gap:7px;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s;padding:0 12px;font-weight:950;font-size:12px}.action-btn svg{width:17px;height:17px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-edit{background:rgba(14,165,233,.16)}.action-delete{background:rgba(244,63,94,.16)}.empty-category{margin:16px 18px 18px;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-header.danger-head{background:linear-gradient(135deg,#3f0d1d,#881337 52%,#e11d48)!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-footer{border-color:rgba(255,255,255,.08)!important;background:rgba(3,7,18,.86)!important}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.premium-field{display:block;margin:0;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.premium-field span{display:block;margin-bottom:9px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.premium-field small{display:block;margin-top:7px;color:#8da1c4!important;font-size:12px;font-weight:750}.field-wide{grid-column:1/-1}.premium-field .form-control,.premium-field textarea{border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.premium-field .form-control{height:46px!important}.premium-field textarea{min-height:84px!important}.premium-field input::placeholder,.premium-field textarea::placeholder{color:#6f7f9d!important}.switch-panel{display:grid;gap:10px}.premium-switch{display:flex;align-items:center;gap:12px;padding:13px;border-radius:18px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);cursor:pointer}.premium-switch .custom-control{min-height:auto;padding-left:0}.premium-switch input{position:absolute;opacity:0}.premium-switch .switch-ui{width:48px;height:28px;border-radius:999px;background:rgba(148,163,184,.25);border:1px solid rgba(255,255,255,.12);position:relative;transition:.2s;flex:0 0 48px}.premium-switch .switch-ui::after{content:"";position:absolute;width:20px;height:20px;border-radius:50%;left:4px;top:3px;background:#cbd5e1;transition:.2s}.premium-switch input:checked + .switch-ui{background:linear-gradient(135deg,#38bdf8,#2563eb);box-shadow:0 0 0 5px rgba(56,189,248,.12)}.premium-switch input:checked + .switch-ui::after{left:22px;background:#fff}.premium-switch b{display:block;color:#fff;font-size:13px;font-weight:950}.premium-switch small{display:block;color:#8da1c4!important;font-size:11px;font-weight:750;margin-top:2px}.btn-premium{height:44px;border:0;border-radius:15px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950;padding:0 16px;display:inline-flex;align-items:center;justify-content:center;gap:8px}.btn-premium.danger{background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 16px 34px rgba(225,29,72,.28)}.btn-premium.muted{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.12);box-shadow:none}.btn-premium:disabled{opacity:.45;cursor:not-allowed}.delete-safe{padding:22px;border-radius:24px;text-align:center;background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.17)}.delete-safe i{font-size:2.4rem;color:#22c55e}.delete-safe p{color:#dbeafe;font-weight:850;margin:10px 0 0}.delete-warning{padding:13px 14px;border-radius:18px;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.24);color:#fde68a;font-size:13px;font-weight:850;line-height:1.55}.delete-tools{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:14px 0 10px}.delete-tools label{margin:0;color:#fff;font-weight:950}.delete-tools .tools-btns{display:flex;gap:7px;flex-wrap:wrap}.list-produk-premium{max-height:280px;overflow-y:auto;border:1px solid rgba(255,255,255,.1);border-radius:20px;background:rgba(4,8,20,.62);padding:8px}.produk-check-row{display:flex;align-items:center;padding:11px;border-radius:15px;background:rgba(255,255,255,.045);border:1px solid rgba(255,255,255,.07);margin-bottom:7px}.produk-check-row:last-child{margin-bottom:0}.produk-check-row .custom-control-label{color:#fff!important;font-weight:900}.produk-check-row .text-muted{color:#8da1c4!important}.selected-counter{color:#a8b3cf!important;font-size:12px;font-weight:850}.modal hr{border-color:rgba(255,255,255,.09)!important}.modal .text-muted{color:#8da1c4!important}.modal .custom-control-label::before{background:rgba(255,255,255,.08)!important;border-color:rgba(125,211,252,.26)!important}.modal .custom-control-input:checked~.custom-control-label::before{background:#2563eb!important;border-color:#38bdf8!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.category-shell{padding:0}.category-hero{border-radius:24px;padding:18px}.category-hero-inner{display:block}.category-hero h1{font-size:30px}.hero-actions{margin-top:16px}.hero-action{width:100%;justify-content:center}.category-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.board-head{display:block}.category-table-wrap{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.form-grid{grid-template-columns:1fr}.field-wide{grid-column:auto}.delete-tools{display:block}.delete-tools .tools-btns{margin-top:10px}}
@media(max-width:520px){.category-stats{grid-template-columns:1fr}.category-hero h1{font-size:28px}.category-tabs a{flex:1;justify-content:center}.action-btn span{display:none}.modal-dialog{margin:12px}.modal-title{font-size:18px!important}}
</style>

<div class="category-bg-grid"></div>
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

<main class="category-shell">
    <section class="category-hero">
        <div class="category-hero-inner">
            <div>
                <span class="category-kicker"><i></i> Category Control</span>
                <h1>Manajemen Kategori</h1>
                <div class="hero-meta">
                    <span><?= number_format($total_kategori, 0, ',', '.'); ?> kategori</span>
                    <span><?= number_format($total_produk, 0, ',', '.'); ?> produk terkait</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
            <div class="hero-actions">
                <a href="<?= admin_url('service/'); ?>" class="hero-action secondary">
                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg>
                    Produk
                </a>
                <button type="button" class="hero-action" data-toggle="modal" data-target="#mod-tambah">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    Tambah Kategori
                </button>
            </div>
        </div>
    </section>

    <section class="category-stats" aria-label="Ringkasan kategori">
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></div><span>Total Kategori</span><strong><?= number_format($total_kategori, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></div><span>Total Produk</span><strong><?= number_format($total_produk, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/></svg></div><span>Profit Lock</span><strong><?= number_format($total_locked, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 3l18 18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.6 10.6A2 2 0 0012 14a2 2 0 001.4-.6M9.9 4.24A9.8 9.8 0 0112 4c5 0 9 4.5 10 8- .43 1.5-1.42 3.1-2.8 4.4M6.2 6.2C4.1 7.55 2.7 9.9 2 12c1 3.5 5 8 10 8 1.8 0 3.45-.58 4.85-1.48"/></svg></div><span>Hidden</span><strong><?= number_format($total_hidden, 0, ',', '.'); ?></strong></article>
    </section>

    <section class="category-board">
        <div class="board-head">
            <div class="board-title">
                <b>Daftar Kategori</b>
                <span>Kelola kategori, lock profit, hidden, urutan, dan produk terkait</span>
            </div>
        </div>

        <div class="category-tabs">
            <a href="<?= admin_url('service/'); ?>">Produk</a>
            <a href="<?= admin_url('service/kategori.php'); ?>" class="active">Kategori</a>
        </div>

        <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>

        <?php if (empty($semua)): ?>
            <div class="empty-category"><b>Belum ada kategori</b><br>Silakan tambah kategori baru terlebih dahulu.</div>
        <?php else: ?>
            <div class="category-table-wrap">
                <table class="category-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Status</th>
                            <th>Urutan</th>
                            <th>Produk</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($semua as $k): ?>
                        <tr>
                            <td><span class="category-id">#<?= (int)$k['id']; ?></span></td>
                            <td class="category-name">
                                <b><?= htmlspecialchars($k['nama']); ?></b>
                                <small><?= htmlspecialchars($k['deskripsi'] ?: 'Tidak ada deskripsi.'); ?></small>
                            </td>
                            <td>
                                <div class="status-stack">
                                    <?php if ($k['is_locked']): ?>
                                        <span class="status-pill locked"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V7a4 4 0 018 0v4"/></svg>Profit Lock</span>
                                    <?php else: ?>
                                        <span class="status-pill free"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 019.5-2.2"/><rect x="5" y="11" width="14" height="10" rx="2"/></svg>Bebas</span>
                                    <?php endif; ?>

                                    <?php if ($k['is_hidden']): ?>
                                        <span class="status-pill hidden"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 3l18 18"/><path stroke-linecap="round" d="M10.6 10.6A2 2 0 0012 14a2 2 0 001.4-.6"/></svg>Hidden</span>
                                    <?php else: ?>
                                        <span class="status-pill visible"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>Visible</span>
                                    <?php endif; ?>

                                    <?php if ($k['syarat']): ?>
                                        <span class="status-pill visible">Kategori Dasar</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><span class="order-chip">Urutan <?= (int)$k['urutan']; ?></span></td>
                            <td><span class="product-chip"><?= (int)$k['jml']; ?> produk</span></td>
                            <td>
                                <div class="action-row">
                                    <button type="button" class="action-btn action-edit" onclick='bukaEdit(<?= htmlspecialchars(json_encode([
                                        'id'        => $k['id'],
                                        'nama'      => $k['nama'],
                                        'deskripsi' => $k['deskripsi'],
                                        'is_locked' => $k['is_locked'],
                                        'syarat'    => $k['syarat'],
                                        'urutan'    => $k['urutan'],
                                        'is_hidden' => $k['is_hidden'],
                                    ]), ENT_QUOTES) ?>)'>
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                        <span>Edit</span>
                                    </button>
                                    <button type="button" class="action-btn action-delete" onclick='bukaHapus(<?= htmlspecialchars(json_encode([
                                        'id'     => $k['id'],
                                        'nama'   => $k['nama'],
                                        'jml'    => $k['jml'],
                                        'produk' => $k['produk'],
                                    ]), ENT_QUOTES) ?>)'>
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<!-- ============================================================
     MODAL TAMBAH
     ============================================================ -->
<div class="modal fade" id="mod-tambah" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
    <form method="POST" action="<?= admin_url('service/kategori.php?action=add') ?>">
      <input type="hidden" name="action" value="add">
      <div class="modal-header">
        <h5 class="modal-title"><i class="ft-plus mr-1"></i> Tambah Kategori</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-grid">
            <label class="premium-field field-wide">
                <span>Nama Kategori <b class="text-danger">*</b></span>
                <input type="text" name="nama" class="form-control" placeholder="cth: Kategori Premium" required>
            </label>
            <label class="premium-field field-wide">
                <span>Deskripsi</span>
                <textarea name="deskripsi" class="form-control" rows="2" placeholder="Tulis keterangan singkat kategori..."></textarea>
            </label>
            <label class="premium-field">
                <span>Urutan Tampil</span>
                <input type="number" name="urutan" class="form-control" value="0" min="0">
                <small>Angka lebih kecil tampil lebih dulu.</small>
            </label>
            <div class="switch-panel">
                <label class="premium-switch">
                    <input type="checkbox" id="t-lock" name="is_locked" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Profit Lock</b><small>Profit dikunci hingga masa aktif habis.</small></span>
                </label>
                <label class="premium-switch">
                    <input type="checkbox" id="t-syarat" name="syarat" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Kategori Dasar</b><small>Tidak perlu syarat beli.</small></span>
                </label>
                <label class="premium-switch">
                    <input type="checkbox" id="t-hidden" name="is_hidden" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Hidden</b><small>Sembunyikan kategori dari tampilan user.</small></span>
                </label>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-premium muted" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn-premium">
          <i class="ft-save mr-1"></i> Simpan
        </button>
      </div>
    </form>
  </div></div>
</div>

<!-- ============================================================
     MODAL EDIT
     ============================================================ -->
<div class="modal fade" id="mod-edit" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
    <form method="POST" action="<?= admin_url('service/kategori.php?action=update') ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="e-id">
      <div class="modal-header">
        <h5 class="modal-title"><i class="ft-edit mr-1"></i> Edit Kategori</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <div class="form-grid">
            <label class="premium-field field-wide">
                <span>Nama Kategori <b class="text-danger">*</b></span>
                <input type="text" name="nama" id="e-nama" class="form-control" required>
            </label>
            <label class="premium-field field-wide">
                <span>Deskripsi</span>
                <textarea name="deskripsi" id="e-des" class="form-control" rows="2"></textarea>
            </label>
            <label class="premium-field">
                <span>Urutan Tampil</span>
                <input type="number" name="urutan" id="e-urt" class="form-control" min="0">
                <small>Angka lebih kecil tampil lebih dulu.</small>
            </label>
            <div class="switch-panel">
                <label class="premium-switch">
                    <input type="checkbox" id="e-lock" name="is_locked" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Profit Lock</b><small>Disinkronkan ke semua produk dalam kategori.</small></span>
                </label>
                <label class="premium-switch">
                    <input type="checkbox" id="e-syarat" name="syarat" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Kategori Dasar</b><small>Tidak perlu syarat beli.</small></span>
                </label>
                <label class="premium-switch">
                    <input type="checkbox" id="e-hidden" name="is_hidden" value="1">
                    <span class="switch-ui"></span>
                    <span><b>Hidden</b><small>Sembunyikan kategori dari tampilan user.</small></span>
                </label>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-premium muted" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn-premium">
          <i class="ft-save mr-1"></i> Perbarui
        </button>
      </div>
    </form>
  </div></div>
</div>

<!-- ============================================================
     MODAL HAPUS
     ============================================================ -->
<div class="modal fade" id="mod-hapus" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content">

    <div class="modal-header danger-head">
      <h5 class="modal-title">
        <i class="ft-trash-2 mr-1"></i>
        Hapus Kategori: <span id="h-nama-kat" class="font-weight-bold"></span>
      </h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>

    <div class="modal-body">
      <div id="h-kosong" style="display:none" class="delete-safe">
        <i class="ft-check-circle"></i>
        <p>Kategori ini tidak memiliki produk.<br>Aman untuk dihapus.</p>
      </div>

      <div id="h-ada-produk" style="display:none">
        <div class="delete-warning">
          <i class="ft-alert-triangle mr-1"></i>
          Kategori ini masih memiliki <strong id="h-jml-produk"></strong>.
          Pilih produk yang ingin dihapus terlebih dahulu, atau pilih semua sekaligus.
        </div>

        <div class="delete-tools">
          <label>Daftar Produk</label>
          <div class="tools-btns">
            <button type="button" class="btn-premium danger" onclick="pilihSemua(true)">Pilih Semua</button>
            <button type="button" class="btn-premium muted" onclick="pilihSemua(false)">Batal Semua</button>
          </div>
        </div>

        <form id="form-hapus-produk" method="POST" action="<?= admin_url('service/kategori.php?action=delete_produk') ?>">
          <input type="hidden" name="action" value="delete_produk">
          <div id="h-list-produk" class="list-produk-premium"><!-- diisi JS --></div>

          <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:10px">
            <small class="selected-counter"><span id="h-terpilih">0</span> produk dipilih</small>
            <button type="submit" class="btn-premium danger" id="btn-hapus-produk" disabled onclick="return confirm('Hapus produk yang dipilih?')">
              <i class="ft-trash mr-1"></i> Hapus Produk Terpilih
            </button>
          </div>
        </form>

        <hr>
        <div class="text-center">
          <small class="text-muted d-block mb-2">Setelah semua produk dihapus, kategori bisa dihapus.</small>
        </div>
      </div>
    </div>

    <div class="modal-footer d-flex justify-content-between">
      <a id="btn-hapus-kat" href="#" class="btn-premium danger" style="display:none" onclick="return confirm('Yakin hapus kategori ini permanen?')">
        <i class="ft-trash mr-1"></i> Hapus Kategori Sekarang
      </a>
      <button type="button" class="btn-premium muted ml-auto" data-dismiss="modal">Tutup</button>
    </div>

  </div></div>
</div>

<!-- ============================================================
     JAVASCRIPT
     ============================================================ -->
<script>
function bukaEdit(d) {
    document.getElementById('e-id').value       = d.id;
    document.getElementById('e-nama').value     = d.nama;
    document.getElementById('e-des').value      = d.deskripsi || '';
    document.getElementById('e-urt').value      = d.urutan;
    document.getElementById('e-lock').checked   = d.is_locked == 1;
    document.getElementById('e-syarat').checked = d.syarat == 1;
    document.getElementById('e-hidden').checked = d.is_hidden == 1;
    $('#mod-edit').modal('show');
}

function bukaHapus(d) {
    var baseUrl = '<?= admin_url('service/kategori.php') ?>';

    $('#h-nama-kat').text(d.nama);
    $('#btn-hapus-kat').attr('href', baseUrl + '?action=delete&id=' + d.id);

    if (parseInt(d.jml) === 0) {
        $('#h-kosong').show();
        $('#h-ada-produk').hide();
        $('#btn-hapus-kat').show();
    } else {
        $('#h-kosong').hide();
        $('#h-ada-produk').show();
        $('#btn-hapus-kat').hide();
        $('#h-jml-produk').text(d.jml + ' produk');

        var html = '';
        $.each(d.produk, function(i, p) {
            var harga = 'Rp ' + parseInt(p.harga || 0).toLocaleString('id-ID');
            var safeName = $('<span>').text(p.nama_produk).html();
            html += '<div class="produk-check-row">'
                  + '<div class="custom-control custom-checkbox">'
                  + '<input type="checkbox" class="custom-control-input chk-produk" '
                  + 'id="chk-' + p.id + '" name="produk_ids[]" value="' + p.id + '">'
                  + '<label class="custom-control-label" for="chk-' + p.id + '">'
                  + '<span class="font-weight-bold">' + safeName + '</span>'
                  + ' &mdash; <span class="text-muted">' + harga + '</span>'
                  + '</label>'
                  + '</div>'
                  + '</div>';
        });
        $('#h-list-produk').html(html);
        updateTerpilih();
        $('#h-list-produk').off('change').on('change', '.chk-produk', updateTerpilih);
    }

    $('#mod-hapus').modal('show');
}

function pilihSemua(val) {
    $('.chk-produk').prop('checked', val);
    updateTerpilih();
}

function updateTerpilih() {
    var n = $('.chk-produk:checked').length;
    $('#h-terpilih').text(n);
    $('#btn-hapus-produk').prop('disabled', n === 0);
}

$(function(){
    $('form').on('submit',function(){
        $(this).find('[type="submit"]').prop('disabled',true);
    });
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
