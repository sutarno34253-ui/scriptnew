<?php
if (!isset($_SESSION['user_id']) || !isset($_SESSION['x_uniqueid'])) {
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
try {
    $user_id = protect($_SESSION['user_id']);
    $session_uniqueid = protect($_SESSION['x_uniqueid']);

    $check_user = $model->db_query($db, "*", "users", "id = '{$user_id}' AND x_uniqueid = '{$session_uniqueid}'");
    if ($check_user['count'] !== 1) {
        logout();
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    } elseif ($check_user['rows']['status'] == 'Inactive') {
        logout();
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    } elseif ($check_user['rows']['status'] == 'Unverified') {
        logout();
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }
} catch (Exception $e) {
    logout();
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
