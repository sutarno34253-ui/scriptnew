<?php
require __DIR__ . '/../../app/config/mainconfig.php';
require __DIR__ . '/../../app/middlewares/check_session_admin.php';

$page_type = 'products';
$page_name = 'Data Produk';
$aksi = trim($_GET['action'] ?? $_POST['action'] ?? '');

if ($aksi === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nm  = protect(trim($_POST['nama_produk'] ?? ''));
    $kid = (int)($_POST['kategori_id'] ?? 0);
    $hrg = (int)($_POST['harga'] ?? 0);
    $pct = (float)($_POST['persentase'] ?? 0);
    $msa = (int)($_POST['masa_aktif'] ?? 0);
    $mxb = (int)($_POST['max_buy'] ?? 5);
    $tb  = (int)($_POST['to_buy'] ?? 0);

    $ph = (int)round($hrg * $pct / 100);
    $tp = $ph * $msa;

    if (!$nm || !$kid || !$hrg || !$pct || !$msa) {
        $_SESSION['result'] = ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Semua field wajib diisi.'];
    } else {
        $kat = mysqli_fetch_assoc(mysqli_query($db, "SELECT is_locked, syarat FROM produk_kategori WHERE id='$kid'"));
        $lck = ($kat && $kat['is_locked']) ? 1 : 0;
        $tb_sql = ($kat && $kat['syarat'] == 0 && $tb > 0) ? $tb : 'NULL';

        $db->query("INSERT INTO produk_investasi
                       (nama_produk,kategori_id,is_locked,persentase,max_buy,to_buy,harga,profit_harian,masa_aktif,type,total_profit,created_at)
                    VALUES
                       ('{$db->real_escape_string($nm)}','$kid','$lck','$pct','$mxb',$tb_sql,'$hrg','$ph','$msa','$kid','$tp',NOW())");

        $_SESSION['result'] = $db->affected_rows > 0
            ? ['response' => 'success', 'title' => 'Berhasil!', 'msg' => 'Produk ditambahkan.']
            : ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Gagal simpan: ' . $db->error];
    }
    header('Location: ' . admin_url('service/'));
    exit;
}

if ($aksi === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['id'] ?? 0);
    $nm  = protect(trim($_POST['nama_produk'] ?? ''));
    $kid = (int)($_POST['kategori_id'] ?? 0);
    $hrg = (int)($_POST['harga'] ?? 0);
    $pct = (float)($_POST['persentase'] ?? 0);
    $msa = (int)($_POST['masa_aktif'] ?? 0);
    $mxb = (int)($_POST['max_buy'] ?? 5);
    $tb  = (int)($_POST['to_buy'] ?? 0);

    $ph = (int)round($hrg * $pct / 100);
    $tp = $ph * $msa;

    if (!$id || !$nm || !$kid || !$hrg || !$pct || !$msa) {
        $_SESSION['result'] = ['response' => 'error', 'title' => 'Gagal!', 'msg' => 'Data tidak valid.'];
    } else {
        $kat = mysqli_fetch_assoc(mysqli_query($db, "SELECT is_locked, syarat FROM produk_kategori WHERE id='$kid'"));
        $lck = ($kat && $kat['is_locked']) ? 1 : 0;
        $tb_sql = ($kat && $kat['syarat'] == 0 && $tb > 0) ? $tb : 'NULL';

        $db->query("UPDATE produk_investasi SET
                       nama_produk='{$db->real_escape_string($nm)}',
                       kategori_id='$kid',
                       is_locked='$lck',
                       persentase='$pct',
                       max_buy='$mxb',
                       to_buy=$tb_sql,
                       harga='$hrg',
                       profit_harian='$ph',
                       masa_aktif='$msa',
                       type='$kid',
                       total_profit='$tp'
                    WHERE id='$id'");
        $_SESSION['result'] = ['response' => 'success', 'title' => 'Berhasil!', 'msg' => 'Produk diperbarui.'];
    }
    header('Location: ' . admin_url('service/'));
    exit;
}

if ($aksi === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->query("DELETE FROM produk_investasi WHERE id='$id'");
    $_SESSION['result'] = ['response' => 'success', 'title' => 'Berhasil!', 'msg' => 'Produk dihapus.'];
    header('Location: ' . admin_url('service/'));
    exit;
}

if ($aksi === 'update_images' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = '../../assets/uploads/';
    if (!is_dir($upload_dir)) @mkdir($upload_dir, 0777, true);

    $prd_url = protect($_POST['product_image'] ?? '');
    $bnr_url = protect($_POST['plans_banner'] ?? '');

    if (isset($_FILES['file_plans_banner']) && $_FILES['file_plans_banner']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['file_plans_banner']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . time() . '_' . mt_rand(10, 99) . '.' . $ext;
        if (move_uploaded_file($_FILES['file_plans_banner']['tmp_name'], $upload_dir . $filename)) {
            $bnr_url = base_url('assets/uploads/' . $filename);
        }
    }

    if (isset($_FILES['file_product_image']) && $_FILES['file_product_image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['file_product_image']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . mt_rand(10, 99) . '.' . $ext;
        if (move_uploaded_file($_FILES['file_product_image']['tmp_name'], $upload_dir . $filename)) {
            $prd_url = base_url('assets/uploads/' . $filename);
        }
    }

    if ($prd_url !== '') $db->query("UPDATE app_images SET image_url='{$db->real_escape_string($prd_url)}' WHERE image_key='product_image'");
    if ($bnr_url !== '') $db->query("UPDATE app_images SET image_url='{$db->real_escape_string($bnr_url)}' WHERE image_key='plans_banner'");

    $_SESSION['result'] = ['response' => 'success', 'title' => 'Berhasil!', 'msg' => 'Sistem gambar telah diperbarui.'];
    header('Location: ' . admin_url('service/'));
    exit;
}

require __DIR__ . '/../../app/views/layouts/header_admin.php';
require __DIR__ . '/../../app/middlewares/flash_message.php';

$q_cari  = protect($_GET['search'] ?? '');
$q_baris = protect($_GET['row'] ?? '');
$q_kat   = (int)($_GET['kategori'] ?? 0);
$per_hal = in_array($q_baris, ['10','25','50','100']) ? (int)$q_baris : 10;
$hal_now = max(1, (int)($_GET['page'] ?? 1));

$semua_kat = [];
$r = mysqli_query($db, "SELECT * FROM produk_kategori ORDER BY urutan ASC, id ASC");
while ($row = mysqli_fetch_assoc($r)) $semua_kat[] = $row;

$semua_produk = [];
$r = mysqli_query($db, "SELECT p.id, p.nama_produk, k.nama AS kat_nama
                         FROM produk_investasi p
                         LEFT JOIN produk_kategori k ON k.id = p.kategori_id
                         ORDER BY p.harga ASC");
while ($row = mysqli_fetch_assoc($r)) $semua_produk[] = $row;

$where = "WHERE 1";
if ($q_kat > 0) $where .= " AND p.kategori_id='$q_kat'";
if (!empty($q_cari)) $where .= " AND p.nama_produk LIKE '%" . $db->real_escape_string($q_cari) . "%'";

$sql = "SELECT p.*, k.nama AS kat_nama, tb.nama_produk AS to_buy_nama
        FROM produk_investasi p
        LEFT JOIN produk_kategori k ON k.id = p.kategori_id
        LEFT JOIN produk_investasi tb ON tb.id = p.to_buy
        $where
        ORDER BY k.urutan ASC, p.harga ASC";

$total = mysqli_num_rows(mysqli_query($db, $sql));
$hal_max = max(1, (int)ceil($total / $per_hal));
$hal_now = min($hal_now, $hal_max);
$offset = ($hal_now - 1) * $per_hal;
$rows = mysqli_query($db, "$sql LIMIT $offset, $per_hal");

$img_q = $db->query("SELECT * FROM app_images");
$app_images = [];
if ($img_q) {
    while ($img = $img_q->fetch_assoc()) $app_images[$img['image_key']] = $img['image_url'];
}

$category_count = count($semua_kat);
$total_products = (int)($model->db_query($db, "COUNT(*) AS total", "produk_investasi", "id <> ''")['rows']['total'] ?? 0);
$total_modal = (float)($model->db_query($db, "SUM(harga) AS total", "produk_investasi", "id <> ''")['rows']['total'] ?? 0);
$total_profit = (float)($model->db_query($db, "SUM(total_profit) AS total", "produk_investasi", "id <> ''")['rows']['total'] ?? 0);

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

function tplProduk(string $p, array $kats, array $prods): void { ?>
    <div class="product-form-grid">
        <label class="premium-field field-wide">
            <span>Nama Produk</span>
            <input type="text" name="nama_produk" id="<?= $p ?>-nm" class="form-control" placeholder="Paket Investasi Premium" required>
        </label>
        <label class="premium-field">
            <span>Kategori</span>
            <select name="kategori_id" id="<?= $p ?>-kat" class="form-control" required onchange="cekKat('<?= $p ?>')">
                <?php foreach ($kats as $k): ?>
                    <option value="<?= $k['id']; ?>" data-syarat="<?= (int)$k['syarat']; ?>"><?= htmlspecialchars($k['nama']); ?></option>
                <?php endforeach; ?>
            </select>
            <small id="<?= $p ?>-kat-info"></small>
        </label>
        <label class="premium-field" id="<?= $p ?>-to-buy-row" style="display:none">
            <span>Syarat Beli</span>
            <select name="to_buy" id="<?= $p ?>-to-buy" class="form-control">
                <option value="">Tidak ada syarat</option>
                <?php foreach ($prods as $pr): ?>
                    <option value="<?= $pr['id']; ?>"><?= htmlspecialchars($pr['nama_produk']); ?> (<?= htmlspecialchars($pr['kat_nama']); ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="premium-field">
            <span>Harga</span>
            <input type="number" name="harga" id="<?= $p ?>-hrg" class="form-control" min="1" placeholder="50000" required oninput="hitungPrev('<?= $p ?>')">
        </label>
        <label class="premium-field">
            <span>Persentase / Hari</span>
            <input type="number" name="persentase" id="<?= $p ?>-pct" class="form-control" min="0.01" max="999" step="0.01" placeholder="1.5" required oninput="hitungPrev('<?= $p ?>')">
        </label>
        <label class="premium-field">
            <span>Masa Aktif</span>
            <input type="number" name="masa_aktif" id="<?= $p ?>-msa" class="form-control" min="1" placeholder="35" required oninput="hitungPrev('<?= $p ?>')">
        </label>
        <label class="premium-field">
            <span>Max Beli</span>
            <input type="number" name="max_buy" id="<?= $p ?>-mxb" class="form-control" min="1" placeholder="5" value="5">
        </label>
        <section class="calc-preview field-wide">
            <div class="calc-head">
                <span>Preview Kalkulasi</span>
                <b id="<?= $p ?>-c-roi">-</b>
            </div>
            <div class="calc-grid">
                <div><span>Harga</span><b id="<?= $p ?>-c-hrg">-</b></div>
                <div><span>Persen</span><b id="<?= $p ?>-c-pct">-</b></div>
                <div><span>Profit/Hari</span><b id="<?= $p ?>-c-ph">-</b></div>
                <div><span>Masa</span><b id="<?= $p ?>-c-msa">-</b></div>
                <div><span>Total Profit</span><b id="<?= $p ?>-c-tp">-</b></div>
            </div>
        </section>
    </div>
<?php } ?>

<style>
body{background:#05060d!important;color:#fff!important}body *{letter-spacing:0!important}.content-wrapper-before,.content-header.row{display:none!important}.service-bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(59,130,246,.045) 1px,transparent 1px),linear-gradient(rgba(168,85,247,.035) 1px,transparent 1px),radial-gradient(circle at 88% 12%,rgba(37,99,235,.26),transparent 34%),radial-gradient(circle at 15% 78%,rgba(14,165,233,.14),transparent 36%);background-size:42px 42px,42px 42px,100% 100%,100% 100%}.service-shell{position:relative;z-index:2;min-height:calc(100vh - 120px);color:#fff}.admin-side-panel{display:none}.service-hero{position:relative;overflow:hidden;padding:22px;border-radius:30px;background:linear-gradient(135deg,#070914 0%,#0d1530 46%,#071c35 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.08)}.service-hero::before{content:"";position:absolute;inset:-1px;background:linear-gradient(125deg,transparent 0 52%,rgba(56,189,248,.13) 52% 65%,transparent 65%),radial-gradient(circle at 88% 0%,rgba(99,102,241,.32),transparent 28%);pointer-events:none}.service-hero-inner{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:space-between;gap:18px}.service-kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.service-kicker i{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.service-hero h1{margin:15px 0 0;color:#fff;font-size:38px;line-height:1;font-weight:950}.hero-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.hero-meta span{height:34px;display:inline-flex;align-items:center;gap:8px;padding:0 12px;border-radius:999px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);color:#dbeafe;font-size:12px;font-weight:850}.hero-actions{display:flex;gap:9px;flex-wrap:wrap}.hero-action{border:0;height:48px;display:inline-flex;align-items:center;gap:10px;padding:0 18px;border-radius:18px;color:#fff!important;background:linear-gradient(135deg,#38bdf8,#2563eb 56%,#7c3aed);box-shadow:0 20px 42px rgba(37,99,235,.38);font-size:14px;font-weight:950;transition:.2s}.hero-action.secondary{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.12);box-shadow:none}.hero-action:hover{transform:translateY(-2px);color:#fff!important}.hero-action svg{width:19px;height:19px}.service-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:16px}.stat-card{position:relative;overflow:hidden;min-height:144px;padding:16px;border-radius:26px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 70px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px)}.stat-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stat-icon{width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#1d4ed8);box-shadow:0 15px 34px rgba(37,99,235,.32),inset 0 1px 0 rgba(255,255,255,.23)}.stat-icon svg{width:23px;height:23px}.stat-card span:not(.stat-icon){display:block;margin-top:17px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase}.stat-card strong{display:block;margin-top:7px;color:#fff;font-size:27px;line-height:1;font-weight:950}.image-panel,.service-board{margin-top:16px;border-radius:30px;background:rgba(255,255,255,.065);border:1px solid rgba(255,255,255,.11);box-shadow:0 30px 90px rgba(0,0,0,.28);overflow:hidden}.panel-head,.board-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 18px 0}.panel-title b,.board-title b{display:block;color:#fff;font-size:24px;line-height:1;font-weight:950}.panel-title span,.board-title span{display:block;margin-top:7px;color:#94a3b8;font-size:12px;font-weight:800;text-transform:uppercase}.image-form{padding:16px 18px 18px}.image-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.image-box{display:grid;grid-template-columns:96px 1fr;gap:12px;align-items:center;padding:13px;border-radius:22px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.image-thumb{width:96px;height:76px;border-radius:18px;background:rgba(255,255,255,.08);object-fit:cover;border:1px solid rgba(255,255,255,.12)}.image-box label{display:block;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.image-box input{height:42px;margin-top:8px;border:1px solid rgba(125,211,252,.18)!important;border-radius:14px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;font-size:13px!important;font-weight:800!important}.service-tabs{display:flex;flex-wrap:wrap;gap:8px;padding:16px 18px 0}.service-tabs a{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;color:#b8c7e6;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);font-size:12px;font-weight:900;transition:.2s}.service-tabs a:hover,.service-tabs a.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.24),rgba(37,99,235,.22));border-color:rgba(56,189,248,.25)}.service-filter{display:grid;grid-template-columns:150px 1fr auto;gap:10px;padding:14px 18px 0}.filter-field{height:48px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:17px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1)}.filter-field svg{width:18px;height:18px;color:#38bdf8;flex:0 0 18px}.filter-field select,.filter-field input{width:100%;height:100%;border:0!important;background:transparent!important;color:#fff!important;outline:0!important;box-shadow:none!important;font-weight:850;font-size:13px;padding:0!important}.filter-field select option{background:#0b1022;color:#fff}.filter-field input::placeholder{color:#6f7f9d}.filter-submit,.panel-save{height:48px;border:0;border-radius:17px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34);font-weight:950;padding:0 16px}.service-table-wrap{padding:16px 18px 0;overflow:auto}.service-table{width:100%;min-width:1120px;border-collapse:separate;border-spacing:0 10px;color:#fff}.service-table th{padding:0 12px 6px;color:#94a3b8;font-size:11px;font-weight:950;text-transform:uppercase;border:0}.service-table td{padding:14px 12px;background:rgba(255,255,255,.065);border-top:1px solid rgba(255,255,255,.08);border-bottom:1px solid rgba(255,255,255,.08);font-size:13px;font-weight:750;vertical-align:middle}.service-table td:first-child{border-left:1px solid rgba(255,255,255,.08);border-radius:18px 0 0 18px}.service-table td:last-child{border-right:1px solid rgba(255,255,255,.08);border-radius:0 18px 18px 0}.product-id{display:inline-flex;align-items:center;height:34px;padding:0 11px;border-radius:999px;color:#06111f;background:linear-gradient(135deg,#e0f2fe,#38bdf8);font-size:12px;font-weight:950}.product-name b{display:block;color:#fff;font-size:14px;font-weight:950}.product-name small{display:block;margin-top:4px;color:#8da1c4;font-size:11px;font-weight:800}.category-pill,.lock-pill{height:31px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;font-size:11px;font-weight:950}.category-pill{color:#bae6fd;background:rgba(56,189,248,.14);border:1px solid rgba(56,189,248,.22)}.lock-pill.locked{color:#fecaca;background:rgba(244,63,94,.14);border:1px solid rgba(244,63,94,.22)}.lock-pill.free{color:#86efac;background:rgba(34,197,94,.14);border:1px solid rgba(34,197,94,.22)}.money-stack b{display:block;color:#e0f2fe;font-size:13px;font-weight:950}.money-stack span{display:block;color:#86efac;font-size:11px;font-weight:850;margin-top:4px}.roi-pill{height:31px;display:inline-flex;align-items:center;padding:0 10px;border-radius:999px;color:#fde68a;background:rgba(245,158,11,.14);border:1px solid rgba(245,158,11,.22);font-size:11px;font-weight:950}.action-row{display:flex;align-items:center;gap:7px;white-space:nowrap}.action-btn{width:40px;height:40px;border-radius:15px;border:1px solid rgba(255,255,255,.12);display:grid;place-items:center;color:#fff!important;background:rgba(255,255,255,.075);transition:.2s}.action-btn svg{width:18px;height:18px}.action-btn:hover{transform:translateY(-2px);color:#fff!important}.action-edit{background:rgba(14,165,233,.16)}.action-delete{background:rgba(244,63,94,.16)}.empty-service{margin:16px 18px 0;padding:46px 20px;border-radius:24px;text-align:center;color:#94a3b8;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.service-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 18px;flex-wrap:wrap}.total-chip{height:38px;display:inline-flex;align-items:center;gap:7px;padding:0 13px;border-radius:999px;background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.2);color:#dbeafe;font-size:12px;font-weight:900}.page-links{display:flex;gap:7px;flex-wrap:wrap}.page-links a,.page-links span{min-width:38px;height:38px;display:grid;place-items:center;padding:0 11px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:12px;font-weight:950}.page-links a:hover,.page-links .active{color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb)}.modal-backdrop.show{opacity:.82!important;background:#02040d!important}.modal-dialog{max-width:860px!important}.modal-content{overflow:hidden;background:linear-gradient(145deg,#070914 0%,#0b1022 48%,#071b33 100%)!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:28px!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68),0 0 0 1px rgba(255,255,255,.06)!important}.modal-header{min-height:74px;align-items:center;background:linear-gradient(135deg,#0b1228,#132a5a 52%,#1d4ed8)!important;border:0!important;padding:18px 22px!important}.modal-title{color:#fff!important;font-size:22px!important;font-weight:950!important}.modal .close{color:#fff!important;opacity:1!important;text-shadow:none!important;font-size:30px!important}.modal-body{position:relative;max-height:74vh;overflow:auto;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.035))!important;padding:18px!important;color:#fff!important}.modal-footer{border-color:rgba(255,255,255,.08)!important;background:rgba(3,7,18,.86)!important}.product-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.premium-field{display:block;margin:0;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.premium-field span{display:block;margin-bottom:9px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.premium-field small{display:block;margin-top:7px;color:#8da1c4;font-size:12px;font-weight:750}.field-wide{grid-column:1/-1}.premium-field .form-control,.premium-field select{height:46px!important;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.premium-field select option{background:#0b1022;color:#fff}.calc-preview{padding:14px;border-radius:22px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11)}.calc-head{display:flex;align-items:center;justify-content:space-between;gap:10px}.calc-head span{color:#7dd3fc;font-size:11px;font-weight:950;text-transform:uppercase}.calc-head b{color:#fde68a;font-size:18px;font-weight:950}.calc-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin-top:12px}.calc-grid div{padding:11px;border-radius:16px;background:rgba(4,8,20,.62);border:1px solid rgba(255,255,255,.08)}.calc-grid span{display:block;color:#8da1c4;font-size:10px;font-weight:950;text-transform:uppercase}.calc-grid b{display:block;margin-top:5px;color:#fff;font-size:12px;font-weight:950}.delete-modal{display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;padding:20px;background:rgba(2,4,13,.82);backdrop-filter:blur(10px)}.delete-box{width:380px;max-width:100%;padding:18px;border-radius:28px;background:linear-gradient(145deg,#070914,#0b1022 48%,#1e1022);border:1px solid rgba(244,63,94,.2);box-shadow:0 42px 120px rgba(0,0,0,.66)}.delete-icon{width:58px;height:58px;border-radius:21px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#fb7185,#e11d48);box-shadow:0 18px 38px rgba(225,29,72,.35)}.delete-icon svg{width:27px;height:27px}.delete-box h3{margin:14px 0 0;color:#fff;font-size:22px;font-weight:950}.delete-box p{margin:8px 0 0;color:#a8b3cf;font-size:13px;font-weight:750;line-height:1.55}.delete-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.delete-actions button,.delete-actions a{height:44px;border:0;border-radius:15px;display:flex;align-items:center;justify-content:center;color:#fff!important;font-weight:950}.delete-actions button{background:rgba(255,255,255,.09)}.delete-actions a{background:linear-gradient(135deg,#fb7185,#e11d48)}
@media(min-width:992px){body .header-navbar.navbar-horizontal{display:none!important}body .header-navbar.navbar-static-top{background:#05060d!important;border-bottom:1px solid rgba(255,255,255,.08)!important;box-shadow:none!important}body .header-navbar.navbar-static-top .nav-menu-main{display:none!important}body .navbar-brand .brand-text{color:#fff!important}.app-content.content{margin-left:292px!important;margin-top:0!important;background:#05060d!important}.content-wrapper{padding:22px!important;background:#05060d!important}.footer{margin-left:292px!important;background:#05060d!important;color:#94a3b8!important;border-top:1px solid rgba(255,255,255,.08)!important}.admin-side-panel{position:fixed;z-index:9;left:18px;top:84px;bottom:18px;width:252px;display:flex;flex-direction:column;padding:16px;border-radius:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 30px 90px rgba(0,0,0,.34);backdrop-filter:blur(22px);-webkit-backdrop-filter:blur(22px)}.side-brand{display:flex;align-items:center;gap:11px;padding:8px 8px 16px;border-bottom:1px solid rgba(255,255,255,.08)}.side-logo{width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#38bdf8,#2563eb 58%,#8b5cf6)}.side-logo svg{width:22px;height:22px}.side-brand b{display:block;color:#fff;font-size:15px;font-weight:950}.side-brand span{display:block;color:#94a3b8;font-size:11px;font-weight:700}.side-menu{display:grid;gap:7px;margin-top:14px;overflow:auto;scrollbar-width:none}.side-menu::-webkit-scrollbar{display:none}.side-link{height:44px;display:flex;align-items:center;gap:10px;padding:0 11px;border-radius:15px;color:#a8b3cf;font-size:13px;font-weight:850;transition:.2s}.side-link svg{width:18px;height:18px}.side-link:hover,.side-link.active{color:#fff;background:linear-gradient(135deg,rgba(56,189,248,.2),rgba(37,99,235,.18));box-shadow:inset 0 0 0 1px rgba(56,189,248,.16)}}
@media(max-width:991px){.admin-side-panel{display:none!important}.service-shell{padding:0}.service-hero{border-radius:24px;padding:18px}.service-hero-inner{display:block}.service-hero h1{font-size:30px}.hero-actions{margin-top:16px}.hero-action{width:100%;justify-content:center}.service-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.image-grid,.service-filter,.product-form-grid,.calc-grid{grid-template-columns:1fr}.field-wide{grid-column:auto}.board-head,.panel-head{display:block}.service-table-wrap{padding:14px 14px 0}.service-pagination{padding:14px}.footer{background:#05060d!important;color:#94a3b8!important}.content-wrapper{background:#05060d!important}}
@media(max-width:520px){.service-stats{grid-template-columns:1fr}.service-hero h1{font-size:28px}.service-tabs a{flex:1;justify-content:center}.image-box{grid-template-columns:1fr}.image-thumb{width:100%;height:120px}.delete-actions{grid-template-columns:1fr}}
</style>

<div class="service-bg-grid"></div>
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

<main class="service-shell">
    <section class="service-hero">
        <div class="service-hero-inner">
            <div>
                <span class="service-kicker"><i></i> Product Control</span>
                <h1>Data Produk</h1>
                <div class="hero-meta">
                    <span><?= number_format($total, 0, ',', '.'); ?> data tampil</span>
                    <span><?= number_format($category_count, 0, ',', '.'); ?> kategori</span>
                    <span><?= date('d M Y H:i'); ?> WIB</span>
                </div>
            </div>
            <div class="hero-actions">
                <a href="<?= admin_url('service/kategori.php'); ?>" class="hero-action secondary">
                    <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg>
                    Kategori
                </a>
                <button type="button" class="hero-action" onclick="bukaModalTambahProduk()">
                    <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    Tambah Produk
                </button>
            </div>
        </div>
    </section>

    <section class="service-stats" aria-label="Ringkasan produk">
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="3"/><path stroke-linecap="round" d="M8 10h8M8 14h5"/></svg></div><span>Total Produk</span><strong><?= number_format($total_products, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></div><span>Kategori</span><strong><?= number_format($category_count, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path stroke-linecap="round" d="M7 15h7M7 10h10"/></svg></div><span>Total Modal</span><strong>Rp <?= number_format($total_modal, 0, ',', '.'); ?></strong></article>
        <article class="stat-card"><div class="stat-icon"><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></div><span>Total Profit</span><strong>Rp <?= number_format($total_profit, 0, ',', '.'); ?></strong></article>
    </section>

    <section class="image-panel">
        <div class="panel-head">
            <div class="panel-title">
                <b>Asset Produk</b>
                <span>Banner dan gambar katalog</span>
            </div>
        </div>
        <form method="POST" action="<?= admin_url('service/?action=update_images'); ?>" enctype="multipart/form-data" class="image-form">
            <input type="hidden" name="action" value="update_images">
            <div class="image-grid">
                <div class="image-box">
                    <img class="image-thumb" src="<?= htmlspecialchars($app_images['plans_banner'] ?? ''); ?>" alt="">
                    <div>
                        <label>Banner Produk</label>
                        <input type="file" name="file_plans_banner" class="form-control" accept="image/*">
                        <input type="url" name="plans_banner" class="form-control" placeholder="URL gambar banner" value="<?= htmlspecialchars($app_images['plans_banner'] ?? ''); ?>">
                    </div>
                </div>
                <div class="image-box">
                    <img class="image-thumb" src="<?= htmlspecialchars($app_images['product_image'] ?? ''); ?>" alt="">
                    <div>
                        <label>Gambar Katalog</label>
                        <input type="file" name="file_product_image" class="form-control" accept="image/*">
                        <input type="url" name="product_image" class="form-control" placeholder="URL gambar produk" value="<?= htmlspecialchars($app_images['product_image'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            <div style="text-align:right;margin-top:12px">
                <button type="submit" class="panel-save">Simpan Asset</button>
            </div>
        </form>
    </section>

    <section class="service-board">
        <div class="board-head">
            <div class="board-title">
                <b>Produk Investasi</b>
                <span>Harga, profit, durasi, dan syarat</span>
            </div>
        </div>

        <div class="service-tabs">
            <a href="<?= admin_url('service/'); ?>" class="<?= !$q_kat ? 'active' : ''; ?>">Semua</a>
            <?php foreach ($semua_kat as $k): ?>
                <a href="<?= admin_url('service/?kategori=' . $k['id']); ?>" class="<?= $q_kat == $k['id'] ? 'active' : ''; ?>">
                    <?= htmlspecialchars($k['nama']); ?>
                    <?php if ($k['is_locked']): ?>Lock<?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" class="service-filter">
            <?php if ($q_kat): ?><input type="hidden" name="kategori" value="<?= $q_kat; ?>"><?php endif; ?>
            <label class="filter-field" aria-label="Jumlah baris">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 7h14M5 12h14M5 17h14"/></svg>
                <select name="row" id="sel-baris">
                    <?php foreach (['10','25','50','100'] as $b): ?>
                        <option value="<?= $b; ?>" <?= $per_hal == (int)$b ? 'selected' : ''; ?>><?= $b; ?> baris</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field" aria-label="Cari produk">
                <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="search" id="inp-cari" value="<?= htmlspecialchars($q_cari); ?>" placeholder="Cari nama produk...">
            </label>
            <button type="submit" class="filter-submit">Cari</button>
        </form>

        <?php if (mysqli_num_rows($rows) > 0): ?>
            <div class="service-table-wrap">
                <table class="service-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>ROI</th>
                            <th>Max</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($p = mysqli_fetch_assoc($rows)):
                        $roi = $p['harga'] > 0 ? round($p['total_profit'] / $p['harga'] * 100, 1) : 0;
                        $hapusUrl = admin_url('service/?action=delete&id=' . $p['id']);
                    ?>
                        <tr>
                            <td><span class="product-id">#<?= (int)$p['id']; ?></span></td>
                            <td class="product-name">
                                <b><?= htmlspecialchars($p['nama_produk']); ?></b>
                                <small><?= $p['to_buy'] ? 'Syarat: ' . htmlspecialchars($p['to_buy_nama'] ?? '-') : 'Tanpa syarat produk'; ?></small>
                            </td>
                            <td>
                                <span class="category-pill"><?= htmlspecialchars($p['kat_nama'] ?? '-'); ?></span>
                                <span class="lock-pill <?= $p['is_locked'] ? 'locked' : 'free'; ?>"><?= $p['is_locked'] ? 'Lock' : 'Bebas'; ?></span>
                            </td>
                            <td><div class="money-stack"><b>Rp <?= number_format((float)$p['harga'], 0, ',', '.'); ?></b><span>Rp <?= number_format((float)$p['profit_harian'], 0, ',', '.'); ?>/hari</span></div></td>
                            <td><?= (int)$p['masa_aktif']; ?> Hari</td>
                            <td><span class="roi-pill"><?= $roi; ?>%</span><br><small style="color:#86efac;font-weight:850">Rp <?= number_format((float)$p['total_profit'], 0, ',', '.'); ?></small></td>
                            <td><?= (int)$p['max_buy']; ?>x</td>
                            <td>
                                <div class="action-row">
                                    <button type="button" class="action-btn action-edit" title="Edit" onclick='bukaModalEditProduk(<?= json_encode($p, JSON_HEX_QUOT | JSON_HEX_APOS); ?>)'>
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                    </button>
                                    <button type="button" class="action-btn action-delete" title="Hapus" data-url="<?= htmlspecialchars($hapusUrl); ?>" data-name="<?= htmlspecialchars($p['nama_produk']); ?>" onclick="bukaModalHapusFromBtn(this)">
                                        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-service"><b>Data kosong</b><br>Tidak ada produk pada filter ini.</div>
        <?php endif; ?>

        <div class="service-pagination">
            <span class="total-chip">Total: <?= number_format($total, 0, ',', '.'); ?> data</span>
            <?php if ($hal_max > 1): ?>
                <div class="page-links">
                    <?php
                    $qs = ($q_kat ? '&kategori=' . $q_kat : '') . ($q_baris ? '&row=' . urlencode($q_baris) : '') . ($q_cari ? '&search=' . urlencode($q_cari) : '');
                    $pg = admin_url('service/') . '?page=%d' . $qs;
                    if ($hal_now > 1) {
                        echo '<a href="' . sprintf($pg, 1) . '">First</a>';
                        echo '<a href="' . sprintf($pg, $hal_now - 1) . '">&laquo;</a>';
                    }
                    for ($i = max(1, $hal_now - 2); $i <= min($hal_max, $hal_now + 2); $i++) {
                        echo $i === $hal_now
                            ? '<span class="active">' . $i . '</span>'
                            : '<a href="' . sprintf($pg, $i) . '">' . $i . '</a>';
                    }
                    if ($hal_now < $hal_max) {
                        echo '<a href="' . sprintf($pg, $hal_now + 1) . '">&raquo;</a>';
                        echo '<a href="' . sprintf($pg, $hal_max) . '">Last</a>';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<div class="modal fade" id="mod-tambah-produk" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="<?= admin_url('service/?action=add'); ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Produk</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body"><?php tplProduk('tp', $semua_kat, $semua_produk); ?></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-glow btn-bg-gradient-x-purple-blue">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="mod-edit-produk" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="<?= admin_url('service/?action=update'); ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="ep-id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Produk <span id="ep-label"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body"><?php tplProduk('ep', $semua_kat, $semua_produk); ?></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-glow btn-bg-gradient-x-blue-cyan">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="mod-hapus" class="delete-modal">
    <div class="delete-box">
        <div class="delete-icon">
            <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M10 11v6M14 11v6"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
        </div>
        <h3>Hapus Produk?</h3>
        <p id="mh-pesan">Produk akan dihapus permanen.</p>
        <div class="delete-actions">
            <button type="button" onclick="tutupHapus()">Batal</button>
            <a id="mh-url" href="#">Hapus</a>
        </div>
    </div>
</div>

<script>
function _rp(n){return 'Rp '+Math.round(n||0).toLocaleString('id-ID')}
function _pct(n){return parseFloat(n||0).toFixed(2)+'%'}
function hitungPrev(p){
    var h=parseFloat(document.getElementById(p+'-hrg').value)||0;
    var pc=parseFloat(document.getElementById(p+'-pct').value)||0;
    var m=parseInt(document.getElementById(p+'-msa').value)||0;
    var ids=['c-hrg','c-pct','c-ph','c-msa','c-tp','c-roi'];
    if(!h||!pc||!m){ids.forEach(function(k){document.getElementById(p+'-'+k).textContent='-'});return}
    var ph=h*pc/100;
    var tp=ph*m;
    var roi=tp/h*100;
    document.getElementById(p+'-c-hrg').textContent=_rp(h);
    document.getElementById(p+'-c-pct').textContent=pc+'%';
    document.getElementById(p+'-c-ph').textContent=_rp(ph);
    document.getElementById(p+'-c-msa').textContent=m+' hari';
    document.getElementById(p+'-c-tp').textContent=_rp(tp);
    document.getElementById(p+'-c-roi').textContent=_pct(roi);
}
function cekKat(p){
    var sel=document.getElementById(p+'-kat');
    var opt=sel.options[sel.selectedIndex];
    var dasar=opt&&opt.dataset.syarat==='1';
    var row=document.getElementById(p+'-to-buy-row');
    var info=document.getElementById(p+'-kat-info');
    if(row) row.style.display=dasar?'none':'block';
    if(info) info.textContent=dasar?'Kategori dasar':'';
}
function bukaModalHapusFromBtn(btn){
    document.getElementById('mh-pesan').textContent='Produk '+btn.dataset.name+' akan dihapus permanen.';
    document.getElementById('mh-url').href=btn.dataset.url;
    document.getElementById('mod-hapus').style.display='flex';
}
function tutupHapus(){document.getElementById('mod-hapus').style.display='none'}
document.getElementById('mod-hapus').addEventListener('click',function(e){if(e.target===this)tutupHapus()});
function bukaModalTambahProduk(){
    ['tp-nm','tp-hrg','tp-pct','tp-msa','tp-to-buy'].forEach(function(id){var el=document.getElementById(id);if(el)el.value=''});
    document.getElementById('tp-mxb').value='5';
    if(document.getElementById('tp-kat')) document.getElementById('tp-kat').selectedIndex=0;
    cekKat('tp');
    hitungPrev('tp');
    $('#mod-tambah-produk').modal('show');
}
function bukaModalEditProduk(d){
    document.getElementById('ep-id').value=d.id;
    document.getElementById('ep-label').textContent=d.nama_produk;
    document.getElementById('ep-nm').value=d.nama_produk;
    document.getElementById('ep-hrg').value=d.harga;
    document.getElementById('ep-pct').value=d.persentase;
    document.getElementById('ep-msa').value=d.masa_aktif;
    document.getElementById('ep-mxb').value=d.max_buy;
    var selKat=document.getElementById('ep-kat');
    for(var i=0;i<selKat.options.length;i++){if(selKat.options[i].value==d.kategori_id){selKat.selectedIndex=i;break}}
    cekKat('ep');
    var selTb=document.getElementById('ep-to-buy');
    var tbVal=d.to_buy?String(d.to_buy):'';
    for(var j=0;j<selTb.options.length;j++){if(selTb.options[j].value===tbVal){selTb.selectedIndex=j;break}}
    hitungPrev('ep');
    $('#mod-edit-produk').modal('show');
}
$(function(){
    $('#sel-baris').on('change',function(){
        var cari=document.getElementById('inp-cari');
        window.location.href='<?= admin_url('service/'); ?>?row='+this.value+'&search='+encodeURIComponent(cari?cari.value:'')+'<?= $q_kat ? '&kategori=' . $q_kat : ''; ?>';
    });
    $('form').on('submit',function(){$(this).find('[type="submit"]').prop('disabled',true)});
    cekKat('tp');cekKat('ep');
});
</script>

<?php require __DIR__ . '/../../app/views/layouts/footer_admin.php'; ?>
