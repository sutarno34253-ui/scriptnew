<?php
/*
|--------------------------------------------------------------------------
| AUTO STATUS CHECKER (FIXED VERSION)
|--------------------------------------------------------------------------
*/

if (!defined('MAIN_CONFIG_LOADED')) {
    require_once __DIR__ . '/../app/config/mainconfig.php';
}

date_default_timezone_set("Asia/Jakarta");

$INTERVAL = 30; 
$now = time();

/*
|--------------------------------------------------------------------------
| 1. LOCKING SYSTEM (Agar tidak jalan double)
|--------------------------------------------------------------------------
*/
$db->query("INSERT IGNORE INTO auto_cron (name,value) VALUES ('kira_last_run','0')");
$get_lock = $db->query("SELECT value FROM auto_cron WHERE name='kira_last_run' LIMIT 1");

if (!$get_lock || $get_lock->num_rows == 0) return;

$data = $get_lock->fetch_assoc();
$last_run = (int)$data['value'];

if (($now - $last_run) < $INTERVAL) return;

$db->begin_transaction();
$db->query("UPDATE auto_cron SET value='$now' WHERE name='kira_last_run' AND value='$last_run'");
if ($db->affected_rows === 0) {
    $db->rollback();
    return;
}
$db->commit();

/*
|--------------------------------------------------------------------------
| 2. CONFIG API (Sesuaikan URL ke file API Anda)
|--------------------------------------------------------------------------
*/
$API_URL = "https://asteelass.icu/api/status.php"; // <--- PASTIKAN URL INI BENAR

$_credQ  = $db->query("SELECT api_key, secret_key FROM settings WHERE id='1' LIMIT 1");
$_cred   = $_credQ ? $_credQ->fetch_assoc() : [];

$API_KEY    = $_cred['api_key'] ?? '';
$SECRET_KEY = $_cred['secret_key'] ?? '';

/*
|--------------------------------------------------------------------------
| 3. REQUEST HELPER (POST JSON Sesuai Script API Anda)
|--------------------------------------------------------------------------
*/
function checkStatusAPI($reference_id, $API_URL, $API_KEY, $SECRET_KEY) {
    // API Anda meminta reference_id di dalam body JSON
    $payload = json_encode([
        "reference_id" => $reference_id,
        "api_key" => $API_KEY,       // Backup jika header gagal
        "secret_key" => $SECRET_KEY   // Backup jika header gagal
    ]);

    if (function_exists('curl_init')) {
        $ch = curl_init($API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "X-API-KEY: $API_KEY",    // Sesuai $api_key = $_SERVER['HTTP_X_API_KEY'] di script Anda
                "X-SECRET-KEY: $SECRET_KEY" // Sesuai $secret_key = $_SERVER['HTTP_X_SECRET_KEY'] di script Anda
            ],
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode != 200 || !$response) return false;
    } else {
        $options = [
            'http' => [
                'header'  => "Content-Type: application/json\r\n" .
                             "X-API-KEY: $API_KEY\r\n" .
                             "X-SECRET-KEY: $SECRET_KEY\r\n",
                'method'  => 'POST',
                'content' => $payload,
                'timeout' => 15,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ];
        $context  = stream_context_create($options);
        $response = @file_get_contents($API_URL, false, $context);
        
        if ($response === false) return false;
    }

    $json = json_decode($response, true);
    return (isset($json['status']) && $json['status'] === true) ? $json : false;
}

require_once __DIR__ . '/../app/services/referral_commission.php';

/* =====================================================
   4. PROSES CEK DEPOSIT (WITHDRAW SUDAH DIHAPUS)
===================================================== */
$topups = $db->query("SELECT * FROM topups WHERE status='Pending' ORDER BY id ASC LIMIT 50");

