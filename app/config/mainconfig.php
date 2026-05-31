<?php

if (phpversion() < '8.0') die('<h1>This script requires PHP version 8.0 and above.</h1>');
date_default_timezone_set('Asia/Jakarta');
ini_set('memory_limit', '128M');
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
}
header_remove('X-Powered-By');

error_reporting(E_ALL);
// error_reporting(0);

/* Custom Admin Path */
define('ADMIN_PATH', 'setankau'); // UBAH INI JIKA ANDA MENGGANTI NAMA FOLDER 231198

/* Security Middleware - Anti Bot / cURL */
require_once __DIR__ . '/../middlewares/anti_bot.php';
require_once __DIR__ . '/../middlewares/traffic_auto_prepend.php';

 $config['db'] = array(
   'host'      => 'localhost',
   'username'  => 'root',
   'password'  => '',
   'name'      => 'test',
 );


$config['apk_name'] = ''; // nama file apk kamu

   
/* Core Files - start */
// Bypass Composer Autoloader - Meload JWT dihapus total
// Digantikan full dengan PHP Native $_SESSION

require __DIR__ . '/database.php';
require __DIR__ . '/../core/Model.php';
require __DIR__ . '/../core/functions.php';
/* Core Files - end */

$model = new Model();

/* Web & meta config (perbaikan base_url & HTTPS) */
$__scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
  $__scheme = 'https';
  $_SERVER['HTTPS'] = 'on';
  $_SERVER['REQUEST_SCHEME'] = 'https';
}
$__host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';

$web = $model->db_query($db, "title, link_telegram, telegram_admin, meta_keyword, meta_description, mt_web, min_depo, min_wd, withdraw_fee, withdraw_fee_percent, profit_mode", "settings")['rows'];
$config['web'] = array(
  'base_url'      => $__scheme . '://' . $__host . '/', // FIX: akurat di balik proxy/Cloudflare
  'title'         => $web['title'],
  'lte'           => $web['link_telegram'],
  'telegram_admin'=> $web['telegram_admin'],
  'min_wd'        => $web['min_wd'],
  'min_depo'         => $web['min_depo'],
  'withdraw_fee'         => $web['withdraw_fee'],
  'profit_mode'         => $web['profit_mode'],
  'withdraw_fee_percent'         => $web['withdraw_fee_percent']
);
$config['meta'] = array(
  'description'   => $web['meta_description'], // Meta Description
  'keyword'       => $web['meta_keyword'] // Meta Keyword
);

$komisi_raw = $model->db_query($db, "commission_biasa, commission_promotor", "settings")['rows'];
$komisi = [
  [$komisi_raw['commission_biasa']],
  [$komisi_raw['commission_promotor']]
];

/* Configurations - end */
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $domain = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Hanya set cookie jika session belum aktif
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => $domain,
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
} else {
    // Session sudah aktif, jangan panggil session_start lagi
    // Bisa optional: log info atau abaikan
}

// Helper base_url jika belum tersedia di core/function.php
if (!function_exists('base_url')) {
  function base_url(string $path = ''): string
  {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
      $scheme = 'https';
    }
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $root   = rtrim($scheme . '://' . $host . '/', '/') . '/';
    return $root . ltrim($path, '/');
  }
}

// Helper admin_url agar lebih clean ketimbang memanggil base_url(ADMIN_PATH) terus terusan
if (!function_exists('admin_url')) {
  function admin_url(string $path = ''): string
  {
    $admin_dir = defined('ADMIN_PATH') ? ADMIN_PATH : 'setankau';
    return base_url($admin_dir . '/' . ltrim($path, '/'));
  }
}

///////////////////////////////////////////////////////////////
// =====================  Maintenance  ====================== //
///////////////////////////////////////////////////////////////

require __DIR__ . '/../middlewares/csrf_token.php';
if ($web['mt_web'] == 1 && !str_contains($_SERVER['REQUEST_URI'], ADMIN_PATH . '/') && !str_contains($_SERVER['REQUEST_URI'], 'api/')) {
  require __DIR__ . '/../views/errors/maintenance.php';
  exit();
}
if (!function_exists('mb_substr')) {
    function mb_substr($string, $start, $length = null) {
        return substr($string, $start, $length);
    }
}

if (!function_exists('mb_strlen')) {
    function mb_strlen($string) {
        return strlen($string);
    }
}

/* ═══════════════════════════════════════════════════════
   AUTO TRAFFIC LOGGER — aktif di semua halaman
   (skip: admin panel, aset statis, cron)
   ═══════════════════════════════════════════════════════ */
require_once __DIR__ . '/../middlewares/traffic_logger.php';
if (isset($db)) {
    tl_auto_log($db);
}
