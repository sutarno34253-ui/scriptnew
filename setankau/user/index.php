<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';
$page_type = 'users';
$page_name = 'Kelola Pengguna';

if (!function_exists('db_update_nullable')) {
    function db_update_nullable($db, $table, $data, $where) {
        $fields = [];
        foreach ($data as $key => $value) {
            if (is_null($value)) {
                $fields[] = "`$key` = NULL";
            } else {
                $fields[] = "`$key` = '" . mysqli_real_escape_string($db, $value) . "'";
            }
        }
        $sql = "UPDATE `$table` SET " . implode(", ", $fields) . " WHERE $where";
        return mysqli_query($db, $sql);
    }
}

if (!function_exists('ensure_user_withdraw_message_column')) {
    function ensure_user_withdraw_message_column(mysqli $db): void {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        $col = mysqli_query($db, "SHOW COLUMNS FROM users LIKE 'pesan_wd'");
        if ($col && mysqli_num_rows($col) === 0) {
            mysqli_query($db, "ALTER TABLE users ADD COLUMN pesan_wd TEXT NULL AFTER no_rek");
        }
    }
}

ensure_user_withdraw_message_column($db);

if (!function_exists('render_premium_user_modal_css')) {
    function render_premium_user_modal_css() { ?>
        <style>
        body *{letter-spacing:0!important}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:760px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}.premium-user-form{color:#fff}.premium-modal-top{display:flex;align-items:center;gap:13px;margin-bottom:16px;padding:14px;border-radius:22px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.premium-modal-icon{width:52px;height:52px;border-radius:19px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 36px rgba(37,99,235,.34)}.premium-modal-icon svg{width:25px;height:25px}.premium-modal-top span{display:block;color:#7dd3fc;font-size:11px;font-weight:950;text-transform:uppercase}.premium-modal-top strong{display:block;margin-top:3px;color:#fff;font-size:20px;line-height:1.1;font-weight:950}.premium-user-form .row{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 12px!important}.premium-user-form .row>.col-md-6,.premium-user-form .row>.col-md-4{max-width:none!important;flex:0 0 auto!important;padding:0!important}.premium-user-form .form-group{margin:0 0 12px!important;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.premium-user-form label{display:block;margin:0 0 9px!important;color:#dbeafe!important;font-size:12px!important;font-weight:950!important;text-transform:uppercase}.premium-user-form small,.premium-user-form .text-muted{display:block;margin-top:7px;color:#8da1c4!important;font-size:12px!important;font-weight:750!important}.premium-user-form .form-control,.premium-user-form select{height:46px!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.premium-user-form textarea.form-control{height:auto!important}.premium-user-form .form-control::placeholder{color:#6f7f9d!important}.premium-user-form select option{background:#0b1022;color:#fff}.premium-user-form .input-group{height:46px}.premium-user-form .input-group-text{height:46px;border:1px solid rgba(125,211,252,.18)!important;border-right:0!important;border-radius:15px 0 0 15px!important;background:rgba(56,189,248,.12)!important;color:#dbeafe!important;font-weight:950!important}.premium-user-form .input-group .form-control{border-radius:0 15px 15px 0!important}.premium-user-form .btn{height:44px!important;border:0!important;border-radius:15px!important;padding:0 16px!important;color:#fff!important;font-size:13px!important;font-weight:950!important;box-shadow:0 15px 34px rgba(0,0,0,.22)!important}.premium-user-form .btn-bg-gradient-x-red-pink{background:linear-gradient(135deg,#fb7185,#e11d48)!important}.premium-user-form .btn-bg-gradient-x-blue-green{background:linear-gradient(135deg,#38bdf8,#10b981)!important}.premium-user-form #modal-result{margin:8px 0}.premium-user-form .form-group.text-right{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin:4px 0 0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important}@media(max-width:640px){.premium-user-form .row{grid-template-columns:1fr!important}.modal-dialog{max-width:calc(100vw - 18px)!important;margin:9px auto!important}.premium-user-form .form-group.text-right{display:grid!important}.premium-user-form .form-group.text-right .btn{width:100%!important}}
        </style>
    <?php }
}

$action = isset($_GET['action']) ? protect(trim($_GET['action'])) : '';

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

$is_json_action = in_array($action, ['admin_login', 'delete']);

if ($is_json_action) {
    header('Content-Type: application/json');

    if ($action === 'admin_login') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['ajax_action'] ?? '') !== 'admin_login') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']); exit;
        }
        $user_id = protect(trim($_POST['user_id'] ?? ''));
        if (empty($user_id)) { echo json_encode(['success' => false, 'message' => 'User ID tidak valid']); exit; }
        $check = $model->db_query($db, "*", "users", "id = '$user_id'");
        if ($check['count'] == 0) { echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']); exit; }
        $u        = $check['rows'];
        $uniqueid = time();
        
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['x_uniqueid'] = $uniqueid;
        
        $model->db_update($db, "users", ['x_uniqueid' => $uniqueid], "id = '" . $u['id'] . "'");
        
        // Remove admin session so user is strictly logged in as ordinary user
        unset($_SESSION['admin_id'], $_SESSION['admin_uniqueid']);
        echo json_encode(['success' => true, 'message' => 'Login berhasil', 'redirect' => base_url()]); exit;
    }

    if ($action === 'delete') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['ajax_action'] ?? '') !== 'delete_user') {
            echo json_encode(['success' => false, 'message' => 'Invalid request']); exit;
        }
        $user_id = protect(trim($_POST['id'] ?? ''));
        if (empty($user_id)) { echo json_encode(['success' => false, 'message' => 'User ID tidak valid']); exit; }
        $check = $model->db_query($db, "id", "users", "id = '$user_id'");
        if ($check['count'] == 0) { echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']); exit; }
        $del = mysqli_query($db, "DELETE FROM users WHERE id = '" . mysqli_real_escape_string($db, $user_id) . "'");
        echo $del
            ? json_encode(['success' => true,  'message' => 'User berhasil dihapus'])
            : json_encode(['success' => false, 'message' => 'Gagal: ' . mysqli_error($db)]);
        exit;
    }
}

