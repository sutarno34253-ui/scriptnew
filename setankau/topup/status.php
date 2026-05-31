<?php
require __DIR__ . '/../../app/config/mainconfig.php';

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';

    if (!isset($_GET['id']) || !isset($_GET['status'])) {
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }

    $id         = protect($_GET['id']);
    $status_key = strtolower(trim((string)$_GET['status']));

    $status_map = [
        'pending' => 'Pending',
        'success' => 'Success',
        'expired' => 'Expired',
        'failed'  => 'Failed',
        'gagal'   => 'Failed',
    ];

    if (!isset($status_map[$status_key])) {
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }

    $status = $status_map[$status_key];

    $row = $model->db_query($db, "*", "topups", "id = '" . $id . "'");
    if ($row['count'] !== 1) {
        $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
        require __DIR__ . '/../../app/services/result.php';
        exit;
    }

    $t = $row['rows'];

    $ok = $model->db_update($db, "topups", [
        'status'     => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ], "id = '" . $t['id'] . "'");

    if ($ok && $status === 'Success') {

        $credit  = (int)$t['post_amount'];
        $user    = $model->db_query($db, "*", "users", "id = '" . $t['user_id'] . "'")['rows'];
        $trx     = $t['trxtopup'];
        $user_id = (int)$user['id'];

        // ── Anti dobel: cek apakah saldo sudah pernah dikreditkan untuk trx ini ──
        $trx_esc  = $db->real_escape_string($trx);
        $dupBal   = $model->db_query($db, "COUNT(1) AS c", "point_logs",   "description LIKE '%{$trx_esc}%' AND user_id='{$user_id}'");
        $already  = ((int)($dupBal['rows']['c'] ?? 0)) > 0;

        if (!$already && $credit > 0) {

            // ── Kredit saldo user ──
            $model->db_update($db, "users", ['saldo' => $user['saldo'] + $credit], "id = '{$user_id}'");
            $model->db_insert($db, "point_logs", [
                'user_id'     => $user_id,
                'type'        => 'plus',
                'amount'      => $credit,
                'description' => 'Top Up (Admin) #' . $trx,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);

            // ── Proses komisi referral multi-level ──
            require_once __DIR__ . '/../../app/services/referral_commission.php';

            $settingsQ = $db->query("SELECT * FROM settings WHERE id='1' LIMIT 1");
            $settings  = $settingsQ ? $settingsQ->fetch_assoc() : [];

            // silent=true karena ini konteks AJAX, tidak perlu echo
            processReferralCommission($db, $settings, $user_id, $credit, $trx, true);
        }
    }

    $result_msg = ['response' => 'success', 'msg' => 'Status berhasil diubah.'];
    require __DIR__ . '/../../app/services/result.php';

} else {
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
