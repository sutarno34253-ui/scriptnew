<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../app/config/mainconfig.php';
require_once __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/is_login.php';
require_once __DIR__ . '/../app/middlewares/flash_message.php';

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
function wants_json_wd(): bool {
    if (!empty($_POST['ajax']) && $_POST['ajax'] === '1') return true;
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}
function respond_json_wd(array $payload): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function random_withdraw_message_new(array $rows): string {
    $messages = [];
    $message_keys = [
        'pesan_wd' => 'pesan_wd_status',
        'pesan_wd_2' => 'pesan_wd_2_status',
    ];
    foreach ($message_keys as $key => $status_key) {
        if (($rows[$status_key] ?? 'on') !== 'on') continue;
        $message = trim((string)($rows[$key] ?? ''));
        if ($message !== '') $messages[] = $message;
    }

    if (count($messages) === 0) return 'Penarikan sedang ditutup sementara.';
    return $messages[array_rand($messages)];
}
function format_withdraw_popup_message_new(string $message): string {
    $message = trim(preg_replace("/[ \t]+/", ' ', $message));
    if ($message === '' || str_contains($message, "\n")) return $message;
    if (strlen($message) < 130) return $message;
    return trim(preg_replace('/([.!?])\s+/', "$1\n\n", $message));
}

$sq       = $model->db_query($db, "*", "settings", "id='1'");
$settings = $sq['rows'] ?? [];

$api_key    = $settings['api_key'] ?? '';
$secret_key = $settings['secret_key'] ?? '';

$site_name     = $settings['title'] ?? 'Platform';
$web_logo      = $settings['web_logo'] ?? '';
$logo_src      = !empty($web_logo) ? base_url() . 'assets/images/' . htmlspecialchars($web_logo) : base_url() . 'assets/logo.png';
$MIN_WITHDRAW  = (int)($settings['min_wd'] ?? $settings['min_withdraw'] ?? 50000);
$MAX_WITHDRAW  = (int)($settings['max_wd'] ?? $settings['max_withdraw'] ?? 50000000);
$FIXED_FEE     = 5;
$PERCENT_FEE   = (float)($settings['withdraw_fee_percent'] ?? 0) / 100;
$fee_persen    = (float)($settings['withdraw_fee_percent'] ?? 0);

$EWALLET_MAP = [
    'DANA'   => ['sku_id'=>'3056',  'name'=>'DANA',      'color'=>'#118EEA'],
    'SHOPEE' => ['sku_id'=>'3058',  'name'=>'ShopeePay', 'color'=>'#EE4D2D'],
    'OVO'    => ['sku_id'=>'11886', 'name'=>'OVO',       'color'=>'#4C3494'],
    'GOPAY'  => ['sku_id'=>'3062',  'name'=>'GoPay',     'color'=>'#00AA13'],
];
$EWALLET_ONLY = [
    'OVO'    => ['color'=>'#4C3494'],
    'DANA'   => ['color'=>'#118EEA'],
    'GOPAY'  => ['color'=>'#00AA13'],
    'SHOPEE' => ['color'=>'#EE4D2D'],
];

$uid   = $login['id'];
$uq    = mysqli_query($db, "SELECT * FROM users WHERE id='".$db->real_escape_string($uid)."' LIMIT 1");
$user  = $uq ? mysqli_fetch_assoc($uq) : $login;
$saldo = (float)($user['point'] ?? 0);
$user_wd_msg = trim((string)($user['pesan_wd'] ?? ''));

$rek_code     = strtoupper($user['rekening'] ?? '');
$rek_no       = $user['no_rek'] ?? '';
$rek_pemilik  = $user['pemilik'] ?? '';
$has_rekening = !empty($rek_code) && !empty($rek_no);
$ew_color     = $EWALLET_ONLY[$rek_code]['color'] ?? '#0875e8';
$ew_name      = match($rek_code) {
    'OVO'    => 'OVO',
    'DANA'   => 'DANA',
    'GOPAY'  => 'GoPay',
    'SHOPEE' => 'ShopeePay',
    default  => $rek_code ?: '-'
};

$twq = mysqli_query($db, "SELECT COALESCE(SUM(amount),0) AS total FROM withdraws WHERE user_id='".$db->real_escape_string($uid)."' AND status='Success'");
$total_wd_success = $twq ? (float)(mysqli_fetch_assoc($twq)['total'] ?? 0) : 0;

$chk_prom    = $model->db_query($db, "id", "users", "id='".$db->real_escape_string($uid)."' AND uplink_level='promotor'");
$is_promotor = $chk_prom['count'] > 0;

$cek_punya       = $model->db_query($db, "id", "orders", "user_id='".$db->real_escape_string($uid)."' AND status='Active'");
$has_any_product = $cek_punya['count'] > 0;
$can_withdraw = $is_promotor || $has_any_product;

$wd_cfg2 = $model->db_query($db, "withdraw_status, pesan_wd, pesan_wd_status, pesan_wd_2, pesan_wd_2_status", "settings", "id='1'");
$wd_open = ($wd_cfg2['rows']['withdraw_status'] ?? 'off') !== 'off';
$wd_msg  = $user_wd_msg !== '' ? $user_wd_msg : random_withdraw_message_new($wd_cfg2['rows'] ?? []);

