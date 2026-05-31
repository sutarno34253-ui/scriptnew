<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../app/config/mainconfig.php';
require_once __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/is_login.php';

$AVAILABLE_METHODS = [];
$METHOD_COLORS = [];
$METHOD_SUBS = [];

$sq = mysqli_query($db, "SELECT * FROM settings LIMIT 1");
$settings = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name = $settings['title'] ?? 'Platform';
$web_logo = $settings['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url() . 'assets/images/' . $web_logo : base_url() . 'assets/logo.png';

$wm_query = mysqli_query($db, "SELECT * FROM withdraw_methods WHERE status = '1' ORDER BY id ASC");
if ($wm_query) {
    while ($wm = mysqli_fetch_assoc($wm_query)) {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $wm['name']));
        $AVAILABLE_METHODS[$code] = $wm['name'];

        $lower_name = strtolower($wm['name']);
        $color = '#0878f3';
        if (strpos($lower_name, 'dana') !== false) $color = '#118EEA';
        elseif (strpos($lower_name, 'ovo') !== false) $color = '#4C3494';
        elseif (strpos($lower_name, 'gopay') !== false || strpos($lower_name, 'go-pay') !== false) $color = '#00AA13';
        elseif (strpos($lower_name, 'shopee') !== false) $color = '#EE4D2D';
        elseif (strpos($lower_name, 'bca') !== false) $color = '#0066AE';
        elseif (strpos($lower_name, 'bri') !== false) $color = '#00529C';
        elseif (strpos($lower_name, 'bni') !== false) $color = '#F15A23';
        elseif (strpos($lower_name, 'mandiri') !== false) $color = '#0B55A0';

        $METHOD_COLORS[$code] = $color;
        $METHOD_SUBS[$code] = 'Pencairan saldo ke ' . $wm['name'];
    }
}

if (empty($AVAILABLE_METHODS)) {
    $AVAILABLE_METHODS['DANA'] = 'DANA';
    $METHOD_COLORS['DANA'] = '#118EEA';
    $METHOD_SUBS['DANA'] = 'Pencairan saldo ke DANA';
}

$uid_esc = $db->real_escape_string($login['id']);
$user_q  = mysqli_query($db, "SELECT username, rekening, no_rek, pemilik FROM users WHERE id='{$uid_esc}' LIMIT 1");
$user    = $user_q ? mysqli_fetch_assoc($user_q) : [];

$usnnya      = $user['username'] ?? 'User';
$rek_code    = strtoupper($user['rekening'] ?? '');
$rek_no      = $user['no_rek'] ?? '';
$rek_pemilik = $user['pemilik'] ?? '';
$has_rek     = !empty($rek_code) && !empty($rek_no);

