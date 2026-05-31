<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

// ========== CONFIGURATION ==========
$UPLOAD_PATH = '../../assets/images/banners/'; // Path untuk upload banner
$UPLOAD_URL = base_url('assets/images/banners/'); // URL untuk akses banner

// Create upload directory if not exists
if (!file_exists($UPLOAD_PATH)) {
    mkdir($UPLOAD_PATH, 0755, true);
}

// ========== HANDLE AJAX REQUEST ==========
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    // GET BANNER DATA FOR EDIT
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_banner') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $query = mysqli_query($db, "SELECT * FROM banners WHERE id = $id");
        if ($banner = mysqli_fetch_assoc($query)) {
            // Parse display_text
            $lines = explode("\n", $banner['display_text']);
            $banner['title'] = isset($lines[0]) ? $lines[0] : '';
            $banner['subtitle'] = isset($lines[1]) ? $lines[1] : '';
            $banner['footer'] = isset($lines[2]) ? $lines[2] : '';
            echo json_encode(['success' => true, 'data' => $banner]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Banner tidak ditemukan']);
        }
        exit;
    }
    
    // ADD BANNER
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
        $image_type = isset($_POST['image_type']) ? protect($_POST['image_type']) : 'url';
        $image_url = '';
        
        // Handle image upload or URL
        if ($image_type === 'upload' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $file = $_FILES['image_file'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            
            if (!in_array($file['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'msg' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, atau GIF']);
                exit;
            }
            
            if ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
                echo json_encode(['success' => false, 'msg' => 'Ukuran file maksimal 2MB']);
                exit;
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'banner_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = $UPLOAD_PATH . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $image_url = $UPLOAD_URL . $filename;
            } else {
                echo json_encode(['success' => false, 'msg' => 'Gagal upload file']);
                exit;
            }
        } elseif ($image_type === 'url') {
            $image_url = isset($_POST['image_url']) ? protect(trim($_POST['image_url'])) : '';
            if (empty($image_url)) {
                echo json_encode(['success' => false, 'msg' => 'URL gambar tidak boleh kosong']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'msg' => 'Pilih metode gambar (upload atau URL)']);
            exit;
        }
        
        // Build display_text from title, subtitle, footer
        $title = isset($_POST['title']) ? protect(trim($_POST['title'])) : '';
        $subtitle = isset($_POST['subtitle']) ? protect(trim($_POST['subtitle'])) : '';
        $footer = isset($_POST['footer']) ? protect(trim($_POST['footer'])) : '';
        
        $display_text_parts = array_filter([$title, $subtitle, $footer]);
        $display_text = implode("\n", $display_text_parts);
        
        $link_url = isset($_POST['link_url']) ? protect(trim($_POST['link_url'])) : '#';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $order_position = isset($_POST['order_position']) ? (int)$_POST['order_position'] : 0;
        
        $insert = mysqli_query($db, "INSERT INTO banners (image_url, display_text, is_active, link_url, order_position, created_at) 
                                     VALUES ('$image_url', '$display_text', $is_active, '$link_url', $order_position, NOW())");
        
        if ($insert) {
            echo json_encode(['success' => true, 'msg' => 'Banner berhasil ditambahkan']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menambahkan banner']);
        }
        exit;
    }
    
    // UPDATE BANNER
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        $image_type = isset($_POST['image_type']) ? protect($_POST['image_type']) : 'url';
        $image_url = '';
        $update_image = false;
        
        // Handle image update
        if ($image_type === 'upload' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $file = $_FILES['image_file'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            
            if (!in_array($file['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'msg' => 'Tipe file tidak diizinkan']);
                exit;
            }
            
            if ($file['size'] > 2 * 1024 * 1024) {
                echo json_encode(['success' => false, 'msg' => 'Ukuran file maksimal 2MB']);
                exit;
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'banner_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = $UPLOAD_PATH . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $image_url = $UPLOAD_URL . $filename;
                $update_image = true;
                
                // Delete old image if it was uploaded
                $old_banner = mysqli_fetch_assoc(mysqli_query($db, "SELECT image_url FROM banners WHERE id = $id"));
                if ($old_banner && strpos($old_banner['image_url'], $UPLOAD_URL) !== false) {
                    $old_file = str_replace($UPLOAD_URL, $UPLOAD_PATH, $old_banner['image_url']);
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            }
        } elseif ($image_type === 'url' && !empty($_POST['image_url'])) {
            $image_url = protect(trim($_POST['image_url']));
            $update_image = true;
        }
        
        // Build display_text
        $title = isset($_POST['title']) ? protect(trim($_POST['title'])) : '';
        $subtitle = isset($_POST['subtitle']) ? protect(trim($_POST['subtitle'])) : '';
        $footer = isset($_POST['footer']) ? protect(trim($_POST['footer'])) : '';
        
        $display_text_parts = array_filter([$title, $subtitle, $footer]);
        $display_text = implode("\n", $display_text_parts);
        
        $link_url = isset($_POST['link_url']) ? protect(trim($_POST['link_url'])) : '#';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $order_position = isset($_POST['order_position']) ? (int)$_POST['order_position'] : 0;
        
        $update_sql = "UPDATE banners SET 
                      display_text = '$display_text',
                      is_active = $is_active,
                      link_url = '$link_url',
                      order_position = $order_position";
        
        if ($update_image) {
            $update_sql .= ", image_url = '$image_url'";
        }
        
        $update_sql .= " WHERE id = $id";
        
        $update = mysqli_query($db, $update_sql);
        
        if ($update) {
            echo json_encode(['success' => true, 'msg' => 'Banner berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal mengupdate banner']);
        }
        exit;
    }
    
    // DELETE BANNER
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        // Get banner data to delete image file
        $banner = mysqli_fetch_assoc(mysqli_query($db, "SELECT image_url FROM banners WHERE id = $id"));
        
        $delete = mysqli_query($db, "DELETE FROM banners WHERE id = $id");
        
        if ($delete) {
            // Delete image file if it was uploaded
            if ($banner && strpos($banner['image_url'], $UPLOAD_URL) !== false) {
                $file = str_replace($UPLOAD_URL, $UPLOAD_PATH, $banner['image_url']);
                if (file_exists($file)) {
                    unlink($file);
                }
            }
            echo json_encode(['success' => true, 'msg' => 'Banner berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menghapus banner']);
        }
        exit;
    }
    
    exit;
}

// ========== REGULAR PAGE ==========
$page_type = 'banner';
$page_name = 'Kelola Banner';

$banner_stats = mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_total FROM banners")) ?: [];
$total_banners = (int)($banner_stats['total'] ?? 0);
$active_banners = (int)($banner_stats['active_total'] ?? 0);
$inactive_banners = max(0, $total_banners - $active_banners);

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
require __DIR__ . '/../../app/views/layouts/header_admin.php';
?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.media-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(56,189,248,.045) 1px,transparent 1px),linear-gradient(rgba(139,92,246,.035) 1px,transparent 1px),linear-gradient(135deg,rgba(37,99,235,.16),transparent 42%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%}.admin-side-panel{display:none}.media-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.media-hero{position:relative;overflow:hidden;padding:24px;border-radius:32px;background:linear-gradient(135deg,#070914 0%,#101735 48%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.media-hero:before{content:"";position:absolute;inset:0;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.12) 52% 65%,transparent 65%);pointer-events:none}.media-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.media-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.media-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.media-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-action{height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border:0;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:19px;height:19px}.media-shell .content-body{margin-top:16px}.media-shell .row{margin-left:0;margin-right:0}.media-shell .col-md-12{padding-left:0;padding-right:0}.media-shell .card{overflow:hidden;border-radius:30px!important;background:rgba(255,255,255,.065)!important;border:1px solid rgba(255,255,255,.11)!important;box-shadow:0 30px 90px rgba(0,0,0,.28)!important;color:#fff}.media-shell .card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0!important;background:transparent!important;border:0!important}.media-shell .card-title{float:none!important;margin:0;color:#fff!important;font-size:24px;line-height:1;font-weight:950}.media-shell .card-header .btn{float:none!important}.media-shell .card-body{padding:16px 18px 18px!important;color:#fff}.media-shell .table-responsive{overflow:auto}.media-shell table{width:100%;min-width:1080px;border-collapse:separate!important;border-spacing:0 10px!important;color:#fff}.media-shell table th{padding:0 12px 6px!important;color:#94a3b8!important;font-size:11px!important;font-weight:950!important;text-transform:uppercase;border:0!important;background:transparent!important}.media-shell table td{padding:14px 12px!important;background:rgba(255,255,255,.065)!important;border-top:1px solid rgba(255,255,255,.08)!important;border-bottom:1px solid rgba(255,255,255,.08)!important;border-left:0!important;border-right:0!important;color:#dbeafe!important;font-size:13px;font-weight:750;vertical-align:middle}.media-shell table td:first-child{border-left:1px solid rgba(255,255,255,.08)!important;border-radius:18px 0 0 18px}.media-shell table td:last-child{border-right:1px solid rgba(255,255,255,.08)!important;border-radius:0 18px 18px 0}.media-shell table img{max-width:180px;border-radius:16px!important;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06)}.media-shell small,.media-shell .text-muted{color:#8da1c4!important}.media-shell b,.media-shell strong{color:#fff}.media-shell .badge{height:30px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;font-size:11px;font-weight:950}.media-shell .badge-success{color:#86efac;background:rgba(34,197,94,.14);border:1px solid rgba(34,197,94,.22)}.media-shell .badge-secondary{color:#cbd5e1;background:rgba(148,163,184,.13);border:1px solid rgba(148,163,184,.2)}.media-shell .btn,.modal .btn{border:0!important;border-radius:15px!important;font-weight:950!important;box-shadow:0 15px 34px rgba(0,0,0,.22)!important}.btn-bg-gradient-x-purple-blue,.btn-bg-gradient-x-blue-cyan,.btn-bg-gradient-x-blue-green{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed)!important;color:#fff!important}.btn-bg-gradient-x-red-pink{background:linear-gradient(135deg,#fb7185,#e11d48)!important;color:#fff!important}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}.modal label{display:block;margin:0 0 9px!important;color:#dbeafe!important;font-size:12px!important;font-weight:950!important;text-transform:uppercase}.modal .form-group{margin-bottom:13px!important;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.modal .form-group.text-right{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin:4px 0 0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important}.modal .form-control,.modal select{min-height:46px!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.modal select option{background:#0b1022;color:#fff}.modal .form-control::placeholder{color:#6f7f9d!important}.modal small,.modal .text-muted{color:#8da1c4!important}.modal .custom-control-label{color:#dbeafe!important;text-transform:none!important}.swal2-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-title{color:#fff!important;font-weight:950!important}.swal2-html-container{color:#a8b3cf!important;font-weight:750!important}.swal2-confirm{border-radius:15px!important;background:linear-gradient(135deg,#38bdf8,#2563eb)!important}.swal2-cancel{border-radius:15px!important;background:rgba(255,255,255,.1)!important}@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}@media(max-width:991px){.admin-side-panel{display:none!important}.media-shell{padding:0}.media-hero{border-radius:24px;padding:18px}.media-hero-inner{display:block}.media-hero h1{font-size:30px}.hero-action{width:100%;justify-content:center;margin-top:16px}.media-shell .card-header{display:block}.media-shell .card-header .btn{width:100%;margin-top:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal .form-group.text-right{display:grid!important}.modal .form-group.text-right .btn{width:100%!important}}
</style>
<style>
.media-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.media-shell .card{margin-top:16px}.media-shell .table-responsive{box-shadow:none!important;background:transparent!important;border:0!important;border-radius:0!important}.media-table{width:100%;min-width:1080px;border-collapse:separate!important;border-spacing:0 10px!important;color:#fff!important;background:transparent!important}.media-table thead,.media-table tbody,.media-table tr{background:transparent!important}.media-table th{padding:0 12px 6px!important;color:#94a3b8!important;font-size:11px!important;font-weight:950!important;text-transform:uppercase;border:0!important;background:transparent!important}.media-table td{padding:14px 12px!important;background:rgba(255,255,255,.065)!important;border-top:1px solid rgba(255,255,255,.08)!important;border-bottom:1px solid rgba(255,255,255,.08)!important;border-left:0!important;border-right:0!important;color:#dbeafe!important;font-size:13px;font-weight:750;vertical-align:middle}.media-table td:first-child{border-left:1px solid rgba(255,255,255,.08)!important;border-radius:18px 0 0 18px}.media-table td:last-child{border-right:1px solid rgba(255,255,255,.08)!important;border-radius:0 18px 18px 0}.media-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.media-preview{width:180px;max-width:100%;height:76px!important;object-fit:cover}.media-text b{display:inline;color:#fff;font-weight:950}.media-link{display:block;max-width:210px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px!important;border:1px solid rgba(255,255,255,.12)!important;display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075)!important;box-shadow:none!important;transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-edit{background:rgba(14,165,233,.16)!important}.action-delete{background:rgba(244,63,94,.16)!important}.empty-media{padding:46px 20px!important;text-align:center!important;color:#94a3b8!important}.content-body .card-header .btn{display:none!important}@media(max-width:991px){.media-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.content-body .card-header .btn{display:none!important}}@media(max-width:520px){.media-stats{grid-template-columns:1fr}.media-hero h1{font-size:28px}.media-preview{width:140px;height:62px!important}}
</style>

<div class="media-bg-grid"></div>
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
        <?php foreach ($nav_items as [$label, $href, $type, $icon_svg]): ?>
            <a href="<?= $href; ?>" class="side-link <?= $page_type === $type ? 'active' : ''; ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><?= $icon_svg; ?></svg>
                <?= htmlspecialchars($label); ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<main class="media-shell">
    <section class="media-hero">
        <div class="media-hero-inner">
            <div>
                <span class="media-kicker"><i></i> Visual Campaign</span>
                <h1>Banner Control</h1>
                <div class="hero-meta">
                    <span><?= number_format($total_banners, 0, ',', '.'); ?> banner</span>
                    <span><?= number_format($active_banners, 0, ',', '.'); ?> aktif</span>
                    <span><?= number_format($inactive_banners, 0, ',', '.'); ?> nonaktif</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
            <button type="button" class="hero-action" onclick="openAddModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah Banner
            </button>
        </div>
    </section>

    <section class="media-stats" aria-label="Ringkasan banner">
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 9h5M7 13h10M15 9h2"/></svg></div><span>Total Banner</span><strong><?= number_format($total_banners, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div><span>Aktif</span><strong><?= number_format($active_banners, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg></div><span>Nonaktif</span><strong><?= number_format($inactive_banners, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10"/></svg></div><span>Urutan Tampil</span><strong>ASC</strong></article>
    </section>

<div class="content-header row">
    <div class="content-header-left col-md-4 col-12 mb-2">
        <h3 class="content-header-title"><?= $page_name; ?></h3>
    </div>
    <div class="content-header-right col-md-8 col-12">
        <div class="breadcrumbs-top float-md-right">
            <div class="breadcrumb-wrapper mr-1">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="javascript:;"><?= base_title(); ?></a></li>
                    <li class="breadcrumb-item active">Banner</li>
                    <li class="breadcrumb-item active"><?= $page_name; ?></li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content-body">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title float-left"><?= $page_name; ?></h4>
                    <button class="btn btn-glow btn-sm btn-bg-gradient-x-purple-blue float-right" onclick="openAddModal()">
                        <i class="ft-plus mr-1"></i> Tambah Banner
                    </button>
                </div>
                <div class="card-body pt-0">
                    <div id="body-result"></div>
                    <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>
                    
                    <div class="table-responsive">
                        <table class="media-table">
                            <thead>
                                <tr class="text-uppercase">
                                    <th width="5%">ID</th>
                                    <th width="15%">Preview</th>
                                    <th width="20%">Display Text</th>
                                    <th width="15%">Link URL</th>
                                    <th width="10%">Status</th>
                                    <th width="10%">Urutan</th>
                                    <th width="15%">Tanggal</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = mysqli_query($db, "SELECT * FROM banners ORDER BY order_position ASC, id DESC");
                                
                                if (mysqli_num_rows($query) == 0) {
                                    echo '<tr><td colspan="8" class="empty-media">Belum ada banner.</td></tr>';
                                }
                                
                                while ($banner = mysqli_fetch_assoc($query)) {
                                    $status_color = $banner['is_active'] == 1 ? 'success' : 'secondary';
                                    $status_text = $banner['is_active'] == 1 ? 'Aktif' : 'Nonaktif';
                                ?>
                                    <tr>
                                        <td><span class="media-id">#<?= $banner['id']; ?></span></td>
                                        <td>
                                            <img src="<?= htmlspecialchars((string)$banner['image_url']); ?>" alt="Banner" class="img-fluid rounded media-preview">
                                        </td>
                                        <td class="media-text">
                                            <?php if (!empty($banner['display_text'])) {
                                                $lines = explode("\n", $banner['display_text']);
                                                echo '<small>';
                                                echo '<b>Title:</b> ' . (isset($lines[0]) ? $lines[0] : '-') . '<br>';
                                                echo '<b>Subtitle:</b> ' . (isset($lines[1]) ? $lines[1] : '-') . '<br>';
                                                echo '<b>Footer:</b> ' . (isset($lines[2]) ? $lines[2] : '-');
                                                echo '</small>';
                                            } else {
                                                echo '<span class="text-muted">Tidak ada teks</span>';
                                            } ?>
                                        </td>
                                        <td><small class="media-link"><?= htmlspecialchars((string)$banner['link_url']); ?></small></td>
                                        <td><span class="badge badge-<?= $status_color; ?>"><?= $status_text; ?></span></td>
                                        <td class="text-center"><?= $banner['order_position']; ?></td>
                                        <td class="text-nowrap">
                                            <small><?= date('d M Y H:i', strtotime($banner['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="action-row">
                                                <button type="button" class="action-btn action-edit" title="Edit" onclick="openEditModal(<?= $banner['id']; ?>)">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                                </button>
                                                <button type="button" class="action-btn action-delete" title="Hapus" onclick="deleteBanner(<?= $banner['id']; ?>)">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

 </main>

<!-- Modal Add/Edit Banner -->
<div class="modal fade" id="bannerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fa fa-image mr-2"></i> Tambah Banner</h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formBanner" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="bannerId" value="">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Metode Gambar <span class="text-danger">*</span></label>
                                <select class="form-control" name="image_type" id="imageType" required>
                                    <option value="url">URL Gambar</option>
                                    <option value="upload">Upload File</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="urlInput">
                                <label>URL Gambar <span class="text-danger">*</span></label>
                                <input type="url" class="form-control" name="image_url" id="imageUrl" placeholder="https://example.com/banner.jpg">
                                <small class="text-muted">Masukkan URL lengkap gambar banner</small>
                            </div>
                            
                            <div class="form-group" id="fileInput" style="display: none;">
                                <label>Upload Gambar <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" name="image_file" id="imageFile" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, GIF. Maks 2MB</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Link URL</label>
                                <input type="text" class="form-control" name="link_url" id="linkUrl" value="#" placeholder="#">
                                <small class="text-muted">URL tujuan saat banner diklik</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Display Text - Title</label>
                                <input type="text" class="form-control" name="title" id="displayTitle" placeholder="Contoh: PROMO SPESIAL">
                                <small class="text-muted">Baris pertama (opsional)</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Display Text - Subtitle</label>
                                <input type="text" class="form-control" name="subtitle" id="displaySubtitle" placeholder="Contoh: Diskon 50% Semua Produk">
                                <small class="text-muted">Baris kedua (opsional)</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Display Text - Footer</label>
                                <input type="text" class="form-control" name="footer" id="displayFooter" placeholder="Contoh: Berlaku hingga 31 Desember">
                                <small class="text-muted">Baris ketiga (opsional)</small>
                            </div>
                            
                            <small class="text-info d-block mb-2"><i class="ft-info mr-1"></i> Kosongkan semua field Display Text jika tidak ingin menampilkan teks</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Urutan Tampil</label>
                                <input type="number" class="form-control" name="order_position" id="orderPosition" value="0" min="0">
                                <small class="text-muted">Angka lebih kecil tampil lebih dulu</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <div class="custom-control custom-checkbox mt-2">
                                    <input type="checkbox" class="custom-control-input" name="is_active" id="isActive" checked>
                                    <label class="custom-control-label" for="isActive">Aktif</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="modal-result"></div>
                    
                    <div class="form-group text-right mb-0">
                        <button type="button" class="btn btn-glow btn-sm btn-bg-gradient-x-red-pink" data-dismiss="modal">
                            <i class="ft-x mr-1"></i>Batal
                        </button>
                        <button type="submit" id="btnSubmit" class="btn btn-glow btn-sm btn-bg-gradient-x-blue-green">
                            <i class="ft-save mr-1"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
// Helper function untuk notifikasi (fallback jika toastr tidak ada)
function showNotification(type, message) {
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

// Toggle between URL and File input
$('#imageType').on('change', function() {
    if ($(this).val() === 'url') {
        $('#urlInput').show();
        $('#fileInput').hide();
        $('#imageUrl').prop('required', true);
        $('#imageFile').prop('required', false).val('');
    } else {
        $('#urlInput').hide();
        $('#fileInput').show();
        $('#imageUrl').prop('required', false);
        $('#imageFile').prop('required', true);
    }
});

// Prevent modal from closing when clicking backdrop during upload
$('#bannerModal').on('hide.bs.modal', function (e) {
    if ($('#btnSubmit').prop('disabled')) {
        e.preventDefault();
        showNotification('warning', 'Mohon tunggu hingga proses upload selesai');
        return false;
    }
});

// Open Add Modal
function openAddModal() {
    $('#modalTitle').html('<i class="fa fa-plus mr-2"></i> Tambah Banner');
    $('#formAction').val('add');
    $('#bannerId').val('');
    $('#formBanner')[0].reset();
    $('#imageType').val('url').trigger('change');
    $('#isActive').prop('checked', true);
    $('#modal-result').html('');
    $('#bannerModal').modal('show');
}

// Open Edit Modal
function openEditModal(id) {
    $('#modalTitle').html('<i class="fa fa-edit mr-2"></i> Edit Banner');
    $('#formAction').val('update');
    $('#bannerId').val(id);
    $('#modal-result').html('');
    
    $.ajax({
        url: window.location.href,
        method: 'GET',
        data: { action: 'get_banner', id: id },
        dataType: 'json',
        beforeSend: function() {
            $('#formBanner').find('input, select, button').prop('disabled', true);
        },
        success: function(response) {
            if (response.success) {
                const banner = response.data;
                
                // Check if URL or uploaded file
                if (banner.image_url.indexOf('<?= $UPLOAD_URL; ?>') !== -1) {
                    $('#imageType').val('url');
                } else {
                    $('#imageType').val('url');
                }
                $('#imageType').trigger('change');
                
                $('#imageUrl').val(banner.image_url);
                $('#linkUrl').val(banner.link_url);
                $('#displayTitle').val(banner.title || '');
                $('#displaySubtitle').val(banner.subtitle || '');
                $('#displayFooter').val(banner.footer || '');
                $('#orderPosition').val(banner.order_position);
                $('#isActive').prop('checked', banner.is_active == 1);
                
                $('#bannerModal').modal('show');
            } else {
                showNotification('error', response.msg);
            }
        },
        error: function() {
            showNotification('error', 'Gagal memuat data banner');
        },
        complete: function() {
            $('#formBanner').find('input, select, button').prop('disabled', false);
        }
    });
}

// Submit Form
$('#formBanner').on('submit', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    // Validasi form
    const imageType = $('#imageType').val();
    const imageUrl = $('#imageUrl').val().trim();
    const imageFile = $('#imageFile')[0].files[0];
    
    if (imageType === 'url' && !imageUrl) {
        showNotification('error', 'URL gambar tidak boleh kosong');
        return false;
    }
    
    if (imageType === 'upload' && !imageFile && $('#formAction').val() === 'add') {
        showNotification('error', 'Silakan pilih file gambar');
        return false;
    }
    
    const formData = new FormData(this);
    const $submitBtn = $('#formBanner').find('button[type="submit"]');
    const originalBtnText = $submitBtn.html();
    
    $.ajax({
        url: window.location.href,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        cache: false,
        beforeSend: function() {
            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i>Menyimpan...');
            $('#formBanner').find('input, select, textarea').prop('disabled', true);
        },
        success: function(response) {
            if (response.success) {
                showNotification('success', response.msg);
                $('#bannerModal').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                showNotification('error', response.msg);
                $submitBtn.prop('disabled', false).html(originalBtnText);
                $('#formBanner').find('input, select, textarea').prop('disabled', false);
            }
        },
        error: function(xhr, status, error) {
            console.error('Upload error:', error);
            showNotification('error', 'Terjadi kesalahan saat menyimpan banner. Silakan coba lagi.');
            $submitBtn.prop('disabled', false).html(originalBtnText);
            $('#formBanner').find('input, select, textarea').prop('disabled', false);
        }
    });
    
    return false;
});

// Delete Banner
function deleteBanner(id) {
    if (!confirm('Yakin ingin menghapus banner ini?')) {
        return;
    }
    
    $.ajax({
        url: window.location.href,
        method: 'POST',
        data: { action: 'delete', id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showNotification('success', response.msg);
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                showNotification('error', response.msg);
            }
        },
        error: function() {
            showNotification('error', 'Terjadi kesalahan saat menghapus banner');
        }
    });
}
</script>

<?php
require __DIR__ . '/../../app/views/layouts/footer_admin.php';
?>
