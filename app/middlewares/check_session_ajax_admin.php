<?php
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_uniqueid'])) {
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
try {
    $admin_id = protect($_SESSION['admin_id']);
    $admin_uniqueid = protect($_SESSION['admin_uniqueid']);

    $check_user = $model->db_query($db, "*", "admins", "id = '{$admin_id}' AND x_uniqueid = '{$admin_uniqueid}'");
    if ($check_user['count'] !== 1) {
        logout_admin();
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }
} catch (Exception $e) {
    logout_admin();
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
