<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';
$page_type = 'web_settings';
$page_name = 'Pengaturan WEB';

function ensure_withdraw_message_columns(mysqli $db): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    $col = mysqli_query($db, "SHOW COLUMNS FROM settings LIKE 'pesan_wd_2'");
    if ($col && mysqli_num_rows($col) === 0) {
        mysqli_query($db, "ALTER TABLE settings ADD COLUMN pesan_wd_2 TEXT NULL AFTER pesan_wd");
    }

    $col_status = mysqli_query($db, "SHOW COLUMNS FROM settings LIKE 'pesan_wd_status'");
    if ($col_status && mysqli_num_rows($col_status) === 0) {
        mysqli_query($db, "ALTER TABLE settings ADD COLUMN pesan_wd_status ENUM('on','off') NOT NULL DEFAULT 'on' AFTER pesan_wd");
    }

    $col_status_2 = mysqli_query($db, "SHOW COLUMNS FROM settings LIKE 'pesan_wd_2_status'");
    if ($col_status_2 && mysqli_num_rows($col_status_2) === 0) {
        mysqli_query($db, "ALTER TABLE settings ADD COLUMN pesan_wd_2_status ENUM('on','off') NOT NULL DEFAULT 'on' AFTER pesan_wd_2");
    }
}

ensure_withdraw_message_columns($db);

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) and strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    if (!$csrf_token) {
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }

    if (isset($_POST['referral_bonus'])) {
        if (in_array($_POST['referral_bonus'], ['on', 'off'])) {
            $model->db_update($db, "settings", ['referral_bonus' => $_POST['referral_bonus']], "id = '1'");
            $result_msg = ['response' => 'success', 'msg' => 'Referral Bonus berhasil disimpan.'];
        } else { $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.']; }
    }

    if (isset($_POST['referral_lvl2_status'])) {
        if (in_array($_POST['referral_lvl2_status'], ['on', 'off'])) {
            $model->db_update($db, "settings", ['referral_lvl2_status' => $_POST['referral_lvl2_status']], "id = '1'");
            $result_msg = ['response' => 'success', 'msg' => 'Referral Level 2 berhasil diubah.'];
        } else { $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.']; }
    }

    if (isset($_POST['referral_lvl3_status'])) {
        if (in_array($_POST['referral_lvl3_status'], ['on', 'off'])) {
            $model->db_update($db, "settings", ['referral_lvl3_status' => $_POST['referral_lvl3_status']], "id = '1'");
            $result_msg = ['response' => 'success', 'msg' => 'Referral Level 3 berhasil diubah.'];
        } else { $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.']; }
    }

    if (isset($_POST['withdraw_status'])) {
        if (in_array($_POST['withdraw_status'], ['on', 'off'])) {
            $model->db_update($db, "settings", ['withdraw_status' => $_POST['withdraw_status']], "id = '1'");
            $result_msg = ['response' => 'success', 'msg' => 'Pengaturan Withdraw berhasil disimpan.'];
        } else { $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.']; }
    }



    if (isset($_POST['title'])) {
        $input_post = [
            'title'                => protect(trim($_POST['title'])),
            'meta_description'     => protect(trim($_POST['meta_description'])),
            'meta_keyword'         => protect(trim($_POST['meta_keyword'])),
            'link_telegram'        => protect(trim($_POST['link_telegram'])),
            'telegram_admin'        => protect(trim($_POST['telegram_admin'])),
            'mt_web'               => (int) protect(trim($_POST['mt_web'])),
            'min_claim_invest'     => (int) protect(trim($_POST['min_claim_invest'] ?? 200000)),
            'commission_biasa'     => protect(trim($_POST['commission_biasa'])),
            'commission_promotor'  => protect(trim($_POST['commission_promotor'])),
            'commission_lvl_2'     => protect(trim($_POST['commission_lvl_2'])),
            'commission_lvl_3'     => protect(trim($_POST['commission_lvl_3'])),
            'bonus_checkin'        => (int) protect(trim($_POST['bonus_checkin'])),
            'api_key'     => protect(trim($_POST['api_key'])),
            'secret_key'  => protect(trim($_POST['secret_key'])),
            'min_wd'               => (int) protect(trim($_POST['min_wd'])),
            'min_depo'             => (int) protect(trim($_POST['min_depo'])),
            'withdraw_fee'         => (int) protect(trim($_POST['withdraw_fee'])),
            'withdraw_fee_percent' => (int) protect(trim($_POST['withdraw_fee_percent'])),
            'pesan_wd'         => protect(trim($_POST['pesan_wd'])),
            'pesan_wd_status'  => in_array($_POST['pesan_wd_status'] ?? 'off', ['on', 'off']) ? $_POST['pesan_wd_status'] : 'off',
            'pesan_wd_2'       => protect(trim($_POST['pesan_wd_2'] ?? '')),
            'pesan_wd_2_status'=> in_array($_POST['pesan_wd_2_status'] ?? 'off', ['on', 'off']) ? $_POST['pesan_wd_2_status'] : 'off',
        ];

        if (check_empty([$input_post['title'], $input_post['commission_biasa'], $input_post['commission_promotor']])) {
            $result_msg = ['response' => 'error', 'msg' => 'Mohon isi semua input wajib.'];
        } else {
            if (!empty($_FILES['web_logo']['name'])) {
                $allow_ext = ['png', 'jpg', 'jpeg', 'ico'];
                $ext = pathinfo($_FILES['web_logo']['name'], PATHINFO_EXTENSION);
                if (!in_array(strtolower($ext), $allow_ext)) { $result_msg = ['response' => 'error', 'msg' => 'Format gambar harus PNG, JPG, atau ICO.']; goto end_process; }
                if ($_FILES['web_logo']['size'] > 20097152) { $result_msg = ['response' => 'error', 'msg' => 'Ukuran gambar maksimal 2MB.']; goto end_process; }
                $new_name = 'logo_' . time() . '.' . $ext;
                $upload_dir = '../../assets/images/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                if (move_uploaded_file($_FILES['web_logo']['tmp_name'], $upload_dir . $new_name)) {
                    $input_post['web_logo'] = $new_name;
                } else { $result_msg = ['response' => 'error', 'msg' => 'Gagal mengupload gambar.']; goto end_process; }
            }
            $model->db_update($db, "settings", $input_post, "id = '1'");
            
            // PROFILE BANNER UPLOAD LOGIC
            $pb_url = protect($_POST['profile_banner_url'] ?? '');
            $upload_exts = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
            if (isset($_FILES['profile_banner_file']) && $_FILES['profile_banner_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['profile_banner_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $upload_exts)) {
                    $filename = 'prof_ban_'.time().'_'.mt_rand(10,99).'.'.$ext;
                    $upload_dir = '../../assets/uploads/';
                    if (!is_dir($upload_dir)) @mkdir($upload_dir, 0777, true);
                    if (move_uploaded_file($_FILES['profile_banner_file']['tmp_name'], $upload_dir . $filename)) {
                        $pb_url = base_url('assets/uploads/' . $filename);
                    }
                }
            }
            if ($pb_url !== '') {
                // Ensure record exists
                $db->query("INSERT INTO app_images (image_key, image_url, description) VALUES ('profile_banner', '{$db->real_escape_string($pb_url)}', 'Banner Halaman Profil') ON DUPLICATE KEY UPDATE image_url='{$db->real_escape_string($pb_url)}'");
            }
            
            $result_msg = ['response' => 'success', 'msg' => 'Pengaturan berhasil disimpan.'];
        }
    }

    end_process:
    if (isset($result_msg)) { ?>
        <script type="text/javascript">
            Swal.fire({
                icon: "<?= $result_msg['response']; ?>",
                title: "<?= ($result_msg['response'] == 'success') ? 'Yeay!' : 'Ups!'; ?>",
                html: "<?= $result_msg['msg']; ?>",
                customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm' },
                buttonsStyling: false, allowOutsideClick: false, allowEscapeKey: false
            }).then((result) => {
                if (result.isConfirmed && "<?= $result_msg['response']; ?>" == "success") {
                    window.location.reload();
                }
            });
        </script>
<?php } exit(); }

require __DIR__ . '/../../app/views/layouts/header_admin.php';
$sett = $model->db_query($db, "*", "settings")['rows'];

$app_images = [];
$imgQ = $db->query("SELECT * FROM app_images");
if($imgQ) { while($r = $imgQ->fetch_assoc()) $app_images[$r['image_key']] = $r['image_url']; }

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
    :root {
        --web-ink: #111827;
        --web-muted: #667085;
        --web-soft: #eef2ff;
        --web-line: rgba(17, 24, 39, .09);
        --web-glow: 0 22px 70px rgba(16, 24, 40, .14);
        --web-blue: #2563eb;
        --web-mint: #12b981;
        --web-rose: #f43f5e;
        --web-amber: #f59e0b;
    }

    .web-premium {
        position: relative;
        margin: -1.2rem -1.2rem 0;
        padding: 24px;
        color: var(--web-ink);
        background:
            radial-gradient(circle at top left, rgba(37, 99, 235, .22), transparent 31%),
            radial-gradient(circle at 88% 10%, rgba(18, 185, 129, .18), transparent 28%),
            linear-gradient(135deg, #f8fbff 0%, #eef4ff 44%, #f9fafb 100%);
        min-height: calc(100vh - 86px);
    }

    .web-premium:before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image:
            linear-gradient(rgba(17, 24, 39, .045) 1px, transparent 1px),
            linear-gradient(90deg, rgba(17, 24, 39, .045) 1px, transparent 1px);
        background-size: 34px 34px;
        mask-image: linear-gradient(to bottom, rgba(0,0,0,.9), transparent 72%);
    }

    .web-premium > * {
        position: relative;
        z-index: 1;
    }

    .web-hero {
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, .65);
        border-radius: 8px;
        padding: 26px;
        color: #fff;
        background:
            linear-gradient(120deg, rgba(4, 7, 20, .95), rgba(15, 23, 42, .84)),
            linear-gradient(135deg, #111827, #2563eb 58%, #12b981);
        box-shadow: var(--web-glow);
    }

    .web-hero h1 {
        margin: 0;
        color: #fff;
        font-size: 34px;
        line-height: 1.05;
        font-weight: 800;
        letter-spacing: 0;
    }

    .web-hero p {
        max-width: 760px;
        margin: 10px 0 0;
        color: rgba(255,255,255,.72);
        font-size: 14px;
    }

    .web-hero .breadcrumb {
        display: inline-flex;
        padding: 8px 10px;
        margin: 0 0 18px;
        border-radius: 8px;
        background: rgba(255,255,255,.08);
    }

    .web-hero .breadcrumb-item,
    .web-hero .breadcrumb-item a,
    .web-hero .breadcrumb-item.active {
        color: rgba(255,255,255,.78);
    }

    .web-status-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-top: 20px;
    }

    .web-stat {
        border: 1px solid rgba(255,255,255,.16);
        border-radius: 8px;
        padding: 14px;
        background: rgba(255,255,255,.08);
        backdrop-filter: blur(12px);
    }

    .web-stat span {
        display: block;
        color: rgba(255,255,255,.62);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .web-stat strong {
        display: block;
        margin-top: 4px;
        color: #fff;
        font-size: 18px;
    }

    .web-shell {
        margin-top: 18px;
        border: 1px solid rgba(255,255,255,.78);
        border-radius: 8px;
        padding: 18px;
        background: rgba(255,255,255,.76);
        box-shadow: 0 18px 60px rgba(15, 23, 42, .11);
        backdrop-filter: blur(18px);
    }

    .web-premium h5 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 28px 0 14px !important;
        color: #111827;
        font-size: 13px;
        font-weight: 900;
        letter-spacing: 0;
        text-transform: uppercase;
    }

    .web-premium h5:before {
        content: "";
        width: 10px;
        height: 10px;
        border-radius: 99px;
        background: linear-gradient(135deg, var(--web-blue), var(--web-mint));
        box-shadow: 0 0 0 6px rgba(37, 99, 235, .1);
    }

    .web-premium hr {
        display: none;
    }

    .web-premium .card {
        overflow: hidden;
        border: 1px solid var(--web-line) !important;
        border-radius: 8px;
        background: rgba(255,255,255,.88);
        box-shadow: 0 14px 38px rgba(15, 23, 42, .07);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }

    .web-premium .card:hover {
        transform: translateY(-2px);
        border-color: rgba(37, 99, 235, .22) !important;
        box-shadow: 0 18px 48px rgba(15, 23, 42, .11);
    }

    .web-premium .card-header {
        border-bottom: 1px solid var(--web-line);
        background: linear-gradient(135deg, rgba(248,250,252,.95), rgba(238,242,255,.95)) !important;
    }

    .web-premium label,
    .web-premium .font-weight-bold,
    .web-premium strong {
        color: #111827;
    }

    .web-premium .web-stat span {
        color: rgba(255,255,255,.62) !important;
    }

    .web-premium .web-stat strong {
        color: #fff;
    }

    .web-premium .text-muted,
    .web-premium small {
        color: var(--web-muted) !important;
    }

    .web-premium .form-control {
        min-height: 42px;
        border: 1px solid rgba(17, 24, 39, .12);
        border-radius: 8px;
        background: rgba(255,255,255,.9);
        color: #111827;
        box-shadow: none;
    }

    .web-premium textarea.form-control {
        min-height: 112px;
    }

    .web-premium .form-control:focus {
        border-color: rgba(37, 99, 235, .72);
        box-shadow: 0 0 0 4px rgba(37, 99, 235, .12);
    }

    .web-premium .input-group-text {
        border-color: rgba(17, 24, 39, .12);
        border-radius: 8px;
        background: #f8fafc;
        color: #344054;
        font-weight: 800;
    }

    .web-premium .alert {
        border-radius: 8px;
        border: 1px solid rgba(37, 99, 235, .16);
        background: linear-gradient(135deg, rgba(239,246,255,.95), rgba(236,253,245,.92));
        color: #1f2937;
    }

    .web-premium img {
        max-width: 100%;
        object-fit: contain;
        background: #fff;
        box-shadow: inset 0 0 0 1px rgba(17,24,39,.08);
    }

    .web-premium #btn_post {
        min-height: 46px;
        border: 0;
        border-radius: 8px;
        padding: 0 22px;
        background: linear-gradient(135deg, var(--web-blue), #0f172a 54%, var(--web-mint)) !important;
        color: #fff !important;
        font-weight: 900;
        box-shadow: 0 14px 28px rgba(37, 99, 235, .24);
    }

    .web-premium #body-result .progress {
        height: 42px;
        overflow: hidden;
        border-radius: 8px;
        background: rgba(37, 99, 235, .09);
    }

    .swal2-popup.premium-popup {
        border: 1px solid rgba(255,255,255,.72);
        border-radius: 8px;
        padding: 28px;
        background:
            radial-gradient(circle at top left, rgba(37,99,235,.18), transparent 34%),
            linear-gradient(135deg, rgba(255,255,255,.98), rgba(248,250,252,.96));
        box-shadow: 0 28px 90px rgba(15, 23, 42, .28);
    }

    .swal2-popup.premium-popup .swal2-title {
        color: #111827;
        font-size: 24px;
        font-weight: 900;
    }

    .swal2-popup.premium-popup .swal2-html-container {
        color: #475467;
    }

    .premium-confirm,
    .premium-cancel {
        border: 0 !important;
        border-radius: 8px !important;
        padding: 11px 18px !important;
        font-weight: 900 !important;
    }

    .premium-confirm {
        background: linear-gradient(135deg, var(--web-blue), var(--web-mint)) !important;
        color: #fff !important;
    }

    .premium-cancel {
        background: #111827 !important;
        color: #fff !important;
    }

    @media (max-width: 991.98px) {
        .web-premium {
            margin: -1rem -1rem 0;
            padding: 14px;
        }

        .web-hero h1 {
            font-size: 28px;
        }

        .web-status-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .web-status-grid {
            grid-template-columns: 1fr;
        }

        .web-shell {
            padding: 12px;
        }
    }
