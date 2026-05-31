<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Cek atau muat konfigurasi database
if (!defined('MAIN_CONFIG_LOADED')) {
    require_once __DIR__ . '/../app/config/mainconfig.php';
}

date_default_timezone_set("Asia/Jakarta");
$tanggal_hari_ini = date("Y-m-d");


/* =====================================================
   4. AMBIL ORDER AKTIF
===================================================== */
// Mengambil kolom masa_aktif untuk dihitung borongan
$get_orders = $db->query("
    SELECT 
        id,
        user_id,
        profit_harian,
        masa_aktif,
        COALESCE(is_locked,0) AS is_locked
    FROM orders
    WHERE masa_aktif > 0
    AND status='Active'
");

if (!$get_orders) {
    die("[ERROR] Query orders gagal: ".$db->error);
}

$processed = 0;
$skipped   = 0;
$errors    = 0;

/* =====================================================
   6. PROSES BORONGAN PROFIT KE SALDO PROFIT
===================================================== */
while ($order = $get_orders->fetch_assoc()) {

    $order_id   = (int)$order['id'];
    $user_id    = (int)$order['user_id'];
    $profit_hr  = (float)$order['profit_harian'];
    $masa_aktif = (int)$order['masa_aktif']; // Contoh: 10

    // Hitung total profit borongan berdasarkan sisa masa aktif
    $total_profit_borongan = $profit_hr * $masa_aktif;

    // Sesuai instruksi baru: SEMUA profit borongan ini wajib masuk ke kolom 'profit' dulu
    $kolom_target = 'profit';
    $log_prefix   = 'Profit Borongan Terbuka';


    $desc = $db->real_escape_string(
        "$log_prefix Produk $order_id Sisa $masa_aktif Hari Sekaligus Tanggal $tanggal_hari_ini"
    );

    // Mulai Transaksi Database (Anti Bug)
    $db->begin_transaction();

    try {
        // 1. Tambah total profit borongan langsung ke kolom profit user
        $r1 = $db->query("
            UPDATE users
            SET $kolom_target = $kolom_target + $total_profit_borongan
            WHERE id='$user_id'
            LIMIT 1
        ");

        if (!$r1 || $db->affected_rows == 0) {
            throw new Exception("Update saldo borongan gagal");
        }

        // 2. Langsung habiskan masa aktif menjadi 0 dan set status ke 'Completed'
        $r2 = $db->query("
            UPDATE orders
            SET masa_aktif = 0,
                status = 'Completed'
            WHERE id='$order_id'
            AND status = 'Active'
            LIMIT 1
        ");

        if (!$r2 || $db->affected_rows == 0) {
            throw new Exception("Gagal menghabiskan masa aktif orderan");
        }

        // 3. Masukkan ke log point_logs
        $r3 = $db->query("
            INSERT INTO point_logs
            (user_id,type,amount,description,created_at)
            VALUES
            ('$user_id','hasil','$total_profit_borongan','$desc',NOW())
        ");

        if (!$r3) {
            throw new Exception("Insert log gagal");
        }

        // Commit jika proses borongan untuk order ini tanpa masalah
        $db->commit();
        $processed++;

    } catch (Exception $e) {
        $db->rollback();
        $errors++;

        error_log(
            "[auto_profit ERROR] Gagal borong order $order_id : ".$e->getMessage()
        );
    }
}


/* =====================================================
   7. PINDAHKAN SEMUA SALDO PROFIT KE SALDO POINT
===================================================== */
// Setelah perulangan di atas selesai, semua profit terkumpul dipindah massal ke point
$update_pindah = $db->query("
    UPDATE users 
    SET 
        point = point + profit,
        profit = 0
    WHERE uplink_level NOT IN ('promotor','demo')
    AND profit > 0
");

if (!$update_pindah) {
    error_log("[ERROR] Gagal memindahkan total profit ke point: " . $db->error);
    echo "\n[ERROR] Gagal memindahkan profit ke point.";
} else {
    echo "✓ Selesai Beres $tanggal_hari_ini — Berhasil Borong:$processed | Skip:$skipped | Error:$errors";
    echo "\n✓ Berhasil memindahkan seluruh saldo profit ke saldo point. Total user terdampak: " . $db->affected_rows;
}
?>