$bank_result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_bank') {
    if ($has_rek) {
        $bank_result = ['ok' => false, 'msg' => 'Rekening sudah terdaftar dan tidak dapat diubah tanpa menghubungi Admin.'];
    } else {
        $b_rekening = strtoupper(trim($_POST['metode'] ?? ''));
        $b_no_rek   = preg_replace('/[^0-9]/', '', $_POST['rekening'] ?? '');
        $b_pemilik  = trim($_POST['nama_pemilik'] ?? $usnnya);

        $b_errors = [];

        if (empty($b_rekening) || !isset($AVAILABLE_METHODS[$b_rekening])) {
            $b_errors[] = 'Pilih metode bank / e-wallet yang valid.';
        }
        if (strlen($b_no_rek) < 8) {
            $b_errors[] = 'Nomor rekening / HP tidak valid (minimal 8 digit).';
        }

        if (empty($b_errors)) {
            $b_r_esc = $db->real_escape_string($b_rekening);
            $b_n_esc = $db->real_escape_string($b_no_rek);
            $dup_q   = mysqli_query($db, "SELECT id FROM users WHERE rekening='{$b_r_esc}' AND no_rek='{$b_n_esc}' AND id != '{$uid_esc}' LIMIT 1");
            if ($dup_q && mysqli_num_rows($dup_q) > 0) {
                $b_errors[] = 'Nomor rekening / e-wallet tersebut sudah terdaftar pada akun lain.';
            }
        }

        if (empty($b_errors)) {
            $b_p_esc = $db->real_escape_string($b_pemilik);
            $b_r_esc = $db->real_escape_string($b_rekening);
            $b_n_esc = $db->real_escape_string($b_no_rek);
            $upd = mysqli_query(
                $db,
                "UPDATE users SET rekening='{$b_r_esc}', pemilik='{$b_p_esc}', no_rek='{$b_n_esc}'
                 WHERE id='{$uid_esc}' AND (rekening IS NULL OR rekening='') AND (no_rek IS NULL OR no_rek='')"
            );
            if ($upd && mysqli_affected_rows($db) > 0) {
                $bank_result = ['ok' => true, 'msg' => 'Rekening berhasil disimpan!'];
                $has_rek = true;
                $rek_code = $b_rekening;
                $rek_no = $b_no_rek;
                $rek_pemilik = $b_pemilik;
            } elseif ($upd) {
                $bank_result = ['ok' => false, 'msg' => 'Rekening sudah terdaftar. Tidak dapat mengubah data.'];
            } else {
                $bank_result = ['ok' => false, 'msg' => 'Gagal menyimpan rekening. Coba lagi.'];
            }
        } else {
            $bank_result = ['ok' => false, 'msg' => implode(' ', $b_errors)];
        }
    }
}

$default_method_code = '';
foreach ($AVAILABLE_METHODS as $code => $label) {
    $default_method_code = $code;
    break;
}
$active_method_label = $AVAILABLE_METHODS[$rek_code] ?? ($rek_code ?: 'Belum dipilih');
$active_method_color = $METHOD_COLORS[$rek_code] ?? '#0878f3';
$masked_rek = $rek_no !== '' ? '&bull;&bull;&bull;&bull; ' . htmlspecialchars(substr($rek_no, -4)) : '-';