</style>

<style>
body{background:#05060d!important;color:#fff!important}.content-wrapper-before{display:none!important}.admin-dark-shell{position:relative;min-height:calc(100vh - 120px);color:#fff}.admin-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(56,189,248,.045) 1px,transparent 1px),linear-gradient(rgba(139,92,246,.035) 1px,transparent 1px);background-size:42px 42px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.72) 64%,transparent 100%)}.admin-side-panel{display:none}.admin-main-panel{position:relative;z-index:2}.admin-hero{position:relative;overflow:hidden;padding:22px;border-radius:28px;background:linear-gradient(135deg,#0b1022 0%,#111936 44%,#071b33 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 28px 80px rgba(0,0,0,.38)}.admin-hero::before{content:"";position:absolute;inset:0;background:linear-gradient(120deg,transparent 0 54%,rgba(56,189,248,.12) 54% 67%,transparent 67%),radial-gradient(circle at 86% 10%,rgba(37,99,235,.35),transparent 32%);pointer-events:none}.admin-hero-copy{position:relative;z-index:1;max-width:760px}.admin-kicker{display:inline-flex;align-items:center;gap:8px;height:34px;padding:0 12px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.18);font-size:11px;font-weight:900;text-transform:uppercase}.admin-hero h1{margin:16px 0 0;color:#fff;font-size:34px;line-height:1;font-weight:950;letter-spacing:0}.admin-hero p{max-width:650px;margin:12px 0 0;color:#a8b3cf;font-size:14px;line-height:1.62;font-weight:650}.admin-live{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}.admin-live span{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 12px;border-radius:999px;color:#e5faff;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:11px;font-weight:850}.live-dot{width:7px;height:7px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 5px rgba(34,197,94,.14)}.admin-live .status-mark{width:26px;height:26px;padding:0;display:grid;place-items:center;flex:0 0 26px;border-radius:11px;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);border:1px solid rgba(255,255,255,.18);box-shadow:0 10px 22px rgba(37,99,235,.28),inset 0 1px 0 rgba(255,255,255,.28)}.admin-live .status-mark svg{width:15px;height:15px}.metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.metric-card{position:relative;overflow:hidden;min-height:130px;padding:16px;border-radius:24px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 24px 64px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.09);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.metric-card::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.metric-label{display:block;margin-top:18px;color:#94a3b8;font-size:11px;font-weight:900;text-transform:uppercase}.metric-card strong{display:block;margin-top:7px;color:#fff;font-size:22px;line-height:1;font-weight:950;letter-spacing:0}.metric-card small{display:block;margin-top:12px;color:#a8b3cf;font-size:12px;font-weight:650;line-height:1.45}.admin-panel{margin-top:16px;border-radius:26px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 24px 64px rgba(0,0,0,.24);overflow:hidden}.panel-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;padding:18px 18px 0}.panel-title span{display:block;color:#38bdf8;font-size:11px;font-weight:900;text-transform:uppercase}.panel-title h2{margin:5px 0 0;color:#fff;font-size:24px;line-height:1;font-weight:950}.panel-title p{margin:8px 0 0;color:#94a3b8;font-size:13px;line-height:1.5}.settings-form-wrap{padding:16px 18px 18px}.admin-settings h5{display:flex;align-items:center;gap:10px;margin:26px 0 14px!important;color:#e5faff!important;font-size:12px;font-weight:950;text-transform:uppercase}.admin-settings h5:before{content:"";width:8px;height:8px;border-radius:50%;background:#38bdf8;box-shadow:0 0 0 6px rgba(56,189,248,.12)}.admin-settings hr{display:none}.admin-settings .card{overflow:hidden;border-radius:20px!important;background:rgba(255,255,255,.07)!important;border:1px solid rgba(255,255,255,.11)!important;box-shadow:0 18px 52px rgba(0,0,0,.18),inset 0 1px 0 rgba(255,255,255,.06)!important;color:#fff}.admin-settings .card-header{border-bottom:1px solid rgba(255,255,255,.09)!important;background:rgba(255,255,255,.055)!important;color:#fff}.admin-settings .card-body{color:#fff}.admin-settings label,.admin-settings .font-weight-bold,.admin-settings strong{color:#fff!important}.admin-settings small,.admin-settings .text-muted{color:#94a3b8!important}.admin-settings .form-control{min-height:42px;border-radius:14px;border:1px solid rgba(255,255,255,.12)!important;background:rgba(5,6,13,.58)!important;color:#fff!important;box-shadow:none!important}.admin-settings textarea.form-control{min-height:112px}.admin-settings .form-control:focus{border-color:rgba(56,189,248,.72)!important;box-shadow:0 0 0 4px rgba(56,189,248,.12)!important}.admin-settings .input-group-text{border-color:rgba(255,255,255,.12)!important;border-radius:14px;background:rgba(255,255,255,.08)!important;color:#e0f2fe!important;font-weight:900}.admin-settings .alert{border-radius:18px;border:1px solid rgba(56,189,248,.16)!important;background:rgba(56,189,248,.09)!important;color:#e0f2fe!important}.admin-settings img{max-width:100%;object-fit:contain;background:rgba(255,255,255,.08)!important;border-color:rgba(255,255,255,.14)!important}.admin-settings #btn_post{min-height:46px;border:0;border-radius:16px;padding:0 22px;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#8b5cf6)!important;color:#fff!important;font-weight:950;box-shadow:0 16px 34px rgba(37,99,235,.28)}.swal2-popup.premium-popup{border:1px solid rgba(255,255,255,.14);border-radius:24px;padding:28px;background:linear-gradient(135deg,#0b1022,#111936 55%,#071b33)!important;box-shadow:0 28px 90px rgba(0,0,0,.5);color:#fff}.swal2-popup.premium-popup .swal2-title{color:#fff;font-size:24px;font-weight:950}.swal2-popup.premium-popup .swal2-html-container{color:#a8b3cf}.premium-confirm,.premium-cancel{border:0!important;border-radius:15px!important;padding:11px 18px!important;font-weight:950!important}.premium-confirm{background:linear-gradient(135deg,#38bdf8,#2563eb)!important;color:#fff!important}.premium-cancel{background:rgba(255,255,255,.1)!important;color:#fff!important}@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}@media(max-width:991px){.admin-side-panel{display:none!important}.admin-dark-shell{padding:0}.admin-hero h1{font-size:28px}.metric-grid{grid-template-columns:1fr}.panel-head{display:block}.settings-form-wrap{padding:12px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}.content-header{display:none}}body *{letter-spacing:0!important}
</style>

<div class="admin-bg-grid"></div>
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

<main class="admin-dark-shell admin-settings">
    <section class="admin-main-panel">
        <div class="admin-hero">
            <div class="admin-hero-copy">
                <span class="admin-kicker"><span class="live-dot"></span> Web Settings</span>
                <h1><?= $page_name; ?></h1>
                <p>Kelola identitas website, referral, withdraw, SEO, dan payment gateway dengan layout yang sama seperti dashboard utama.</p>
            </div>
            <div class="admin-live">
                <span><span class="status-mark"><svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5"/></svg></span> Sistem aktif</span>
                <span>Referral <?= (($sett['referral_bonus'] ?? 'off') == 'on') ? 'aktif' : 'nonaktif'; ?></span>
                <span><?= date('d M Y H:i'); ?> WIB</span>
            </div>
        </div>

        <section class="metric-grid" aria-label="Ringkasan pengaturan web">
            <article class="metric-card"><span class="metric-label">Referral Bonus</span><strong><?= (($sett['referral_bonus'] ?? 'off') == 'on') ? 'Aktif' : 'Nonaktif'; ?></strong><small>Status bonus referral member.</small></article>
            <article class="metric-card"><span class="metric-label">Withdraw</span><strong><?= (($sett['withdraw_status'] ?? 'off') == 'on') ? 'Aktif' : 'Nonaktif'; ?></strong><small>Status fitur withdraw user.</small></article>
            <article class="metric-card"><span class="metric-label">Minimal WD</span><strong>Rp <?= number_format((int)($sett['min_wd'] ?? 0),0,',','.'); ?></strong><small>Batas minimal pencairan saldo.</small></article>
            <article class="metric-card"><span class="metric-label">MT Web</span><strong><?= ((int)($sett['mt_web'] ?? 0) === 0) ? 'Normal' : 'Maintenance'; ?></strong><small>Mode operasional website.</small></article>
        </section>

        <section class="admin-panel">
            <div class="panel-head">
                <div class="panel-title">
                    <span>Control Center</span>
                    <h2>Pengaturan Website</h2>
                    <p>Semua konfigurasi inti website berada dalam panel ini.</p>
                </div>
            </div>
            <div class="settings-form-wrap">
    <div id="body-result"></div>
    <?php require __DIR__ . '/../../app/middlewares/flash_message.php'; ?>

    <form method="POST" class="row" id="form" enctype="multipart/form-data">

       <!-- ============================= -->
<!-- SYSTEM TOGGLES -->
<!-- ============================= -->
<div class="col-md-12">
    <hr>
    <h5>Pengaturan Sistem</h5>
</div>

<div class="col-md-12">
    <div class="row">

        <!-- Referral Bonus -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm border h-100">
                <div class="card-body d-flex justify-content-between align-items-center py-2">

                    <div>
                        <div class="font-weight-bold">
                            Referral Bonus
                        </div>
                        <small class="text-muted">
                            Aktifkan bonus referral untuk setiap transaksi member.
                        </small>
                    </div>

                    <input type="checkbox"
                           id="referral_bonus"
                           class="switchery"
                           data-color="info"
                           data-size="small"
                           <?= ($sett['referral_bonus'] == 'on') ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>


        <!-- Referral Level 2 -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm border h-100">
                <div class="card-body d-flex justify-content-between align-items-center py-2">

                    <div>
                        <div class="font-weight-bold">
                            Referral Level 2
                        </div>
                        <small class="text-muted">
                            ON: Komisi ke upline L2 • OFF: hanya Level 1.
                        </small>
                    </div>

                    <input type="checkbox"
                           id="referral_lvl2_status"
                           class="switchery"
                           data-color="warning"
                           data-size="small"
                           <?= (($sett['referral_lvl2_status'] ?? 'off') == 'on') ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>


        <!-- Referral Level 3 -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm border h-100">
                <div class="card-body d-flex justify-content-between align-items-center py-2">

                    <div>
                        <div class="font-weight-bold">
                            Referral Level 3
                        </div>
                        <small class="text-muted">
                            ON: Komisi ke upline L3.<br>
                            <span class="text-warning">Butuh Level 2 aktif.</span>
                        </small>
                    </div>

                    <input type="checkbox"
                           id="referral_lvl3_status"
                           class="switchery"
                           data-color="danger"
                           data-size="small"
                           <?= (($sett['referral_lvl3_status'] ?? 'off') == 'on') ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>


        <!-- Withdraw -->
        <div class="col-md-6 mb-2">
            <div class="card shadow-sm border h-100">
                <div class="card-body d-flex justify-content-between align-items-center py-2">

                    <div>
                        <div class="font-weight-bold">
                            Withdraw System
                        </div>
                        <small class="text-muted">
                            Aktifkan / nonaktifkan fitur withdraw member.
                        </small>
                    </div>

                    <input type="checkbox"
                           id="withdraw_status"
                           class="switchery"
                           data-color="success"
                           data-size="small"
                           <?= ($sett['withdraw_status'] == 'on') ? 'checked' : ''; ?>>
                </div>
            </div>
        </div>

    </div>
</div>

            <!-- ============================= -->
<!-- WITHDRAW SETTINGS -->
<!-- ============================= -->
<div class="col-md-12">
    <hr>
    <h5 class="mb-3">Pengaturan Withdraw</h5>
</div>

<div class="col-md-12">
    <div class="row">

        <!-- PESAN WITHDRAW -->
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm border h-100">
                <div class="card-header bg-light py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>Pesan Withdraw 1</strong>
                        <label class="mb-0 d-flex align-items-center" style="gap:8px;">
                            <span class="text-muted" style="font-size:11px;font-weight:900;">ON</span>
                            <input type="checkbox"
                                   name="pesan_wd_status"
                                   value="on"
                                   <?= (($sett['pesan_wd_status'] ?? 'on') === 'on') ? 'checked' : ''; ?>>
                        </label>
                    </div>
                </div>

                <div class="card-body">
                    <textarea class="form-control"
                              name="pesan_wd"
                              rows="5"
                              placeholder="Pesan informasi pertama yang tampil di halaman withdraw..."><?= $sett['pesan_wd'] ?? ''; ?></textarea>

                    <small class="text-muted mt-2 d-block">
                        Aktifkan jika pesan ini boleh tampil di halaman withdraw.
                    </small>
                </div>
            </div>
        </div>

        <!-- PESAN WITHDRAW 2 -->
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm border h-100">
                <div class="card-header bg-light py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>Pesan Withdraw 2</strong>
                        <label class="mb-0 d-flex align-items-center" style="gap:8px;">
                            <span class="text-muted" style="font-size:11px;font-weight:900;">ON</span>
                            <input type="checkbox"
                                   name="pesan_wd_2_status"
                                   value="on"
                                   <?= (($sett['pesan_wd_2_status'] ?? 'on') === 'on') ? 'checked' : ''; ?>>
                        </label>
                    </div>
                </div>

                <div class="card-body">
                    <textarea class="form-control"
                              name="pesan_wd_2"
                              rows="5"
                              placeholder="Pesan informasi kedua yang tampil secara acak..."><?= $sett['pesan_wd_2'] ?? ''; ?></textarea>

                    <small class="text-muted mt-2 d-block">
                        Jika kedua pesan aktif, sistem akan menampilkan salah satu secara acak.
                    </small>
                </div>
            </div>
        </div>

    </div>
</div>
        <div class="col-md-6 mb-3">
    <div class="card shadow-sm border h-100">
        <div class="card-header bg-light py-2">
            <strong>Logo Website</strong>
        </div>

        <div class="card-body text-center">

            <?php if (!empty($sett['web_logo'])): ?>
                <img src="<?= base_url('assets/images/' . $sett['web_logo']); ?>"
                     style="max-height:70px;border:1px solid #ddd;padding:6px;border-radius:6px;">
            <?php else: ?>
                <div class="text-muted mb-2">Belum ada logo</div>
            <?php endif; ?>

            <input type="file"
                   class="form-control mt-3"
                   name="web_logo"
                   accept="image/*">

            <small class="text-muted d-block mt-2">
                PNG, JPG, ICO - Maks 2MB
            </small>
        </div>
    </div>
</div>

<div class="col-md-6 mb-3">
    <div class="card shadow-sm border h-100">
        <div class="card-header bg-light py-2">
            <strong>Banner Halaman Profil</strong>
        </div>
        <div class="card-body text-center">
            <?php if (!empty($app_images['profile_banner'])): ?>
                <img src="<?= htmlspecialchars($app_images['profile_banner']); ?>"
                     style="max-height:70px;border:1px solid #ddd;padding:6px;border-radius:6px;">
            <?php else: ?>
                <div class="text-muted mb-2">Belum ada banner</div>
            <?php endif; ?>

            <input type="file" class="form-control mt-2" name="profile_banner_file" accept="image/*">
            <input type="url" class="form-control mt-1" name="profile_banner_url" placeholder="Atau pakai URL..." value="<?= htmlspecialchars($app_images['profile_banner'] ?? '') ?>">

            <small class="text-muted d-block mt-2">
                Tampil di bawah top header halaman Profile.
            </small>
        </div>
    </div>
</div>


       <div class="col-md-12">
    <hr>
    <h5 class="mb-3">Informasi Umum</h5>
</div>

<div class="col-md-12">
    <div class="card shadow-sm border">
        <div class="card-body">
            <div class="row">

                <div class="col-md-3">
                    <label class="font-weight-bold">Nama Web</label>
                    <input type="text" class="form-control" name="title"
                           value="<?= $sett['title']; ?>" required>
                </div>

                <div class="col-md-3">
                    <label class="font-weight-bold">Link Telegram Admin</label>
                    <input type="text" class="form-control"
                           name="telegram_admin"
                           value="<?= $sett['telegram_admin']; ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="font-weight-bold">Link Group/Channel</label>
                    <input type="text" class="form-control"
                           name="link_telegram"
                           value="<?= $sett['link_telegram']; ?>">
                </div>

                <div class="col-md-3">
                    <label class="font-weight-bold">MT Web</label>
                    <input type="number" class="form-control"
                           name="mt_web"
                           value="<?= $sett['mt_web']; ?>">
                    <small class="text-muted">0 = normal</small>
                </div>

                <div class="col-md-3 mt-3">
                    <label class="font-weight-bold">Minimal Invest Klaim</label>
                    <input type="number" class="form-control"
                           name="min_claim_invest"
                           value="<?= $sett['min_claim_invest'] ?? 200000; ?>">
                    <small class="text-muted">Syarat nominal total investasi untuk klaim</small>
                </div>

            </div>
        </div>
    </div>
</div>

        <!-- ===== KOMISI ===== -->
        <div class="col-md-12"><hr><h5>Konfigurasi Komisi Referral</h5></div>

        <div class="col-md-12 mb-1"><small class="text-muted font-weight-bold text-uppercase">Level 1 (Selalu Aktif)</small></div>

        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Komisi Biasa <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="number" class="form-control" name="commission_biasa" value="<?= $sett['commission_biasa']; ?>" placeholder="10" min="0" max="100" step="0.01" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
                <small class="text-muted">Komisi L1 untuk member biasa</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Komisi Promotor <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="number" class="form-control" name="commission_promotor" value="<?= $sett['commission_promotor']; ?>" placeholder="50" min="0" max="100" step="0.01" required>
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
                <small class="text-muted">Komisi L1 untuk member promotor</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="alert alert-info mb-0" style="padding:10px;margin-top:32px;">
                <small><strong>Info:</strong> Komisi L1 berbeda berdasarkan tipe akun.<br><strong>Biasa</strong> = member reguler | <strong>Promotor</strong> = diset manual oleh admin.</small>
            </div>
        </div>

        <div class="col-md-12 mt-1 mb-1"><small class="text-muted font-weight-bold text-uppercase">Level 2 & 3 (Bisa ON/OFF)</small></div>

        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Komisi Level 2
                    <span class="badge badge-<?= (($sett['referral_lvl2_status'] ?? 'off')=='on') ? 'success' : 'secondary'; ?> ml-1" style="font-size:10px;"><?= (($sett['referral_lvl2_status'] ?? 'off')=='on') ? 'ON' : 'OFF'; ?></span>
                </label>
                <div class="input-group">
                    <input type="number" class="form-control" name="commission_lvl_2" value="<?= $sett['commission_lvl_2'] ?? 3; ?>" placeholder="3" min="0" max="100" step="0.01">
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
                <small class="text-muted">Komisi untuk upline L2 (kakek)</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Komisi Level 3
                    <span class="badge badge-<?= (($sett['referral_lvl3_status'] ?? 'off')=='on') ? 'success' : 'secondary'; ?> ml-1" style="font-size:10px;"><?= (($sett['referral_lvl3_status'] ?? 'off')=='on') ? 'ON' : 'OFF'; ?></span>
                </label>
                <div class="input-group">
                    <input type="number" class="form-control" name="commission_lvl_3" value="<?= $sett['commission_lvl_3'] ?? 2; ?>" placeholder="2" min="0" max="100" step="0.01">
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
                <small class="text-muted">Komisi untuk upline L3 (buyut)</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="alert alert-light" style="border:1px solid #ddd;padding:10px;margin-top:28px;font-size:12px;">
                <strong>Contoh Alur Komisi (Deposit Rp 100.000):</strong>
                <div class="mt-1">
                    Member deposit Rp 100.000<br>
                    <strong>L1 Biasa (<?= $sett['commission_biasa'] ?? 10 ?>%)</strong> - Rp <?= number_format(100000*(($sett['commission_biasa']??10)/100),0,',','.'); ?><br>
                    <?php if (($sett['referral_lvl2_status']??'off')=='on'): ?>
                    <strong>L2 (<?= $sett['commission_lvl_2']??3 ?>%)</strong> - Rp <?= number_format(100000*(($sett['commission_lvl_2']??3)/100),0,',','.'); ?><br>
                    <?php else: ?><strong>L2</strong> - <span class="text-muted">OFF</span><br><?php endif; ?>
                    <?php if (($sett['referral_lvl3_status']??'off')=='on'): ?>
                    <strong>L3 (<?= $sett['commission_lvl_3']??2 ?>%)</strong> - Rp <?= number_format(100000*(($sett['commission_lvl_3']??2)/100),0,',','.'); ?>
                    <?php else: ?><strong>L3</strong> - <span class="text-muted">OFF</span><?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== BONUS CHECK-IN ===== -->
        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Bonus Check-in</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                    <input type="number" class="form-control" name="bonus_checkin" value="<?= $sett['bonus_checkin']; ?>" placeholder="1000" min="0">
                </div>
                <small class="text-muted">Bonus harian untuk check-in</small>
            </div>
        </div>

        <!-- ===== WITHDRAW & DEPOSIT ===== -->
        <div class="col-md-12"><hr><h5>Konfigurasi Withdraw & Deposit</h5></div>

        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Minimal Withdraw</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                    <input type="number" class="form-control" name="min_wd" value="<?= $sett['min_wd']; ?>" placeholder="50000" min="0">
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label class="form-label">Minimal Deposit</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                    <input type="number" class="form-control" name="min_depo" value="<?= $sett['min_depo']; ?>" placeholder="10000" min="0">
                </div>
            </div>
        </div>
        <div class="col-md-3" style="display: none;">
            <div class="form-group">
                <label class="form-label">Biaya Withdraw (Tetap)</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                    <input type="number" class="form-control" name="withdraw_fee" value="<?= $sett['withdraw_fee']; ?>" placeholder="5000" min="0">
                </div>
                <small class="text-muted">Biaya tetap per transaksi</small>
            </div>
        </div>
        <div class="col-md-3" style="display: none;">
            <div class="form-group">
                <label class="form-label">Biaya Withdraw (Persen)</label>
                <div class="input-group">
                    <input type="number" class="form-control" name="withdraw_fee_percent" value="<?= $sett['withdraw_fee_percent']; ?>" placeholder="1" min="0" max="100" step="1">
                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                </div>
                <small class="text-muted">Persentase dari nominal WD</small>
            </div>
        </div>

        <div class="col-md-12" style="display: none;">
            <div class="alert alert-info" style="background:#e3f2fd;border:1px solid #2196f3;">
                <strong>Contoh Perhitungan Biaya Withdraw (Nominal Rp 100.000):</strong><br>
                Biaya Tetap: <strong>Rp <?= number_format($sett['withdraw_fee'],0,',','.'); ?></strong> &nbsp;|&nbsp;
                Biaya Persen (<?= $sett['withdraw_fee_percent']; ?>%): <strong>Rp <?= number_format(100000*($sett['withdraw_fee_percent']/100),0,',','.'); ?></strong><br>
                <hr style="margin:8px 0;">
                <strong style="color:#f44336;">Dipotong: Rp <?= number_format($sett['withdraw_fee']+(100000*($sett['withdraw_fee_percent']/100)),0,',','.'); ?></strong> &nbsp;|&nbsp;
                <strong style="color:#4caf50;">Diterima: Rp <?= number_format(100000-$sett['withdraw_fee']-(100000*($sett['withdraw_fee_percent']/100)),0,',','.'); ?></strong>
            </div>
        </div>

       <!-- ============================= -->
<!-- SEO & META -->
<!-- ============================= -->
<div class="col-md-12">
    <hr>
    <h5 class="mb-3">SEO & Meta Website</h5>
</div>

<div class="col-md-12">
    <div class="card shadow-sm border">
        <div class="card-body">
            <div class="row">

                <!-- META DESCRIPTION -->
                <div class="col-md-6 mb-3">
                    <label class="font-weight-bold">
                        Meta Description
                    </label>

                    <textarea class="form-control"
                              name="meta_description"
                              rows="4"
                              placeholder="Deskripsi website untuk Google search..."><?= $sett['meta_description']; ?></textarea>

                    <small class="text-muted">
                        Disarankan 140-160 karakter.
                    </small>
                </div>

                <!-- META KEYWORDS -->
                <div class="col-md-6 mb-3">
                    <label class="font-weight-bold">
                        Meta Keywords
                    </label>

                    <textarea class="form-control"
                              name="meta_keyword"
                              rows="4"
                              placeholder="contoh: investasi, deposit, ewallet"><?= $sett['meta_keyword']; ?></textarea>

                    <small class="text-muted">
                        Pisahkan keyword dengan tanda koma (,).
                    </small>
                </div>

            </div>
        </div>
    </div>
</div>

       <!-- ============================= -->
<!-- PAYMENT GATEWAY -->
<!-- ============================= -->
<div class="col-md-12">
    <hr>
    <h5 class="mb-3">Konfigurasi Payment Gateway</h5>
</div>

<div class="col-md-12">
    <div class="card shadow-sm border">
        <div class="card-header bg-light py-2">
            <strong>Pengaturan API</strong>
        </div>

        <div class="card-body">
            <div class="row">

                <!-- API KEY -->
                <div class="col-md-6 mb-3">
                    <label class="font-weight-bold">
                        API Key
                    </label>

                    <input type="text"
                           class="form-control"
                           name="api_key"
                           value="<?= $sett['api_key']; ?>"
                           placeholder="Masukkan API Key">

                    <small class="text-muted">
                        Digunakan oleh cron <b>auto_status.php</b>.
                    </small>
                </div>

                <!-- SECRET KEY -->
                <div class="col-md-6 mb-3">
                    <label class="font-weight-bold">
                        Secret Key
                    </label>

                    <input type="password"
                           class="form-control"
                           name="secret_key"
                           value="<?= $sett['secret_key']; ?>"
                           placeholder="Masukkan Secret Key">

                    <small class="text-danger">
                        Jangan bagikan key ini ke siapapun.
                    </small>
                </div>

            </div>

            <!-- INFO BOX -->
            <div class="alert alert-info mt-2 mb-0">
                <strong>Informasi:</strong><br>
                Payment gateway digunakan untuk otomatisasi deposit QRIS.
                Pastikan API aktif agar cron berjalan normal.
            </div>
<!-- ===== SUBMIT ===== -->
        <div class="col-md-12">
            <div class="form-group">
                <a href="javascript:;" onclick="btn_post();" id="btn_post" class="btn btn-glow btn-bg-gradient-x-blue-green float-right">
                    <i class="fa fa-save"></i> Simpan Pengaturan
                </a>
            </div>
        </div>
        </div>
    </div>
</div>

    </form>
            </div>
        </section>
    </section>
</main>

<script type="text/javascript">
    $(window).keypress(function(e) { if (e.which == 13 && !$(e.target).is('textarea')) e.preventDefault(); });
    $('form').submit(function(e) { e.preventDefault(); btn_post(); });

    $('#referral_bonus').on('change', function() { kirimAjaxSwitch('referral_bonus=' + ($(this).is(':checked') ? 'on' : 'off')); });
    $('#withdraw_status').on('change', function() { kirimAjaxSwitch('withdraw_status=' + ($(this).is(':checked') ? 'on' : 'off')); });

    $('#referral_lvl2_status').on('change', function() {
        var val = $(this).is(':checked') ? 'on' : 'off';
        if (val == 'off' && $('#referral_lvl3_status').is(':checked')) {
            Swal.fire({
                title: 'Perhatian', icon: 'warning',
                html: 'Mematikan Level 2 akan otomatis mematikan <strong>Level 3</strong> juga. Lanjutkan?',
                showCancelButton: true, confirmButtonText: 'Ya, matikan keduanya!', cancelButtonText: 'Batal',
                customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm', cancelButton: 'premium-cancel' }, buttonsStyling: false
            }).then((r) => {
                if (r.isConfirmed) {
                    kirimAjaxSwitch('referral_lvl2_status=off');
                    kirimAjaxSwitch('referral_lvl3_status=off');
                    var sw3 = $('#referral_lvl3_status')[0].switchery; if (sw3) sw3.setPosition(false);
                } else {
                    var sw2 = $('#referral_lvl2_status')[0].switchery; if (sw2) sw2.setPosition(true);
                }
            });
            return;
        }
        kirimAjaxSwitch('referral_lvl2_status=' + val);
    });

    $('#referral_lvl3_status').on('change', function() {
        var val = $(this).is(':checked') ? 'on' : 'off';
        if (val == 'on' && !$('#referral_lvl2_status').is(':checked')) {
            Swal.fire({ icon: 'warning', title: 'Ups!', text: 'Level 3 tidak bisa diaktifkan jika Level 2 masih OFF.',
                customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm' }, buttonsStyling: false });
            var sw3 = $('#referral_lvl3_status')[0].switchery; if (sw3) sw3.setPosition(false);
            return;
        }
        kirimAjaxSwitch('referral_lvl3_status=' + val);
    });

    $('#autowd').on('change', function() {
        var val = $(this).is(':checked') ? 'on' : 'off';
        Swal.fire({
            title: 'Konfirmasi', icon: 'question',
            html: 'Ubah Auto Withdraw menjadi <strong>' + (val=='on'?'AKTIF':'NONAKTIF') + '</strong>?<br><br>' +
                (val=='on' ? '<small class="text-success">Transfer otomatis aktif</small>'
                           : '<small class="text-warning">Proses manual admin</small>'),
            showCancelButton: true, confirmButtonText: 'Ya, Ubah!', cancelButtonText: 'Batal',
            customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm', cancelButton: 'premium-cancel' }, buttonsStyling: false
        }).then((r) => {
            if (r.isConfirmed) { kirimAjaxSwitch('autowd=' + val); }
            else { var sw = $('#autowd')[0].switchery; if (sw) sw.setPosition(val=='on' ? false : true); }
        });
    });

    function setProfitMode(mode) {
        Swal.fire({
            title: 'Konfirmasi', icon: 'question',
            html: 'Ubah mode profit ke <strong>' + (mode=='profit' ? 'Saldo Profit (Terkunci)' : 'Saldo Point (Bisa WD)') + '</strong>?',
            showCancelButton: true, confirmButtonText: 'Ya, Ubah!', cancelButtonText: 'Batal',
            customClass: { popup: 'premium-popup', confirmButton: 'premium-confirm', cancelButton: 'premium-cancel' }, buttonsStyling: false
        }).then((r) => { if (r.isConfirmed) kirimAjaxSwitch('profit_mode=' + mode); });
    }

    function btn_post() {
        var formData = new FormData($('#form')[0]);
        formData.append('csrf_token', '<?= csrf_token(); ?>');
        $.ajax({
            type: 'POST', url: '<?= admin_url('web/'); ?>', data: formData, contentType: false, processData: false,
            success: function(d) { $('#btn_post').removeClass('disabled'); $('#body-result').html(d); },
            error:   function()  { $('#btn_post').removeClass('disabled'); $('#body-result').html('<div class="alert alert-danger">Terjadi kesalahan sistem!</div>'); },
            beforeSend: function() {
                $('#btn_post').addClass('disabled');
                $('#body-result').html('<div class="progress mb-4"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:100%">Menyimpan Data...</div></div>');
            }
        });
    }

    function kirimAjaxSwitch(dataString) {
        $.ajax({
            type: 'POST', url: '<?= admin_url('web/'); ?>', dataType: 'html',
            data: dataString + '&csrf_token=<?= csrf_token(); ?>',
            success: function(d) { $('#body-result').html(d); },
            error:   function()  { $('#body-result').html('<div class="alert alert-danger">Terjadi kesalahan!</div>'); }
        });
    }
</script>
<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
