<?php
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_uniqueid'])) {
    $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, silahkan login untuk melanjutkan.'];
    exit(header("Location: " . admin_url('login')));
}
try {
    $admin_id = protect($_SESSION['admin_id']);
    $admin_uniqueid = protect($_SESSION['admin_uniqueid']);
    
    $check_user = $model->db_query($db, "*", "admins", "id = '{$admin_id}' AND x_uniqueid = '{$admin_uniqueid}'");
    if ($check_user['count'] !== 1) {
        logout_admin();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, Sesi tidak ditemukan.'];
        exit(header("Location: " . admin_url('login')));
    }
} catch (Exception $e) {
    logout_admin();
    $_SESSION['result'] = ['response' => 'error', 'msg' => 'Sesi admin tidak valid.'];
    exit(header("Location: " . admin_url('login')));
}
