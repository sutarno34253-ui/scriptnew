<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__.'/../app/config/mainconfig.php';
require_once __DIR__.'/../app/middlewares/check_session.php';
require_once __DIR__.'/../app/middlewares/is_login.php';
require_once __DIR__.'/../app/middlewares/flash_message.php';
error_reporting(E_ALL);

if (!function_exists('protect')) {
    function protect($s) { return is_scalar($s) ? trim((string)$s) : ''; }
}
if (!function_exists('check_input')) {
    function check_input(array $arr, array $keys): bool {
        foreach ($keys as $k) {
            if (!isset($arr[$k]) || $arr[$k] === '' || $arr[$k] === null) return false;
        }
        return true;
    }
}
function wants_json_dep(): bool {
    if (!empty($_POST['ajax']) && $_POST['ajax'] === '1') return true;
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}
function respond_json_dep(array $payload): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function generate_unique_code_dep($db, int $base_amount): int {
    for ($i = 0; $i < 50; $i++) {
        $code = mt_rand(1, 999);
        $final_amt = $base_amount + $code;
        $chk = mysqli_query($db, "SELECT id FROM topups WHERE amount='$final_amt' AND status='Pending' LIMIT 1");
        if (mysqli_num_rows($chk) === 0) return $code;
    }
    return (int)(time() % 999) + 1;
}

$sq = $model->db_query($db, "*", "settings", "id='1'");
$settings = $sq['rows'] ?? [];
$MY_API_URL = "https://asteelass.icu/api/deposit.php";
$MY_API_KEY = $settings['api_key'] ?? 'KEY_ANDA';
$MY_SECRET_KEY = $settings['secret_key'] ?? 'SECRET_ANDA';
$site_name = $settings['title'] ?? 'Platform';
$MIN_DEPOSIT = 1000;
$MAX_DEPOSIT = 1000000;

$uid = $login['id'];
$uq = mysqli_query($db, "SELECT saldo,point FROM users WHERE id='".$db->real_escape_string($uid)."' LIMIT 1");
$user = $uq ? mysqli_fetch_assoc($uq) : [];
$saldo = (float)($user['saldo'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deposit') {
    if (ob_get_length()) ob_clean();
    try {
        if (empty($_POST['amount']) || empty($_POST['method'])) throw new Exception('Masukan tidak lengkap.');
        if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) throw new Exception('Token tidak valid.');

        $method_raw = protect($_POST['method']);
        $amount_input = (int)($_POST['amount']);

        if ($amount_input < $MIN_DEPOSIT) throw new Exception('Minimal deposit Rp '.number_format($MIN_DEPOSIT));
        if ($amount_input > $MAX_DEPOSIT) throw new Exception('Maksimal 1 kali deposit Rp '.number_format($MAX_DEPOSIT).'. Anda bisa deposit berkali-kali.');

        $trx_number = 'INV'.date('YmdHis').mt_rand(100,999);

        if ($method_raw === 'QRIS') {
            $payload = json_encode(['amount' => $amount_input]);
            $ch = curl_init($MY_API_URL);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'X-API-KEY: '.$MY_API_KEY,
                    'X-SECRET-KEY: '.$MY_SECRET_KEY
                ],
                CURLOPT_TIMEOUT => 30
            ]);
            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($err) throw new Exception("Gagal terhubung ke API: ".$err);

            $result = json_decode($response, true);
            if (!isset($result['status']) || $result['status'] !== true) {
                throw new Exception($result['message'] ?? "API Error: Gagal mendapatkan data QRIS.");
            }

            $insert = $model->db_insert($db, 'topups', [
                'trxtopup'   => $result['reference_id'],
                'user_id'    => $uid,
                'method'     => 'QRIS',
                'post_amount'=> $amount_input,
                'amount'     => $result['total_payment'],
                'status'     => 'Pending',
                'created_at' => date('Y-m-d H:i:s'),
                'provider'   => 'GATEWAY',
                'qris_url'   => $result['qr_code_url'],
                'provider_ref'=> $result['reference_id']
            ]);
        }

        if (!$insert) throw new Exception('Gagal menyimpan transaksi ke database.');

        $payment_url = base_url('user/pay?trxid='.$result['reference_id']);
        if (wants_json_dep()) respond_json_dep(['ok' => true, 'redirect' => $payment_url]);
        header("Location: ".$payment_url);
        exit;
    } catch (Exception $e) {
        if (wants_json_dep()) respond_json_dep(['ok' => false, 'error' => $e->getMessage()]);
        die($e->getMessage());
    }
}
$web_logo = $settings['web_logo'] ?? '';
$logo_src = !empty($web_logo) ? base_url().'assets/images/'.htmlspecialchars($web_logo) : base_url().'assets/logo.png';

