<?php
require __DIR__ . '/../../app/config/mainconfig.php';

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';

    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(403);
        exit('No direct script access allowed!');
    }

    $id = protect($_GET['id']);
    $data_target = $model->db_query($db, "*", "users", "id = '$id'");

    if (empty($data_target) || $data_target['count'] == 0) {
        $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
        require __DIR__ . '/../../app/services/result.php';
        exit();
    }

    $user = $data_target['rows'];

    $status = 'Unverified';
    $status_class = 'chip-blue';
    if ($user['status'] == 'Active') {
        $status = 'Aktif';
        $status_class = 'chip-green';
    } elseif ($user['status'] == 'Inactive') {
        $status = 'Nonaktif';
        $status_class = 'chip-red';
    }

    $ul_val = $user['uplink_level'] ?? 'biasa';
    if ($ul_val === 'promotor') {
        $ul_text = 'Promotor';
        $ul_class = 'chip-gold';
    } elseif ($ul_val === 'demo') {
        $ul_text = 'Demo';
        $ul_class = 'chip-purple';
    } else {
        $ul_text = 'Biasa';
        $ul_class = 'chip-blue';
    }

    if (!empty($user['uplink'])) {
        $uplink_data = $model->db_query($db, "id, phone, username", "users", "id = '" . $user['uplink'] . "'");
        $uplink_phone = !empty($uplink_data['rows']['phone']) ? $uplink_data['rows']['phone'] : 'Tidak diketahui';
        $uplink_name = !empty($uplink_data['rows']['username']) ? $uplink_data['rows']['username'] : $uplink_phone;
        $uplink_id = $uplink_data['rows']['id'] ?? '-';
    } else {
        $uplink_phone = 'Tidak ada';
        $uplink_name = 'Tidak ada';
        $uplink_id = '-';
    }

    $commission_text = '-';
    if (!empty($user['uplink'])) {
        $commission_text = ((int)$user['is_commission'] === 1) ? 'Sudah' : 'Belum';
    }

    $total_downline = $model->db_query($db, "COUNT(*) AS total", "users", "uplink = '$id'")['rows']['total'] ?? 0;
    $withdraw_amount = (float)($model->db_query($db, "SUM(amount) AS total", "withdraws", "user_id = '$id' AND status = 'Success'")['rows']['total'] ?? 0);

    $created_at = $user['created_at'] ?? '';
    if (!empty($created_at)) {
        $tgl_dibuat = (function_exists('format_date')
            ? format_date(date: substr($created_at, 0, 10), print_day: true, short_month: true)
            : substr($created_at, 0, 10))
            . ' ' . substr($created_at, 11, 5);
    } else {
        $tgl_dibuat = '-';
    }
    ?>

    <style>
    .premium-detail{color:#fff}.detail-hero{display:flex;align-items:center;gap:14px;padding:15px;border-radius:24px;background:linear-gradient(135deg,rgba(56,189,248,.16),rgba(124,58,237,.18));border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.detail-avatar{width:58px;height:58px;border-radius:21px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.34)}.detail-avatar svg{width:28px;height:28px}.detail-hero span{display:block;color:#7dd3fc;font-size:11px;font-weight:950;text-transform:uppercase}.detail-hero strong{display:block;margin-top:3px;color:#fff;font-size:21px;line-height:1.1;font-weight:950}.detail-hero small{display:block;margin-top:5px;color:#a8b3cf;font-size:12px;font-weight:800}.detail-chip-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.detail-chip{height:31px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;color:#fff;font-size:11px;font-style:normal;font-weight:950;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.12)}.chip-green{background:rgba(16,185,129,.18);color:#86efac}.chip-red{background:rgba(244,63,94,.18);color:#fda4af}.chip-blue{background:rgba(56,189,248,.18);color:#bae6fd}.chip-gold{background:rgba(245,158,11,.18);color:#fde68a}.chip-purple{background:rgba(124,58,237,.22);color:#ddd6fe}.detail-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:12px}.detail-stat{min-height:88px;padding:13px;border-radius:20px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1)}.detail-stat span{display:block;color:#93a4c2;font-size:11px;font-weight:950;text-transform:uppercase}.detail-stat b{display:block;margin-top:9px;color:#fff;font-size:18px;font-weight:950}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px}.detail-section{padding:14px;border-radius:22px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.detail-section h4{margin:0 0 10px;color:#fff;font-size:14px;font-weight:950}.detail-line{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid rgba(255,255,255,.07)}.detail-line:first-of-type{border-top:0}.detail-line span{color:#8da1c4;font-size:12px;font-weight:850}.detail-line b{max-width:58%;text-align:right;color:#e0f2fe;font-size:13px;font-weight:900;word-break:break-word}.detail-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:13px}.detail-action{height:44px;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:0 16px;border:0;border-radius:15px;color:#fff!important;font-size:13px;font-weight:950!important;box-shadow:0 16px 36px rgba(0,0,0,.28)}.detail-action svg{width:18px;height:18px}.detail-edit{background:linear-gradient(135deg,#f59e0b,#f97316)}.detail-close{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed)}@media(max-width:640px){.detail-stats,.detail-grid{grid-template-columns:1fr}.detail-actions{display:grid}.detail-action{width:100%}}
    </style>

    <div class="premium-detail">
        <div class="detail-hero">
            <div class="detail-avatar">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 10-16 0"/><circle cx="12" cy="8" r="4"/></svg>
            </div>
            <div>
                <span>DETAIL PENGGUNA</span>
                <strong><?= htmlspecialchars($user['username'] ?: $user['phone'], ENT_QUOTES); ?></strong>
                <small>ID #<?= htmlspecialchars($user['id'], ENT_QUOTES); ?> | <?= htmlspecialchars($user['phone'] ?? '-', ENT_QUOTES); ?></small>
                <div class="detail-chip-row">
                    <i class="detail-chip <?= $status_class; ?>"><?= $status; ?></i>
                    <i class="detail-chip <?= $ul_class; ?>"><?= $ul_text; ?></i>
                </div>
            </div>
        </div>

        <div class="detail-stats">
            <div class="detail-stat"><span>Total Withdraw</span><b>Rp <?= number_format($withdraw_amount, 0, ',', '.'); ?></b></div>
            <div class="detail-stat"><span>Downline</span><b><?= number_format($total_downline, 0, ',', '.'); ?> user</b></div>
            <div class="detail-stat"><span>Profit</span><b>Rp <?= number_format($user['profit'] ?? 0, 0, ',', '.'); ?></b></div>
        </div>

        <div class="detail-grid">
            <section class="detail-section">
                <h4>Informasi Akun</h4>
                <div class="detail-line"><span>IP Address</span><b><?= htmlspecialchars($user['ip_address'] ?? '-', ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>Tanggal dibuat</span><b><?= $tgl_dibuat; ?></b></div>
                <div class="detail-line"><span>Komisi</span><b><?= $commission_text; ?></b></div>
            </section>
            <section class="detail-section">
                <h4>Saldo</h4>
                <div class="detail-line"><span>Saldo Topup</span><b>Rp <?= number_format($user['saldo'] ?? 0, 0, ',', '.'); ?></b></div>
                <div class="detail-line"><span>Saldo Point</span><b>Rp <?= number_format($user['point'] ?? 0, 0, ',', '.'); ?></b></div>
                <div class="detail-line"><span>Saldo Profit</span><b>Rp <?= number_format($user['profit'] ?? 0, 0, ',', '.'); ?></b></div>
            </section>
            <section class="detail-section">
                <h4>Rekening</h4>
                <div class="detail-line"><span>Bank / E-Wallet</span><b><?= htmlspecialchars($user['rekening'] ?? '-', ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>Kode Bank</span><b><?= htmlspecialchars($user['bank_code'] ?? '-', ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>Pemilik</span><b><?= htmlspecialchars($user['pemilik'] ?? '-', ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>No. Rekening</span><b><?= htmlspecialchars($user['no_rek'] ?? '-', ENT_QUOTES); ?></b></div>
            </section>
            <section class="detail-section">
                <h4>Referral</h4>
                <div class="detail-line"><span>Uplink</span><b><?= htmlspecialchars($uplink_name, ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>ID Uplink</span><b><?= htmlspecialchars($uplink_id, ENT_QUOTES); ?></b></div>
                <div class="detail-line"><span>Total Downline</span><b><?= number_format($total_downline, 0, ',', '.'); ?> user</b></div>
            </section>
        </div>

        <div class="detail-actions">
            <a href="javascript:;" onclick="modal_open('edit', 'md', '<?= admin_url('user/?action=edit&id=' . $user['id']); ?>');" class="detail-action detail-edit">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                Edit User
            </a>
            <button type="button" data-dismiss="modal" class="detail-action detail-close">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                Tutup
            </button>
        </div>
    </div>

<?php
} else {
    http_response_code(403);
    exit('No direct script access allowed!');
}
?>