while ($topups && $topup = $topups->fetch_assoc()) {
    $trx = $topup['trxtopup'];

    // Panggil fungsi API
    $res = checkStatusAPI($trx, $API_URL, $API_KEY, $SECRET_KEY);

    if (!$res) continue;
    
    // Pastikan ini withdrawal (biar gak salah ambil deposit)
    if (($res['type'] ?? '') !== 'deposit') continue;

    // AMBIL DATA DARI RESPONSE API ANDA
    $status_api = strtolower($res['data']['status'] ?? '');
    $nominal_bayar = (int)floor((float)($res['data']['total_payment'] ?? 0));

    // Load settings di luar transaksi
    $settingsQ = $db->query("SELECT * FROM settings WHERE id='1' LIMIT 1");
    $settings  = $settingsQ ? $settingsQ->fetch_assoc() : [];

    $db->begin_transaction();

    // Lock data di DB Client
    $trx_esc = $db->real_escape_string($trx);
    $lock = $db->query("SELECT status, user_id FROM topups WHERE trxtopup='{$trx_esc}' FOR UPDATE");
    $current = $lock->fetch_assoc();

    if (!$current || $current['status'] !== 'Pending') {
        $db->rollback();
        continue;
    }

    $user_id = (int)$current['user_id'];

    if ($status_api === 'success') {

        // Anti-dobel: cek apakah trx ini sudah pernah dikreditkan
        $dupCheck = $db->query("SELECT id FROM point_logs WHERE user_id='{$user_id}' AND description LIKE '%{$trx_esc}%' LIMIT 1");
        $already  = ($dupCheck && $dupCheck->num_rows > 0);

        if (!$already && $nominal_bayar > 0) {
            // 1. Update status topup
            $db->query("UPDATE topups SET status='Success', note='Deposit Sukses (Auto)', updated_at=NOW() WHERE trxtopup='{$trx_esc}'");

            // 2. Tambah saldo user
            $db->query("UPDATE users SET saldo = saldo + {$nominal_bayar} WHERE id='{$user_id}'");

            // 3. Log saldo
            $db->query("INSERT INTO point_logs (user_id, type, amount, description, created_at) VALUES ('{$user_id}', 'plus', '{$nominal_bayar}', 'Deposit Sukses #{$trx}', NOW())");

            $db->commit();

            // 4. Komisi referral — di luar transaksi agar tidak memperpanjang lock
            processReferralCommission($db, $settings, $user_id, $nominal_bayar, $trx);

        } else {
            // Sudah diproses — tandai saja statusnya, skip credit
            $db->query("UPDATE topups SET status='Success', note='Deposit Sukses (skip dobel)', updated_at=NOW() WHERE trxtopup='{$trx_esc}'");
            $db->commit();
        }

    } elseif (in_array($status_api, ['failed', 'expired', 'cancelled'])) {
        $db->query("UPDATE topups SET status='Expired', note='Transaksi {$status_api} (Auto)', updated_at=NOW() WHERE trxtopup='{$trx_esc}'");
        $db->commit();

    } else {
        $db->rollback();
    }
}


 
/* =====================================================
   CEK WITHDRAW (UPDATED & FIXED)
===================================================== */

$withdraws = $db->query("
    SELECT * FROM withdraws
    WHERE status='Pending'
    ORDER BY id ASC
    LIMIT 20
");

while ($withdraws && $wd = $withdraws->fetch_assoc()) {

    $trx = $wd['provider_ref'];

    // Pakai function yang sama dengan deposit
    $res = checkStatusAPI($trx, $API_URL, $API_KEY, $SECRET_KEY);

    if (!$res) continue;

    // Pastikan ini withdrawal (biar gak salah ambil deposit)
    if (($res['type'] ?? '') !== 'withdrawal') continue;

    $status_api = strtolower($res['data']['status'] ?? '');

    $db->begin_transaction();

    $lock = $db->query("
        SELECT * FROM withdraws
        WHERE provider_ref='".$db->real_escape_string($trx)."'
        FOR UPDATE
    ");

    if (!$lock || $lock->num_rows != 1) {
        $db->rollback();
        continue;
    }

    $current = $lock->fetch_assoc();

    // Sudah diproses
    if ($current['status'] !== 'Pending') {
        $db->rollback();
        continue;
    }

    $user_id = (int)$current['user_id'];
    $amount  = (float)$current['amount'];

    // =========================
    // SUCCESS
    // =========================
    if ($status_api === 'success') {

        $db->query("
            UPDATE withdraws
            SET status='Success',
                updated_at=NOW()
            WHERE provider_ref='".$db->real_escape_string($trx)."'
        ");

        // Optional log (kalau mau)
        $db->query("
            INSERT INTO point_logs
            (user_id,type,amount,description,created_at)
            VALUES
            ('$user_id','minus','$amount','Withdraw Sukses #$trx',NOW())
        ");
    }

    // =========================
    // FAILED / CANCEL
    // =========================
    elseif (in_array($status_api, ['failed','cancelled'])) {

        $db->query("
            UPDATE withdraws
            SET status='Failed',
                updated_at=NOW()
            WHERE provider_ref='".$db->real_escape_string($trx)."'
        ");

        // Refund saldo user
        $db->query("
            UPDATE users 
            SET point = point + $amount 
            WHERE id = '$user_id'
        ");

        // Log refund
        $db->query("
            INSERT INTO point_logs
            (user_id,type,amount,description,created_at)
            VALUES
            ('$user_id','plus','$amount','Refund Withdraw #$trx',NOW())
        ");
    }

    $db->commit();
}