ob_start();
require __DIR__.'/../app/views/layouts/header_user.php';
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<link rel="apple-touch-icon" href="<?= $logo_src ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= $logo_src ?>">
<title>Top Up Saldo | <?= htmlspecialchars($site_name) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--blue:#0787ff;--blue2:#0666d8;--blue3:#034ba6;--cyan:#27c8ff;--ink:#061a38;--muted:#71849d;--soft:#eaf6ff;--line:#dcecff;--paper:#fff;--danger:#ef4444;--ok:#16b67f;--shadow:0 24px 60px rgba(4,91,188,.16)}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#f6fbff 0%,#eaf5ff 45%,#f9fcff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 18% 0%,rgba(39,200,255,.28),transparent 28%),radial-gradient(circle at 82% 8%,rgba(7,135,255,.18),transparent 30%),linear-gradient(90deg,rgba(4,91,188,.035) 1px,transparent 1px),linear-gradient(rgba(4,91,188,.035) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 52%,transparent 100%)}
a{text-decoration:none;color:inherit}button,input{font:inherit}button{border:0;cursor:pointer}svg{width:20px;height:20px;display:block}.dep-app{position:relative;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(14px + env(safe-area-inset-top)) 14px 142px}.dep-shell{position:relative;border-radius:38px;overflow:hidden;background:rgba(255,255,255,.74);border:1px solid rgba(255,255,255,.88);box-shadow:0 30px 80px rgba(6,74,160,.13);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.dep-shell::before{content:"";position:absolute;inset:0 0 auto 0;height:260px;background:linear-gradient(135deg,#07a6ff 0%,#077eff 42%,#0453b7 100%);z-index:0}.dep-shell::after{content:"";position:absolute;right:-72px;top:-84px;width:230px;height:230px;border-radius:50%;border:38px solid rgba(255,255,255,.14);z-index:0}.dep-content{position:relative;z-index:1;padding:14px}.topbar{display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}.icon-btn,.logo-btn{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;background:rgba(255,255,255,.18);color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.22)}.logo-btn{overflow:hidden;border-radius:50%;background:#fff;padding:4px}.logo-btn img{width:100%;height:100%;border-radius:50%;object-fit:cover}.top-title small{display:block;color:rgba(255,255,255,.72);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-title strong{display:block;margin-top:4px;color:#fff;font-size:18px;font-weight:900;letter-spacing:-.03em}.hero{margin-top:18px;color:#fff}.hero-kicker{display:inline-flex;align-items:center;gap:8px;height:31px;padding:0 11px;border-radius:999px;background:rgba(255,255,255,.16);font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.hero h1{margin-top:14px;max-width:320px;font-size:31px;line-height:1.02;font-weight:900;letter-spacing:-.06em}.hero p{margin-top:9px;max-width:330px;color:rgba(255,255,255,.74);font-size:12px;line-height:1.55;font-weight:700}.wallet-card{position:relative;overflow:hidden;margin-top:18px;padding:15px;border-radius:28px;background:#fff;box-shadow:0 18px 46px rgba(4,91,188,.2)}.wallet-card::after{content:"";position:absolute;right:-34px;top:-36px;width:118px;height:118px;border-radius:50%;background:linear-gradient(135deg,rgba(39,200,255,.28),rgba(7,135,255,.06))}.wallet-row{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:12px}.wallet-label{display:flex;align-items:center;gap:10px}.wallet-ico{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#25b9ff,#086bdf);box-shadow:0 12px 24px rgba(7,135,255,.28)}.wallet-label span{display:block;color:#7890aa;font-size:11px;font-weight:900}.wallet-label strong{display:block;margin-top:4px;font-size:22px;font-weight:900;letter-spacing:-.04em}.secure-pill{height:34px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;background:#eaf7ff;color:#0875e8;font-size:10px;font-weight:900}.stack{display:grid;gap:13px;margin-top:14px}.card{position:relative;overflow:hidden;border-radius:28px;background:#fff;border:1px solid rgba(220,236,255,.9);box-shadow:0 20px 50px rgba(6,74,160,.08)}.card-pad{padding:16px}.section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:13px}.section-head h2{font-size:16px;font-weight:900;letter-spacing:-.03em}.section-head p{margin-top:4px;color:var(--muted);font-size:11px;line-height:1.45;font-weight:700}.mini-pill{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 10px;border-radius:999px;background:#eef8ff;color:#0875e8;font-size:10px;font-weight:900;white-space:nowrap}.method-card{display:grid;grid-template-columns:58px 1fr auto;gap:12px;align-items:center;padding:12px;border-radius:22px;background:linear-gradient(180deg,#f4fbff,#edf7ff);border:1px solid #dcebff}.qris-logo{width:58px;height:58px;border-radius:20px;display:grid;place-items:center;background:#fff;box-shadow:0 12px 24px rgba(6,74,160,.08);overflow:hidden}.qris-logo img{width:44px;height:44px;object-fit:contain}.method-card strong{display:block;font-size:14px;font-weight:900}.method-card span{display:block;margin-top:4px;color:#6f83a0;font-size:11px;line-height:1.4;font-weight:700}.method-badge{width:34px;height:34px;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.amount-box{padding:14px;border-radius:24px;background:linear-gradient(180deg,#f7fcff,#edf8ff);border:1px solid #dcecff}.amount-label{color:#7790aa;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.input-row{display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;margin-top:8px;padding:12px;border-radius:21px;background:#fff;border:1px solid #dbeeff}.rp{color:#0875e8;font-size:18px;font-weight:900}.amount-input{width:100%;min-width:0;border:0;outline:0;color:#061a38;background:transparent;font-size:27px;font-weight:900;letter-spacing:-.05em}.amount-input::placeholder{color:#bed1e7}.clear-btn{width:34px;height:34px;display:none;place-items:center;border-radius:13px;background:#edf7ff;color:#0875e8}.limit-row{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:10px}.limit-row div{padding:10px;border-radius:16px;background:rgba(255,255,255,.72);color:#7890aa;font-size:10px;font-weight:800}.limit-row b{display:block;margin-top:2px;color:#061a38;font-size:12px}.preset-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}.preset{min-height:45px;border-radius:17px;background:#fff;color:#0a2547;border:1px solid #dbeeff;font-size:12px;font-weight:900;box-shadow:0 10px 20px rgba(6,74,160,.05);transition:.2s}.preset.act{color:#fff;background:linear-gradient(145deg,#23b8ff,#0673ef);border-color:transparent;box-shadow:0 14px 26px rgba(7,135,255,.25)}.summary{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;margin-top:12px;padding:12px;border-radius:20px;background:#061a38;color:#fff}.summary span{display:block;color:#93aeca;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.summary strong{display:block;margin-top:4px;font-size:18px;font-weight:900}.summary em{font-style:normal;height:32px;display:inline-flex;align-items:center;gap:7px;padding:0 10px;border-radius:999px;background:rgba(255,255,255,.12);font-size:10px;font-weight:900}.guide-grid{display:grid;gap:9px}.guide-item{display:grid;grid-template-columns:38px 1fr;gap:10px;align-items:center;padding:10px;border-radius:18px;background:#f4fbff}.guide-icon{width:38px;height:38px;border-radius:15px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#23b8ff,#0666d8)}.guide-item div:last-child{color:#617895;font-size:11px;line-height:1.45;font-weight:750}.err-alert{display:none;align-items:center;gap:9px;padding:12px 13px;border-radius:18px;background:#fff1f2;color:#dc2626;border:1px solid #fecdd3;font-size:12px;font-weight:850}.err-alert.show{display:flex}.sticky-pay{position:fixed;left:50%;bottom:calc(86px + env(safe-area-inset-bottom,0px));z-index:520;transform:translateX(-50%);width:min(452px,calc(100% - 28px));padding:7px;border-radius:25px;background:rgba(255,255,255,.78);border:1px solid rgba(255,255,255,.86);box-shadow:0 22px 54px rgba(4,91,188,.22);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.submit-btn{width:100%;height:58px;border-radius:21px;display:flex;align-items:center;justify-content:center;gap:10px;color:#fff;background:linear-gradient(135deg,#21b9ff,#0879f2 52%,#044fb4);font-size:15px;font-weight:900;box-shadow:0 14px 28px rgba(7,135,255,.28);transition:.2s}.submit-btn:disabled{cursor:not-allowed;color:#8fa6bf;background:#e8f2fb;box-shadow:none}.submit-btn svg{width:21px;height:21px}.submit-btn.loading{pointer-events:none}.shine{position:absolute;inset:auto -70px -80px auto;width:190px;height:190px;border-radius:50%;background:rgba(39,200,255,.16);filter:blur(2px)}@media(min-width:700px){.dep-app{padding-top:28px}.dep-shell{margin:0 auto}.dep-content{padding:16px}}@media(max-width:380px){.dep-app{padding-left:10px;padding-right:10px}.dep-content{padding:12px}.hero h1{font-size:28px}.preset-grid{grid-template-columns:repeat(2,1fr)}.limit-row{grid-template-columns:1fr}.wallet-row,.summary{grid-template-columns:1fr}.secure-pill{justify-self:flex-start}.method-card{grid-template-columns:50px 1fr}.method-badge{display:none}}
.info-board{position:relative;overflow:hidden;margin-top:14px;padding:13px 14px 13px 52px;border-radius:22px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.28);box-shadow:inset 0 1px 0 rgba(255,255,255,.22),0 18px 36px rgba(1,61,140,.16);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.info-board::before{content:"";position:absolute;left:14px;top:13px;width:27px;height:27px;border-radius:11px;background:#fff;box-shadow:0 10px 22px rgba(2,72,168,.2)}
.info-board svg{position:absolute;left:18px;top:17px;width:19px;height:19px;color:#0875e8}
.info-board small{display:block;color:rgba(255,255,255,.72);font-size:9px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}
.info-board strong{display:block;margin-top:4px;color:#fff;font-size:13px;line-height:1.42;font-weight:850}
.limit-note{display:block;margin-top:3px;color:#566f8c;font-size:10px;line-height:1.35;font-weight:750}
</style>
</head>
<body>
<main class="dep-app">
  <div class="dep-shell">
    <div class="dep-content">
      <header class="topbar">
        <a href="<?= base_url('/') ?>" class="icon-btn" aria-label="Kembali">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="top-title">
          <small>Dompet Premium</small>
          <strong>Top Up Saldo</strong>
        </div>
        <a href="<?= base_url('user/profile') ?>" class="logo-btn" aria-label="Profil">
          <img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($site_name) ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
        </a>
      </header>

      <section class="hero">
        <span class="hero-kicker">
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-2.8 7.7-7 9-4.2-1.3-7-4.5-7-9V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/></svg>
          QRIS Aman
        </span>
        <div class="info-board">
          <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01M11 12h1v5h1"/><circle cx="12" cy="12" r="9"/></svg>
          <small>Info Pembayaran</small>
          <strong>Pilih nominal, sistem menyiapkan QRIS, lalu selesaikan pembayaran dari aplikasi bank atau e-wallet favorit Anda.</strong>
        </div>
      </section>

      <section class="stack">
        <div class="err-alert" id="errBox"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 4.3a2 2 0 00-3.4 0z"/></svg><span id="errMsg"></span></div>

        <article class="card">
          <div class="card-pad">
            <div class="section-head">
              <div><h2>Metode Pembayaran</h2><p>QRIS otomatis untuk deposit instan.</p></div>
              <span class="mini-pill"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2L3 14h8l-1 8 11-14h-8l0-6z"/></svg> Aktif</span>
            </div>
            <div class="method-card">
              <div class="qris-logo"><img src="<?= base_url('assets/images/qris.png') ?>" alt="QRIS"></div>
              <div><strong>QRIS Otomatis</strong><span>Scan dari semua aplikasi pembayaran yang mendukung QRIS.</span></div>
              <div class="method-badge"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg></div>
            </div>
          </div>
        </article>

        <article class="card">
          <div class="card-pad">
            <div class="section-head">
              <div><h2>Nominal Top Up</h2><p>Pilih cepat atau masukkan nominal sendiri.</p></div>
            </div>
            <div class="amount-box">
              <span class="amount-label">Jumlah Deposit</span>
              <div class="input-row">
                <span class="rp">Rp</span>
                <input type="text" class="amount-input" id="amountInput" inputmode="numeric" placeholder="0" autocomplete="off" oninput="onAmountInput(this)">
                <button class="clear-btn" id="clearBtn" onclick="clearAmount()" type="button" aria-label="Hapus nominal"><svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg></button>
              </div>
              <div class="limit-row">
                <div>Minimal<b>Rp <?= number_format($MIN_DEPOSIT, 0, ',', '.') ?></b></div>
                <div>Maksimal per transaksi<b>Rp <?= number_format($MAX_DEPOSIT, 0, ',', '.') ?></b><span class="limit-note">Bisa deposit berkali-kali dengan batas Rp 1.000.000 setiap 1 kali deposit.</span></div>
              </div>
              <div class="preset-grid">
                <?php
                $presets = [
                    ['v'=>50000,'lbl'=>'50 Ribu'],
                    ['v'=>100000,'lbl'=>'100 Ribu'],
                    ['v'=>250000,'lbl'=>'250 Ribu'],
                    ['v'=>500000,'lbl'=>'500 Ribu'],
                    ['v'=>750000,'lbl'=>'750 Ribu'],
                    ['v'=>1000000,'lbl'=>'1 Juta'],
                ];
                foreach ($presets as $p): ?>
                  <button class="preset" data-val="<?= $p['v'] ?>" onclick="setAmount(<?= $p['v'] ?>,this)" type="button"><?= $p['lbl'] ?></button>
                <?php endforeach; ?>
              </div>
              <div class="summary">
                <div><span>Total Dipilih</span><strong id="summaryAmount">Rp 0</strong></div>
                <em><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path stroke-linecap="round" d="M14 14h2m4 0h0M14 18h6"/></svg> QRIS</em>
              </div>
            </div>
          </div>
        </article>

        <article class="card">
          <div class="card-pad">
            <div class="section-head"><div><h2>Alur Pembayaran</h2><p>Ringkas, jelas, dan tetap aman.</p></div></div>
            <div class="guide-grid">
              <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"/><circle cx="12" cy="12" r="9"/></svg></span><div>Masukkan nominal dan tekan tombol lanjut untuk membuat invoice QRIS.</div></div>
              <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path stroke-linecap="round" d="M14 14h2m4 0h0M14 18h6"/></svg></span><div>Scan QRIS pada halaman berikutnya menggunakan aplikasi pembayaran Anda.</div></div>
              <div class="guide-item"><span class="guide-icon"><svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span><div>Jika pembayaran berhasil, saldo diproses otomatis ke akun.</div></div>
            </div>
          </div>
        </article>
      </section>
    </div>
  </div>
</main>

<div class="sticky-pay">
  <button class="submit-btn" id="btnDeposit" onclick="doDeposit()" disabled type="button">
    Lanjut ke QRIS
    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
  </button>
</div>

<form id="depF" style="display:none">
  <input type="hidden" name="action" value="deposit">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
  <input type="hidden" name="ajax" value="1">
  <input type="hidden" name="amount" id="fAmount">
  <input type="hidden" name="method" id="fMethod" value="QRIS">
</form>

<script>
let currentVal = 0, currentMethod = 'QRIS';
const MIN = <?= (int)$MIN_DEPOSIT ?>, MAX = <?= (int)$MAX_DEPOSIT ?>;
const btnDeposit = document.getElementById('btnDeposit');
function formatCurrency(v){ return (v || 0).toLocaleString('id-ID'); }
function iconArrow(){return '<svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>';}
function iconSpin(){return '<svg style="animation:spin .9s linear infinite" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3a9 9 0 109 9"/></svg>';}
const spinStyle=document.createElement('style');spinStyle.textContent='@keyframes spin{to{transform:rotate(360deg)}}';document.head.appendChild(spinStyle);
function updateSummary(){ document.getElementById('summaryAmount').textContent = 'Rp ' + formatCurrency(currentVal); }
function setAmount(v, el){
  document.querySelectorAll('.preset').forEach(b => b.classList.remove('act'));
  if(el) el.classList.add('act');
  currentVal = v;
  document.getElementById('amountInput').value = formatCurrency(v);
  document.getElementById('clearBtn').style.display = 'grid';
  updateSummary();
  validate();
}
function onAmountInput(el){
  let raw = el.value.replace(/[^0-9]/g,'');
  currentVal = parseInt(raw) || 0;
  el.value = raw ? formatCurrency(currentVal) : '';
  document.querySelectorAll('.preset').forEach(b => {
    b.classList.remove('act');
    if(parseInt(b.getAttribute('data-val')) === currentVal) b.classList.add('act');
  });
  document.getElementById('clearBtn').style.display = raw.length > 0 ? 'grid' : 'none';
  updateSummary();
  validate();
}
function clearAmount(){
  currentVal = 0;
  document.getElementById('amountInput').value = '';
  document.getElementById('clearBtn').style.display = 'none';
  document.querySelectorAll('.preset').forEach(b => b.classList.remove('act'));
  updateSummary();
  validate();
}
function validate(){
  const err = document.getElementById('errBox');
  const msg = document.getElementById('errMsg');
  err.classList.remove('show');
  if(currentVal > 0 && currentVal < MIN){
    msg.textContent = 'Minimal top up Rp ' + MIN.toLocaleString('id-ID');
    err.classList.add('show');
  } else if(currentVal > MAX){
    msg.textContent = 'Maksimal 1 kali deposit Rp ' + MAX.toLocaleString('id-ID') + '. Anda bisa deposit berkali-kali.';
    err.classList.add('show');
  }
  btnDeposit.disabled = !(currentVal >= MIN && currentVal <= MAX && currentMethod !== '');
}
async function doDeposit(){
  btnDeposit.disabled = true;
  btnDeposit.classList.add('loading');
  btnDeposit.innerHTML = iconSpin() + 'Menyiapkan QRIS';
  document.getElementById('fAmount').value = currentVal;
  document.getElementById('fMethod').value = currentMethod;
  const fd = new FormData(document.getElementById('depF'));
  try{
    const r = await fetch('', {method:'POST', body:fd, credentials:'same-origin'});
    const d = await r.json();
    if(d.ok && d.redirect){
      window.location.href = d.redirect;
    } else {
      document.getElementById('errMsg').textContent = d.error || 'Terjadi kesalahan.';
      document.getElementById('errBox').classList.add('show');
      btnDeposit.disabled = false;
      btnDeposit.classList.remove('loading');
      btnDeposit.innerHTML = 'Lanjut ke QRIS ' + iconArrow();
    }
  } catch(e){
    document.getElementById('errMsg').textContent = 'Koneksi error. Coba lagi.';
    document.getElementById('errBox').classList.add('show');
    btnDeposit.disabled = false;
    btnDeposit.classList.remove('loading');
    btnDeposit.innerHTML = 'Lanjut ke QRIS ' + iconArrow();
  }
}
updateSummary();
</script>
<?php require __DIR__.'/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
