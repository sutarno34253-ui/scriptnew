<?php
require __DIR__ . '/../../app/config/mainconfig.php';

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';

    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(403);
        exit('No direct script access allowed!');
    }

    $id = protect($_GET['id']);
    $data_target = mysqli_query($db, "
    SELECT 
        o.*,
        p.masa_aktif AS masa_aktif_produk
    FROM orders o
    LEFT JOIN produk_investasi p ON o.produk_id = p.id
    WHERE o.id = '$id'
    LIMIT 1
");

if (!$data_target || mysqli_num_rows($data_target) == 0) {
    $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
    require __DIR__ . '/../../app/services/result.php';
    exit();
}

$order = mysqli_fetch_assoc($data_target);


    $user_data = $model->db_query($db, "id, phone, username, status", "users", "id = '" . (int)$order['user_id'] . "'");
    $user = $user_data['rows'] ?? [];
    $user_phone = $user['phone'] ?? '-';
    $user_name = !empty($user['username']) ? $user['username'] : $user_phone;

    $status = $order['status'] ?? 'Active';
    $status_label = match($status) {
        'Active' => 'Aktif',
        'Inactive' => 'Nonaktif',
        'Completed' => 'Selesai',
        'Cancelled' => 'Dibatalkan',
        default => $status,
    };
    $status_class = match($status) {
        'Inactive', 'Cancelled' => 'chip-red',
        'Completed' => 'chip-blue',
        default => 'chip-green',
    };

    $harga = (float)$order['harga'];
    $profit_harian = (float)$order['profit_harian'];
    $masa_aktif = max(1, (int)($order['masa_aktif_produk'] ?? 1));
    $total_profit = (float)$order['total_profit'];

    $created_ts = strtotime($order['created_at'] ?? '') ?: time();
    $hari_jalan = max(0, (int)floor((time() - $created_ts) / 86400));
    $hari_sisa = max(0, $masa_aktif - $hari_jalan);
    $progress_pct = min(100, $masa_aktif > 0 ? round($hari_jalan / $masa_aktif * 100) : 0);
    $profit_terkumpul = min($total_profit, $profit_harian * $hari_jalan);

    $tgl_mulai = date('d M Y H:i', $created_ts);
    $tgl_selesai = date('d M Y', strtotime(($order['created_at'] ?? date('Y-m-d H:i:s')) . " +{$masa_aktif} days"));

    $created_at = $order['created_at'] ?? '';
    $tgl_dibuat = !empty($created_at)
        ? (function_exists('format_date')
            ? format_date(date: substr($created_at, 0, 10), print_day: true, short_month: true)
            : substr($created_at, 0, 10))
          . ' ' . substr($created_at, 11, 5)
        : '-';
    ?>

    <style>
    .order-detail{color:#fff}.order-hero{display:flex;align-items:center;gap:15px;padding:16px;border-radius:24px;background:linear-gradient(135deg,rgba(56,189,248,.16),rgba(124,58,237,.18));border:1px solid rgba(255,255,255,.12);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.order-icon{width:60px;height:60px;border-radius:22px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 18px 38px rgba(37,99,235,.34)}.order-icon svg{width:29px;height:29px}.order-hero span{display:block;color:#7dd3fc;font-size:11px;font-weight:950;text-transform:uppercase}.order-hero strong{display:block;margin-top:3px;color:#fff;font-size:21px;line-height:1.12;font-weight:950}.order-hero small{display:block;margin-top:5px;color:#a8b3cf;font-size:12px;font-weight:800}.order-chip-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.order-chip{height:31px;display:inline-flex;align-items:center;padding:0 11px;border-radius:999px;color:#fff;font-size:11px;font-style:normal;font-weight:950;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.12)}.chip-green{background:rgba(16,185,129,.18);color:#86efac}.chip-red{background:rgba(244,63,94,.18);color:#fda4af}.chip-blue{background:rgba(56,189,248,.18);color:#bae6fd}.chip-purple{background:rgba(124,58,237,.22);color:#ddd6fe}.order-progress{margin-top:13px;padding:15px;border-radius:22px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.progress-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.progress-head b{color:#fff;font-size:15px;font-weight:950}.progress-head span{color:#7dd3fc;font-size:13px;font-weight:950}.progress-track{height:11px;border-radius:999px;background:rgba(255,255,255,.09);overflow:hidden}.progress-track i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#38bdf8,#22c55e)}.progress-meta{display:flex;justify-content:space-between;gap:10px;margin-top:9px;color:#93a4c2;font-size:12px;font-weight:850}.order-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:12px}.order-stat{min-height:92px;padding:13px;border-radius:20px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1)}.order-stat span{display:block;color:#93a4c2;font-size:11px;font-weight:950;text-transform:uppercase}.order-stat b{display:block;margin-top:9px;color:#fff;font-size:18px;font-weight:950}.order-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px}.order-section{padding:14px;border-radius:22px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.order-section h4{margin:0 0 10px;color:#fff;font-size:14px;font-weight:950}.order-line{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid rgba(255,255,255,.07)}.order-line:first-of-type{border-top:0}.order-line span{color:#8da1c4;font-size:12px;font-weight:850}.order-line b{max-width:58%;text-align:right;color:#e0f2fe;font-size:13px;font-weight:900;word-break:break-word}.detail-actions{display:flex;justify-content:flex-end;margin-top:13px}.detail-close{height:44px;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:0 16px;border:0;border-radius:15px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);font-size:13px;font-weight:950!important;box-shadow:0 16px 36px rgba(0,0,0,.28)}.detail-close svg{width:18px;height:18px}@media(max-width:640px){.order-stats,.order-grid{grid-template-columns:1fr}.progress-meta{display:block}.detail-close{width:100%}}
    </style>

    <div class="order-detail">
        <div class="order-hero">
            <div class="order-icon">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg>
            </div>
            <div>
                <span>DETAIL ORDER</span>
                <strong><?= htmlspecialchars($order['nama_produk'], ENT_QUOTES); ?></strong>
                <small>Order #<?= htmlspecialchars($order['id'], ENT_QUOTES); ?> | Produk #<?= htmlspecialchars($order['produk_id'], ENT_QUOTES); ?></small>
                <div class="order-chip-row">
                    <i class="order-chip <?= $status_class; ?>"><?= $status_label; ?></i>
                    <i class="order-chip chip-purple"><?= $masa_aktif; ?> Hari</i>
                </div>
            </div>
        </div>

        <div class="order-progress">
            <div class="progress-head">
                <b>Progress Order</b>
                <span><?= $progress_pct; ?>%</span>
            </div>
            <div class="progress-track"><i style="width:<?= $progress_pct; ?>%"></i></div>
            <div class="progress-meta">
                <span><?= $hari_jalan; ?> / <?= $masa_aktif; ?> hari berjalan</span>
                <span><?= $hari_sisa; ?> hari tersisa</span>
            </div>
        </div>

        <div class="order-stats">
            <div class="order-stat"><span>Harga Paket</span><b>Rp <?= number_format($harga, 0, ',', '.'); ?></b></div>
            <div class="order-stat"><span>Profit Terkumpul</span><b>Rp <?= number_format($profit_terkumpul, 0, ',', '.'); ?></b></div>
            <div class="order-stat"><span>Total Kembali</span><b>Rp <?= number_format($harga + $total_profit, 0, ',', '.'); ?></b></div>
        </div>

        <div class="order-grid">
            <section class="order-section">
                <h4>Keuangan</h4>
                <div class="order-line"><span>Profit per hari</span><b>Rp <?= number_format($profit_harian, 0, ',', '.'); ?></b></div>
                <div class="order-line"><span>Total profit</span><b>Rp <?= number_format($total_profit, 0, ',', '.'); ?></b></div>
                <div class="order-line"><span>Return</span><b><?= htmlspecialchars($order['persentase'] ?? '0', ENT_QUOTES); ?>%</b></div>
            </section>
            <section class="order-section">
                <h4>User</h4>
                <div class="order-line"><span>User ID</span><b><?= htmlspecialchars($order['user_id'], ENT_QUOTES); ?></b></div>
                <div class="order-line"><span>Username</span><b><?= htmlspecialchars($user_name, ENT_QUOTES); ?></b></div>
                <div class="order-line"><span>Telepon</span><b><?= htmlspecialchars($user_phone, ENT_QUOTES); ?></b></div>
            </section>
            <section class="order-section">
                <h4>Order</h4>
                <div class="order-line"><span>Tipe</span><b><?= !empty($order['type']) ? htmlspecialchars($order['type'], ENT_QUOTES) : 'Reguler'; ?></b></div>
                <div class="order-line"><span>Status</span><b><?= $status_label; ?></b></div>
                <div class="order-line"><span>Dibuat</span><b><?= $tgl_dibuat; ?></b></div>
            </section>
            <section class="order-section">
                <h4>Waktu</h4>
                <div class="order-line"><span>Mulai</span><b><?= $tgl_mulai; ?></b></div>
                <div class="order-line"><span>Selesai estimasi</span><b><?= $tgl_selesai; ?></b></div>
                <div class="order-line"><span>Durasi</span><b><?= $masa_aktif; ?> hari</b></div>
            </section>
        </div>

        <div class="detail-actions">
            <button type="button" data-dismiss="modal" class="detail-close">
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
