<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'app/config/mainconfig.php';
require 'app/middlewares/check_session.php';
require 'app/middlewares/flash_message.php';
require 'app/middlewares/is_login.php';
require 'cron/auto_profit.php';
require 'cron/auto_status.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['x_uniqueid'])) {
    $check_user = $model->db_query($db, "*", "users",
        "id = '" . protect($_SESSION['user_id']) . "' AND x_uniqueid = '" . protect($_SESSION['x_uniqueid']) . "'"
    );
    if ($check_user['count'] !== 1 || $check_user['rows']['status'] != 'Active') {
        logout(); exit(header("Location: " . base_url('auth/login')));
    }
} else {
    exit(header("Location: " . base_url('auth/login')));
}

$user_id    = $check_user['rows']['id'];
$user_level = $check_user['rows']['level'] ?? 'Member';

if (!function_exists('protect')) {
    function protect($s) { return is_scalar($s) ? trim((string)$s) : ''; }
}

$sq        = mysqli_query($db, "SELECT * FROM settings LIMIT 1");
$settings  = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name = $settings['title']           ?? 'Platform';
$web_logo  = $settings['web_logo']        ?? '';
$tg_link   = $settings['link_telegram']   ?? '#';
$tg_admin  = $settings['telegram_admin']  ?? '#';

$usnnya      = $check_user['rows']['username'] ?? 'Member';
$topups      = $check_user['rows']['saldo']    ?? 0;
$ubal        = $check_user['rows']['point']    ?? 0;
$uprofit_val = (float)($check_user['rows']['profit'] ?? 0);
$user_phone  = $check_user['rows']['phone']    ?? '-';
$account_no  = $check_user['rows']['id']       ?? '-';
$user_avatar = $check_user['rows']['avatar']   ?? '';

$banners = [];
$baq = mysqli_query($db, "SELECT * FROM banners WHERE is_active=1 ORDER BY order_position ASC LIMIT 5");
if ($baq) while ($r = mysqli_fetch_assoc($baq)) $banners[] = $r;

$show_popup = false; $popup_data = null;
$pq = mysqli_query($db, "SELECT * FROM news_popup WHERE is_active=1 ORDER BY id DESC LIMIT 1");
if ($pq && mysqli_num_rows($pq) > 0) {
    $pop    = mysqli_fetch_assoc($pq);
    $pop_id = $pop['id']; $pop_upd = $pop['updated_at'];
    $vq = mysqli_query($db, "SELECT * FROM news_popup_viewed WHERE user_id='$user_id' AND popup_id='$pop_id' AND popup_updated_at >= '$pop_upd'");
    if (!$vq || mysqli_num_rows($vq) == 0) {
        $show_popup = true;
        $pop_image = !empty($pop['banner_popup']) ? $pop['banner_popup'] : (!empty($pop['image']) ? $pop['image'] : null);
        $popup_data = [
            'id'          => $pop_id,
            'title'       => htmlspecialchars($pop['title'], ENT_QUOTES),
            'description' => nl2br(htmlspecialchars($pop['description'], ENT_QUOTES)),
            'image'       => $pop_image ? htmlspecialchars($pop_image, ENT_QUOTES) : null,
            'btn1_text'   => !empty($pop['btn1_text'])   ? htmlspecialchars($pop['btn1_text'],   ENT_QUOTES) : null,
            'btn1_url'    => !empty($pop['btn1_url'])    ? htmlspecialchars($pop['btn1_url'],    ENT_QUOTES) : null,
            'btn2_text'   => !empty($pop['btn2_text'])   ? htmlspecialchars($pop['btn2_text'],   ENT_QUOTES) : null,
            'btn2_url'    => !empty($pop['btn2_url'])    ? htmlspecialchars($pop['btn2_url'],    ENT_QUOTES) : null,
            'updated_at'  => $pop_upd,
        ];
    }
}

function hasLockProfitProduct($db, $user_id) {
    $uid = (int)$user_id;
    $r   = mysqli_query($db, "SELECT 1 FROM orders o JOIN produk_investasi p ON p.id=o.produk_id JOIN produk_kategori k ON k.id=p.kategori_id WHERE o.user_id='$uid' AND o.status='Active' AND k.is_locked=1 LIMIT 1");
    return $r && mysqli_num_rows($r) > 0;
}
$haslock = hasLockProfitProduct($db, (int)$user_id);

$inv_q = mysqli_fetch_assoc(mysqli_query($db, "SELECT COALESCE(SUM(harga),0) AS total FROM orders WHERE user_id='$user_id' AND status='Active'"));
$total_investasi_orders = (float)($inv_q['total'] ?? 0);
$active_investments = [];

