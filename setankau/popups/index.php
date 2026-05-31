<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

// ========== CONFIGURATION ==========
$UPLOAD_PATH = '../../assets/images/popups/'; // Path untuk upload popup image
$UPLOAD_URL = base_url('assets/images/popups/'); // URL untuk akses popup image

// Create upload directory if not exists
if (!file_exists($UPLOAD_PATH)) {
    mkdir($UPLOAD_PATH, 0755, true);
}

// ========== HANDLE AJAX REQUEST ==========
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    // GET POPUP DATA FOR EDIT
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_popup') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $query = mysqli_query($db, "SELECT * FROM news_popup WHERE id = $id");
        if ($popup = mysqli_fetch_assoc($query)) {
            echo json_encode(['success' => true, 'data' => $popup]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Popup tidak ditemukan']);
        }
        exit;
    }
    
    // ADD POPUP
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
        $title = isset($_POST['title']) ? protect(trim($_POST['title'])) : '';
        $description = isset($_POST['description']) ? protect(trim($_POST['description'])) : '';
        
        if (empty($title) || empty($description)) {
            echo json_encode(['success' => false, 'msg' => 'Title dan Description wajib diisi']);
            exit;
        }
        
        $image_url = '';
        $has_image = isset($_POST['has_image']) ? (int)$_POST['has_image'] : 0;
        
        // Handle image upload if exists
        if ($has_image && isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $file = $_FILES['image_file'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            
            if (!in_array($file['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'msg' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, atau GIF']);
                exit;
            }
            
           // Maksimal 10MB
        if ($file['size'] > 10 * 1024 * 1024) {
            echo json_encode([
                'success' => false,
                'msg' => 'Ukuran file maksimal 10MB'
            ]);
            exit;
        }
                    
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'popup_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = $UPLOAD_PATH . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $image_url = $UPLOAD_URL . $filename;
            } else {
                echo json_encode(['success' => false, 'msg' => 'Gagal upload file']);
                exit;
            }
        }
        
        $btn1_text  = isset($_POST['btn1_text'])  ? protect(trim($_POST['btn1_text']))  : NULL;
        $btn1_url   = isset($_POST['btn1_url'])   ? protect(trim($_POST['btn1_url']))   : NULL;
        $btn1_color = isset($_POST['btn1_color']) ? protect(trim($_POST['btn1_color'])) : '#1d6cf5';
        $btn1_style = isset($_POST['btn1_style']) ? protect(trim($_POST['btn1_style'])) : 'solid';
        $btn2_text  = isset($_POST['btn2_text'])  ? protect(trim($_POST['btn2_text']))  : NULL;
        $btn2_url   = isset($_POST['btn2_url'])   ? protect(trim($_POST['btn2_url']))   : NULL;
        $btn2_color = isset($_POST['btn2_color']) ? protect(trim($_POST['btn2_color'])) : '#64748b';
        $btn2_style = isset($_POST['btn2_style']) ? protect(trim($_POST['btn2_style'])) : 'outline';
        $is_active = 0;
        
        $image_sql       = empty($image_url) ? 'NULL' : "'$image_url'";
        $btn1_text_sql   = empty($btn1_text)   ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn1_text) . "'";
        $btn1_url_sql    = empty($btn1_url)    ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn1_url)  . "'";
        $btn1_color_esc  = mysqli_real_escape_string($db, $btn1_color);
        $btn1_style_esc  = mysqli_real_escape_string($db, $btn1_style);
        $btn2_text_sql   = empty($btn2_text)   ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn2_text) . "'";
        $btn2_url_sql    = empty($btn2_url)    ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn2_url)  . "'";
        $btn2_color_esc  = mysqli_real_escape_string($db, $btn2_color);
        $btn2_style_esc  = mysqli_real_escape_string($db, $btn2_style);
        
        $insert = mysqli_query($db, "INSERT INTO news_popup 
            (title, description, image,
             btn1_text, btn1_url, btn1_color, btn1_style,
             btn2_text, btn2_url, btn2_color, btn2_style,
             is_active, created_at) 
            VALUES ('$title', '$description', $image_sql,
                    $btn1_text_sql, $btn1_url_sql, '$btn1_color_esc', '$btn1_style_esc',
                    $btn2_text_sql, $btn2_url_sql, '$btn2_color_esc', '$btn2_style_esc',
                    $is_active, NOW())");
        
        if ($insert) {
            echo json_encode(['success' => true, 'msg' => 'Popup berhasil ditambahkan']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menambahkan popup: ' . mysqli_error($db)]);
        }
        exit;
    }
    
    // UPDATE POPUP
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        $title = isset($_POST['title']) ? protect(trim($_POST['title'])) : '';
        $description = isset($_POST['description']) ? protect(trim($_POST['description'])) : '';
        
        if (empty($title) || empty($description)) {
            echo json_encode(['success' => false, 'msg' => 'Title dan Description wajib diisi']);
            exit;
        }
        
        $image_url = '';
        $update_image = false;
        $has_image = isset($_POST['has_image']) ? (int)$_POST['has_image'] : 0;
        
        // Handle image update
        if ($has_image && isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $file = $_FILES['image_file'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            
            if (!in_array($file['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'msg' => 'Tipe file tidak diizinkan']);
                exit;
            }
            
            // Maksimal 10MB
        if ($file['size'] > 10 * 1024 * 1024) {
            echo json_encode([
                'success' => false,
                'msg' => 'Ukuran file maksimal 10MB'
            ]);
            exit;
        }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'popup_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = $UPLOAD_PATH . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $image_url = $UPLOAD_URL . $filename;
                $update_image = true;
                
                // Delete old image if it was uploaded
                $old_popup = mysqli_fetch_assoc(mysqli_query($db, "SELECT image FROM news_popup WHERE id = $id"));
                if ($old_popup && !empty($old_popup['image']) && strpos($old_popup['image'], $UPLOAD_URL) !== false) {
                    $old_file = str_replace($UPLOAD_URL, $UPLOAD_PATH, $old_popup['image']);
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            }
        } elseif (!$has_image) {
            // User wants to remove image
            $update_image = true;
            $image_url = NULL;
            
            // Delete old image
            $old_popup = mysqli_fetch_assoc(mysqli_query($db, "SELECT image FROM news_popup WHERE id = $id"));
            if ($old_popup && !empty($old_popup['image']) && strpos($old_popup['image'], $UPLOAD_URL) !== false) {
                $old_file = str_replace($UPLOAD_URL, $UPLOAD_PATH, $old_popup['image']);
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
        }
        
        $btn1_text   = isset($_POST['btn1_text'])   ? protect(trim($_POST['btn1_text']))   : NULL;
        $btn1_url    = isset($_POST['btn1_url'])    ? protect(trim($_POST['btn1_url']))    : NULL;
        $btn1_color  = isset($_POST['btn1_color'])  ? protect(trim($_POST['btn1_color']))  : '#1d6cf5';
        $btn1_style  = isset($_POST['btn1_style'])  ? protect(trim($_POST['btn1_style']))  : 'solid';
        $btn2_text   = isset($_POST['btn2_text'])   ? protect(trim($_POST['btn2_text']))   : NULL;
        $btn2_url    = isset($_POST['btn2_url'])    ? protect(trim($_POST['btn2_url']))    : NULL;
        $btn2_color  = isset($_POST['btn2_color'])  ? protect(trim($_POST['btn2_color']))  : '#64748b';
        $btn2_style  = isset($_POST['btn2_style'])  ? protect(trim($_POST['btn2_style']))  : 'outline';
        
        $btn1_text_sql   = empty($btn1_text)   ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn1_text) . "'";
        $btn1_url_sql    = empty($btn1_url)    ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn1_url)  . "'";
        $btn1_color_esc  = mysqli_real_escape_string($db, $btn1_color);
        $btn1_style_esc  = mysqli_real_escape_string($db, $btn1_style);
        $btn2_text_sql   = empty($btn2_text)   ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn2_text) . "'";
        $btn2_url_sql    = empty($btn2_url)    ? 'NULL' : "'" . mysqli_real_escape_string($db, $btn2_url)  . "'";
        $btn2_color_esc  = mysqli_real_escape_string($db, $btn2_color);
        $btn2_style_esc  = mysqli_real_escape_string($db, $btn2_style);
        
        $update_sql = "UPDATE news_popup SET 
                      title       = '$title',
                      description = '$description',
                      btn1_text   = $btn1_text_sql,
                      btn1_url    = $btn1_url_sql,
                      btn1_color  = '$btn1_color_esc',
                      btn1_style  = '$btn1_style_esc',
                      btn2_text   = $btn2_text_sql,
                      btn2_url    = $btn2_url_sql,
                      btn2_color  = '$btn2_color_esc',
                      btn2_style  = '$btn2_style_esc',
                      updated_at  = NOW()";
        
        if ($update_image) {
            $image_sql = is_null($image_url) ? 'NULL' : "'$image_url'";
            $update_sql .= ", image = $image_sql";
        }
        
        $update_sql .= " WHERE id = $id";
        
        $update = mysqli_query($db, $update_sql);
        
        if ($update) {
            echo json_encode(['success' => true, 'msg' => 'Popup berhasil diupdate. Perubahan akan tampil ke semua user.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal mengupdate popup: ' . mysqli_error($db)]);
        }
        exit;
    }
    
    // ACTIVATE POPUP (hanya 1 yang bisa aktif)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'activate') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        // Nonaktifkan semua popup
        mysqli_query($db, "UPDATE news_popup SET is_active = 0");
        
        // Aktifkan popup yang dipilih dan update timestamp agar muncul ke semua user
        $activate = mysqli_query($db, "UPDATE news_popup SET is_active = 1, updated_at = NOW() WHERE id = $id");
        
        if ($activate) {
            echo json_encode(['success' => true, 'msg' => 'Popup berhasil diaktifkan. Popup lain otomatis dinonaktifkan.']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal mengaktifkan popup']);
        }
        exit;
    }
    
    // DEACTIVATE POPUP
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deactivate') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        $deactivate = mysqli_query($db, "UPDATE news_popup SET is_active = 0 WHERE id = $id");
        
        if ($deactivate) {
            echo json_encode(['success' => true, 'msg' => 'Popup berhasil dinonaktifkan']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menonaktifkan popup']);
        }
        exit;
    }
    
    // DELETE POPUP
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        
        // Get popup data to delete image file
        $popup = mysqli_fetch_assoc(mysqli_query($db, "SELECT image FROM news_popup WHERE id = $id"));
        
        $delete = mysqli_query($db, "DELETE FROM news_popup WHERE id = $id");
        
        if ($delete) {
            // Delete image file if it was uploaded
            if ($popup && !empty($popup['image']) && strpos($popup['image'], $UPLOAD_URL) !== false) {
                $file = str_replace($UPLOAD_URL, $UPLOAD_PATH, $popup['image']);
                if (file_exists($file)) {
                    unlink($file);
                }
            }
            
            // Delete related viewed records
            mysqli_query($db, "DELETE FROM news_popup_viewed WHERE popup_id = $id");
            
            echo json_encode(['success' => true, 'msg' => 'Popup berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menghapus popup']);
        }
        exit;
    }
    
    exit;
}