ob_start();
require __DIR__ . '/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta name="ui-version" content="bank-radical-premium-20260521">
<title>Akun Pencairan</title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#71839b;--blue:#0878f3;--blue2:#05b8ff;--navy:#061a38;--line:#d9edff;--ok:#10b981;--danger:#ef4444}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#dff5ff 0%,#f8fcff 48%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 8% 0%,rgba(22,190,255,.32),transparent 30%),radial-gradient(circle at 95% 10%,rgba(8,120,243,.18),transparent 30%),linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button,input{font:inherit}button{border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.bank-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 144px}.bank-app.has-dock{padding-bottom:224px}
.hero{position:relative;overflow:hidden;border-radius:34px;padding:12px;background:linear-gradient(135deg,#0789ff 0%,#0667da 54%,#06409c 112%);box-shadow:0 28px 70px rgba(6,96,210,.25)}
.hero::before{content:"";position:absolute;right:-74px;top:-92px;width:244px;height:244px;border-radius:50%;border:40px solid rgba(255,255,255,.15)}.hero::after{content:"";position:absolute;left:-34px;bottom:-70px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.08)}
.topbar{position:relative;z-index:2;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}.top-btn,.brand-logo{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.24)}.brand-logo{overflow:hidden;background:#fff;padding:4px}.brand-logo img{width:100%;height:100%;border-radius:50%;object-fit:cover}.top-copy small{display:block;color:rgba(255,255,255,.72);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;color:#fff;font-size:19px;line-height:1.05;font-weight:900;letter-spacing:-.04em}
.hero-main{position:relative;z-index:1;margin-top:17px;padding:15px;border-radius:28px;color:#fff;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.hero-pill{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.hero-main h1{margin-top:13px;font-size:27px;line-height:1.06;font-weight:900;letter-spacing:-.06em}.hero-main p{margin-top:8px;color:rgba(255,255,255,.74);font-size:12px;line-height:1.5;font-weight:750}
.hero-status{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;margin-top:16px}.hero-status span{display:block;color:rgba(255,255,255,.64);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.hero-status strong{display:block;margin-top:5px;font-size:24px;line-height:1;font-weight:900;letter-spacing:-.05em}.status-chip{min-height:42px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:16px;color:#071d3b;background:#fff;font-size:12px;font-weight:900;box-shadow:0 15px 28px rgba(0,0,0,.13)}
.result{display:grid;grid-template-columns:42px 1fr;gap:11px;margin-top:12px;padding:12px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.1)}.result.ok{border-color:#b8f7dd;background:#f1fff9}.result.err{border-color:#ffd2dc;background:#fff5f7}.result-icon{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.result.ok .result-icon{background:linear-gradient(145deg,#26dba9,#059669)}.result.err .result-icon{background:linear-gradient(145deg,#fb7185,#e11d48)}.result h2{font-size:14px;font-weight:900}.result p{margin-top:4px;color:#657b94;font-size:11px;line-height:1.45;font-weight:750}
.panel{margin-top:12px;border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 20px 46px rgba(6,74,160,.09);overflow:hidden}.panel-pad{padding:14px}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}.panel-title span{display:block;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.panel-title b{display:block;margin-top:3px;font-size:16px;font-weight:900;letter-spacing:-.03em}.mini-badge{height:31px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;color:#0875e8;background:#eef8ff;font-size:10px;font-weight:900}
.flow-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.flow-card{min-height:102px;padding:10px;border-radius:20px;background:linear-gradient(180deg,#f7fcff,#eef8ff);border:1px solid #dcefff}.flow-icon{width:38px;height:38px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 12px 22px rgba(7,120,243,.2)}.flow-card b{display:block;margin-top:9px;font-size:11px;line-height:1.2;font-weight:900}.flow-card span{display:block;margin-top:4px;color:#71839b;font-size:9px;line-height:1.35;font-weight:800}
.active-card{position:relative;overflow:hidden;padding:16px;border-radius:28px;color:#fff;background:linear-gradient(135deg,#071d3b 0%,#075fca 66%,#08a9ff 120%);box-shadow:0 22px 48px rgba(6,96,210,.22)}.active-card::before{content:"";position:absolute;right:-58px;top:-74px;width:184px;height:184px;border-radius:50%;border:32px solid rgba(255,255,255,.12)}.active-top,.active-data,.active-note{position:relative;z-index:1}.active-top{display:flex;align-items:center;justify-content:space-between;gap:12px}.active-brand{width:54px;height:54px;border-radius:20px;display:grid;place-items:center;color:#fff;background:var(--brand);box-shadow:inset 0 0 0 1px rgba(255,255,255,.24),0 14px 26px rgba(0,0,0,.16);font-size:17px;font-weight:900}.active-lock{height:32px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;color:#071d3b;background:#fff;font-size:10px;font-weight:900}.active-data{margin-top:24px}.active-data span,.info-box span{display:block;color:rgba(255,255,255,.64);font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.active-data strong{display:block;margin-top:7px;font-size:27px;line-height:1;font-weight:900;letter-spacing:.02em}.info-grid{position:relative;z-index:1;display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:15px}.info-box{padding:11px;border-radius:18px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18)}.info-box b{display:block;margin-top:6px;font-size:12px;line-height:1.25;font-weight:900}.active-note{margin-top:13px;color:rgba(255,255,255,.74);font-size:11px;line-height:1.55;font-weight:750}
.method-grid{display:grid;gap:9px}.method-card{position:relative;width:100%;display:grid;grid-template-columns:48px 1fr 26px;gap:11px;align-items:center;padding:10px;border-radius:21px;background:linear-gradient(135deg,#fff,#f3fbff);border:1px solid #dbeeff;box-shadow:inset 0 1px 0 rgba(255,255,255,.9);text-align:left;cursor:pointer}.method-card.active{border-color:#0878f3;box-shadow:0 14px 30px rgba(7,120,243,.14),0 0 0 3px rgba(8,120,243,.08)}.method-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:var(--brand);box-shadow:0 13px 23px rgba(7,120,243,.2),inset 0 1px 0 rgba(255,255,255,.28)}.method-icon svg{width:23px;height:23px}.method-copy b{display:block;font-size:14px;font-weight:900}.method-copy small{display:block;margin-top:3px;color:#71839b;font-size:11px;line-height:1.35;font-weight:750}.method-check{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;color:#b1c5dc;background:#edf7ff}.method-card.active .method-check{color:#fff;background:#0878f3}
.form-stack{display:grid;gap:12px}.field{display:grid;gap:8px}.field label{display:flex;align-items:center;gap:8px;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.label-icon{width:27px;height:27px;border-radius:11px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.input-shell{display:grid;grid-template-columns:42px 1fr;align-items:center;gap:10px;padding:10px;border-radius:21px;background:#f5fbff;border:1px solid #dbeeff}.input-icon{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#0878f3;background:#e8f6ff}.input-shell input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:#061a38;font-size:16px;font-weight:850}.input-shell input::placeholder{color:#a9bdd3}.hint{color:#71839b;font-size:11px;line-height:1.45;font-weight:750}
.empty-note{display:grid;grid-template-columns:42px 1fr;gap:11px;padding:12px;border-radius:22px;background:#f5fbff;border:1px dashed #cce7ff}.empty-note .note-icon{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.empty-note b{font-size:14px;font-weight:900}.empty-note p{margin-top:4px;color:#71839b;font-size:11px;line-height:1.45;font-weight:750}
.dock{position:fixed;left:50%;bottom:calc(86px + env(safe-area-inset-bottom));z-index:520;width:min(452px,calc(100% - 28px));transform:translateX(-50%);padding:7px;border-radius:28px;background:rgba(248,252,255,.72);border:1px solid rgba(255,255,255,.9);box-shadow:0 -18px 48px rgba(6,74,160,.14);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.dock-panel{padding:8px;border-radius:22px;background:rgba(255,255,255,.92);border:1px solid rgba(255,255,255,.96);box-shadow:0 14px 34px rgba(6,74,160,.13)}.save-btn{width:100%;min-height:58px;display:flex;align-items:center;justify-content:center;gap:10px;border-radius:18px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 32px rgba(7,135,255,.28);font-size:14px;font-weight:900;cursor:pointer}.save-btn:disabled{color:#8fa6bf;background:#e8f2fb;box-shadow:none;cursor:not-allowed}.dock-note{margin-top:8px;color:#71839b;text-align:center;font-size:10px;font-weight:800}
.toast{position:fixed;left:50%;top:calc(14px + env(safe-area-inset-top));z-index:9999;transform:translateX(-50%) translateY(-130%);width:min(420px,calc(100% - 28px));transition:.3s;pointer-events:none}.toast.show{transform:translateX(-50%) translateY(0)}.toast-card{display:flex;align-items:center;gap:10px;padding:13px 14px;border-radius:20px;background:rgba(255,255,255,.93);border:1px solid rgba(255,255,255,.96);box-shadow:0 20px 50px rgba(6,74,160,.16);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);font-size:12px;font-weight:850}.toast-icon{width:32px;height:32px;border-radius:13px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}
@media(min-width:700px){.bank-app{padding-top:28px}.dock{bottom:28px}}@media(max-width:390px){.bank-app{padding-left:10px;padding-right:10px}.flow-grid,.info-grid{grid-template-columns:1fr}.hero-status{grid-template-columns:1fr}.status-chip{justify-self:flex-start}.method-card{grid-template-columns:44px 1fr 24px}.method-icon{width:44px;height:44px}}
</style>
</head>
<body>
<main class="bank-app <?= !$has_rek ? 'has-dock' : '' ?>">
  <section class="hero">
    <header class="topbar">
      <a href="javascript:history.back()" class="top-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-copy">
        <small>Tujuan Withdraw</small>
        <strong>Akun Pencairan</strong>
      </div>
      <a href="<?= base_url('user/profile') ?>" class="brand-logo" aria-label="Profil">
        <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= htmlspecialchars($site_name) ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="hero-main">
      <span class="hero-pill">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg>
        Rute Aman
      </span>
      <h1><?= $has_rek ? 'Rekening pencairan sudah aktif.' : 'Hubungkan rekening untuk pencairan profit.' ?></h1>
      <p><?= $has_rek ? 'Data tujuan sudah tersimpan dan dikunci untuk menjaga keamanan akun.' : 'Pilih bank atau e-wallet, isi nama pemilik, lalu simpan sebagai rute withdraw utama.' ?></p>
      <div class="hero-status">
        <div>
          <span>Status Tujuan</span>
          <strong><?= $has_rek ? 'Tersimpan' : 'Belum Terhubung' ?></strong>
        </div>
        <div class="status-chip">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
          Real-time
        </div>
      </div>
    </div>
  </section>

  <?php if ($bank_result): ?>
    <section class="result <?= $bank_result['ok'] ? 'ok' : 'err' ?>">
      <div class="result-icon">
        <?php if ($bank_result['ok']): ?>
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
        <?php else: ?>
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg>
        <?php endif; ?>
      </div>
      <div>
        <h2><?= $bank_result['ok'] ? 'Data Disimpan' : 'Gagal Disimpan' ?></h2>
        <p><?= htmlspecialchars($bank_result['msg']) ?></p>
      </div>
    </section>
  <?php endif; ?>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title"><span>Alur Aman</span><b>Proteksi Pencairan</b></div>
        <span class="mini-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg>
          Aman
        </span>
      </div>
      <div class="flow-grid">
        <div class="flow-card">
          <div class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></div>
          <b>Data valid</b>
          <span>Nomor dan nama dicatat sebagai tujuan utama.</span>
        </div>
        <div class="flow-card">
          <div class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg></div>
          <b>Dikunci</b>
          <span>Perubahan hanya lewat admin untuk keamanan.</span>
        </div>
        <div class="flow-card">
          <div class="flow-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg></div>
          <b>Siap cair</b>
          <span>Withdraw dikirim ke rute yang tersimpan.</span>
        </div>
      </div>
    </div>
  </section>

  <?php if ($has_rek): ?>
    <section class="panel">
      <div class="panel-pad">
        <div class="panel-head">
          <div class="panel-title"><span>Akun Aktif</span><b>Rekening Tersimpan</b></div>
        </div>
        <div class="active-card" style="--brand:<?= htmlspecialchars($active_method_color) ?>">
          <div class="active-top">
            <div class="active-brand"><?= htmlspecialchars(strtoupper(substr($active_method_label, 0, 2))) ?></div>
            <span class="active-lock">
              <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg>
              Terkunci
            </span>
          </div>
          <div class="active-data">
            <span>Nomor Tujuan</span>
            <strong><?= $masked_rek ?></strong>
          </div>
          <div class="info-grid">
            <div class="info-box"><span>Pemilik</span><b><?= htmlspecialchars($rek_pemilik) ?></b></div>
            <div class="info-box"><span>Metode</span><b><?= htmlspecialchars($active_method_label) ?></b></div>
          </div>
          <p class="active-note">Data rekening aktif sudah diamankan. Hubungi admin jika nomor atau nama tujuan perlu diperbaiki.</p>
        </div>
      </div>
    </section>
  <?php else: ?>
    <section class="panel">
      <div class="panel-pad">
        <div class="panel-head">
          <div class="panel-title"><span>Pilih Metode</span><b>Bank atau E-Wallet</b></div>
        </div>
        <div class="method-grid" id="methodGrid">
          <?php foreach ($AVAILABLE_METHODS as $code => $label):
            $color = $METHOD_COLORS[$code] ?? '#0878f3';
            $sub = $METHOD_SUBS[$code] ?? 'Pencairan saldo ke ' . $label;
            $active = $code === $default_method_code;
          ?>
            <button type="button" class="method-card <?= $active ? 'active' : '' ?>" data-value="<?= htmlspecialchars($code) ?>" data-label="<?= htmlspecialchars($label) ?>">
              <span class="method-icon" style="--brand:<?= htmlspecialchars($color) ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="3"/><path stroke-linecap="round" d="M8 11h8M8 15h5"/></svg>
              </span>
              <span class="method-copy">
                <b><?= htmlspecialchars($label) ?></b>
                <small><?= htmlspecialchars($sub) ?></small>
              </span>
              <span class="method-check">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
              </span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="panel">
      <div class="panel-pad">
        <div class="panel-head">
          <div class="panel-title"><span>Detail Tujuan</span><b>Identitas Rekening</b></div>
        </div>
        <form method="POST" id="bankForm" class="form-stack">
          <input type="hidden" name="action" value="save_bank">
          <input type="hidden" name="metode" id="hiddenMetode" value="<?= htmlspecialchars($default_method_code) ?>">

          <div class="field">
            <label><span class="label-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>Nama Pemilik</label>
            <div class="input-shell">
              <span class="input-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
              <input type="text" name="nama_pemilik" placeholder="Nama sesuai rekening" value="<?= htmlspecialchars($usnnya) ?>" autocomplete="name" required>
            </div>
            <div class="hint">Gunakan nama yang sama dengan akun bank atau e-wallet tujuan.</div>
          </div>

          <div class="field">
            <label><span class="label-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></span>Nomor Tujuan</label>
            <div class="input-shell">
              <span class="input-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M7 7h10M7 12h10M7 17h6"/></svg></span>
              <input type="text" name="rekening" id="rekeningInput" inputmode="numeric" placeholder="Nomor rekening atau nomor HP" autocomplete="off" required>
            </div>
            <div class="hint">Isi angka saja, minimal 8 digit. Data ini akan dikunci setelah disimpan.</div>
          </div>

          <div class="empty-note">
            <span class="note-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg></span>
            <div>
              <b>Periksa sebelum menyimpan</b>
              <p>Pastikan nama pemilik dan nomor tujuan sudah benar karena rekening aktif tidak bisa diubah langsung dari halaman ini.</p>
            </div>
          </div>
        </form>
      </div>
    </section>
  <?php endif; ?>
</main>

<?php if (!$has_rek): ?>
<div class="dock">
  <div class="dock-panel">
    <button type="submit" form="bankForm" class="save-btn" id="saveBtn">
      <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
      Simpan Akun Pencairan
    </button>
    <div class="dock-note">Pastikan data tujuan benar sebelum disimpan.</div>
  </div>
</div>
<?php endif; ?>

<div class="toast" id="toast">
  <div class="toast-card">
    <span class="toast-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
    <span id="toastMsg"></span>
  </div>
</div>

<script>
<?php if (!$has_rek): ?>
const hiddenMetode = document.getElementById('hiddenMetode');
const methodCards = document.querySelectorAll('.method-card');
const rekeningInput = document.getElementById('rekeningInput');
const form = document.getElementById('bankForm');
const saveBtn = document.getElementById('saveBtn');

function showToast(msg) {
  const toast = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 2600);
}

methodCards.forEach(card => {
  card.addEventListener('click', () => {
    methodCards.forEach(item => item.classList.remove('active'));
    card.classList.add('active');
    hiddenMetode.value = card.dataset.value || '';
  });
});

rekeningInput.addEventListener('input', () => {
  rekeningInput.value = rekeningInput.value.replace(/[^0-9]/g, '');
});

form.addEventListener('submit', event => {
  const nomor = rekeningInput.value.replace(/[^0-9]/g, '');
  rekeningInput.value = nomor;
  if (!hiddenMetode.value) {
    event.preventDefault();
    showToast('Pilih metode pencairan terlebih dahulu.');
    return;
  }
  if (nomor.length < 8) {
    event.preventDefault();
    showToast('Nomor tujuan minimal 8 digit.');
    return;
  }
  if (!form.checkValidity()) {
    event.preventDefault();
    form.reportValidity();
    return;
  }
  saveBtn.disabled = true;
  saveBtn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3v4m0 10v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M3 12h4m10 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/></svg> Menyimpan...';
});
<?php endif; ?>
</script>

<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