$inv_detail_q = mysqli_query($db, "
    SELECT 
        o.id,
        o.nama_produk,
        o.harga,
        o.created_at,
        p.masa_aktif AS masa_aktif_produk
    FROM orders o
    LEFT JOIN produk_investasi p ON o.produk_id = p.id
    WHERE o.user_id = '$user_id'
      AND o.status = 'Active'
    ORDER BY o.created_at ASC
");

if ($inv_detail_q) {
    while ($r = mysqli_fetch_assoc($inv_detail_q)) {
        $masa = max(1, (int)($r['masa_aktif_produk'] ?? 1));
        $created_ts = strtotime($r['created_at']);
        $hari_jalan = $created_ts ? max(0, floor((time() - $created_ts) / 86400)) : 0;
        if ($hari_jalan > $masa) $hari_jalan = $masa;

        $hari_sisa = max(0, $masa - $hari_jalan);
        $tgl_berakhir = date('d M Y', strtotime($r['created_at'] . " +{$masa} days"));

        $r['masa_aktif_produk'] = $masa;
        $r['hari_sisa'] = $hari_sisa;
        $r['tgl_berakhir'] = $tgl_berakhir;

        $active_investments[] = $r;
    }
}

$min_claim_invest = (float)($settings['min_claim_invest'] ?? 200000);

$hour = (int)date('H');
if ($hour >= 5  && $hour < 12) $greeting = 'Selamat Pagi';
elseif ($hour >= 12 && $hour < 15) $greeting = 'Selamat Siang';
elseif ($hour >= 15 && $hour < 18) $greeting = 'Selamat Sore';
else $greeting = 'Selamat Malam';
require __DIR__ . '/app/views/layouts/header_user.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta name="ui-version" content="index-dana-premium-20260521">
<title><?= htmlspecialchars($site_name) ?> | Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<style>
*,*::before,*::after{box-sizing:border-box}*{margin:0;padding:0}:root{--dana:#118cff;--dana-light:#16c7ff;--dana-dark:#0357b8;--ink:#071a33;--text:#173450;--muted:#6b7f99;--line:#e3f0ff;--soft:#eff8ff;--green:#14bf88;--orange:#ff9f2a;--red:#ef5b6b;--violet:#5c70f5;--shadow:0 22px 50px rgba(2,85,178,.14)}
html,body{min-height:100dvh;font-family:"Nunito Sans","Plus Jakarta Sans",sans-serif;color:var(--text);background:linear-gradient(180deg,#eaf7ff 0%,#f8fcff 42%,#eef8ff 100%);overflow-x:hidden}body::before{content:"";position:fixed;inset:0;pointer-events:none;background:linear-gradient(90deg,rgba(17,140,255,.08) 1px,transparent 1px),linear-gradient(180deg,rgba(17,140,255,.06) 1px,transparent 1px);background-size:34px 34px;mask-image:linear-gradient(180deg,#000,transparent 72%)}a{color:inherit;text-decoration:none}button{font:inherit;cursor:pointer}svg{display:block}
.dana-app{position:relative;width:min(100%,460px);min-height:100dvh;margin:0 auto;padding:0 14px 122px}.dana-hero{position:relative;margin:0 -14px;padding:calc(16px + env(safe-area-inset-top)) 16px 92px;border-radius:0 0 34px 34px;color:#fff;overflow:hidden;background:linear-gradient(155deg,#10c5ff 0%,#118cff 47%,#0357b8 100%);box-shadow:0 22px 50px rgba(3,87,184,.22)}.dana-hero::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 88% 10%,rgba(255,255,255,.28),transparent 23%),radial-gradient(circle at 4% 84%,rgba(255,255,255,.15),transparent 30%),linear-gradient(90deg,rgba(255,255,255,.09) 1px,transparent 1px),linear-gradient(180deg,rgba(255,255,255,.08) 1px,transparent 1px);background-size:auto,auto,32px 32px,32px 32px}.dana-hero::after{content:"";position:absolute;left:-40px;right:-40px;bottom:-58px;height:120px;border-radius:50% 50% 0 0;background:rgba(255,255,255,.16)}.dana-topbar,.wallet-card{position:relative;z-index:1}
.dana-topbar{display:flex;align-items:center;justify-content:space-between;gap:12px}.user-chip{min-width:0;display:flex;align-items:center;gap:10px}.logo-badge{width:44px;height:44px;display:grid;place-items:center;border-radius:16px;background:#fff;box-shadow:0 12px 26px rgba(2,71,148,.18)}.logo-badge img{width:31px;height:31px;border-radius:10px;object-fit:cover}.greet{min-width:0}.greet small{display:block;color:rgba(255,255,255,.75);font-size:11px;font-weight:900}.greet strong{display:block;max-width:220px;margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#fff;font-size:18px;line-height:1.1;font-weight:900}.top-actions{display:flex;gap:8px}.icon-btn{position:relative;width:42px;height:42px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.22);border-radius:16px;color:#fff;background:rgba(255,255,255,.14);backdrop-filter:blur(14px)}.icon-btn svg{width:20px;height:20px}.notify-dot{position:absolute;top:8px;right:8px;width:8px;height:8px;border-radius:50%;background:#ff6b78;box-shadow:0 0 0 3px #fff}
.wallet-card{margin-top:22px;padding:17px;border-radius:28px;color:var(--ink);background:#fff;box-shadow:0 24px 58px rgba(1,59,128,.2)}.wallet-card::before{content:"";position:absolute;inset:0;border-radius:28px;pointer-events:none;background:linear-gradient(125deg,rgba(17,140,255,.12),transparent 42%)}.balance-label{position:relative;color:#6c7e94;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:0}.balance-row{position:relative;display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-top:7px}.balance-row strong{display:block;color:#061a34;font-size:34px;line-height:1;font-weight:900;letter-spacing:0;word-break:break-word}.balance-row span{flex:0 0 auto;min-height:30px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;color:#0783ee;background:#eaf6ff;font-size:11px;font-weight:900}.license-row{position:relative;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:15px}.license-pill{min-width:0;min-height:40px;display:flex;align-items:center;gap:7px;padding:7px;border-radius:16px;background:#f3f9ff;border:1px solid #dcefff;color:#0b76de;font-size:10px;font-weight:900}.license-mark{width:26px;height:26px;flex:0 0 26px;display:grid;place-items:center;border-radius:10px;color:#fff;background:linear-gradient(145deg,var(--dana-light),var(--dana));font-size:8px;font-weight:900}.license-mark svg{width:15px;height:15px}
.quick-sheet{position:relative;z-index:2;margin:-56px 0 14px;padding:10px;border-radius:28px;background:rgba(255,255,255,.92);border:1px solid rgba(255,255,255,.86);box-shadow:var(--shadow);backdrop-filter:blur(18px)}.quick-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}.quick-action{min-height:78px;display:grid;place-items:center;align-content:center;gap:8px;border:0;border-radius:22px;color:#17405f;background:linear-gradient(180deg,#f8fcff,#eef8ff);box-shadow:inset 0 0 0 1px rgba(17,140,255,.08)}.quick-action.primary{color:#fff;background:linear-gradient(145deg,#18c8ff,#118cff,#0458bd);box-shadow:0 14px 28px rgba(17,140,255,.25)}.quick-action.claim{color:#fff;background:linear-gradient(145deg,#14bf88,#118cff,#0458bd);box-shadow:0 14px 30px rgba(20,191,136,.2)}.quick-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:16px;color:var(--dana);background:#fff}.quick-action:not(.primary):not(.claim) .quick-icon{background:#e5f5ff}.quick-action span:last-child{font-size:11px;font-weight:900;text-align:center;line-height:1.1}.quick-icon svg{width:20px;height:20px}
.money-strip{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:14px}.money-strip.single{grid-template-columns:1fr}.money-pill{min-height:76px;padding:14px;border-radius:23px;background:#fff;border:1px solid rgba(255,255,255,.9);box-shadow:0 14px 32px rgba(3,87,184,.09)}.money-pill small{display:block;color:#71839c;font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:0}.money-pill strong{display:block;margin-top:7px;color:var(--ink);font-size:19px;line-height:1.1;font-weight:900;word-break:break-word}
.menu-panel{padding:14px 0 4px}.menu-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 2px 12px}.menu-title h2{color:var(--ink);font-size:19px;line-height:1;font-weight:900}.menu-title a{min-height:32px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;color:#0a7ee6;background:#e9f6ff;font-size:11px;font-weight:900}.service-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px}.service-tile{min-height:88px;display:grid;justify-items:center;align-content:center;gap:8px;padding:9px 4px;border-radius:24px;background:#fff;box-shadow:0 16px 36px rgba(4,82,170,.1)}.service-ico{width:48px;height:48px;display:grid;place-items:center;border-radius:18px;color:#fff;background:linear-gradient(145deg,#17c7ff,#118cff);box-shadow:0 12px 22px rgba(17,140,255,.22)}.service-tile:nth-child(2) .service-ico{background:linear-gradient(145deg,#18c58f,#09a879)}.service-tile:nth-child(3) .service-ico{background:linear-gradient(145deg,#ffb240,#ff8b1d)}.service-tile:nth-child(4) .service-ico{background:linear-gradient(145deg,#6d7cff,#4f62e8)}.service-tile:nth-child(5) .service-ico{background:linear-gradient(145deg,#13bfda,#087ec8)}.service-tile:nth-child(6) .service-ico{background:linear-gradient(145deg,#25c190,#0e8c6b)}.service-tile:nth-child(7) .service-ico{background:linear-gradient(145deg,#4db6ff,#0569ce)}.service-tile:nth-child(8) .service-ico{background:linear-gradient(145deg,#ff8f9a,#ef5b6b)}.service-ico svg{width:21px;height:21px}.service-tile span:last-child{color:#243b55;font-size:10px;line-height:1.15;font-weight:900;text-align:center}
.promo-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:20px 2px 11px}.promo-head h2{color:var(--ink);font-size:19px;line-height:1;font-weight:900}.promo-head p{margin-top:5px;color:var(--muted);font-size:11px;line-height:1.35;font-weight:800}.promo-head a{color:#0a7ee6;font-size:11px;font-weight:900}.promo-rail{display:flex;gap:11px;margin:0 -14px 16px;padding:0 14px 5px;overflow:auto;scrollbar-width:none}.promo-rail::-webkit-scrollbar{display:none}.promo-card{position:relative;flex:0 0 292px;min-height:148px;overflow:hidden;border-radius:26px;background:linear-gradient(145deg,#118cff,#13c5ff);box-shadow:0 18px 38px rgba(2,85,178,.15)}.promo-card img{width:100%;height:100%;display:block;object-fit:cover}.promo-card::after{content:"";position:absolute;inset:auto 0 0;height:65%;background:linear-gradient(180deg,transparent,rgba(5,23,48,.74))}.promo-copy{position:absolute;z-index:1;left:15px;right:15px;bottom:14px;color:#fff}.promo-copy b{display:block;font-size:15px;line-height:1.15;font-weight:900}.promo-copy span{display:block;margin-top:5px;color:rgba(255,255,255,.8);font-size:10px;line-height:1.45;font-weight:800}.promo-empty{padding:16px;border-radius:24px;background:#fff;color:var(--muted);box-shadow:0 14px 32px rgba(4,82,170,.09);font-size:12px;line-height:1.55;font-weight:800}
.flow-list{display:grid;gap:10px;margin-bottom:16px}.flow-card{display:grid;grid-template-columns:48px 1fr auto;align-items:center;gap:12px;padding:13px;border-radius:24px;background:#fff;box-shadow:0 14px 32px rgba(4,82,170,.09)}.flow-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:18px;color:#fff;background:linear-gradient(145deg,#17c7ff,#118cff)}.flow-card:nth-child(2) .flow-icon{background:linear-gradient(145deg,#14bf88,#08a174)}.flow-card:nth-child(3) .flow-icon{background:linear-gradient(145deg,#ffae36,#ff8b1d)}.flow-icon svg{width:20px;height:20px}.flow-card h3{color:var(--ink);font-size:14px;line-height:1.15;font-weight:900}.flow-card p{margin-top:4px;color:var(--muted);font-size:11px;line-height:1.38;font-weight:800}.go-dot{width:31px;height:31px;display:grid;place-items:center;border-radius:13px;color:#0a7ee6;background:#e9f6ff;font-size:18px;font-weight:900}
.account-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:18px}.account-tile{min-width:0;min-height:112px;display:flex;flex-direction:column;justify-content:space-between;padding:13px 11px;border-radius:24px;background:#fff;box-shadow:0 15px 35px rgba(4,82,170,.09)}.account-tile:first-child{color:#fff;background:linear-gradient(145deg,#0357b8,#118cff,#16c7ff)}.account-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:14px;color:#fff;background:linear-gradient(145deg,#118cff,#0357b8)}.account-tile:first-child .account-icon{color:#118cff;background:#fff}.account-tile:nth-child(2) .account-icon{background:linear-gradient(145deg,#ffb240,#ff8b1d)}.account-tile:nth-child(3) .account-icon{background:linear-gradient(145deg,#14bf88,#08a174)}.account-icon svg{width:18px;height:18px}.account-copy strong{display:block;color:var(--ink);font-size:13px;line-height:1.1;font-weight:900}.account-tile:first-child .account-copy strong{color:#fff}.account-copy span{display:block;margin-top:4px;color:var(--muted);font-size:9px;line-height:1.3;font-weight:800}.account-tile:first-child .account-copy span{color:rgba(255,255,255,.78)}
.pop-ov{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(3,17,38,.62);backdrop-filter:blur(16px);animation:fadePop .24s ease}.pop-card{position:relative;width:100%;max-width:366px;overflow:hidden;border-radius:30px;background:#fff;box-shadow:0 34px 90px rgba(3,17,38,.34)}.pop-card::before{content:"";position:absolute;inset:0 0 auto;height:116px;background:linear-gradient(145deg,#16c7ff,#118cff,#0357b8)}.pop-head{position:relative;z-index:1;display:flex;align-items:center;gap:10px;padding:16px;color:#fff}.popup-ico{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:15px;color:#118cff;background:#fff;box-shadow:0 12px 24px rgba(2,55,118,.18)}.popup-x{width:36px;height:36px;flex:0 0 36px;display:grid;place-items:center;border:0;border-radius:13px;color:#eaf7ff;background:rgba(255,255,255,.14)}.popup-ico svg,.popup-x svg,.claim-ico svg{width:20px;height:20px}.pop-title{flex:1;font-size:14px;line-height:1.25;font-weight:900}.pop-img{position:relative;z-index:1;width:calc(100% - 28px);margin:0 14px 0;border-radius:22px;max-height:214px;object-fit:cover;display:block;box-shadow:0 14px 30px rgba(3,17,38,.18)}.pop-body,.claim-body{position:relative;z-index:1;padding:18px}.pop-desc{color:var(--muted);font-size:12px;line-height:1.65;font-weight:800}.claim-ico{width:62px;height:62px;display:grid;place-items:center;border-radius:22px;color:#fff;background:linear-gradient(145deg,#16c7ff,#118cff,#0357b8);box-shadow:0 16px 30px rgba(17,140,255,.23)}.claim-body strong.title{display:block;margin-top:15px;color:var(--ink);font-size:22px;line-height:1.08;font-weight:900}.claim-body p{margin-top:9px;color:var(--muted);font-size:12px;line-height:1.65;font-weight:800}.claim-note{margin-top:13px;padding:12px;border-radius:17px;color:#0a7ee6;background:#eaf6ff;border:1px solid #d9edff;font-size:11px;line-height:1.45;font-weight:900}.pop-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:15px}.pbtn{min-height:48px;display:flex;align-items:center;justify-content:center;border:0;border-radius:17px;font-size:12px;font-weight:900;box-shadow:0 12px 24px rgba(4,82,170,.12)}.pbtn.primary{color:#fff;background:linear-gradient(145deg,#16c7ff,#118cff,#0357b8)}.pbtn.soft{color:#0a7ee6;background:#eaf6ff}@keyframes fadePop{from{opacity:0}to{opacity:1}}
@media(min-width:720px){.dana-app{margin:22px auto 28px;min-height:auto;border-radius:36px;background:rgba(255,255,255,.42);box-shadow:0 28px 80px rgba(3,87,184,.12);backdrop-filter:blur(16px)}.dana-hero{border-radius:36px 36px 34px 34px}}@media(max-width:380px){.dana-app{padding-left:10px;padding-right:10px}.dana-hero{margin-left:-10px;margin-right:-10px}.balance-row strong{font-size:29px}.license-row{gap:6px}.license-pill{padding:6px;gap:5px;font-size:9px}.service-grid{gap:7px}.service-tile{min-height:82px;border-radius:21px}.service-ico{width:42px;height:42px;border-radius:16px}.service-tile span:last-child{font-size:9px}.account-row{gap:7px}.account-tile{min-height:106px;padding:11px 9px}.account-copy strong{font-size:12px}.account-copy span{font-size:8px}.flow-card{grid-template-columns:46px 1fr}.go-dot{grid-column:2}.pop-card{border-radius:27px}}
.invest-scroll{
  max-height:320px;
  overflow-y:auto;
  padding-right:4px;
}

.invest-scroll::-webkit-scrollbar{
  width:5px;
}

.invest-scroll::-webkit-scrollbar-thumb{
  background:rgba(255,255,255,.18);
  border-radius:999px;
}

.claim-list-card{
  background:linear-gradient(180deg,#f8fcff,#eef8ff);
  border:1px solid #dcefff;
  border-radius:20px;
  padding:13px;
  box-shadow:0 12px 26px rgba(4,82,170,.08);
}

.claim-prod-head{
  display:flex;
  align-items:center;
  gap:10px;
  margin-bottom:10px;
}

.claim-prod-icon{
  width:42px;
  height:42px;
  border-radius:15px;
  display:grid;
  place-items:center;
  color:#fff;
  background:linear-gradient(145deg,#16c7ff,#118cff,#0357b8);
  box-shadow:0 10px 20px rgba(17,140,255,.18);
}

.claim-prod-name{
  color:#071a33;
  font-size:14px;
  font-weight:900;
  line-height:1.2;
}

.claim-prod-sub{
  color:#6b7f99;
  font-size:10px;
  font-weight:900;
  margin-top:2px;
}

.claim-info-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:8px;
}

.claim-info-box{
  background:#fff;
  border:1px solid #e3f0ff;
  border-radius:15px;
  padding:10px;
}

.claim-info-box span{
  display:block;
  color:#7a8ca5;
  font-size:9px;
  font-weight:900;
  text-transform:uppercase;
}

.claim-info-box b{
  display:block;
  margin-top:4px;
  color:#071a33;
  font-size:12px;
  font-weight:900;
}

.claim-info-box.gold b{
  color:#ff9f2a;
}

.claim-info-box.green b{
  color:#14bf88;
}
</style>
<link rel="stylesheet" href="<?= base_url('assets/css/index-android-ultra.css') ?>?v=20260531-1">
</head>
<body>
<?php $logo_src = !empty($web_logo) ? base_url().'assets/images/'.htmlspecialchars($web_logo) : base_url().'assets/img/logo.png'; ?>
<?php $has_bonus_menu = ($haslock || $total_investasi_orders > 0); ?>
<?php $show_withdrawable_card = ((float)$ubal > 0); ?>
<?php $show_profit_card = ($uprofit_val > 0); ?>
<main class="dana-app">
  <section class="dana-hero">
    <header class="dana-topbar"><a href="<?= base_url() ?>" class="user-chip"><span class="logo-badge"><img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($site_name) ?>" onerror="this.src='<?= base_url() ?>assets/img/logo.png'"></span><span class="greet"><small><?= htmlspecialchars($greeting) ?></small><strong><?= htmlspecialchars($usnnya) ?></strong></span></a><div class="top-actions"><button class="icon-btn" onclick="openPopup()" type="button" aria-label="Pusat info"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 10-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 21a2 2 0 004 0"/></svg><?php if($show_popup): ?><span class="notify-dot"></span><?php endif; ?></button><a href="<?= base_url('user/profile') ?>" class="icon-btn" aria-label="Profil"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="7" r="4"/></svg></a></div></header>
    <div class="wallet-card"><div class="balance-label">Saldo utama</div><div class="balance-row"><strong>Rp <?= number_format($topups,0,',','.') ?></strong><span>Premium</span></div><div class="license-row" aria-label="Legalitas dan keamanan"><span class="license-pill"><span class="license-mark">OJK</span>OJK</span><span class="license-pill"><span class="license-mark"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.4-2.8 8.3-7 9.7-4.2-1.4-7-5.3-7-9.7V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg></span>Izin</span><span class="license-pill"><span class="license-mark"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 10V7a4 4 0 118 0v3"/></svg></span>SSL</span></div></div>
  </section>
  <section class="quick-sheet" aria-label="Aksi saldo"><div class="quick-grid"><a href="<?= base_url('user/deposit') ?>" class="quick-action primary"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg></span><span>Top Up</span></a><a href="<?= base_url('user/withdraw') ?>" class="quick-action"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M19 12H5"/></svg></span><span>Cairkan</span></a><?php if($has_bonus_menu): ?><button onclick="openClaimPopup()" class="quick-action claim" type="button"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 10l4 4 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 19h14"/></svg></span><span>Claim Profit</span></button><?php else: ?><a href="<?= base_url('user/plans') ?>" class="quick-action"><span class="quick-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="14" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 6l1-3h6l1 3M9 12h6"/></svg></span><span>Paket</span></a><?php endif; ?></div></section>
  <?php if($show_withdrawable_card || $show_profit_card): ?><section class="money-strip<?= ($show_withdrawable_card && $show_profit_card) ? '' : ' single' ?>"><?php if($show_withdrawable_card): ?><article class="money-pill"><small>Dapat ditarik</small><strong>Rp <?= number_format($ubal,0,',','.') ?></strong></article><?php endif; ?><?php if($show_profit_card): ?><article class="money-pill"><small>Saldo profit</small><strong>Rp <?= number_format($uprofit_val,0,',','.') ?></strong></article><?php endif; ?></section><?php endif; ?>
  <section class="menu-panel" aria-label="Menu utama"><div class="menu-title"><h2>Layanan</h2><a href="<?= base_url('user/plans') ?>">Semua</a></div><div class="service-grid"><a href="<?= base_url('user/checkin') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 15l2 2 4-4"/></svg></span><span>Daily Klaim</span></a><a href="<?= base_url('user/plans') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span><span>Etalase</span></a><a href="<?= base_url('user/product') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/></svg></span><span>Portofolio</span></a><a href="<?= htmlspecialchars($tg_link) ?>" target="_blank" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 2 2 7 9-16z"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 13l11-9"/></svg></span><span>Kanal Info</span></a><a href="<?= base_url('user/history') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h11M4 18h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 14l3 3-3 3"/></svg></span><span>Riwayat</span></a><a href="<?= base_url('user/bank') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 10l8-5 8 5"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 10v8M10 10v8M14 10v8M18 10v8M4 18h16"/></svg></span><span>Rekening</span></a><a href="<?= base_url('user/profile') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="7" r="4"/></svg></span><span>Akun</span></a><a href="<?= base_url('user/agent') ?>" class="service-tile"><span class="service-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .8-4.4 4.2 1 6-5.6-3-5.6 3 1-6L3 9.8 9 9z"/></svg></span><span>Mitra</span></a></div></section>
  <?php if(!empty($banners)): ?><section class="promo-head"><div><h2>Promo</h2><p>Update dan penawaran terbaru.</p></div></section><section class="promo-rail" aria-label="Banner promosi"><?php foreach($banners as $banner): $bannerImg = !empty($banner['image']) ? base_url().'assets/images/'.htmlspecialchars($banner['image']) : ''; $bannerUrl = !empty($banner['url']) ? htmlspecialchars($banner['url']) : '#'; ?><a href="<?= $bannerUrl ?>" class="promo-card"<?= $bannerUrl !== '#' ? ' target="_blank"' : '' ?>><?php if($bannerImg): ?><img src="<?= $bannerImg ?>" alt="<?= htmlspecialchars($banner['title'] ?? 'Banner') ?>"><?php endif; ?><span class="promo-copy"><b><?= htmlspecialchars($banner['title'] ?? 'Informasi terbaru') ?></b><span><?= htmlspecialchars($banner['description'] ?? 'Lihat detail promosi dan update terbaru.') ?></span></span></a><?php endforeach; ?></section><?php else: ?><section class="promo-empty">Belum ada promo aktif saat ini. Menu utama dan akses saldo tetap tersedia.</section><?php endif; ?>
  <section class="promo-head"><div><h2>Jalur cepat</h2><p>Akses investasi dan akun dari satu layar.</p></div><a href="<?= base_url('user/plans') ?>">Lihat semua</a></section><section class="flow-list"><a href="<?= base_url('user/plans') ?>" class="flow-card"><span class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span><span><h3>Pilih paket aktif</h3><p>Mulai investasi dari etalase produk.</p></span><span class="go-dot">&gt;</span></a><a href="<?= base_url('user/product') ?>" class="flow-card"><span class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/></svg></span><span><h3>Aset berjalan</h3><p>Pantau produk aktif dan progres profit.</p></span><span class="go-dot">&gt;</span></a><a href="<?= base_url('user/agent') ?>" class="flow-card"><span class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .8-4.4 4.2 1 6-5.6-3-5.6 3 1-6L3 9.8 9 9z"/></svg></span><span><h3>Area mitra</h3><p>Kelola komunitas dan benefit akun.</p></span><span class="go-dot">&gt;</span></a></section>
  <section class="account-row" aria-label="Menu akun"><a href="<?= base_url('user/profile') ?>" class="account-tile"><span class="account-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="7" r="4"/></svg></span><span class="account-copy"><strong>Akun</strong><span>#<?= htmlspecialchars($account_no) ?>, <?= htmlspecialchars($user_level) ?></span></span></a><a href="<?= base_url('user/history') ?>" class="account-tile"><span class="account-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h11M4 18h7"/></svg></span><span class="account-copy"><strong>Mutasi</strong><span>Aktivitas saldo</span></span></a><a href="<?= base_url('user/bank') ?>" class="account-tile"><span class="account-icon"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 10l8-5 8 5"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 10v8M10 10v8M14 10v8M18 10v8M4 18h16"/></svg></span><span class="account-copy"><strong>Bank</strong><span>Data pencairan</span></span></a></section>
</main>
<div class="pop-ov" id="claimPopup1"><div class="pop-card"><div class="pop-head"><div class="popup-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 11V8a4 4 0 118 0v3"/><rect x="5" y="11" width="14" height="10" rx="2"/></svg></div><div class="pop-title">Claim profit belum terbuka</div><button class="popup-x" onclick="closeClaimPopup()" type="button"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="claim-body"><div class="claim-ico"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.4-2.8 8.3-7 9.7-4.2-1.4-7-5.3-7-9.7V7l7-4z"/></svg></div><strong class="title">Lengkapi modal aktif lebih dulu.</strong><p>Akses claim profit harian masih terkunci karena total investasi aktif belum mencapai minimal <strong>Rp<?= number_format($min_claim_invest, 0, ',', '.') ?></strong>.</p><div class="claim-note">Syarat terpenuhi akan membuka akses profit secara otomatis.</div><div class="pop-actions"><button class="pbtn soft" onclick="closeClaimPopup()" type="button">Nanti</button><a href="<?= base_url('user/deposit') ?>" class="pbtn primary">Top Up</a></div></div></div></div>
<div class="pop-ov" id="claimPopup2">
<div class="pop-card">
<div class="pop-head">
<div class="popup-ico">
<svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/></svg>
</div>
<div class="pop-title">Claim profit sedang berjalan</div>
<button class="popup-x" onclick="closeClaimPopup()" type="button">
<svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
<path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
</div><div class="claim-body"><div class="claim-ico" style="background:linear-gradient(145deg,#14bf88,#08a174)">
<svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
<strong class="title">Portofolio sedang aktif.</strong>
<p>Produk aktif masih dalam fase pertumbuhan. Profit akan mengikuti siklus produk dan saldo yang sudah tersedia dapat diajukan ke rekening saat terbuka.</p>
<?php if (!empty($active_investments)): ?>
  <div class="invest-scroll" style="display:grid;gap:10px;margin-bottom:14px;">
    <?php foreach ($active_investments as $inv): ?>
      <div class="claim-list-card">
  <div class="claim-prod-head">
    <div class="claim-prod-icon">
      <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" width="20" height="20">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V8M12 16V5M17 16v-6"/>
      </svg>
    </div>
    <div>
      <div class="claim-prod-name"><?= htmlspecialchars($inv['nama_produk']) ?></div>
      <div class="claim-prod-sub">Investasi aktif berjalan</div>
    </div>
  </div>

  <div class="claim-info-grid">
    <div class="claim-info-box">
      <span>Harga</span>
      <b>Rp<?= number_format((float)$inv['harga'], 0, ',', '.') ?></b>
    </div>
    <div class="claim-info-box">
      <span>Durasi</span>
      <b><?= (int)$inv['masa_aktif_produk'] ?> hari</b>
    </div>
    <div class="claim-info-box green">
      <span>Berakhir</span>
      <b><?= htmlspecialchars($inv['tgl_berakhir']) ?></b>
    </div>
    <div class="claim-info-box gold">
      <span>Sisa waktu</span>
      <b><?= (int)$inv['hari_sisa'] ?> hari lagi</b>
    </div>
  </div>
</div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<button class="pbtn primary" onclick="closeClaimPopup()" style="margin-top:15px;width:100%" type="button">Mengerti</button></div></div></div>
<div class="pop-ov" id="infoPopup">
<div class="pop-card">
<div class="pop-head">
<div class="popup-ico">
 <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15a4 4 0 01-4 4H8l-5 3V7a4 4 0 014-4h10a4 4 0 014 4z"/></svg></div><div class="pop-title"><?php if($show_popup && $popup_data): ?><?= htmlspecialchars($popup_data['title']) ?><?php else: ?>Kanal resmi <?= htmlspecialchars($site_name) ?><?php endif; ?></div><button class="popup-x" onclick="closePopup()" type="button"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button></div><?php if($show_popup && $popup_data && !empty($popup_data['image'])): ?><img class="pop-img" src="<?= htmlspecialchars($popup_data['image']) ?>" alt="Informasi" onerror="this.style.display='none'"><?php endif; ?><div class="pop-body"><div class="pop-desc"><?php if($show_popup && $popup_data): ?><?= $popup_data['description'] ?><?php else: ?>Ikuti kanal resmi untuk menerima update platform, informasi produk, dan pengumuman penting secara langsung.<?php endif; ?></div><div class="pop-actions"><?php if($show_popup && $popup_data && !empty($popup_data['btn1_text']) && !empty($popup_data['btn1_url'])): ?><button class="pbtn soft" onclick="closePopup()" type="button">Nanti</button><a href="<?= htmlspecialchars($popup_data['btn1_url']) ?>" target="_blank" class="pbtn primary"><?= htmlspecialchars($popup_data['btn1_text']) ?></a><?php elseif($show_popup && $popup_data): ?><button class="pbtn primary" onclick="closePopup()" style="grid-column:1/-1" type="button">Mengerti</button><?php else: ?><button class="pbtn soft" onclick="closePopup()" type="button">Nanti</button><a href="<?= htmlspecialchars($tg_link) ?>" target="_blank" class="pbtn primary">Gabung</a><?php endif; ?></div></div></div></div>
<script>
function openPopup(){ var p=document.getElementById('infoPopup'); if(p) p.style.display='flex'; }
function closePopup(){ var p=document.getElementById('infoPopup'); if(p) p.style.display='none'; <?php if($show_popup && $popup_data): ?>fetch('<?= base_url('api/mark_popup') ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'popup_id=<?= $popup_data['id']??'' ?>'}).catch(function(){});<?php endif; ?> }
var infoPopup=document.getElementById('infoPopup'); if(infoPopup){infoPopup.addEventListener('click',function(e){ if(e.target===this) closePopup(); });}
<?php if($show_popup && $popup_data): ?>setTimeout(openPopup,600);<?php endif; ?>
var totalInvestasiOrders = <?= (float)$total_investasi_orders ?>; var hasBonusMenu = <?= $has_bonus_menu ? 'true' : 'false' ?>;
function openClaimPopup(){ if(!hasBonusMenu){ window.location.href='<?= base_url('user/plans') ?>'; return; } if(totalInvestasiOrders < <?= $min_claim_invest ?>){ var p=document.getElementById('claimPopup1'); if(p) p.style.display='flex'; } else { var p=document.getElementById('claimPopup2'); if(p) p.style.display='flex'; } }
function closeClaimPopup(){ ['claimPopup1','claimPopup2'].forEach(function(id){ var p=document.getElementById(id); if(p) p.style.display='none'; }); }
var claimOne=document.getElementById('claimPopup1'); if(claimOne){claimOne.addEventListener('click',function(e){if(e.target===this)closeClaimPopup();});}
var claimTwo=document.getElementById('claimPopup2'); if(claimTwo){claimTwo.addEventListener('click',function(e){if(e.target===this)closeClaimPopup();});}
</script>
<script src="<?= base_url('chat-api') ?>"></script>
<?php require 'app/views/layouts/footer_user.php'; ?>
<link rel="stylesheet" href="<?= base_url('assets/css/index-command.css') ?>?v=20260531-1">
<link rel="stylesheet" href="<?= base_url('assets/css/index-platinum.css') ?>?v=20260531-1">
<link rel="stylesheet" href="<?= base_url('assets/css/index-radical.css') ?>?v=20260531-1">
<link rel="stylesheet" href="<?= base_url('assets/css/index-gopay.css') ?>?v=20260531-2">
<style id="tsel-index-mobile-redesign">
@media (max-width:719px){
  :root{
    --tsel-red:#e60028;
    --tsel-red-dark:#b90022;
    --tsel-blue:#0065b3;
    --tsel-ink:#111827;
    --tsel-text:#253044;
    --tsel-muted:#6b778b;
    --tsel-bg:#f5f7fb;
    --tsel-line:rgba(17,24,39,.08);
    --tsel-shadow:0 18px 42px rgba(17,24,39,.12);
  }
  html,body{
    min-height:100dvh!important;
    background:linear-gradient(180deg,#fff4f6 0%,#f7f9ff 40%,#eef6ff 100%)!important;
    color:var(--tsel-text)!important;
    font-family:"Plus Jakarta Sans","Nunito Sans",Inter,system-ui,sans-serif!important;
  }
  body::before{
    background:
      linear-gradient(90deg,rgba(230,0,40,.045) 1px,transparent 1px),
      linear-gradient(180deg,rgba(0,101,179,.04) 1px,transparent 1px)!important;
    background-size:32px 32px!important;
    mask-image:linear-gradient(180deg,#000,transparent 76%)!important;
  }
  .dana-app{
    width:100%!important;
    max-width:460px!important;
    padding:0 14px 138px!important;
    background:transparent!important;
  }
  .dana-hero{
    margin:0 -14px!important;
    min-height:278px!important;
    padding:calc(12px + env(safe-area-inset-top)) 14px 96px!important;
    border-radius:0 0 34px 34px!important;
    background:linear-gradient(140deg,#ed1b3b 0%,#d50027 42%,#0065b3 100%)!important;
    box-shadow:0 22px 48px rgba(214,0,39,.22)!important;
  }
  .dana-hero::before{
    inset:-72px -68px auto auto!important;
    width:286px!important;
    height:206px!important;
    border-radius:58px!important;
    background:linear-gradient(135deg,rgba(255,255,255,.22),rgba(255,255,255,.04))!important;
    background-size:auto!important;
    transform:rotate(18deg)!important;
  }
  .dana-hero::after{
    left:-86px!important;
    right:-86px!important;
    bottom:-76px!important;
    height:146px!important;
    border-radius:50% 50% 0 0!important;
    background:rgba(255,255,255,.16)!important;
  }
  .dana-topbar{
    padding:8px!important;
    border:1px solid rgba(255,255,255,.24)!important;
    border-radius:24px!important;
    background:rgba(255,255,255,.13)!important;
    backdrop-filter:blur(18px)!important;
  }
  .logo-badge{
    width:44px!important;
    height:44px!important;
    border-radius:17px!important;
    background:#fff!important;
    box-shadow:0 12px 26px rgba(60,0,16,.18)!important;
  }
  .logo-badge img{width:31px!important;height:31px!important;border-radius:10px!important}
  .greet small{font-size:10px!important;color:rgba(255,255,255,.74)!important}
  .greet strong{font-size:17px!important;letter-spacing:0!important}
  .top-actions .icon-btn{
    width:43px!important;
    height:43px!important;
    border:0!important;
    border-radius:17px!important;
    color:var(--tsel-red)!important;
    background:#fff!important;
    box-shadow:0 12px 26px rgba(60,0,16,.14)!important;
  }
  .notify-dot{background:#0065b3!important;box-shadow:0 0 0 3px #fff!important}
  .wallet-card{
    margin-top:18px!important;
    padding:16px!important;
    border-radius:30px!important;
    background:#fff!important;
    color:var(--tsel-ink)!important;
    border:1px solid rgba(255,255,255,.88)!important;
    box-shadow:0 24px 56px rgba(83,0,20,.18)!important;
    overflow:hidden!important;
  }
  .wallet-card::before{
    height:6px!important;
    inset:0 18px auto!important;
    border-radius:0 0 999px 999px!important;
    background:linear-gradient(90deg,var(--tsel-red),#ff6a7e,var(--tsel-blue))!important;
  }
  .balance-label{
    color:#7b8596!important;
    font-size:10px!important;
    letter-spacing:.08em!important;
  }
  .balance-row{margin-top:8px!important;align-items:flex-start!important}
  .balance-row strong{
    color:var(--tsel-red)!important;
    font-size:31px!important;
    line-height:1.04!important;
    letter-spacing:0!important;
  }
  .balance-row span{
    min-height:32px!important;
    border-radius:999px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
  }
  .license-row{gap:8px!important;margin-top:14px!important}
  .license-pill{
    min-height:42px!important;
    border-radius:18px!important;
    color:#394458!important;
    background:#f8fafc!important;
    border:1px solid var(--tsel-line)!important;
  }
  .license-mark{
    border-radius:12px!important;
    background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important;
  }
  .quick-sheet{
    margin:-58px 0 14px!important;
    padding:10px!important;
    border-radius:30px!important;
    background:rgba(255,255,255,.96)!important;
    border:1px solid rgba(255,255,255,.86)!important;
    box-shadow:var(--tsel-shadow)!important;
  }
  .quick-grid{grid-template-columns:repeat(3,1fr)!important;gap:9px!important}
  .quick-action{
    min-height:82px!important;
    border-radius:24px!important;
    background:#fff!important;
    color:#263244!important;
    box-shadow:inset 0 0 0 1px var(--tsel-line)!important;
  }
  .quick-action.primary,.quick-action.claim{
    color:#fff!important;
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
    box-shadow:0 14px 28px rgba(230,0,40,.22)!important;
  }
  .quick-icon{
    width:42px!important;
    height:42px!important;
    border-radius:18px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
  }
  .quick-action.primary .quick-icon,.quick-action.claim .quick-icon{
    color:var(--tsel-red)!important;
    background:#fff!important;
  }
  .money-strip{gap:10px!important;margin-bottom:14px!important}
  .money-pill{
    min-height:78px!important;
    border-radius:26px!important;
    background:#fff!important;
    border:1px solid rgba(255,255,255,.9)!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .money-pill small{color:#7b8596!important;letter-spacing:.08em!important}
  .money-pill strong{color:var(--tsel-ink)!important;font-size:18px!important}
  .menu-panel{padding-top:12px!important}
  .menu-title{margin:0 2px 12px!important}
  .menu-title h2,.promo-head h2{font-size:19px!important;color:var(--tsel-ink)!important;letter-spacing:0!important}
  .menu-title a,.promo-head a{
    min-height:32px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
  }
  .service-grid{grid-template-columns:repeat(4,1fr)!important;gap:9px!important}
  .service-tile{
    min-height:86px!important;
    padding:8px 3px!important;
    border-radius:24px!important;
    background:#fff!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .service-ico{
    width:47px!important;
    height:47px!important;
    border-radius:19px!important;
    color:#fff!important;
    background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important;
    box-shadow:0 12px 22px rgba(230,0,40,.18)!important;
  }
  .service-tile:nth-child(2) .service-ico{background:linear-gradient(145deg,#0065b3,#1597e5)!important}
  .service-tile:nth-child(3) .service-ico{background:linear-gradient(145deg,#ff9f2a,#e60028)!important}
  .service-tile:nth-child(4) .service-ico{background:linear-gradient(145deg,#00a878,#0065b3)!important}
  .service-tile:nth-child(5) .service-ico{background:linear-gradient(145deg,#e60028,#9a0f2d)!important}
  .service-tile:nth-child(6) .service-ico{background:linear-gradient(145deg,#0065b3,#004a86)!important}
  .service-tile:nth-child(7) .service-ico{background:linear-gradient(145deg,#ff4058,#0065b3)!important}
  .service-tile:nth-child(8) .service-ico{background:linear-gradient(145deg,#7c3aed,#e60028)!important}
  .service-tile span:last-child{font-size:9.5px!important;color:#263244!important}
  .promo-head{margin:20px 2px 12px!important}
  .promo-head p{color:var(--tsel-muted)!important}
  .promo-rail{padding-bottom:6px!important}
  .promo-card{
    flex-basis:292px!important;
    border-radius:28px!important;
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
    box-shadow:0 18px 36px rgba(230,0,40,.16)!important;
  }
  .promo-empty{
    border-radius:26px!important;
    background:#fff!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .flow-list{gap:10px!important}
  .flow-card{
    grid-template-columns:50px 1fr 32px!important;
    border-radius:26px!important;
    background:#fff!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .flow-icon{
    width:50px!important;
    height:50px!important;
    border-radius:20px!important;
    background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important;
  }
  .flow-card h3{color:var(--tsel-ink)!important;font-size:14px!important}
  .flow-card p{color:var(--tsel-muted)!important}
  .go-dot{
    border-radius:14px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
  }
  .account-row{grid-template-columns:1fr 1fr 1fr!important;gap:9px!important;margin-bottom:18px!important}
  .account-tile{
    min-height:112px!important;
    border-radius:26px!important;
    background:#fff!important;
    box-shadow:0 14px 30px rgba(17,24,39,.08)!important;
  }
  .account-tile:first-child{
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
  }
  .account-icon{border-radius:16px!important;background:linear-gradient(145deg,var(--tsel-red),var(--tsel-blue))!important}
  .account-tile:first-child .account-icon{color:var(--tsel-red)!important;background:#fff!important}
  .account-copy strong{font-size:13px!important;color:var(--tsel-ink)!important}
  .account-copy span{font-size:9px!important;color:var(--tsel-muted)!important}
  .pop-card{
    border-radius:30px!important;
    box-shadow:0 34px 90px rgba(17,24,39,.34)!important;
  }
  .pop-card::before,.claim-ico,.pbtn.primary{
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
  }
  .popup-ico{color:var(--tsel-red)!important}
  .pbtn.soft,.claim-note{color:var(--tsel-red)!important;background:#fff0f3!important;border-color:rgba(230,0,40,.1)!important}
  .vnav{
    bottom:calc(10px + env(safe-area-inset-bottom,0px))!important;
    width:calc(100% - 22px)!important;
    max-width:438px!important;
    gap:6px!important;
    padding:7px!important;
    border-radius:28px!important;
    border:1px solid rgba(255,255,255,.82)!important;
    background:rgba(255,255,255,.9)!important;
    box-shadow:0 20px 48px rgba(17,24,39,.18)!important;
  }
  .vnav-tab{
    min-height:58px!important;
    gap:4px!important;
    border-radius:22px!important;
  }
  .v-icon{
    width:32px!important;
    height:32px!important;
    border-radius:14px!important;
    color:var(--tsel-red)!important;
    background:#fff0f3!important;
  }
  .vnav-tab span{color:#667085!important;font-size:9px!important}
  .vnav-tab.active{
    color:#fff!important;
    background:linear-gradient(145deg,var(--tsel-red),#ff4058 48%,var(--tsel-blue))!important;
    box-shadow:0 12px 24px rgba(230,0,40,.22)!important;
  }
  .vnav-tab.active .v-icon{
    color:var(--tsel-red)!important;
    background:#fff!important;
  }
  .vnav-tab.active span{color:#fff!important}
}
@media (max-width:360px){
  .dana-app{padding-left:10px!important;padding-right:10px!important}
  .dana-hero{margin-left:-10px!important;margin-right:-10px!important}
  .balance-row strong{font-size:27px!important}
  .license-pill{font-size:9px!important;padding:6px!important}
  .quick-grid{gap:7px!important}
  .service-grid{gap:7px!important}
  .service-tile{min-height:82px!important;border-radius:22px!important}
  .service-ico{width:43px!important;height:43px!important}
  .vnav{width:calc(100% - 16px)!important;padding:6px!important}
}
</style>
<style id="tsel-index-mobile-stability-fix">
@media (max-width:719px){
  body{
    background:linear-gradient(180deg,#fff3f5 0%,#f6f8fc 46%,#eef6ff 100%)!important;
  }
  .dana-app{
    width:100%!important;
    max-width:none!important;
    padding:0 12px 138px!important;
  }
  .dana-hero{
    min-height:auto!important;
    margin:0 -12px!important;
    padding:calc(12px + env(safe-area-inset-top)) 14px 22px!important;
    border-radius:0 0 30px 30px!important;
    overflow:hidden!important;
  }
  .dana-hero::before{
    display:block!important;
    width:230px!important;
    height:150px!important;
    right:-72px!important;
    top:-54px!important;
    border-radius:42px!important;
  }
  .dana-hero::after{display:none!important}
  .wallet-card{
    margin-top:14px!important;
    border-radius:28px!important;
  }
  .wallet-card::before{
    content:""!important;
    position:absolute!important;
    display:block!important;
    height:5px!important;
    left:18px!important;
    right:18px!important;
    top:0!important;
    background:linear-gradient(90deg,#e60028,#ff6d7e,#0065b3)!important;
  }
  .quick-sheet{
    margin:14px 0!important;
    padding:12px!important;
    border-radius:28px!important;
    background:#fff!important;
  }
  .quick-sheet::before,.quick-sheet::after,
  .money-pill::before,.money-pill::after,
  .service-tile::before,.service-tile::after,
  .flow-card::before,.flow-card::after,
  .account-tile::before,.account-tile::after{
    display:none!important;
  }
  .quick-action{
    min-height:78px!important;
    border-radius:22px!important;
  }
  .money-strip{margin:0 0 14px!important}
  .menu-panel{padding-top:4px!important}
  .service-grid{
    grid-template-columns:repeat(4,minmax(0,1fr))!important;
    gap:9px!important;
  }
  .service-tile{
    min-width:0!important;
    min-height:84px!important;
    border-radius:22px!important;
  }
  .promo-card{flex-basis:286px!important}
  .flow-card{
    grid-template-columns:48px minmax(0,1fr) 32px!important;
  }
  .account-row{
    grid-template-columns:repeat(3,minmax(0,1fr))!important;
  }
  .vnav{
    width:calc(100% - 20px)!important;
    max-width:440px!important;
  }
}
@media (max-width:360px){
  .dana-app{padding-left:10px!important;padding-right:10px!important}
  .dana-hero{margin-left:-10px!important;margin-right:-10px!important}
  .balance-row strong{font-size:25px!important}
  .quick-grid{gap:7px!important}
  .service-grid{gap:7px!important}
  .service-ico{width:42px!important;height:42px!important}
  .service-tile span:last-child{font-size:9px!important}
  .account-row{grid-template-columns:1fr!important}
  .account-tile{min-height:84px!important}
}
</style>
</body>
</html>
