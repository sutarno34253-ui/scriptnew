<?php

if (isset($_SESSION['user_id'])) {
    $user_id = protect($_SESSION['user_id']);
    $check_user = $model->db_query($db, "*", "users", "id = '" . $user_id . "'");
    if ($check_user['count'] !== 1) {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, silahkan login untuk melanjutkan.'];
        exit(header("Location: " . base_url('auth/login')));
    } elseif ($check_user['rows']['status'] == 'Inactive') {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Akun Anda dinonaktifkan.'];
        exit(header("Location: " . base_url('auth/login')));
    } elseif ($check_user['rows']['status'] == 'Unverified') {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Akun Anda belum diverifikasi.'];
        exit(header("Location: " . base_url('auth/login')));
    }
    $login = $check_user['rows'];
}
