<?php

// === KONFIGURASI DAN DATA AWAL ===
$time = microtime(true);
$start_pageload = $time;

if (isset($model) && isset($db)) {
  $query_settings = $model->db_query($db, "*", "settings", "id = 1");
  $config_web = $query_settings['rows'];

  $user_id = $_SESSION['user_id'] ?? null;
  $user_data_query = $model->db_query($db, "*", "users", "id = '$user_id'");
  $user_data = $user_data_query['rows'] ?? null;
} else {
  $config_web = ['title' => 'Nama Website'];
  $user_data = ['user_name' => 'User', 'point' => 0, 'avatar' => 'avatar.svg'];
}

if (!function_exists('base_url')) {
  function base_url($path = '')
  {
    return $path;
  }
}

$user_name = htmlspecialchars($user_data['rows']['phone'] ?? 'Pengguna');
$user_balance = number_format($user_data['point'] ?? 0, 0, ',', '.');
$avatar = base_url('uploads/avatar/' . ($user_data['avatar'] ?? 'avatar.svg'));
$nama_web = htmlspecialchars($config_web['title'] ?? 'Website');
?>

<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <meta http-equiv="X-prÂ©Â¡sident-compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
  <meta name="description" content="<?= htmlspecialchars($config['meta']['description'] ?? ''); ?>">
  <meta name="keywords" content="<?= htmlspecialchars($config['meta']['keyword'] ?? ''); ?>">

  <title><?= $nama_web; ?> - <?= htmlspecialchars($page_name ?? 'Halaman'); ?></title>

  <link rel="apple-touch-icon" href="<?= base_url('assets/images/'.$config_web['web_logo']); ?>">
  <link rel="shortcut icon" type="image/x-icon" href="<?= base_url('assets/images/'.$config_web['web_logo']); ?>">
  <link href="https://fonts.googleapis.com/css?family=Muli:300,300i,400,400i,600,600i,700,700i%7CComfortaa:300,400,700" rel="stylesheet">

  <link rel="preconnect" href="https://fonts.gstatic.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">

    <style>
/* Sweetalert2 iOS 26 Light Purple Glassmorphism Theme */
.swal2-container { font-family: 'Outfit', sans-serif !important; z-index: 99999 !important; }
.swal2-popup { border-radius: 24px !important; background: rgba(255,255,255,0.85) !important; backdrop-filter: blur(24px) !important; -webkit-backdrop-filter: blur(24px) !important; color: #0f172a !important; padding: 0 !important; border: 1px solid rgba(255,255,255,0.9) !important; max-width: 320px !important; box-shadow: 0 20px 50px rgba(99,102,241,0.15) !important; }
.swal2-title { font-size: 18px !important; font-weight: 800 !important; color: #0f172a !important; padding: 24px 20px 0 !important; }
.swal2-html-container { font-size: 13px !important; color: #64748b !important; padding: 12px 20px 24px !important; font-weight: 500 !important; }
.swal2-actions { padding: 0 20px 24px !important; gap: 10px !important; }
.swal2-confirm.swal2-styled { background: linear-gradient(135deg, #6366f1, #8b5cf6) !important; font-weight: 800 !important; padding: 14px 24px !important; border-radius: 16px !important; width: 100% !important; box-shadow: 0 8px 20px rgba(99,102,241,0.3) !important; font-size: 15px !important; }
/* Fix untuk masking success icon agar tidak membentuk "X" putih */
.swal2-icon.swal2-success .swal2-success-circular-line-left,
.swal2-icon.swal2-success .swal2-success-circular-line-right,
.swal2-icon.swal2-success .swal2-success-fix { background-color: transparent !important; }
    </style>