if ($is_ajax && in_array($action, ['status', 'uplink_level', 'add', 'edit'])) {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';

    // --- status ---
    if ($action === 'status') {
        $valid = ['Active', 'Inactive', 'Unverified'];
        if (!isset($_GET['id'], $_GET['status']) || empty($_GET['id']) || !in_array($_GET['status'], $valid)) {
            exit(header("HTTP/1.1 403 No direct script access allowed!"));
        }
        $target = $model->db_query($db, "*", "users", "id = '" . protect($_GET['id']) . "'");
        if ($target['count'] == 1) {
            $upd = $model->db_update($db, "users", ['status' => $_GET['status']], "id = '" . $target['rows']['id'] . "'");
            $result_msg = $upd
                ? ['response' => 'success', 'msg' => 'Status berhasil diubah.']
                : ['response' => 'error',   'msg' => 'Terjadi kesalahan server.'];
        } else {
            $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
        }
        require __DIR__ . '/../../app/services/result.php'; exit;
    }

    // --- uplink_level ---
    if ($action === 'uplink_level') {
        $valid = ['promotor', 'biasa', 'demo'];
        if (!isset($_GET['id'], $_GET['uplink_level']) || empty($_GET['id']) || !in_array($_GET['uplink_level'], $valid)) {
            exit(header("HTTP/1.1 403 No direct script access allowed!"));
        }
        $target = $model->db_query($db, "id", "users", "id = '" . protect($_GET['id']) . "'");
        if ($target['count'] == 1) {
            $upd = $model->db_update($db, "users", ['uplink_level' => $_GET['uplink_level']], "id = '" . $target['rows']['id'] . "'");
            $result_msg = $upd
                ? ['response' => 'success', 'msg' => 'Uplink level berhasil diubah.']
                : ['response' => 'error',   'msg' => 'Terjadi kesalahan server.'];
        } else {
            $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
        }
        require __DIR__ . '/../../app/services/result.php'; exit;
    }

    // ================================================================
    // --- ADD ---
    // ================================================================
    if ($action === 'add') {
        if ($_POST) {
            if (!$csrf_token) {
                $result_msg = ['response' => 'error', 'msg' => 'Permintaan tidak diterima.'];
                require __DIR__ . '/../../app/services/result.php'; exit;
            }

            // ── [USERNAME] ambil & validasi ──
            $username     = trim(protect($_POST['username'] ?? ''));
            $phone        = protect(trim($_POST['phone'] ?? ''));
            $password     = trim($_POST['password'] ?? '');
            $point        = (int)protect(trim($_POST['point'] ?? '0'));
            $uplink       = !empty($_POST['uplink']) ? (int)protect(trim($_POST['uplink'])) : null;
            $uplink_level = in_array($_POST['uplink_level'] ?? '', ['promotor', 'biasa', 'demo'])
                            ? protect(trim($_POST['uplink_level'])) : 'biasa';

            if (empty($phone)) {
                $result_msg = ['response' => 'error', 'msg' => 'No. HP wajib diisi.'];
            } elseif (empty($password) || strlen($password) < 6) {
                $result_msg = ['response' => 'error', 'msg' => 'Password wajib diisi, minimal 6 karakter.'];
            } else {
                // Cek duplikat phone
                $cek_phone = $model->db_query($db, "id", "users", "phone = '" . mysqli_real_escape_string($db, $phone) . "'");
                if ($cek_phone['count'] > 0) {
                    $result_msg = ['response' => 'error', 'msg' => 'Nomor HP sudah terdaftar.'];
                }
                // ── [USERNAME] cek duplikat username jika diisi ──
                elseif (!empty($username) && $model->db_query($db, "id", "users", "username = '" . mysqli_real_escape_string($db, $username) . "'")['count'] > 0) {
                    $result_msg = ['response' => 'error', 'msg' => 'Username sudah digunakan.'];
                } else {
                    $ins = $model->db_insert($db, "users", [
                        'username'     => !empty($username) ? $username : null, // ── [USERNAME] ──
                        'phone'        => $phone,
                        'password'     => password_hash($password, PASSWORD_DEFAULT),
                        'point'        => $point,
                        'profit'       => 0,
                        'uplink_level' => $uplink_level,
                        'uplink'       => $uplink,
                        'status'       => 'Active',
                        'created_at'   => date('Y-m-d H:i:s')
                    ]);
                    $result_msg = $ins
                        ? ['response' => 'success', 'msg' => 'User berhasil ditambahkan.']
                        : ['response' => 'error',   'msg' => 'Terjadi kesalahan server.'];
                }
            }
            require __DIR__ . '/../../app/services/result.php';
        } else {
            render_premium_user_modal_css();
            ?>
            <form class="premium-user-form" id="form-add">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                <div class="premium-modal-top">
                    <div class="premium-modal-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                    </div>
                    <div>
                        <span>USER BARU</span>
                        <strong>Tambah Pengguna</strong>
                    </div>
                </div>

                <div class="row">
                    <!-- ── [USERNAME] field baru ── -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Username <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control" name="username"
                                   placeholder="Contoh: johndoe"
                                   autocomplete="off">
                            <small class="text-muted">Harus unik. Kosongkan jika tidak diperlukan.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>No. WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="phone" placeholder="628xxxxxxxxxx">
                            <small class="text-muted">Format internasional, contoh: 6281234567890</small>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password" placeholder="Min. 6 karakter">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Saldo Utama</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="number" class="form-control" name="point" value="0" min="0">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Uplink Level</label>
                            <select class="form-control" name="uplink_level">
                                <option value="biasa">Biasa</option>
                                <option value="demo">Demo</option>
                                <option value="promotor">Promotor</option>
                                
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>ID Uplink <small class="text-muted">(opsional)</small></label>
                    <input type="number" class="form-control" name="uplink" placeholder="Kosongkan jika tidak ada">
                </div>
                <div id="modal-result"></div>
                <div class="form-group text-right mb-0">
                    <button type="reset" class="btn btn-glow btn-sm btn-bg-gradient-x-red-pink">
                        <i class="ft-rotate-ccw mr-1"></i>Ulangi
                    </button>
                    <button type="button" class="btn btn-glow btn-sm btn-bg-gradient-x-blue-green"
                        onclick="btn_post('#form-add', '<?= admin_url('user/?action=add'); ?>');">
                        <i class="ft-plus mr-1"></i>Tambah
                    </button>
                </div>
            </form>
        <?php }
        exit;
    }

    // ================================================================
    // --- EDIT ---
    // ================================================================
    if ($action === 'edit') {
        if (!isset($_GET['id']) || empty($_GET['id'])) {
            exit(header("HTTP/1.1 403 No direct script access allowed!"));
        }
        $target = $model->db_query($db, "*", "users", "id = '" . protect($_GET['id']) . "'");
        if ($target['count'] == 0) {
            $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
            require __DIR__ . '/../../app/services/result.php'; exit;
        }
        $u = $target['rows'];

        if ($_POST) {
            if (!$csrf_token) {
                $result_msg = ['response' => 'error', 'msg' => 'Permintaan tidak diterima.'];
                require __DIR__ . '/../../app/services/result.php'; exit;
            }

            $phone    = protect(trim($_POST['phone'] ?? ''));
            // ── [USERNAME] ambil dari POST ──
            $username = trim(protect($_POST['username'] ?? ''));

            if (empty($phone)) {
                $result_msg = ['response' => 'error', 'msg' => 'No. HP wajib diisi.'];
                require __DIR__ . '/../../app/services/result.php'; exit;
            }

            // ── [USERNAME] cek duplikat, kecualikan user ini sendiri ──
            if (!empty($username)) {
                $cek_uname = mysqli_query($db,
                    "SELECT id FROM users WHERE username = '" . mysqli_real_escape_string($db, $username) . "'
                     AND id != '" . (int)$u['id'] . "' LIMIT 1"
                );
                if (mysqli_num_rows($cek_uname) > 0) {
                    $result_msg = ['response' => 'error', 'msg' => 'Username sudah digunakan oleh user lain.'];
                    require __DIR__ . '/../../app/services/result.php'; exit;
                }
            }

            $input = [
                'username'     => !empty($username) ? $username : null, // ── [USERNAME] ──
                'phone'        => $phone,
                'uplink_level' => in_array($_POST['uplink_level'] ?? '', ['promotor', 'biasa', 'demo'])
                                  ? protect(trim($_POST['uplink_level'])) : 'biasa',
                'rekening'     => ($_POST['rekening']  !== '') ? protect(trim($_POST['rekening']))  : null,
                'bank_code'    => ($_POST['bank_code'] !== '') ? protect(trim($_POST['bank_code'])) : null,
                'pemilik'      => ($_POST['pemilik']   !== '') ? protect(trim($_POST['pemilik']))   : null,
                'no_rek'       => ($_POST['no_rek']    !== '') ? protect(trim($_POST['no_rek']))    : null,
                'saldo'        => protect(trim($_POST['saldo']   ?? '0')),
                'point'        => protect(trim($_POST['point']   ?? '0')),
                'profit'       => protect(trim($_POST['profit']  ?? '0')),
                'pesan_wd'     => trim($_POST['pesan_wd'] ?? '') !== '' ? trim($_POST['pesan_wd']) : null,
            ];

            if ((float)$input['point'] < (float)$u['point']) {
                $selisih = $u['point'] - $input['point'];
                $model->db_insert($db, "point_logs", [
                    'user_id'     => $u['id'],
                    'type'        => 'minus',
                    'amount'      => $selisih,
                    'description' => 'Dipotong Admin Sebesar ' . $selisih . ' saldo.',
                    'created_at'  => date('Y-m-d H:i:s')
                ]);
            }

            $upd = db_update_nullable($db, "users", $input, "id = '" . $u['id'] . "'");
            $result_msg = $upd
                ? ['response' => 'success', 'msg' => 'Data berhasil diubah.']
                : ['response' => 'error',   'msg' => 'Terjadi kesalahan server.'];
            require __DIR__ . '/../../app/services/result.php';
        } else {
            render_premium_user_modal_css();
            ?>
            <form class="premium-user-form" id="form-edit">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                <div class="premium-modal-top">
                    <div class="premium-modal-icon">
                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                    </div>
                    <div>
                        <span>UPDATE AKUN</span>
                        <strong><?= htmlspecialchars($u['username'] ?: $u['phone']); ?></strong>
                    </div>
                </div>

                <div class="row">
                    <!-- ── [USERNAME] field baru ── -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Username <small class="text-muted">(opsional)</small></label>
                            <input type="text" class="form-control" name="username"
                                   value="<?= htmlspecialchars($u['username'] ?? ''); ?>"
                                   placeholder="Kosongkan untuk hapus username">
                            <small class="text-muted">Harus unik. Kosongkan untuk menghapus.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" class="form-control" name="phone"
                                   value="<?= htmlspecialchars($u['phone']); ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Uplink Level</label>
                    <select class="form-control" name="uplink_level">
                        <option value="biasa"    <?= ($u['uplink_level'] == 'biasa')    ? 'selected' : ''; ?>>Biasa</option>
                        <option value="demo"    <?= ($u['uplink_level'] == 'demo')    ? 'selected' : ''; ?>>Demo</option>
                        <option value="promotor" <?= ($u['uplink_level'] == 'promotor') ? 'selected' : ''; ?>>Promotor</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Bank / E-Wallet</label>
                            <input type="text" class="form-control" name="rekening"
                                   value="<?= htmlspecialchars($u['rekening'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Kode Bank</label>
                            <input type="text" class="form-control" name="bank_code"
                                   value="<?= htmlspecialchars($u['bank_code'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Pemilik Rekening</label>
                            <input type="text" class="form-control" name="pemilik"
                                   value="<?= htmlspecialchars($u['pemilik'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>No. Rekening</label>
                            <input type="text" class="form-control" name="no_rek"
                                   value="<?= htmlspecialchars($u['no_rek'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">

    <div class="col-md-4">
        <div class="form-group">
            <label>Saldo Topup</label>
            <div class="input-group">
                <div class="input-group-prepend">
                </div>
                <input type="number" class="form-control" name="saldo" value="<?= $u['saldo']; ?>">
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Saldo Point</label>
            <div class="input-group">
                <div class="input-group-prepend">
                </div>
                <input type="number" class="form-control" name="point" value="<?= $u['point']; ?>">
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Saldo Profit</label>
            <div class="input-group">
                <div class="input-group-prepend">
                </div>
                <input type="number" class="form-control" name="profit" value="<?= $u['profit']; ?>">
            </div>
        </div>
    </div>

</div>

                <div class="form-group">
                    <label>Pesan WD Khusus Pengguna</label>
                    <textarea class="form-control" name="pesan_wd" rows="4"
                              placeholder="Contoh: Fitur penarikan saldo belum aktif. Lakukan deposit saldo minimal Rp50.000 sekarang agar fitur penarikan dapat digunakan."><?= htmlspecialchars($u['pesan_wd'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <small class="text-muted">
                        Jika diisi, pesan ini tampil di halaman withdraw pengguna ini. Jika kosong, sistem memakai pesan WD global dari Pengaturan WEB.
                    </small>
                </div>
                <div id="modal-result"></div>
                <div class="form-group text-right mb-0">
                    <button type="reset" class="btn btn-glow btn-sm btn-bg-gradient-x-red-pink">
                        <i class="ft-rotate-ccw mr-1"></i>Ulangi
                    </button>
                    <button type="button" class="btn btn-glow btn-sm btn-bg-gradient-x-blue-green"
                        onclick="btn_post('#form-edit', '<?= admin_url('user/?action=edit&id=' . $u['id']); ?>');">
                        <i class="ft-save mr-1"></i>Simpan
                    </button>
                </div>
            </form>
        <?php }
        exit;
    }
}

// ============================================================
// FRONTEND
// ============================================================
require __DIR__ . '/../../app/views/layouts/header_admin.php';

$q_status     = isset($_GET['status'])     ? protect($_GET['status'])     : '';
$q_row        = isset($_GET['row'])        ? protect($_GET['row'])        : '';
$q_start_date = isset($_GET['start_date']) ? protect($_GET['start_date']) : '';
$q_end_date   = isset($_GET['end_date'])   ? protect($_GET['end_date'])   : '';
$q_search     = isset($_GET['search'])     ? protect($_GET['search'])     : '';

$admin_records_per_page = in_array($q_row, ['10','25','50','100']) ? (int)$q_row : 10;
$admin_current_page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$admin_start_pos        = ($admin_current_page - 1) * $admin_records_per_page;

$admin_query_list = "SELECT * FROM users WHERE id <> ''";

if (!empty($q_status) && in_array($q_status, ['active','inactive','unverified'])) {
    $admin_query_list .= " AND status = '" . ucfirst($q_status) . "'";
}
if (!empty($q_start_date) && !empty($q_end_date)) {
    $admin_query_list .= " AND DATE(created_at) BETWEEN '$q_start_date' AND '$q_end_date'";
} elseif (!empty($q_start_date)) {
    $admin_query_list .= " AND DATE(created_at) = '$q_start_date'";
} elseif (!empty($q_end_date)) {
    $admin_query_list .= " AND DATE(created_at) = '$q_end_date'";
}
if (!empty($q_search)) {
    $admin_esc = mysqli_real_escape_string($db, $q_search);
    $admin_query_list .= " AND (phone LIKE '%$admin_esc%' OR id LIKE '%$admin_esc%' OR uplink LIKE '%$admin_esc%' OR username LIKE '%$admin_esc%')";
}

$admin_count_result  = mysqli_query($db, $admin_query_list);
$admin_total_records = $admin_count_result ? mysqli_num_rows($admin_count_result) : 0;
$admin_total_pages   = $admin_total_records > 0 ? (int)ceil($admin_total_records / $admin_records_per_page) : 1;

$admin_query_list .= " ORDER BY id DESC";
$admin_users_result = mysqli_query($db, $admin_query_list . " LIMIT $admin_start_pos, $admin_records_per_page");

$admin_url_base = admin_url('user/');
$admin_post_data = '';
if (!empty($q_status))     $admin_post_data .= '&status=' . urlencode($q_status);
if (!empty($q_row))        $admin_post_data .= '&row=' . urlencode($q_row);
if (!empty($q_start_date)) $admin_post_data .= '&start_date=' . urlencode($q_start_date);
if (!empty($q_end_date))   $admin_post_data .= '&end_date=' . urlencode($q_end_date);
if (!empty($q_search))     $admin_post_data .= '&search=' . urlencode($q_search);

$total_users_admin    = (int)($model->db_query($db, "COUNT(*) AS total", "users", "id <> ''")['rows']['total'] ?? 0);
$active_users_admin   = (int)($model->db_query($db, "COUNT(*) AS total", "users", "status = 'Active'")['rows']['total'] ?? 0);
$promotor_users_admin = (int)($model->db_query($db, "COUNT(*) AS total", "users", "uplink_level = 'promotor'")['rows']['total'] ?? 0);
$total_profit_admin   = (float)($model->db_query($db, "SUM(profit) AS total", "users", "id <> ''")['rows']['total'] ?? 0);

$nav_items = [
    ['Dashboard', admin_url(''), 'dashboard', '<path stroke-linecap="round" d="M4 13h6V4H4v9zm10 7h6V4h-6v16zM4 20h6v-4H4v4z"/>'],
    ['Pengguna', admin_url('user/'), 'users', '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M21 21v-2a4 4 0 00-3-3.87"/>'],
    ['Orders', admin_url('server/'), 'server', '<rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/>'],
    ['Produk', admin_url('service/'), 'products', '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>'],
    ['Top Up', admin_url('topup/'), 'topups', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4"/><path stroke-linecap="round" d="M5 21h14"/>'],
    ['Referral', admin_url('refferal/'), 'refferals', '<path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/>'],
    ['Banner', admin_url('banners/'), 'banner', '<rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 9h5M7 13h10M15 9h2"/>'],
    ['Popups', admin_url('popups/'), 'popup', '<rect x="5" y="4" width="14" height="16" rx="3"/><path stroke-linecap="round" d="M9 9h6M9 13h4"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 4l3 3"/>'],
    ['Withdraw', admin_url('withdraw/'), 'withdraws', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 21V9m0 0l-4 4m4-4l4 4"/><path stroke-linecap="round" d="M5 3h14"/>'],
    ['Logs', admin_url('point_log/'), 'point_logs', '<path stroke-linecap="round" d="M6 8h12M6 12h12M6 16h8"/><rect x="4" y="4" width="16" height="16" rx="4"/>'],
    ['Traffic', admin_url('traffic/'), 'traffic', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.6-3 7.5-7 9-4-1.5-7-4.4-7-9V7l7-4z"/>'],
    ['Pengaturan', admin_url('web/'), 'web_settings', '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.8 1.8 0 00.36 1.98l.04.04a2 2 0 01-2.82 2.82l-.04-.04A1.8 1.8 0 0015 19.4a1.8 1.8 0 00-1 .6 1.8 1.8 0 00-.4 1.1V21a2 2 0 01-4 0v-.1a1.8 1.8 0 00-.4-1.1 1.8 1.8 0 00-1-.6 1.8 1.8 0 00-1.98.36l-.04.04a2 2 0 01-2.82-2.82l.04-.04A1.8 1.8 0 004.6 15a1.8 1.8 0 00-.6-1 1.8 1.8 0 00-1.1-.4H3a2 2 0 010-4h.1a1.8 1.8 0 001.1-.4 1.8 1.8 0 00.6-1 1.8 1.8 0 00-.36-1.98l-.04-.04a2 2 0 012.82-2.82l.04.04A1.8 1.8 0 009 4.6a1.8 1.8 0 001-.6 1.8 1.8 0 00.4-1.1V3a2 2 0 014 0v.1a1.8 1.8 0 00.4 1.1 1.8 1.8 0 001 .6 1.8 1.8 0 001.98-.36l.04-.04a2 2 0 012.82 2.82l-.04.04A1.8 1.8 0 0019.4 9a1.8 1.8 0 00.6 1 1.8 1.8 0 001.1.4h.1a2 2 0 010 4h-.1a1.8 1.8 0 00-1.1.4 1.8 1.8 0 00-.6 1z"/>'],
];
?>

<style>
body{background:#05060d!important;color:#fff!important}
body *{letter-spacing:0!important}
.content-wrapper-before,.content-header.row,.content-body{display:none!important}
.users-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 88% 12%,rgba(37,99,235,.24),transparent 34%),radial-gradient(circle at 18% 72%,rgba(14,165,233,.16),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}
.admin-users-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}
.admin-side-panel{display:none}
.users-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 46%,#071c35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}
.users-hero::before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.13) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}
.users-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}
.users-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}
.users-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}
.users-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}
.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}
.hero-action{border:0;height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 56%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}
.hero-action:hover{transform:translateY(-2px);box-shadow:0 25px 55px rgba(37,99,235,.48);color:#fff!important}
.hero-action svg{width:19px;height:19px}
.users-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}
.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}
.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}
.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}
.stat-icon svg{width:23px;height:23px}
.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}
.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}
.users-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}
.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}
.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}
.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}
.status-tabs{display:flex;flex-wrap:wrap;gap:8px}
.status-tabs a{height:36px;display:inline-flex;align-items:center;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}
.status-tabs a:hover,.status-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}
.users-filter{display:grid;grid-template-columns:150px 1fr 1fr 1.2fr auto;gap:10px;padding:16px 18px 0}
.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}
.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}
.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}
.filter-field select option{background:#0b1022;color:#fff}
.filter-field input::placeholder{color:#6f7f9d}
.filter-submit{height:48px;min-width:52px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950}
.filter-submit svg{width:19px;height:19px}
.users-table-wrap{padding:16px 18px 0;overflow:auto}
.users-table{width:100%;min-width:1160px;border-collapse:separate;border-spacing:0 10px;color:#fff}
.users-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}
.users-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}
.users-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}
.users-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}
.user-id-pill{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}
.user-main{display:flex;align-items:center;gap:11px;min-width:190px}
.user-avatar{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 14px 30px rgba(37,99,235,.28)}
.user-avatar svg{width:21px;height:21px}
.user-main b{display:block;color:#fff;font-size:14px;font-weight:950}
.user-main small{display:block;margin-top:3px;color:#93a4c2;font-size:11px;font-weight:750}
.uplink-mini{line-height:1.45;color:#cbd5e1}
.uplink-mini small{display:block;color:#8190ad;font-size:11px;font-weight:800}
.money-stack b{display:block;color:#e0f2fe;font-size:13px;font-weight:950}.money-stack span{display:block;color:#94a3b8;font-size:11px;font-weight:800;margin-top:4px}.money-stack .profit{color:#86efac}.money-stack .point{color:#7dd3fc}
.level-btn,.status-btn{height:34px;border:0!important;border-radius:999px!important;padding:0 12px!important;color:#fff!important;font-size:11px!important;font-weight:950!important;box-shadow:none!important}
.level-promotor{background:linear-gradient(135deg,#f59e0b,#f97316)!important}.level-demo{background:linear-gradient(135deg,#a78bfa,#7c3aed)!important}.level-biasa{background:linear-gradient(135deg,#38bdf8,#2563eb)!important}
.status-active{background:linear-gradient(135deg,#22c55e,#059669)!important}.status-inactive{background:linear-gradient(135deg,#fb7185,#e11d48)!important}.status-unverified{background:linear-gradient(135deg,#38bdf8,#2563eb)!important}
.dropdown-menu{background:#0b1022!important;border:1px solid rgba(255,255,255,.12)!important;border-radius:16px!important;box-shadow:0 24px 64px rgba(0,0,0,.42)!important;padding:8px!important}
.dropdown-item{color:#dbeafe!important;border-radius:11px!important;font-weight:850!important;font-size:13px!important}.dropdown-item:hover{background:rgba(56,189,248,.14)!important;color:#fff!important}
.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}
.action-btn{width:38px;height:38px;border-radius:14px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}
.action-btn svg{width:17px;height:17px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-edit{background:rgba(245,158,11,.16)}.action-login{background:rgba(14,165,233,.16)}.action-delete{background:rgba(244,63,94,.16)}
.date-mini{color:#cbd5e1;font-weight:850}.date-mini small{display:block;color:#7f8faa;font-size:11px;margin-top:3px}
.empty-users{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.empty-users b{display:block;color:#fff;font-size:18px;margin-bottom:6px}
.users-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}
.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}
.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}
.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:760px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-body::-webkit-scrollbar{width:8px}.modal-body::-webkit-scrollbar-thumb{background:rgba(56,189,248,.32);border-radius:999px}.modal-footer{background:rgba(3,7,18,.86)!important;border-color:rgba(255,255,255,.08)!important}.premium-user-form{color:#fff}.premium-modal-top{display:flex;align-items:center;gap:13px;margin-bottom:16px;padding:14px;border-radius:22px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.premium-modal-icon{width:52px;height:52px;border-radius:19px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 36px rgba(37,99,235,.34)}.premium-modal-icon svg{width:25px;height:25px}.premium-modal-top span{display:block;color:#7dd3fc;font-size:11px;font-weight:950;text-transform:uppercase}.premium-modal-top strong{display:block;margin-top:3px;color:#fff;font-size:20px;line-height:1.1;font-weight:950}.premium-user-form .row{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 12px!important}.premium-user-form .row>.col-md-6,.premium-user-form .row>.col-md-4{max-width:none!important;flex:0 0 auto!important;padding:0!important}.premium-user-form .form-group{margin:0 0 12px!important;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.premium-user-form label{display:block;margin:0 0 9px!important;color:#dbeafe!important;font-size:12px!important;font-weight:950!important;text-transform:uppercase}.premium-user-form small,.premium-user-form .text-muted{display:block;margin-top:7px;color:#8da1c4!important;font-size:12px!important;font-weight:750!important}.premium-user-form .form-control,.premium-user-form select{height:46px!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.premium-user-form textarea.form-control{height:auto!important}.premium-user-form .form-control::placeholder{color:#6f7f9d!important}.premium-user-form select option{background:#0b1022;color:#fff}.premium-user-form .input-group{height:46px}.premium-user-form .input-group-text{height:46px;border:1px solid rgba(125,211,252,.18)!important;border-right:0!important;border-radius:15px 0 0 15px!important;background:rgba(56,189,248,.12)!important;color:#dbeafe!important;font-weight:950!important}.premium-user-form .input-group .form-control{border-radius:0 15px 15px 0!important}.premium-user-form .btn{height:44px!important;border:0!important;border-radius:15px!important;padding:0 16px!important;color:#fff!important;font-size:13px!important;font-weight:950!important;box-shadow:0 15px 34px rgba(0,0,0,.22)!important}.premium-user-form .btn-bg-gradient-x-red-pink{background:linear-gradient(135deg,#fb7185,#e11d48)!important}.premium-user-form .btn-bg-gradient-x-blue-green{background:linear-gradient(135deg,#38bdf8,#10b981)!important}.premium-user-form #modal-result{margin:8px 0}.premium-user-form .form-group.text-right{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin:4px 0 0!important;padding:0!important;background:transparent!important;border:0!important;box-shadow:none!important}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.admin-users-shell{padding:0}.users-hero{border-radius:24px;padding:18px}.users-hero-inner{display:block}.users-hero h1{font-size:30px}.hero-action{margin-top:16px;width:100%;justify-content:center}.users-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:128px;border-radius:22px}.users-filter{grid-template-columns:1fr;padding:14px 14px 0}.board-head{display:block}.status-tabs{margin-top:13px}.users-table-wrap{padding:14px 14px 0}.users-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}}
@media(max-width:520px){.users-stats{grid-template-columns:1fr}.users-hero h1{font-size:28px}.board-title b{font-size:21px}.status-tabs a{flex:1;justify-content:center}.page-links a,.page-links span{min-width:34px;height:34px;border-radius:12px}}
</style>

<div class="users-bg-grid"></div>
<aside class="admin-side-panel" aria-label="Admin sidebar">
    <div class="side-brand">
        <div class="side-logo">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 4.5-3.1 7-8 8-4.9-1-8-3.5-8-8V7l8-4z"/></svg>
        </div>
        <div>
            <b>Admin Core</b>
            <span><?= htmlspecialchars(base_title()); ?></span>
        </div>
    </div>
    <nav class="side-menu">
        <?php foreach ($nav_items as [$label, $href, $type, $icon_svg]): ?>
            <a href="<?= $href; ?>" class="side-link <?= $page_type === $type ? 'active' : ''; ?>">
                <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><?= $icon_svg; ?></svg>
                <?= htmlspecialchars($label); ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

<main class="admin-users-shell">
    <section class="users-hero">
        <div class="users-hero-inner">
            <div>
                <span class="users-kicker"><i></i> User Control</span>
                <h1>Kelola Pengguna</h1>
                <div class="hero-meta">
                    <span><?= number_format($admin_total_records, 0, ',', '.'); ?> data tampil</span>
                    <span><?= number_format($active_users_admin, 0, ',', '.'); ?> aktif</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
            <a href="javascript:;" onclick="modal_open('add', 'md', '<?= admin_url('user/?action=add'); ?>');" class="hero-action">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah Pengguna
            </a>
        </div>
    </section>

    <section class="users-stats" aria-label="Ringkasan pengguna">
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path stroke-linecap="round" d="M21 21v-2a4 4 0 00-3-3.87"/></svg></div>
            <span>Total Pengguna</span>
            <strong><?= number_format($total_users_admin, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/><circle cx="12" cy="12" r="9"/></svg></div>
            <span>Akun Aktif</span>
            <strong><?= number_format($active_users_admin, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l3 6 6 .9-4.5 4.3 1.1 6.1L12 17.4l-5.6 2.9 1.1-6.1L3 9.9 9 9l3-6z"/></svg></div>
            <span>Promotor</span>
            <strong><?= number_format($promotor_users_admin, 0, ',', '.'); ?></strong>
        </article>
        <article class="stat-card">
            <div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 15h7M7 10h10"/></svg></div>
            <span>Total Profit</span>
            <strong>Rp <?= number_format($total_profit_admin, 0, ',', '.'); ?></strong>
        </article>
    </section>

    <section class="users-board">
        <div class="board-head">
            <div class="board-title">
                <b>Database Pengguna</b>
                <span>Filter, saldo, level, status</span>
            </div>
            <div class="status-tabs">
                <a href="<?= admin_url('user/'); ?>" class="<?= empty($q_status) ? 'active' : ''; ?>">Semua</a>
                <a href="<?= admin_url('user/?status=active'); ?>" class="<?= ($q_status == 'active') ? 'active' : ''; ?>">Aktif</a>
                <a href="<?= admin_url('user/?status=inactive'); ?>" class="<?= ($q_status == 'inactive') ? 'active' : ''; ?>">Nonaktif</a>
                <a href="<?= admin_url('user/?status=unverified'); ?>" class="<?= ($q_status == 'unverified') ? 'active' : ''; ?>">Unverified</a>
            </div>
        </div>

        <div id="body-result"></div>
        <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>

        <form method="get" class="users-filter">
            <?php if (!empty($q_status)) { ?>
                <input type="hidden" name="status" id="q_status" value="<?= htmlspecialchars($q_status); ?>">
            <?php } ?>
            <label class="filter-field" aria-label="Jumlah baris">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                <select name="row" id="table-row">
                    <option value="10"  <?= ($admin_records_per_page == 10)  ? 'selected' : ''; ?>>10 baris</option>
                    <option value="25"  <?= ($admin_records_per_page == 25)  ? 'selected' : ''; ?>>25 baris</option>
                    <option value="50"  <?= ($admin_records_per_page == 50)  ? 'selected' : ''; ?>>50 baris</option>
                    <option value="100" <?= ($admin_records_per_page == 100) ? 'selected' : ''; ?>>100 baris</option>
                </select>
            </label>
            <label class="filter-field" aria-label="Tanggal awal">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="start_date" id="table-start-date" value="<?= htmlspecialchars($q_start_date); ?>">
            </label>
            <label class="filter-field" aria-label="Tanggal akhir">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="3"/><path stroke-linecap="round" d="M8 3v4M16 3v4M4 10h16"/></svg>
                <input type="date" name="end_date" id="table-end-date" value="<?= htmlspecialchars($q_end_date); ?>">
            </label>
            <label class="filter-field" aria-label="Pencarian">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="table-search" value="<?= htmlspecialchars($q_search); ?>" placeholder="Cari ID, username, nomor...">
            </label>
            <button class="filter-submit" type="submit" aria-label="Terapkan filter">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16M7 12h10M10 19h4"/></svg>
            </button>
        </form>

        <?php if ($admin_users_result && mysqli_num_rows($admin_users_result) > 0): ?>
            <div class="users-table-wrap">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Akun</th>
                            <th>IP</th>
                            <th>Referral</th>
                            <th>Saldo</th>
                            <th>Level</th>
                            <th>Status</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($user = mysqli_fetch_assoc($admin_users_result)):
                        $total_uplink_admin = $model->db_query($db, "COUNT(*) AS total", "users", "uplink = '" . $user['id'] . "'")['rows']['total'] ?? 0;
                        $uplink_id_admin    = $user['uplink'];
                        $uplinkData_admin   = !empty($uplink_id_admin) ? $model->db_query($db, "*", "users", "id = '$uplink_id_admin'")['rows'] : [];
                        $wd_uplink_admin    = !empty($uplink_id_admin)
                            ? ($model->db_query($db, "SUM(amount) AS total", "withdraws", "user_id = '$uplink_id_admin' AND status = 'Success'")['rows']['total'] ?? 0)
                            : 0;

                        $status_text_admin = match($user['status']) { 'Active' => 'Aktif', 'Inactive' => 'Nonaktif', default => 'Unverified' };
                        $status_class_admin = match($user['status']) { 'Active' => 'status-active', 'Inactive' => 'status-inactive', default => 'status-unverified' };

                        $ul_val_admin = $user['uplink_level'] ?? 'biasa';
                        if ($ul_val_admin === 'promotor') {
                            $ul_text_admin = 'Promotor';
                            $ul_class_admin = 'level-promotor';
                        } elseif ($ul_val_admin === 'demo') {
                            $ul_text_admin = 'Demo';
                            $ul_class_admin = 'level-demo';
                        } else {
                            $ul_text_admin = 'Biasa';
                            $ul_class_admin = 'level-biasa';
                        }
                    ?>
                        <tr>
                            <td><span class="user-id-pill">#<?= htmlspecialchars($user['id']); ?></span></td>
                            <td>
                                <div class="user-main">
                                    <div class="user-avatar">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                                    </div>
                                    <div>
                                        <b><?= !empty($user['username']) ? htmlspecialchars($user['username']) : 'Tanpa username'; ?></b>
                                        <small><?= htmlspecialchars($user['phone']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($user['ip_address'] ?? '-'); ?></td>
                            <td>
                                <div class="uplink-mini">
                                    <?php if (!empty($uplinkData_admin)): ?>
                                        <strong><?= htmlspecialchars($uplinkData_admin['username'] ?? $uplinkData_admin['phone'] ?? '-'); ?></strong>
                                        <small>ID <?= htmlspecialchars($uplinkData_admin['id'] ?? '-'); ?> | WD Rp <?= number_format($wd_uplink_admin, 0, ',', '.'); ?></small>
                                    <?php else: ?>
                                        <strong>Tanpa referral</strong>
                                        <small><?= number_format($total_uplink_admin, 0, ',', '.'); ?> downline</small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="money-stack">
                                    <b>Topup Rp <?= number_format((float)$user['saldo'], 0, ',', '.'); ?></b>
                                    <span class="point">Point Rp <?= number_format((float)$user['point'], 0, ',', '.'); ?></span>
                                    <span class="profit">Profit Rp <?= number_format((float)$user['profit'], 0, ',', '.'); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn level-btn <?= $ul_class_admin; ?> dropdown-toggle" data-toggle="dropdown"><?= $ul_text_admin; ?></button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=biasa'); ?>');">Biasa</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=demo'); ?>');">Demo</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=promotor'); ?>');">Promotor</a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn status-btn <?= $status_class_admin; ?> dropdown-toggle" data-toggle="dropdown"><?= $status_text_admin; ?></button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Active'); ?>');">Aktif</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Inactive'); ?>');">Nonaktif</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Unverified'); ?>');">Unverified</a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="date-mini">
                                    <?= format_date(date: substr($user['created_at'], 0, 10), print_day: true, short_month: true); ?>
                                    <small><?= substr($user['created_at'], 11, 5); ?> WIB</small>
                                </div>
                            </td>
                            <td>
                                <div class="action-row">
                                    <a class="action-btn" title="Detail" href="javascript:;" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $user['id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a class="action-btn action-edit" title="Ubah" href="javascript:void(0);" onclick="modal_open('edit', 'md', '<?= admin_url('user/?action=edit&id=' . $user['id']); ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                    </a>
                                    <a class="action-btn action-login" title="Login User" href="javascript:void(0);" onclick="loginAsUser('<?= $user['id']; ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3"/></svg>
                                    </a>
                                    <a class="action-btn action-delete" title="Hapus" href="javascript:void(0);" onclick="confirmDelete('<?= $user['id']; ?>');">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-users">
                <b>Data kosong</b>
                Tidak ada pengguna pada filter ini.
            </div>
        <?php endif; ?>

        <div class="users-pagination">
            <span class="total-chip">Total data: <?= number_format($admin_total_records, 0, ',', '.'); ?></span>
            <?php if ($admin_total_records > 0): ?>
                <div class="page-links">
                    <?php if ($admin_current_page > 1): ?>
                        <a href="<?= $admin_url_base; ?>?page=1<?= $admin_post_data; ?>">First</a>
                        <a href="<?= $admin_url_base; ?>?page=<?= $admin_current_page - 1; ?><?= $admin_post_data; ?>">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $admin_current_page - 2); $i <= min($admin_total_pages, $admin_current_page + 2); $i++): ?>
                        <?php if ($i == $admin_current_page): ?>
                            <span class="active"><?= $i; ?></span>
                        <?php else: ?>
                            <a href="<?= $admin_url_base; ?>?page=<?= $i; ?><?= $admin_post_data; ?>"><?= $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($admin_current_page < $admin_total_pages): ?>
                        <a href="<?= $admin_url_base; ?>?page=<?= $admin_current_page + 1; ?><?= $admin_post_data; ?>">&raquo;</a>
                        <a href="<?= $admin_url_base; ?>?page=<?= $admin_total_pages; ?><?= $admin_post_data; ?>">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<div class="content-header row">
    <div class="content-header-left col-md-4 col-12 mb-2">
        <h3 class="content-header-title"><?= $page_name; ?></h3>
    </div>
    <div class="content-header-right col-md-8 col-12">
        <div class="breadcrumbs-top float-md-right">
            <div class="breadcrumb-wrapper mr-1">
               
            </div>
        </div>
    </div>
</div>

<div class="content-body">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title float-left"><?= $page_name; ?></h4>
                    <a href="javascript:;" onclick="modal_open('add', 'md', '<?= admin_url('user/?action=add'); ?>');" class="btn btn-glow btn-sm btn-bg-gradient-x-purple-blue float-right">
                        <b><i class="ft-plus mr-1"></i>Tambah</b>
                    </a>
                </div>
                <div class="card-body pt-0">
                    <div id="body-result"></div>
                    <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>

                    <!-- Filter Status -->
                    <div class="btn-group flex-wrap">
                        <a href="<?= admin_url('user/'); ?>" class="btn btn-glow btn-primary <?= empty($q_status) ? 'active' : ''; ?>">Semua</a>
                        <a href="<?= admin_url('user/?status=active'); ?>" class="btn btn-glow btn-primary <?= ($q_status == 'active') ? 'active' : ''; ?>">Aktif</a>
                        <a href="<?= admin_url('user/?status=inactive'); ?>" class="btn btn-glow btn-primary <?= ($q_status == 'inactive') ? 'active' : ''; ?>">Nonaktif</a>
                        <a href="<?= admin_url('user/?status=unverified'); ?>" class="btn btn-glow btn-primary <?= ($q_status == 'unverified') ? 'active' : ''; ?>">Unverified</a>
                    </div>

                    <!-- Form Filter -->
                    <form method="get" class="row mt-2">
                        <?php if (!empty($q_status)) { ?>
                            <input type="hidden" name="status" id="q_status" value="<?= $q_status; ?>">
                        <?php } ?>
                        <div class="col-md-3">
                            <div class="input-group mb-2">
                                <div class="input-group-prepend"><span class="input-group-text">Tampilkan</span></div>
                                <select class="form-control" name="row" id="table-row">
                                    <option value="10"  <?= ($q_row == '10')  ? 'selected' : ''; ?>>10</option>
                                    <option value="25"  <?= ($q_row == '25')  ? 'selected' : ''; ?>>25</option>
                                    <option value="50"  <?= ($q_row == '50')  ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?= ($q_row == '100') ? 'selected' : ''; ?>>100</option>
                                </select>
                                <div class="input-group-append"><span class="input-group-text">baris.</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group mb-2">
                                <input type="date" class="form-control" name="start_date" id="table-start-date" value="<?= $q_start_date; ?>">
                                <div class="input-group-prepend"><span class="input-group-text">sampai</span></div>
                                <input type="date" class="form-control" name="end_date" id="table-end-date" value="<?= $q_end_date; ?>">
                                <div class="input-group-append">
                                    <button class="btn btn-glow btn-bg-gradient-x-purple-blue" type="submit"><i class="ft-filter"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group mb-2">
                                <!-- ── [USERNAME] placeholder diperbarui ── -->
                                <input type="text" class="form-control" name="search" id="table-search"
                                       value="<?= $q_search; ?>"
                                       placeholder="Cari username / nomor / ID...">
                                <div class="input-group-append">
                                    <button class="btn btn-glow btn-bg-gradient-x-purple-blue" type="submit"><i class="ft-search"></i></button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Tabel -->
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="text-uppercase">
                                    <th>ID</th>
                                    <th>Username</th><!-- ── [USERNAME] kolom baru ── -->
                                    <th>Pengguna (Telepon)</th>
                                    <th>IP</th>
                                    <th>Reff Dari</th>
                                    <th>Total Uplink</th>
                                    <th>Saldo Topup</th>
                                    <th>Saldo Point</th>
                                    <th>Saldo Profit</th>
                                    <th>Uplink Level</th>
                                    <th>Status</th>
                                    <th>Tgl. Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $records_per_page = (in_array($q_row, ['10','25','50','100'])) ? (int)$q_row : 10;

                                $query_list = "SELECT * FROM users WHERE id <> ''";

                                if (!empty($q_status) && in_array($q_status, ['active','inactive','unverified'])) {
                                    $query_list .= " AND status = '" . ucfirst($q_status) . "'";
                                }
                                if (!empty($q_start_date) && !empty($q_end_date)) {
                                    $query_list .= " AND DATE(created_at) BETWEEN '$q_start_date' AND '$q_end_date'";
                                } elseif (!empty($q_start_date)) {
                                    $query_list .= " AND DATE(created_at) = '$q_start_date'";
                                } elseif (!empty($q_end_date)) {
                                    $query_list .= " AND DATE(created_at) = '$q_end_date'";
                                }
                                if (!empty($q_search)) {
                                    $esc = mysqli_real_escape_string($db, $q_search);
                                    // ── [USERNAME] tambahkan username ke pencarian ──
                                    $query_list .= " AND (phone LIKE '%$esc%' OR id LIKE '%$esc%' OR uplink LIKE '%$esc%' OR username LIKE '%$esc%')";
                                }
                                $query_list .= " ORDER BY id DESC";

                                $start_pos = isset($_GET['page']) ? ((int)$_GET['page'] - 1) * $records_per_page : 0;
                                $paged     = mysqli_query($db, $query_list . " LIMIT $start_pos, $records_per_page");

                                if (mysqli_num_rows($paged) == 0) {
                                    echo '<tr><td colspan="13" class="text-center">Data belum tersedia.</td></tr>';
                                }

                                while ($user = mysqli_fetch_assoc($paged)):
                                    $total_uplink = $model->db_query($db, "COUNT(*) AS total", "users", "uplink = '" . $user['id'] . "'")['rows']['total'];
                                    $uplink_id    = $user['uplink'];
                                    $uplinkData   = !empty($uplink_id) ? $model->db_query($db, "*", "users", "id = '$uplink_id'")['rows'] : [];
                                    $wd_uplink    = !empty($uplink_id)
                                        ? ($model->db_query($db, "SUM(amount) AS total", "withdraws", "user_id = '$uplink_id' AND status = 'Success'")['rows']['total'] ?? 0)
                                        : 0;

                                    $color  = match($user['status']) { 'Active' => 'blue-green', 'Inactive' => 'red-pink', default => 'blue-cyan' };
                                    $status = match($user['status']) { 'Active' => 'Aktif', 'Inactive' => 'Nonaktif', default => 'Unverified' };

                                   $ul_val   = $user['uplink_level'] ?? 'biasa';

                                    if ($ul_val === 'promotor') {
                                        $ul_color = 'orange-yellow';
                                        $ul_text  = 'Promotor';
                                    } elseif ($ul_val === 'demo') {
                                        $ul_color = 'gray';       // warna bisa kamu sesuaikan
                                        $ul_text  = 'Demo';
                                    } else {
                                        $ul_color = 'blue-cyan';
                                        $ul_text  = 'Biasa';
                                    }
                                ?>
                                    <tr>
                                        <td><?= $user['id']; ?></td>

                                        <!-- ── [USERNAME] kolom baru di tbody ── -->
                                        <td>
                                            <?php if (!empty($user['username'])): ?>
                                                <span class="badge badge-secondary">
                                                    <?= htmlspecialchars($user['username']); ?>
                                                </span>
                                            <?php else: ?>
                                                <small class="text-muted">—</small>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-nowrap">
                                            <a href="javascript:;" onclick="modal_open('detail', 'md', '<?= admin_url('user/detail?id=' . $user['id']); ?>');" class="btn btn-glow btn-sm btn-bg-gradient-x-purple-red">
                                                <?= htmlspecialchars($user['phone']); ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($user['ip_address'] ?? '-'); ?></td>
                                        <td>
                                            <?php if (!empty($uplinkData)): ?>
                                                <small class="text-muted">ID: <?= $uplinkData['id'] ?? '-'; ?></small><br>
                                                <!-- ── [USERNAME] tampilkan username uplink jika ada ── -->
                                                <?php if (!empty($uplinkData['username'])): ?>
                                                    <small class="font-weight-bold"><?= htmlspecialchars($uplinkData['username']); ?></small><br>
                                                <?php endif; ?>
                                                <small><?= htmlspecialchars($uplinkData['phone'] ?? '-'); ?></small><br>
                                                <small class="text-success">WD: Rp <?= number_format($wd_uplink, 0, ',', '.'); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">— Tidak ada —</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge badge-info"><?= number_format($total_uplink, 0, ',', '.'); ?> user</span></td>
                                        <td>Rp <?= number_format($user['saldo'],   0, ',', '.'); ?></td>
                                        <td>Rp <?= number_format($user['point'],   0, ',', '.'); ?></td>
                                        <td>Rp <?= number_format($user['profit'],  0, ',', '.'); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-glow btn-sm btn-bg-gradient-x-<?= $ul_color; ?> dropdown-toggle" data-toggle="dropdown"><?= $ul_text; ?></button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=biasa'); ?>');">Biasa</a>
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=demo'); ?>');">Demo</a>
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=uplink_level&id=' . $user['id'] . '&uplink_level=promotor'); ?>');">Promotor</a>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-glow btn-sm btn-bg-gradient-x-<?= $color; ?> dropdown-toggle" data-toggle="dropdown"><?= $status; ?></button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Active'); ?>');">Aktif</a>
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Inactive'); ?>');">Nonaktif</a>
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="get_data('<?= admin_url('user/?action=status&id=' . $user['id'] . '&status=Unverified'); ?>');">Unverified</a>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= format_date(date: substr($user['created_at'], 0, 10), print_day: true, short_month: true) . ' ' . substr($user['created_at'], 11, 5); ?></td>
                                        <td class="text-nowrap">
                                            <a href="javascript:void(0);" onclick="modal_open('edit', 'md', '<?= admin_url('user/?action=edit&id=' . $user['id']); ?>');" class="btn btn-glow btn-sm btn-bg-gradient-x-orange-yellow"><b><i class="ft-edit mr-1"></i>Ubah</b></a>
                                            <a href="javascript:void(0);" onclick="loginAsUser('<?= $user['id']; ?>');" class="btn btn-glow btn-sm btn-bg-gradient-x-blue-cyan"><b><i class="ft-log-in mr-1"></i>Login</b></a>
                                            <a href="javascript:void(0);" onclick="confirmDelete('<?= $user['id']; ?>');" class="btn btn-glow btn-sm btn-bg-gradient-x-red-pink"><b><i class="ft-trash mr-1"></i>Hapus</b></a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                <div class="card-footer">
                    <div class="row justify-content-center">
                        <div class="col-md-12">
                            <nav aria-label="Page navigation">
                                <ul class="pagination pagination-md justify-content-center">
                                    <?php
                                    $count_result  = mysqli_query($db, $query_list);
                                    $total_records = mysqli_num_rows($count_result);
                                    $url           = admin_url('user');

                                    if ($total_records > 0) {
                                        $post_data = '';
                                        if (!empty($q_status))     $post_data .= "&status=$q_status";
                                        if (!empty($q_row))        $post_data .= "&row=$q_row";
                                        if (!empty($q_start_date)) $post_data .= "&start_date=$q_start_date";
                                        if (!empty($q_end_date))   $post_data .= "&end_date=$q_end_date";
                                        if (!empty($q_search))     $post_data .= "&search=$q_search";

                                        $total_pages  = ceil($total_records / $records_per_page);
                                        $current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

                                        if ($current_page > 1) {
                                            $prev = $current_page - 1;
                                            echo '<li class="page-item pull-up shadow"><a class="page-link" href="' . $url . '?page=1' . $post_data . '">&lsaquo; First</a></li>';
                                            echo '<li class="page-item pull-up shadow"><a class="page-link" href="' . $url . '?page=' . $prev . $post_data . '">&laquo;</a></li>';
                                        }
                                        $range = 2;
                                        for ($i = max(1, $current_page - $range); $i <= min($total_pages, $current_page + $range); $i++) {
                                            $active = ($i == $current_page) ? ' active' : '';
                                            echo '<li class="page-item pull-up shadow' . $active . '"><a class="page-link" href="' . $url . '?page=' . $i . $post_data . '">' . $i . '</a></li>';
                                        }
                                        if ($current_page < $total_pages) {
                                            $next = $current_page + 1;
                                            echo '<li class="page-item pull-up shadow"><a class="page-link" href="' . $url . '?page=' . $next . $post_data . '">&raquo;</a></li>';
                                            echo '<li class="page-item pull-up shadow"><a class="page-link" href="' . $url . '?page=' . $total_pages . $post_data . '">Last &rsaquo;</a></li>';
                                        }
                                    }
                                    ?>
                                </ul>
                            </nav>
                        </div>
                        <span class="btn btn-glow btn-bg-gradient-x-blue-green btn-sm justify-content-center pull-up">
                            Total data: <b><?= number_format($total_records ?? 0, 0, ',', '.'); ?></b>
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    function loginAsUser(userId) {
        if (confirm('Anda akan login sebagai user ini. Lanjutkan?')) {
            $.ajax({
                url: '<?= admin_url('user/?action=admin_login'); ?>',
                type: 'POST',
                dataType: 'json',
                data: { user_id: userId, ajax_action: 'admin_login' },
                success: function(r) {
                    if (r.success) { alert('Login berhasil. Mengalihkan...'); window.location.href = '<?= base_url(); ?>'; }
                    else alert('Gagal: ' + (r.message || 'Terjadi kesalahan'));
                },
                error: function() { alert('Error: Gagal menghubungi server'); }
            });
        }
    }

    function confirmDelete(userId) {
        if (confirm('Apakah Anda yakin ingin menghapus user ini?')) {
            $.ajax({
                url: '<?= admin_url('user/?action=delete'); ?>',
                type: 'POST',
                dataType: 'json',
                data: { id: userId, ajax_action: 'delete_user' },
                success: function(r) {
                    if (r.success) { alert('User berhasil dihapus'); location.reload(); }
                    else alert('Gagal: ' + (r.message || 'Terjadi kesalahan'));
                },
                error: function() { alert('Error: Gagal menghubungi server'); }
            });
        }
    }

    $(function() {
        $('#table-row').on('change', function() {
            var row  = $(this).val(), search = $('#table-search').val(),
                sd   = $('#table-start-date').val(), ed = $('#table-end-date').val(),
                stat = $('#q_status').val() || '';
            var url  = '<?= admin_url('user/'); ?>?row=' + row + '&start_date=' + sd + '&end_date=' + ed + '&search=' + search;
            if (stat) url += '&status=' + stat;
            window.location = url;
        });
    });

    $(window).keypress(function(e) {
        if (e.which == 13 && !$(e.target).is('textarea')) e.preventDefault();
    });

    $('form').submit(function() { $(':submit').attr('disabled', true); });
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