// ========== REGULAR PAGE ==========
$page_type = 'popup';
$page_name = 'Kelola Popup News';

$popup_stats = mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_total FROM news_popup")) ?: [];
$total_popups = (int)($popup_stats['total'] ?? 0);
$active_popups = (int)($popup_stats['active_total'] ?? 0);
$inactive_popups = max(0, $total_popups - $active_popups);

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
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.media-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(56,189,248,.045) 1px,transparent 1px),linear-gradient(rgba(139,92,246,.035) 1px,transparent 1px),linear-gradient(135deg,rgba(37,99,235,.16),transparent 42%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%}.admin-side-panel{display:none}.media-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.media-hero{position:relative;overflow:hidden;padding:24px;border-radius:32px;background:linear-gradient(135deg,#070914 0%,#101735 48%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.media-hero:before{content:"";position:absolute;inset:0;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.12) 52% 65%,transparent 65%);pointer-events:none}.media-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.media-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.media-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.media-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-action{height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border:0;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:19px;height:19px}.media-shell .content-body{margin-top:16px}.media-shell .row{margin-left:0;margin-right:0}.media-shell .col-md-12{padding-left:0;padding-right:0}.media-shell .card{overflow:hidden;border-radius:30px!important;background:rgba(255,255,255,.065)!important;border:1px solid rgba(255,255,255,.11)!important;box-shadow:0 30px 90px rgba(0,0,0,.28)!important;color:#fff}.media-shell .card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0!important;background:transparent!important;border:0!important}.media-shell .card-title{float:none!important;margin:0;color:#fff!important;font-size:24px;line-height:1;font-weight:950}.media-shell .card-header .btn{float:none!important}.media-shell .card-body{padding:16px 18px 18px!important;color:#fff}.media-shell .alert{border-radius:20px!important;border:1px solid rgba(56,189,248,.18)!important;background:rgba(56,189,248,.09)!important;color:#dbeafe!important;font-size:13px;font-weight:850}.media-shell .table-responsive{overflow:auto}.media-shell table{width:100%;min-width:1120px;border-collapse:separate!important;border-spacing:0 10px!important;color:#fff}.media-shell table th{padding:0 12px 6px!important;color:#94a3b8!important;font-size:11px!important;font-weight:950!important;text-transform:uppercase;border:0!important;background:transparent!important}.media-shell table td{padding:14px 12px!important;background:rgba(255,255,255,.065)!important;border-top:1px solid rgba(255,255,255,.08)!important;border-bottom:1px solid rgba(255,255,255,.08)!important;border-left:0!important;border-right:0!important;color:#dbeafe!important;font-size:13px;font-weight:750;vertical-align:middle}.media-shell table td:first-child{border-left:1px solid rgba(255,255,255,.08)!important;border-radius:18px 0 0 18px}.media-shell table td:last-child{border-right:1px solid rgba(255,255,255,.08)!important;border-radius:0 18px 18px 0}.media-shell table img{max-width:150px;border-radius:16px!important;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06)}.media-shell small,.media-shell .text-muted{color:#8da1c4!important}.media-shell b,.media-shell strong{color:#fff}.media-shell .badge{height:30px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;font-size:11px;font-weight:950}.media-shell .badge-success{color:#86efac;background:rgba(34,197,94,.14);border:1px solid rgba(34,197,94,.22)}.media-shell .badge-secondary{color:#cbd5e1;background:rgba(148,163,184,.13);border:1px solid rgba(148,163,184,.2)}.media-shell .btn,.modal .btn{border:0!important;border-radius:15px!important;font-weight:950!important;box-shadow:0 15px 34px rgba(0,0,0,.22)!important}.btn-bg-gradient-x-purple-blue,.btn-bg-gradient-x-blue-cyan,.btn-bg-gradient-x-blue-green{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed)!important;color:#fff!important}.btn-bg-gradient-x-orange-yellow{background:linear-gradient(135deg,#f59e0b,#ef4444)!important;color:#fff!important}.btn-bg-gradient-x-red-pink{background:linear-gradient(135deg,#fb7185,#e11d48)!important;color:#fff!important}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:820px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}.modal label{display:block;margin:0 0 9px!important;color:#dbeafe!important;font-size:12px!important;font-weight:950!important;text-transform:uppercase}.modal .form-group{margin-bottom:13px!important;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.modal .form-group.text-right{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin:4px 0 0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important}.modal .form-control,.modal select{min-height:46px!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.modal textarea.form-control{min-height:112px!important}.modal select option{background:#0b1022;color:#fff}.modal .form-control::placeholder{color:#6f7f9d!important}.modal small,.modal .text-muted{color:#8da1c4!important}.modal .custom-control-label{color:#dbeafe!important;text-transform:none!important}.modal h6{display:flex;align-items:center;gap:8px;margin:14px 0!important;color:#7dd3fc!important;font-size:12px;font-weight:950;text-transform:uppercase}.modal .card{border-radius:20px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.11)!important;color:#fff!important;box-shadow:none!important}.modal .card-header{background:rgba(56,189,248,.12)!important;border-bottom:1px solid rgba(255,255,255,.09)!important;color:#fff!important}.modal .card-body{color:#fff!important}.modal .alert{border-radius:18px!important;border:1px solid rgba(245,158,11,.22)!important;background:rgba(245,158,11,.13)!important;color:#fde68a!important}.swal2-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-title{color:#fff!important;font-weight:950!important}.swal2-html-container{color:#a8b3cf!important;font-weight:750!important}.swal2-confirm{border-radius:15px!important;background:linear-gradient(135deg,#38bdf8,#2563eb)!important}.swal2-cancel{border-radius:15px!important;background:rgba(255,255,255,.1)!important}@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}@media(max-width:991px){.admin-side-panel{display:none!important}.media-shell{padding:0}.media-hero{border-radius:24px;padding:18px}.media-hero-inner{display:block}.media-hero h1{font-size:30px}.hero-action{width:100%;justify-content:center;margin-top:16px}.media-shell .card-header{display:block}.media-shell .card-header .btn{width:100%;margin-top:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.modal .form-group.text-right{display:grid!important}.modal .form-group.text-right .btn{width:100%!important}}
</style>
<style>
.media-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.media-shell .card{margin-top:16px}.media-shell .table-responsive{box-shadow:none!important;background:transparent!important;border:0!important;border-radius:0!important}.media-table{width:100%;min-width:1120px;border-collapse:separate!important;border-spacing:0 10px!important;color:#fff!important;background:transparent!important}.media-table thead,.media-table tbody,.media-table tr{background:transparent!important}.media-table th{padding:0 12px 6px!important;color:#94a3b8!important;font-size:11px!important;font-weight:950!important;text-transform:uppercase;border:0!important;background:transparent!important}.media-table td{padding:14px 12px!important;background:rgba(255,255,255,.065)!important;border-top:1px solid rgba(255,255,255,.08)!important;border-bottom:1px solid rgba(255,255,255,.08)!important;border-left:0!important;border-right:0!important;color:#dbeafe!important;font-size:13px;font-weight:750;vertical-align:middle}.media-table td:first-child{border-left:1px solid rgba(255,255,255,.08)!important;border-radius:18px 0 0 18px}.media-table td:last-child{border-right:1px solid rgba(255,255,255,.08)!important;border-radius:0 18px 18px 0}.media-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.media-title b{display:block;color:#fff;font-size:14px;font-weight:950}.media-desc{display:block;max-width:260px;line-height:1.45}.media-preview{width:120px;max-width:100%;height:70px!important;object-fit:cover}.media-link{display:block;max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px!important;border:1px solid rgba(255,255,255,.12)!important;display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075)!important;box-shadow:none!important;transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-edit{background:rgba(14,165,233,.16)!important}.action-delete{background:rgba(244,63,94,.16)!important}.action-on{background:rgba(34,197,94,.16)!important}.action-off{background:rgba(245,158,11,.17)!important}.empty-media{padding:46px 20px!important;text-align:center!important;color:#94a3b8!important}.content-body .card-header .btn{display:none!important}@media(max-width:991px){.media-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.content-body .card-header .btn{display:none!important}}@media(max-width:520px){.media-stats{grid-template-columns:1fr}.media-hero h1{font-size:28px}.media-preview{width:100px;height:62px!important}}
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
                <span class="media-kicker"><i></i> News Overlay</span>
                <h1>Popup Control</h1>
                <div class="hero-meta">
                    <span><?= number_format($total_popups, 0, ',', '.'); ?> popup</span>
                    <span><?= number_format($active_popups, 0, ',', '.'); ?> aktif</span>
                    <span><?= number_format($inactive_popups, 0, ',', '.'); ?> nonaktif</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
            <button type="button" class="hero-action" onclick="openAddModal()">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah Popup
            </button>
        </div>
    </section>

    <section class="media-stats" aria-label="Ringkasan popup">
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="16" rx="3"/><path stroke-linecap="round" d="M9 9h6M9 13h4"/></svg></div><span>Total Popup</span><strong><?= number_format($total_popups, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div><span>Aktif</span><strong><?= number_format($active_popups, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg></div><span>Nonaktif</span><strong><?= number_format($inactive_popups, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg></div><span>Aturan Aktif</span><strong>1</strong></article>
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
                    <li class="breadcrumb-item active">Popup</li>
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
                        <i class="ft-plus mr-1"></i> Tambah Popup
                    </button>
                </div>
                <div class="card-body pt-0">
                    <div id="body-result"></div>
                    <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>
                    
                    <div class="alert alert-info">
                        <i class="ft-info mr-1"></i> <strong>Info:</strong> Hanya 1 popup yang bisa aktif. Saat mengaktifkan popup, popup lain akan otomatis dinonaktifkan. Perubahan pada popup akan memunculkan kembali popup ke semua user.
                    </div>
                    
                    <div class="table-responsive">
                        <table class="media-table">
                            <thead>
                                <tr class="text-uppercase">
                                    <th width="5%">ID</th>
                                    <th width="15%">Title</th>
                                    <th width="20%">Description</th>
                                    <th width="10%">Image</th>
                                    <th width="10%">Button</th>
                                    <th width="8%">Status</th>
                                    <th width="12%">Tanggal</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = mysqli_query($db, "SELECT * FROM news_popup ORDER BY created_at DESC");
                                
                                if (mysqli_num_rows($query) == 0) {
                                    echo '<tr><td colspan="8" class="empty-media">Belum ada popup.</td></tr>';
                                }
                                
                                while ($popup = mysqli_fetch_assoc($query)) {
                                    $status_color = $popup['is_active'] == 1 ? 'success' : 'secondary';
                                    $status_text = $popup['is_active'] == 1 ? 'Aktif' : 'Nonaktif';
                                ?>
                                    <tr>
                                        <td><span class="media-id">#<?= $popup['id']; ?></span></td>
                                        <td class="media-title"><b><?= htmlspecialchars($popup['title']); ?></b></td>
                                        <td>
                                            <small class="media-desc"><?= nl2br(htmlspecialchars(substr($popup['description'], 0, 100))); ?><?= strlen($popup['description']) > 100 ? '...' : ''; ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($popup['image'])): ?>
                                                <img src="<?= htmlspecialchars((string)$popup['image']); ?>" alt="Popup" class="img-fluid rounded media-preview">
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($popup['btn1_text']) || !empty($popup['btn2_text'])): ?>
                                                <small>
                                                    <?php if (!empty($popup['btn1_text'])): ?>
                                                        <strong><?= htmlspecialchars($popup['btn1_text']); ?></strong><br>
                                                        <span class="text-muted media-link"><?= htmlspecialchars($popup['btn1_url'] ?? '-'); ?></span><br>
                                                    <?php endif; ?>
                                                    <?php if (!empty($popup['btn2_text'])): ?>
                                                        <strong><?= htmlspecialchars($popup['btn2_text']); ?></strong><br>
                                                        <span class="text-muted media-link"><?= htmlspecialchars($popup['btn2_url'] ?? '-'); ?></span>
                                                    <?php endif; ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge badge-<?= $status_color; ?>"><?= $status_text; ?></span></td>
                                        <td class="text-nowrap">
                                            <small>
                                                <strong>Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($popup['created_at'])); ?><br>
                                                <strong>Update:</strong> <?= date('d/m/Y H:i', strtotime($popup['updated_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="action-row">
                                            <?php if ($popup['is_active'] == 0): ?>
                                                <button type="button" class="action-btn action-on" title="Aktifkan" onclick="activatePopup(<?= $popup['id']; ?>)">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="action-btn action-off" title="Nonaktifkan" onclick="deactivatePopup(<?= $popup['id']; ?>)">
                                                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="action-btn action-edit" title="Edit" onclick="openEditModal(<?= $popup['id']; ?>)">
                                                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                            </button>
                                            <button type="button" class="action-btn action-delete" title="Hapus" onclick="deletePopup(<?= $popup['id']; ?>)">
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

<!-- Modal Add/Edit Popup -->
<div class="modal fade" id="popupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fa fa-bullhorn mr-2"></i> Tambah Popup</h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formPopup" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="popupId" value="">
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" id="popupTitle" placeholder="Contoh: 🎉 Promo Spesial Akhir Tahun!" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="description" id="popupDescription" rows="4" placeholder="Masukkan deskripsi popup. Bisa multi-line." required></textarea>
                                <small class="text-muted">Support multi-line. Tekan Enter untuk baris baru.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gambar / Banner Popup (Opsional)</label>
                                <div class="custom-control custom-checkbox mb-2">
                                    <input type="checkbox" class="custom-control-input" name="has_image" id="hasImage" value="1">
                                    <label class="custom-control-label" for="hasImage">Tampilkan Gambar</label>
                                </div>
                                <input type="file" class="form-control" name="image_file" id="imageFile" accept="image/*" disabled>
                                <small class="text-muted">Format: JPG, PNG, GIF. Maks 10MB</small>
                            </div>
                            
                            <div id="currentImagePreview" style="display: none;">
                                <label>Gambar Saat Ini:</label><br>
                                <img id="currentImage" src="" alt="Current" class="img-fluid rounded mb-2" style="max-height: 120px;">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <!-- gambar preview, kosong -->
                        </div>
                    </div>
                    
                    <h6 class="font-weight-bold text-primary mb-3"><i class="ft-settings mr-1"></i> Tombol Custom (2 Tombol)</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card border-primary mb-3">
                                <div class="card-header bg-primary text-white py-2"><small><b>Tombol 1</b></small></div>
                                <div class="card-body py-2">
                                    <div class="form-group mb-2">
                                        <label class="small">Teks Tombol</label>
                                        <input type="text" class="form-control form-control-sm" name="btn1_text" id="btn1Text" placeholder="cth: Daftar Sekarang">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small">Link URL</label>
                                        <input type="text" class="form-control form-control-sm" name="btn1_url" id="btn1Url" placeholder="cth: https://wa.me/...">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small">Warna Tombol</label>
                                        <input type="color" class="form-control form-control-sm" name="btn1_color" id="btn1Color" value="#1d6cf5" style="height:36px;padding:2px;">
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small">Bentuk</label>
                                        <select class="form-control form-control-sm" name="btn1_style" id="btn1Style">
                                            <option value="solid">Solid (Isi Penuh)</option>
                                            <option value="outline">Outline (Garis Tepi)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-secondary mb-3">
                                <div class="card-header bg-secondary text-white py-2"><small><b>Tombol 2</b></small></div>
                                <div class="card-body py-2">
                                    <div class="form-group mb-2">
                                        <label class="small">Teks Tombol</label>
                                        <input type="text" class="form-control form-control-sm" name="btn2_text" id="btn2Text" placeholder="cth: Hubungi CS">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small">Link URL</label>
                                        <input type="text" class="form-control form-control-sm" name="btn2_url" id="btn2Url" placeholder="cth: https://t.me/...">
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small">Warna Tombol</label>
                                        <input type="color" class="form-control form-control-sm" name="btn2_color" id="btn2Color" value="#64748b" style="height:36px;padding:2px;">
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="small">Bentuk</label>
                                        <select class="form-control form-control-sm" name="btn2_style" id="btn2Style">
                                            <option value="solid">Solid (Isi Penuh)</option>
                                            <option value="outline">Outline (Garis Tepi)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="ft-alert-triangle mr-1"></i> <strong>Catatan:</strong> Popup baru tidak langsung aktif. Anda perlu mengaktifkannya manual setelah disimpan.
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
// Helper function untuk notifikasi
function showNotification(type, message) {
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

// Toggle image input
$('#hasImage').on('change', function() {
    if ($(this).is(':checked')) {
        $('#imageFile').prop('disabled', false);
    } else {
        $('#imageFile').prop('disabled', true).val('');
    }
});

// Open Add Modal
function openAddModal() {
    $('#modalTitle').html('<i class="fa fa-plus mr-2"></i> Tambah Popup');
    $('#formAction').val('add');
    $('#popupId').val('');
    $('#formPopup')[0].reset();
    $('#hasImage').prop('checked', false).trigger('change');
    $('#currentImagePreview').hide();
    $('#modal-result').html('');
    $('#popupModal').modal('show');
}

// Open Edit Modal
function openEditModal(id) {
    $('#modalTitle').html('<i class="fa fa-edit mr-2"></i> Edit Popup');
    $('#formAction').val('update');
    $('#popupId').val(id);
    $('#modal-result').html('');
    $('#currentImagePreview').hide();
    
    $.ajax({
        url: window.location.href,
        method: 'GET',
        data: { action: 'get_popup', id: id },
        dataType: 'json',
        beforeSend: function() {
            $('#formPopup').find('input, select, button, textarea').prop('disabled', true);
        },
        success: function(response) {
            if (response.success) {
                const popup = response.data;
                
                $('#popupTitle').val(popup.title);
                $('#popupDescription').val(popup.description);
                $('#btn1Text').val(popup.btn1_text || '');
                $('#btn1Url').val(popup.btn1_url || '');
                $('#btn1Color').val(popup.btn1_color || '#1d6cf5');
                $('#btn1Style').val(popup.btn1_style || 'solid');
                $('#btn2Text').val(popup.btn2_text || '');
                $('#btn2Url').val(popup.btn2_url || '');
                $('#btn2Color').val(popup.btn2_color || '#64748b');
                $('#btn2Style').val(popup.btn2_style || 'outline');
                
                // Handle image
                if (popup.image) {
                    $('#hasImage').prop('checked', true).trigger('change');
                    $('#currentImage').attr('src', popup.image);
                    $('#currentImagePreview').show();
                } else {
                    $('#hasImage').prop('checked', false).trigger('change');
                }
                
                $('#popupModal').modal('show');
            } else {
                showNotification('error', response.msg);
            }
        },
        error: function() {
            showNotification('error', 'Gagal memuat data popup');
        },
        complete: function() {
            $('#formPopup').find('input, select, button, textarea').prop('disabled', false);
        }
    });
}

// Submit Form
$('#formPopup').on('submit', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const formData = new FormData(this);
    const $submitBtn = $('#formPopup').find('button[type="submit"]');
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
            $('#formPopup').find('input, select, textarea').prop('disabled', true);
        },
        success: function(response) {
            if (response.success) {
                showNotification('success', response.msg);
                $('#popupModal').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                showNotification('error', response.msg);
                $submitBtn.prop('disabled', false).html(originalBtnText);
                $('#formPopup').find('input, select, textarea').prop('disabled', false);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error:', error);
            showNotification('error', 'Terjadi kesalahan saat menyimpan popup.');
            $submitBtn.prop('disabled', false).html(originalBtnText);
            $('#formPopup').find('input, select, textarea').prop('disabled', false);
        }
    });
    
    return false;
});

// Activate Popup
function activatePopup(id) {
    if (!confirm('Yakin ingin mengaktifkan popup ini? Popup lain akan otomatis dinonaktifkan dan popup ini akan muncul ke semua user.')) {
        return;
    }
    
    $.ajax({
        url: window.location.href,
        method: 'POST',
        data: { action: 'activate', id: id },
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
            showNotification('error', 'Terjadi kesalahan saat mengaktifkan popup');
        }
    });
}

// Deactivate Popup
function deactivatePopup(id) {
    if (!confirm('Yakin ingin menonaktifkan popup ini?')) {
        return;
    }
    
    $.ajax({
        url: window.location.href,
        method: 'POST',
        data: { action: 'deactivate', id: id },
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
showNotification('error', 'Terjadi kesalahan saat menonaktifkan popup');
}
});
}
// Delete Popup
function deletePopup(id) {
if (!confirm('Yakin ingin menghapus popup ini? Data yang sudah dihapus tidak dapat dikembalikan.')) {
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
        showNotification('error', 'Terjadi kesalahan saat menghapus popup');
    }
});
}
</script>
<?php
require __DIR__ . '/../../app/views/layouts/footer_admin.php';
?>