$block_reason = '';
$wd_popup_message = '';
if (!empty($rek_code) && !empty($rek_no)) {
    if (!$wd_open) {
        $block_reason = $wd_msg;
        $wd_popup_message = format_withdraw_popup_message_new($block_reason);
    } elseif (!$can_withdraw) {
        $block_reason = 'Anda belum memiliki investasi aktif.';
    }
} else {
    $block_reason = 'no_rekening';
}

$withdraw_result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'withdraw') {
    if (ob_get_length()) ob_clean();
    try {
        if (!check_input($_POST, ['amount','csrf_token'])) throw new Exception('Masukan tidak lengkap.');

        $user_id = (int)$login['id'];

        $chk_demo = $model->db_query($db, "id", "users", "id='{$user_id}' AND uplink_level='demo'");
        if ($chk_demo['count'] > 0) throw new Exception('Akun demo tidak dapat melakukan penarikan.');

        $chk_prom2 = $model->db_query($db, "id", "users", "id='{$user_id}' AND uplink_level='promotor'");
        $is_prom2  = $chk_prom2['count'] > 0;

        if (!$is_prom2) {
            $cek_aktif = $model->db_query($db, "id", "orders", "user_id='{$user_id}' AND status IN ('Active','Completed')");
            if ($cek_aktif['count'] <= 0) throw new Exception('Anda harus memiliki produk investasi aktif terlebih dahulu.');
        }

        $wd_cfg3 = $model->db_query($db, "withdraw_status, pesan_wd, pesan_wd_status, pesan_wd_2, pesan_wd_2_status", "settings", "id='1'");
        if (($wd_cfg3['rows']['withdraw_status'] ?? 'off') === 'off') {
            $user_msg_q = $model->db_query($db, "pesan_wd", "users", "id='{$user_id}'");
            $user_msg = trim((string)($user_msg_q['rows']['pesan_wd'] ?? ''));
            throw new Exception($user_msg !== '' ? $user_msg : random_withdraw_message_new($wd_cfg3['rows'] ?? []));
        }

        if (!hash_equals(csrf_token(), $_POST['csrf_token'])) throw new Exception('Token tidak valid.');

        $u_rek2 = $model->db_query($db, "rekening, no_rek, pemilik", "users", "id='{$user_id}'");
        $rek_code_wd = strtoupper($u_rek2['rows']['rekening'] ?? '');
        $no_rek_wd   = $u_rek2['rows']['no_rek'] ?? '';
        $pemilik_wd  = $u_rek2['rows']['pemilik'] ?? '';
        if (empty($rek_code_wd) || empty($no_rek_wd)) throw new Exception('Harap lengkapi rekening penarikan terlebih dahulu.');
        if (!isset($EWALLET_MAP[$rek_code_wd])) throw new Exception('Metode rekening tidak didukung.');

        $phone = preg_replace('/\D/', '', $no_rek_wd);
        if (substr($phone,0,2)==='62') $phone = '0'.substr($phone,2);
        elseif (substr($phone,0,1)!=='0') $phone = '0'.$phone;

        $amount_input = (int) floor((float) protect($_POST['amount']));
        if ($amount_input < $MIN_WITHDRAW) throw new Exception('Minimal penarikan Rp '.number_format($MIN_WITHDRAW,0,',','.'));
        if ($amount_input > $MAX_WITHDRAW) throw new Exception('Maksimal penarikan Rp '.number_format($MAX_WITHDRAW,0,',','.'));

        $pct_fee      = (int) ceil($amount_input * $PERCENT_FEE);
        $total_fee    = $FIXED_FEE + $pct_fee;
        $total_deduct = $amount_input;

        $saldo_q2  = $model->db_query($db, "point", "users", "id='{$user_id}'");
        $saldo_wd2 = (float)($saldo_q2['rows']['point'] ?? 0);
        if ($total_deduct > $saldo_wd2) throw new Exception('Saldo tidak mencukupi. Saldo Anda: Rp '.number_format((int)$saldo_wd2,0,',','.'));

        $twelve_ago = date('Y-m-d H:i:s', strtotime('-12 hours'));
        $chk_pend   = $model->db_query($db, "id", "withdraws", "user_id='{$user_id}' AND status IN ('Pending','Processing') AND created_at > '$twelve_ago'");
        if ($chk_pend['count'] > 0) throw new Exception('Anda masih memiliki penarikan yang sedang diproses.');

        $api_url = "https://asteelass.icu/api/withdraw.php";
        $payload = [
            'amount'         => $amount_input,
            'bank_name'      => $rek_code_wd,
            'account_number' => $no_rek_wd,
            'account_name'   => $pemilik_wd
        ];

        $ch = curl_init($api_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-API-KEY: ' . $api_key,
                'X-SECRET-KEY: ' . $secret_key
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
            curl_close($ch);
            throw new Exception('Koneksi API Gagal: ' . $error_msg);
        }
        curl_close($ch);

        $result = json_decode($response, true);
        if (!$result) throw new Exception('Gagal membaca respon dari server pusat.');
        if (empty($result['success']) || $result['success'] !== true) throw new Exception($result['message'] ?? 'Ditolak oleh sistem pusat.');

        $res_data     = $result['data'];
        $reference_id = $res_data['reference_id'];
        $amount_api   = $res_data['amount'];
        $fee_api      = $res_data['fee'];
        $net_amount   = $res_data['net_received'];
        $status_api   = $res_data['status'];

        mysqli_begin_transaction($db);
        try {
            $q = mysqli_query($db, "SELECT point FROM users WHERE id='{$user_id}' FOR UPDATE");
            $row = mysqli_fetch_assoc($q);
            $saldo_now = (float)$row['point'];
            if ($saldo_now < $amount_input) throw new Exception('Saldo tidak cukup.');

            $upd = mysqli_query($db, "UPDATE users SET point = point - {$amount_input} WHERE id='{$user_id}'");
            if (!$upd) throw new Exception('Gagal potong saldo.');

            $insert = $model->db_insert($db, 'withdraws', [
                'plat_order_num'=> $reference_id,
                'order_num'     => $reference_id,
                'user_id'       => $user_id,
                'amount'        => $amount_api,
                'fee'           => $fee_api,
                'komisi'        => 0,
                'status'        => ucfirst($status_api),
                'method'        => $rek_code_wd,
                'bank_code'     => $rek_code_wd,
                'no_rek'        => $no_rek_wd,
                'name_rek'      => $pemilik_wd,
                'provider'      => 'GATEWAY',
                'provider_ref'  => $reference_id,
                'provider_meta' => json_encode(['net_received' => $net_amount]),
                'created_at'    => date('Y-m-d H:i:s')
            ]);
            if (!$insert) throw new Exception('Gagal insert withdraw.');

            mysqli_commit($db);
        } catch (Exception $e) {
            mysqli_rollback($db);
            throw $e;
        }

        $withdraw_result = ['ok' => true, 'msg' => 'Penarikan Rp'.number_format($amount_api,0,',','.').' berhasil dikirim ke sistem.'];
        if (wants_json_wd()) respond_json_wd($withdraw_result);

    } catch (Exception $e) {
        $withdraw_result = ['ok' => false, 'msg' => $e->getMessage()];
        if (wants_json_wd()) respond_json_wd(['ok' => false, 'error' => $e->getMessage()]);
    }
}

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
<meta name="ui-version" content="withdraw-radical-command-20260521">
<link rel="apple-touch-icon" href="<?= $logo_src ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= $logo_src ?>">
<title>Penarikan | <?= htmlspecialchars($site_name) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef7ff;--paper:#fff;--ink:#061a38;--muted:#70849e;--blue:#0787ff;--blue2:#055fd0;--navy:#061a38;--line:#dbeeff;--ok:#12b981;--danger:#e11d48;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#dff4ff 0%,#f8fcff 44%,#edf7ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 10% 0%,rgba(39,200,255,.32),transparent 30%),radial-gradient(circle at 94% 14%,rgba(7,135,255,.18),transparent 34%),linear-gradient(90deg,rgba(4,91,188,.035) 1px,transparent 1px),linear-gradient(rgba(4,91,188,.035) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 56%,transparent 100%)}
a{text-decoration:none;color:inherit}button,input{font:inherit}button{border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.wd-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 216px}
.wd-top{position:relative;overflow:hidden;border-radius:34px;padding:12px;background:linear-gradient(135deg,#071d3b 0%,#075fca 58%,#08a9ff 112%);box-shadow:0 28px 70px rgba(4,91,188,.24)}
.wd-top::before{content:"";position:absolute;right:-78px;top:-92px;width:242px;height:242px;border-radius:50%;border:38px solid rgba(255,255,255,.13)}
.topbar{position:relative;z-index:2;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}
.top-btn,.logo-ring{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.22)}
.logo-ring{overflow:hidden;background:#fff;padding:4px}.logo-ring img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.top-copy small{display:block;color:rgba(255,255,255,.68);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;color:#fff;font-size:18px;line-height:1.05;font-weight:900;letter-spacing:-.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cash-panel{position:relative;z-index:1;margin-top:17px;padding:15px;border-radius:28px;color:#fff;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.cash-kicker{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.cash-panel h1{margin-top:13px;font-size:27px;line-height:1.06;font-weight:900;letter-spacing:-.06em}.cash-panel p{margin-top:8px;color:rgba(255,255,255,.72);font-size:12px;line-height:1.5;font-weight:750}
.cash-line{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end;margin-top:16px}.cash-line span{display:block;color:rgba(255,255,255,.62);font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.cash-line strong{display:block;margin-top:4px;font-size:30px;line-height:1;font-weight:900;letter-spacing:-.06em}.cash-badge{min-height:42px;display:inline-flex;align-items:center;gap:7px;padding:0 12px;border-radius:16px;color:#071d3b;background:#fff;font-size:12px;font-weight:900;box-shadow:0 15px 28px rgba(0,0,0,.14)}
.notice{display:grid;grid-template-columns:42px 1fr;gap:11px;margin-top:12px;padding:12px;border-radius:24px;background:#fff;border:1px solid var(--line);box-shadow:0 18px 42px rgba(6,74,160,.1)}.notice.ok{border-color:#b8f7dd;background:#f1fff9}.notice.err{border-color:#ffd2dc;background:#fff5f7}.notice.warn{border-color:#fde7b4;background:#fff9eb}.notice-icon{width:42px;height:42px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.notice.ok .notice-icon{background:linear-gradient(145deg,#26dba9,#059669)}.notice.err .notice-icon{background:linear-gradient(145deg,#fb7185,#e11d48)}.notice.warn .notice-icon{background:linear-gradient(145deg,#fbbf24,#f59e0b)}.notice h2{font-size:14px;font-weight:900;letter-spacing:-.02em}.notice p,.notice span{display:block;margin-top:4px;color:#657b94;font-size:11px;line-height:1.45;font-weight:750}.notice b{color:#061a38}
.panel{margin-top:12px;border-radius:26px;background:#fff;border:1px solid var(--line);box-shadow:0 20px 46px rgba(6,74,160,.09);overflow:hidden}.panel-pad{padding:14px}.panel-title{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}.panel-title span{display:block;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.panel-title b{display:block;margin-top:3px;font-size:16px;font-weight:900;letter-spacing:-.03em}
.wallet-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.wallet-box{padding:11px;border-radius:18px;background:#f5fbff;border:1px solid #e2f1ff}.wallet-box span{display:block;color:#7890aa;font-size:9px;font-weight:900;letter-spacing:.09em;text-transform:uppercase}.wallet-box strong{display:block;margin-top:7px;font-size:13px;line-height:1.2;font-weight:900}.wallet-box strong.ok{color:#059669}
.account-card{display:grid;grid-template-columns:48px 1fr auto;gap:11px;align-items:center;padding:12px;border-radius:20px;background:#f5fbff;border:1px solid #e2f1ff}.account-logo{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;font-size:12px;font-weight:900;letter-spacing:-.02em}.account-card strong{display:block;font-size:14px;font-weight:900}.account-card span{display:block;margin-top:4px;color:#71839b;font-size:11px;line-height:1.35;font-weight:750}.account-card small{display:block;margin-top:5px;color:#0875e8;font-size:10px;font-weight:900}.empty-account{text-align:center;padding:16px;border-radius:22px;background:#f5fbff;border:1px dashed #cde7ff}.empty-account h3{font-size:15px;font-weight:900}.empty-account p{margin:6px auto 0;max-width:310px;color:#71839b;font-size:11px;line-height:1.5;font-weight:750}.add-btn{min-height:44px;display:inline-flex;align-items:center;justify-content:center;gap:8px;margin-top:12px;padding:0 14px;border-radius:16px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:12px;font-weight:900}
.amount-wrap{padding:12px;border-radius:22px;background:#f5fbff;border:1px solid #e2f1ff}.amount-label{display:block;color:#7890aa;font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.input-row{display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;margin-top:8px;padding:12px;border-radius:20px;background:#fff;border:1px solid #dbeeff}.rp{color:#0875e8;font-size:18px;font-weight:900}.amount-input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:#061a38;font-size:28px;font-weight:900;letter-spacing:-.05em}.amount-input::placeholder{color:#bdd1e7}.clear-btn{display:none;width:34px;height:34px;border-radius:13px;place-items:center;background:#eef8ff;color:#0875e8;cursor:pointer}.limit-row{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}.limit-row div{padding:9px;border-radius:15px;background:#fff;color:#7890aa;font-size:10px;font-weight:850}.limit-row b{display:block;margin-top:3px;color:#061a38;font-size:11px}.preset-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px}.preset{min-height:42px;border-radius:15px;background:#fff;color:#071d3b;border:1px solid #dbeeff;font-size:11px;font-weight:900;cursor:pointer}.preset.active{color:#fff;background:#071d3b;border-color:#071d3b}
.receipt-card{display:grid;gap:8px;padding:12px;border-radius:22px;background:#071d3b;color:#fff}.receipt-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px;border-radius:14px}.receipt-row span{color:rgba(255,255,255,.62);font-size:10px;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.receipt-row b{font-size:13px;font-weight:900;text-align:right}.receipt-row b.ok{color:#b8ffe6}
.terms{display:grid;gap:9px}.term{position:relative;display:grid;grid-template-columns:48px 1fr;gap:11px;align-items:center;padding:10px 12px;border-radius:21px;background:linear-gradient(135deg,#ffffff 0%,#f2faff 100%);border:1px solid #dbeeff;box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 12px 26px rgba(7,104,213,.07);overflow:hidden}.term::after{content:"";position:absolute;right:-28px;top:-34px;width:92px;height:92px;border-radius:50%;background:radial-gradient(circle,rgba(8,135,255,.14),rgba(8,135,255,0) 68%);pointer-events:none}.term-icon{position:relative;width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22c1ff 0%,#0878f3 54%,#0458bf 100%);box-shadow:0 14px 26px rgba(7,120,243,.24),inset 0 1px 0 rgba(255,255,255,.35)}.term-icon::before{content:"";position:absolute;inset:7px;border-radius:14px;border:1px solid rgba(255,255,255,.38)}.term-icon svg{position:relative;z-index:1;width:22px;height:22px;stroke-width:2.35}.term-copy{position:relative;z-index:1;color:#607894;font-size:11px;line-height:1.5;font-weight:800}.term-copy b{display:block;margin-bottom:2px;color:#071d3b;font-size:12px;font-weight:900;letter-spacing:-.02em}
.dock{position:fixed;left:50%;bottom:calc(86px + env(safe-area-inset-bottom));z-index:520;width:min(452px,calc(100% - 28px));transform:translateX(-50%);padding:7px;border-radius:28px;background:rgba(248,252,255,.7);border:1px solid rgba(255,255,255,.9);box-shadow:0 -18px 48px rgba(6,74,160,.14);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.dock-panel{padding:8px;border-radius:22px;background:rgba(255,255,255,.9);border:1px solid rgba(255,255,255,.96);box-shadow:0 14px 34px rgba(6,74,160,.13)}.main-btn{width:100%;min-height:58px;display:flex;align-items:center;justify-content:center;gap:10px;border-radius:18px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 16px 32px rgba(7,135,255,.28);font-size:14px;font-weight:900;cursor:pointer}.main-btn:disabled,.main-btn.disabled{color:#8fa6bf;background:#e8f2fb;box-shadow:none;cursor:not-allowed}.main-btn.warn{color:#071d3b;background:linear-gradient(135deg,#fde68a,#fbbf24);box-shadow:0 14px 28px rgba(245,158,11,.22)}.dock-note{margin-top:8px;color:#71839b;text-align:center;font-size:10px;font-weight:800}
.toast{position:fixed;left:50%;top:calc(14px + env(safe-area-inset-top));z-index:9999;transform:translateX(-50%) translateY(-130%);width:min(420px,calc(100% - 28px));transition:.3s;pointer-events:none}.toast.show{transform:translateX(-50%) translateY(0)}.toast-card{display:flex;align-items:center;gap:10px;padding:13px 14px;border-radius:20px;background:rgba(255,255,255,.92);border:1px solid rgba(255,255,255,.94);box-shadow:0 20px 50px rgba(6,74,160,.16);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);font-size:12px;font-weight:850}.toast-icon{width:32px;height:32px;border-radius:13px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}
.confirm-modal{position:fixed;inset:0;z-index:1000;display:none;align-items:flex-end;justify-content:center;background:rgba(4,18,38,.46);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}.confirm-modal.show{display:flex}.confirm-sheet{width:min(480px,100%);padding:12px;background:#fff;border-radius:30px 30px 0 0;box-shadow:0 -26px 70px rgba(4,18,38,.3);animation:sheetUp .25s cubic-bezier(.22,1,.36,1)}@keyframes sheetUp{from{transform:translateY(100%)}to{transform:none}}.sheet-head{display:grid;grid-template-columns:44px 1fr;gap:11px;align-items:center;padding:4px 4px 12px}.sheet-icon{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8)}.sheet-head h3{font-size:17px;font-weight:900;letter-spacing:-.03em}.sheet-head p{margin-top:3px;color:#71839b;font-size:11px;line-height:1.4;font-weight:750}.sheet-ledger{display:grid;gap:8px;padding:12px;border-radius:22px;background:#f5fbff;border:1px solid var(--line)}.sheet-ledger div{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#71839b;font-size:11px;font-weight:850}.sheet-ledger b{color:#061a38;text-align:right}.sheet-actions{display:grid;grid-template-columns:1fr 1.2fr;gap:9px;margin-top:10px}.cancel-btn,.submit-btn{min-height:52px;border-radius:19px;font-size:13px;font-weight:900;cursor:pointer}.cancel-btn{color:#0875e8;background:#eef8ff;border:1px solid #d8edff}.submit-btn{color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4)}
.wd-lock-modal{position:fixed;inset:0;z-index:1100;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(4,18,38,.48);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}.wd-lock-modal.show{display:flex}.wd-lock-card{width:min(420px,100%);overflow:hidden;border-radius:30px;background:#fff;box-shadow:0 28px 80px rgba(4,18,38,.34);animation:sheetUp .22s cubic-bezier(.22,1,.36,1)}.wd-lock-head{position:relative;overflow:hidden;padding:22px;color:#fff;background:linear-gradient(135deg,#071d3b,#0878f3 58%,#20b8ff)}.wd-lock-head::after{content:"";position:absolute;right:-44px;top:-58px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.14)}.wd-lock-icon{position:relative;z-index:1;width:50px;height:50px;border-radius:18px;display:grid;place-items:center;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.26);margin-bottom:14px}.wd-lock-head h3{position:relative;z-index:1;font-size:22px;line-height:1.1;font-weight:900;letter-spacing:-.04em}.wd-lock-head p{position:relative;z-index:1;margin-top:7px;color:rgba(255,255,255,.74);font-size:12px;line-height:1.5;font-weight:750}.wd-lock-close{position:absolute;right:16px;top:16px;z-index:2;width:38px;height:38px;border-radius:15px;display:grid;place-items:center;color:#fff;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);cursor:pointer}.wd-lock-body{padding:18px 20px 20px}.wd-lock-message{color:#31465f;font-size:14px;line-height:1.75;font-weight:800;white-space:pre-line;word-break:break-word;max-height:260px;overflow:auto}.wd-lock-ok{width:100%;min-height:52px;margin-top:16px;border-radius:18px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);font-size:14px;font-weight:900;cursor:pointer}
@media(min-width:700px){.wd-app{padding-top:28px}.confirm-modal{align-items:center}.confirm-sheet{border-radius:30px;width:min(420px,calc(100% - 28px))}}@media(max-width:380px){.wd-app{padding-left:10px;padding-right:10px}.cash-line,.wallet-grid,.limit-row,.preset-grid,.sheet-actions{grid-template-columns:1fr}.cash-badge{justify-self:flex-start}.account-card{grid-template-columns:48px 1fr}.account-card>a,.account-go{display:none}}
</style>
</head>
<body>
<main class="wd-app">
  <section class="wd-top">
    <header class="topbar">
      <a href="<?= base_url('/') ?>" class="top-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-copy">
        <small>Cash Out</small>
        <strong>Penarikan Profit</strong>
      </div>
      <a href="<?= base_url('user/profile') ?>" class="logo-ring" aria-label="Profil">
        <img src="<?= $logo_src ?>" alt="<?= htmlspecialchars($site_name) ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="cash-panel">
      <span class="cash-kicker">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg>
        Siap Cair
      </span>
      <h1>Kirim saldo profit ke akun tujuan Anda.</h1>
      <p>Masukkan nominal, cek estimasi bersih, lalu konfirmasi penarikan ke e-wallet terdaftar.</p>
      <div class="cash-line">
        <div>
          <span>Saldo Bisa Ditarik</span>
          <strong>Rp <?= number_format($saldo, 0, ',', '.') ?></strong>
        </div>
        <div class="cash-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg>
          Gateway
        </div>
      </div>
    </div>
  </section>

  <?php if (isset($withdraw_result) && $withdraw_result['ok']): ?>
    <section class="notice ok"><div class="notice-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></div><div><h2>Penarikan Dikirim</h2><span><?= htmlspecialchars($withdraw_result['msg']) ?></span></div></section>
  <?php endif; ?>
  <?php if (isset($withdraw_result) && !$withdraw_result['ok']): ?>
    <section class="notice err"><div class="notice-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg></div><div><h2>Gagal Diproses</h2><span><?= htmlspecialchars($withdraw_result['msg']) ?></span></div></section>
  <?php endif; ?>
  <section class="panel">
    <div class="panel-pad">
      <div class="panel-title"><div><span>Ringkasan</span><b>Saldo Profit</b></div></div>
      <div class="wallet-grid">
        <div class="wallet-box"><span>Bisa Ditarik</span><strong class="ok">Rp <?= number_format($saldo, 0, ',', '.') ?></strong></div>
        <div class="wallet-box"><span>Sudah Sukses</span><strong>Rp <?= number_format($total_wd_success, 0, ',', '.') ?></strong></div>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-title"><div><span>Tujuan</span><b>Akun Pencairan</b></div><a href="<?= base_url('user/bank') ?>" class="add-btn">Ubah</a></div>
      <?php if ($has_rekening): ?>
        <a href="<?= base_url('user/bank') ?>" class="account-card">
          <div class="account-logo" style="background:<?= htmlspecialchars($ew_color) ?>;"><?= htmlspecialchars(substr($ew_name, 0, 3)) ?></div>
          <div>
            <strong><?= htmlspecialchars($ew_name) ?></strong>
            <span><?= htmlspecialchars($rek_no) ?> &middot; <?= htmlspecialchars($rek_pemilik) ?></span>
            <small>Ketuk untuk mengubah tujuan</small>
          </div>
          <svg class="account-go" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/></svg>
        </a>
      <?php else: ?>
        <div class="empty-account">
          <h3>Tujuan pencairan belum diatur</h3>
          <p>Tambahkan e-wallet atau rekening tujuan terlebih dahulu sebelum melakukan penarikan.</p>
          <a href="<?= base_url('user/bank') ?>" class="add-btn">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            Tambahkan Tujuan
          </a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-title"><div><span>Nominal</span><b>Jumlah Penarikan</b></div></div>
      <div class="amount-wrap">
        <span class="amount-label">Masukkan Nominal</span>
        <div class="input-row">
          <span class="rp">Rp</span>
          <input type="text" class="amount-input" id="amountInput" inputmode="numeric" placeholder="0" autocomplete="off" oninput="onInput(this)">
          <button class="clear-btn" id="clearBtn" onclick="clearAmt()" type="button" aria-label="Hapus nominal">
            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="limit-row">
          <div>Minimal<b>Rp <?= number_format($MIN_WITHDRAW, 0, ',', '.') ?></b></div>
          <div>Maksimal<b>Rp <?= number_format($MAX_WITHDRAW, 0, ',', '.') ?></b></div>
        </div>
        <div class="preset-grid">
          <?php foreach ([50000,100000,250000,500000,750000,1000000] as $pv): ?>
            <button class="preset" data-val="<?= $pv ?>" onclick="setAmt(<?= $pv ?>, this)" type="button">Rp <?= number_format($pv, 0, ',', '.') ?></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-title"><div><span>Estimasi</span><b>Ringkasan Pencairan</b></div></div>
      <div class="receipt-card">
        <div class="receipt-row"><span>Nominal</span><b id="grossDisplay">Rp 0</b></div>
        <div class="receipt-row"><span>Biaya Gateway</span><b id="feeDisplay">Rp 0</b></div>
        <div class="receipt-row"><span>Diterima</span><b class="ok" id="netDisplay">Rp 0</b></div>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-title"><div><span>Aturan</span><b>Ketentuan Penarikan</b></div></div>
      <div class="terms">
        <div class="term">
          <div class="term-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20V10m6 10V4m6 16v-7"/><path stroke-linecap="round" d="M4 20h16"/></svg></div>
          <div class="term-copy"><b>Batas nominal</b>Minimal penarikan Rp <?= number_format($MIN_WITHDRAW, 0, ',', '.') ?> dan maksimal mengikuti batas sistem.</div>
        </div>
        <div class="term">
          <div class="term-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg></div>
          <div class="term-copy"><b>Tujuan tervalidasi</b>Pastikan nomor tujuan dan nama pemilik sudah benar sebelum konfirmasi.</div>
        </div>
        <div class="term">
          <div class="term-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg></div>
          <div class="term-copy"><b>Proses gateway</b>Penarikan yang sudah masuk antrean diproses oleh gateway pusat.</div>
        </div>
      </div>
    </div>
  </section>
</main>

<div class="dock">
  <div class="dock-panel">
    <?php if (!$has_rekening): ?>
      <a href="<?= base_url('user/bank') ?>" class="main-btn">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
        Atur Tujuan Penarikan
      </a>
    <?php elseif ($block_reason && $block_reason !== 'no_rekening'): ?>
      <button type="button" class="main-btn warn" id="blockedBtn">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg>
        Penarikan Terkunci
      </button>
    <?php else: ?>
      <button class="main-btn" id="openConfirm" disabled type="button">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg>
        Lanjutkan Penarikan
      </button>
    <?php endif; ?>
    <div class="dock-note">Nominal dan tujuan akan dikonfirmasi sebelum dikirim.</div>
  </div>
</div>

<form id="wdF" style="display:none">
  <input type="hidden" name="action" value="withdraw">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
  <input type="hidden" name="ajax" value="1">
  <input type="hidden" name="amount" id="fAmount">
</form>

<div class="toast" id="toast">
  <div class="toast-card"><span class="toast-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span><span id="toastMsg"></span></div>
</div>

<?php if ($block_reason && $block_reason !== 'no_rekening'): ?>
<div class="wd-lock-modal" id="wdLockModal" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="wd-lock-card">
    <div class="wd-lock-head">
      <button type="button" class="wd-lock-close" id="closeWdLock" aria-label="Tutup">
        <svg fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
      <div class="wd-lock-icon">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 018 0v3"/></svg>
      </div>
      <h3>Penarikan Sedang Dijeda</h3>
      <p>Akses pencairan akun Anda belum tersedia. Cek keterangan di bawah sebelum mencoba kembali.</p>
    </div>
    <div class="wd-lock-body">
      <div class="wd-lock-message"><?= htmlspecialchars($wd_popup_message ?: $block_reason, ENT_QUOTES, 'UTF-8') ?></div>
      <button type="button" class="wd-lock-ok" id="okWdLock">Saya Mengerti</button>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="confirm-modal" id="confirmModal" aria-hidden="true">
  <div class="confirm-sheet">
    <div class="sheet-head">
      <div class="sheet-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/></svg></div>
      <div>
        <h3>Konfirmasi Penarikan</h3>
        <p>Pastikan nominal dan akun tujuan sudah benar sebelum dikirim ke gateway.</p>
      </div>
    </div>
    <div class="sheet-ledger">
      <div><span>Tujuan</span><b><?= htmlspecialchars($ew_name) ?> <?= $has_rekening ? htmlspecialchars($rek_no) : '' ?></b></div>
      <div><span>Nominal</span><b id="sheetGross">Rp 0</b></div>
      <div><span>Diterima</span><b id="sheetNet">Rp 0</b></div>
    </div>
    <div class="sheet-actions">
      <button type="button" class="cancel-btn" id="closeConfirm">Batal</button>
      <button type="button" class="submit-btn" id="btnWithdraw">Kirim Penarikan</button>
    </div>
  </div>
</div>

<script>
let val = 0;
const min_wd = <?= (int)$MIN_WITHDRAW ?>;
const max_wd = <?= (int)$MAX_WITHDRAW ?>;
const max_saldo = <?= (float)$saldo ?>;
const has_rek = <?= $has_rekening ? 'true' : 'false' ?>;
const block = <?= json_encode($block_reason) ?>;
const FIXED_FEE = <?= (int)$FIXED_FEE ?>;
const PCT_FEE = <?= (float)$fee_persen ?> / 100;

const openConfirm = document.getElementById('openConfirm');
const modal = document.getElementById('confirmModal');
const closeConfirm = document.getElementById('closeConfirm');
const btnWithdraw = document.getElementById('btnWithdraw');
const blockedBtn = document.getElementById('blockedBtn');
const wdLockModal = document.getElementById('wdLockModal');
const closeWdLock = document.getElementById('closeWdLock');
const okWdLock = document.getElementById('okWdLock');

function fmt(n){ return 'Rp ' + (Math.max(0, n) || 0).toLocaleString('id-ID'); }
function formatInput(n){ return (n || 0).toLocaleString('id-ID'); }
function calcFee(){ return Math.ceil(val * PCT_FEE) + FIXED_FEE; }
function calcNet(){ return Math.max(0, val - calcFee()); }
function toast(msg){
  const t = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2600);
}
function setModal(open){
  if(!modal) return;
  modal.classList.toggle('show', open);
  modal.setAttribute('aria-hidden', open ? 'false' : 'true');
}
function setWdLockModal(open){
  if(!wdLockModal) return false;
  wdLockModal.classList.toggle('show', open);
  wdLockModal.setAttribute('aria-hidden', open ? 'false' : 'true');
  return true;
}
function updateSummary(){
  const fee = calcFee();
  const net = calcNet();
  document.getElementById('grossDisplay').textContent = fmt(val);
  document.getElementById('feeDisplay').textContent = fmt(fee);
  document.getElementById('netDisplay').textContent = fmt(net);
  document.getElementById('sheetGross').textContent = fmt(val);
  document.getElementById('sheetNet').textContent = fmt(net);
}
function setAmt(v, el){
  document.querySelectorAll('.preset').forEach(b => b.classList.remove('active'));
  if (el) el.classList.add('active');
  val = v;
  document.getElementById('amountInput').value = formatInput(v);
  document.getElementById('clearBtn').style.display = 'grid';
  updateSummary();
  validate();
}
function clearAmt(){
  val = 0;
  document.getElementById('amountInput').value = '';
  document.getElementById('clearBtn').style.display = 'none';
  document.querySelectorAll('.preset').forEach(b => b.classList.remove('active'));
  updateSummary();
  validate();
}
function onInput(el){
  let raw = el.value.replace(/[^0-9]/g,'');
  val = parseInt(raw) || 0;
  el.value = raw ? formatInput(val) : '';
  document.querySelectorAll('.preset').forEach(b => {
    b.classList.remove('active');
    if (parseInt(b.dataset.val) === val) b.classList.add('active');
  });
  document.getElementById('clearBtn').style.display = raw.length ? 'grid' : 'none';
  updateSummary();
  validate();
}
function validate(){
  if (!openConfirm) return;
  let disabled = !(val >= min_wd && val <= max_wd && val <= max_saldo && has_rek && !block);
  openConfirm.disabled = disabled;
}
if(openConfirm) {
  openConfirm.addEventListener('click', function(){
    if (val < min_wd) return toast('Minimal penarikan ' + fmt(min_wd));
    if (val > max_wd) return toast('Maksimal penarikan ' + fmt(max_wd));
    if (val > max_saldo) return toast('Saldo tidak mencukupi');
    setModal(true);
  });
}
if(blockedBtn) {
  blockedBtn.addEventListener('click', function(){
    if(!setWdLockModal(true)) toast(block || 'Penarikan belum tersedia.');
  });
}
if(closeConfirm) closeConfirm.addEventListener('click', () => setModal(false));
if(modal) modal.addEventListener('click', e => { if(e.target === modal) setModal(false); });
if(closeWdLock) closeWdLock.addEventListener('click', () => setWdLockModal(false));
if(okWdLock) okWdLock.addEventListener('click', () => setWdLockModal(false));
if(wdLockModal) wdLockModal.addEventListener('click', e => { if(e.target === wdLockModal) setWdLockModal(false); });
if(btnWithdraw) {
  btnWithdraw.addEventListener('click', async function(){
    this.disabled = true;
    this.textContent = 'Mengirim...';
    document.getElementById('fAmount').value = val;
    const fd = new FormData(document.getElementById('wdF'));
    try {
      const r = await fetch('', {method:'POST', body:fd, credentials:'same-origin'});
      const d = await r.json();
      if (d.ok) {
        window.location.href = '<?= base_url("user/history") ?>';
      } else {
        setModal(false);
        toast(d.error || 'Terjadi kesalahan sistem.');
        this.disabled = false;
        this.textContent = 'Kirim Penarikan';
      }
    } catch (e) {
      setModal(false);
      toast('Koneksi error. Coba lagi.');
      this.disabled = false;
      this.textContent = 'Kirim Penarikan';
    }
  });
}
updateSummary();
validate();
</script>
<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>
