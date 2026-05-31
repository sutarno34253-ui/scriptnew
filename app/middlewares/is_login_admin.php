<?php

if (isset($_SESSION['admin_id'])) {
    $admin_id = protect($_SESSION['admin_id']);
    $check_user = $model->db_query($db, "*", "admins", "id = '" . $admin_id . "'");
    if ($check_user['count'] !== 1) {
        logout_admin();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, silahkan login untuk melanjutkan.'];
        exit(header("Location: " . admin_url('login')));
    }
    $login = $check_user['rows'];
}
