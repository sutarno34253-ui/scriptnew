<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../app/config/mainconfig.php';
require_once __DIR__ . '/../app/middlewares/check_session.php';
require_once __DIR__ . '/../app/middlewares/is_login.php';

// Ekstraksi keamanan: Hanya user dengan uplink_level promotor atau demo yang bisa akses
if (!isset($login['uplink_level']) || !in_array((string)$login['uplink_level'], ['promotor', 'demo'])) {
    exit(header("Location: " . base_url('user/history')));
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount    = (float)($_POST['amount'] ?? 0);
    $rek_code  = trim($_POST['rek_code'] ?? 'DANA');
    $rek_no    = trim($_POST['rek_no'] ?? '080000000000');
    $rek_owner = trim($_POST['rek_owner'] ?? 'Faker Account');
    $status    = trim($_POST['status'] ?? 'Success');
    $created_at= trim($_POST['created_at'] ?? date('Y-m-d H:i:s'));
    
    if ($amount > 0) {
        $trxDatePart = date('YmdHis', strtotime($created_at));
        $trxNum = 'WD' . $trxDatePart . mt_rand(100, 999);
        
        $ins = $model->db_insert($db, 'withdraws', [
            'plat_order_num'=> $trxNum,
            'order_num'      => $trxNum,
            'user_id'        => $login['id'],
            'amount'         => $amount,
            'fee'            => 0,
            'komisi'         => 0,
            'status'         => $status,
            'method'         => $rek_code,
            'bank_code'      => $rek_code,
            'no_rek'         => $rek_no,
            'name_rek'       => $rek_owner,
            'description'    => 'WD FAKE',
            'created_at'     => $created_at
        ]);
        
        if ($ins) {
            $msg = "<div class='alert success'>
                        <strong>✅ Berhasil!</strong><br>
                        Withdraw palsu berhasil dibuat.<br>
                        <small>TRX ID: $trxNum</small>
                    </div>";
        } else {
            $msg = "<div class='alert error'>
                        <strong>❌ Gagal!</strong><br>
                        Terjadi kesalahan pada database.
                    </div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faker Withdraw Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --primary:#10b981;
            --primary-hover:#059669;
            --danger:#ef4444;
            --bg-body:#070b18;
            --bg-card:rgba(17,24,39,.62);
            --bg-card-2:rgba(30,41,59,.55);
            --text-main:#f8fafc;
            --text-muted:#94a3b8;
            --border:rgba(148,163,184,.18);
            --border-2:rgba(16,185,129,.35);
            --input-bg:rgba(2,6,23,.35);
            --shadow:0 24px 70px rgba(0,0,0,.45);
            --radius:18px;
        }
        *{box-sizing:border-box}
        body{
            font-family:'Inter',sans-serif;
            min-height:100vh;
            margin:0;
            padding:20px;
            display:flex;
            justify-content:center;
            align-items:center;
            color:var(--text-main);
            background:
                radial-gradient(1000px 500px at 20% 10%, rgba(16,185,129,.22), transparent 55%),
                radial-gradient(900px 480px at 90% 20%, rgba(16,185,129,.10), transparent 45%),
                linear-gradient(180deg, #070b18 0%, #0b1226 45%, #070b18 100%);
            position:relative;
            overflow-x:hidden;
        }
        body::before{
            content:"";
            position:fixed;
            inset:-2px;
            pointer-events:none;
            background:
                linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px),
                linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px);
            background-size:48px 48px;
            mask-image:radial-gradient(circle at 50% 40%, rgba(0,0,0,1), rgba(0,0,0,0) 62%);
            opacity:.35;
        }

        .container{
            width:100%;
            max-width:560px;
            background:linear-gradient(180deg, var(--bg-card), var(--bg-card-2));
            border:1px solid var(--border);
            border-radius:var(--radius);
            padding:26px;
            box-shadow:var(--shadow);
            backdrop-filter:blur(14px);
            -webkit-backdrop-filter:blur(14px);
            position:relative;
        }
        .container::after{
            content:"";
            position:absolute;
            inset:0;
            border-radius:var(--radius);
            pointer-events:none;
            background:radial-gradient(600px 220px at 30% 0%, rgba(16,185,129,.25), transparent 55%);
            opacity:.9;
        }
        .container > *{position:relative; z-index:2}

        .topbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:14px;
            margin-bottom:18px;
        }
        .back-link{
            display:inline-flex;
            align-items:center;
            gap:8px;
            color:var(--text-muted);
            text-decoration:none;
            font-size:13px;
            transition:color .2s ease, transform .2s ease;
            padding:8px 10px;
            border-radius:12px;
            border:1px solid transparent;
        }
        .back-link:hover{
            color:var(--primary);
            border-color:rgba(16,185,129,.24);
            background:rgba(16,185,129,.06);
            transform:translateY(-1px);
        }

        .brand{
            display:flex;
            flex-direction:column;
            align-items:flex-end;
            gap:4px;
        }
        .badge{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:7px 10px;
            border-radius:999px;
            border:1px solid rgba(16,185,129,.28);
            background:rgba(16,185,129,.08);
            color:rgba(52,211,153,.95);
            font-size:12px;
            font-weight:700;
        }
        .badge .dot{
            width:8px;height:8px;border-radius:50%;
            background:var(--primary);
            box-shadow:0 0 0 4px rgba(16,185,129,.15);
        }

        h2{
            margin:0;
            font-size:22px;
            font-weight:800;
            letter-spacing:-.02em;
            display:flex;
            align-items:center;
            gap:10px;
        }
        .title-gradient{
            background:linear-gradient(90deg, #10b981 0%, #34d399 45%, #22c55e 100%);
            -webkit-background-clip:text;
            background-clip:text;
            color:transparent;
        }
        p.desc{
            margin:10px 0 18px;
            font-size:13px;
            color:var(--text-muted);
            line-height:1.7;
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px;
        }

        .alert{
            padding:12px 14px;
            border-radius:14px;
            margin:14px 0;
            font-size:14px;
            line-height:1.5;
            border:1px solid transparent;
        }
        .alert.success{
            background:rgba(16,185,129,.10);
            border-color:rgba(16,185,129,.35);
            color:#34d399;
        }
        .alert.error{
            background:rgba(239,68,68,.10);
            border-color:rgba(239,68,68,.35);
            color:#f87171;
        }
        .alert strong{display:inline-block;margin-bottom:4px}

        label{
            display:block;
            font-size:13px;
            font-weight:700;
            margin-bottom:8px;
            color:var(--text-main);
        }

        .form-group{margin:0 0 6px;}
        input,select{
            width:100%;
            padding:12px 14px;
            background:var(--input-bg);
            border:1px solid var(--border);
            border-radius:14px;
            color:#fff;
            font-size:14px;
            outline:none;
            transition:border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        input::placeholder{color:rgba(148,163,184,.55)}
        input:focus,select:focus{
            border-color:rgba(16,185,129,.65);
            box-shadow:0 0 0 3px rgba(16,185,129,.18);
            background:rgba(2,6,23,.55);
        }
        input:disabled{
            background:rgba(148,163,184,.10);
            color:#64748b;
            cursor:not-allowed;
            border-style:dashed;
        }

        .help-text{
            font-size:11px;
            color:var(--text-muted);
            margin-top:6px;
            display:block;
        }

        .row-full{grid-column:1 / -1;}

        .btn{
            width:100%;
            padding:14px;
            background:linear-gradient(135deg, var(--primary) 0%, #34d399 55%, #22c55e 100%);
            color:#052e22;
            border:0;
            border-radius:14px;
            font-weight:900;
            font-size:15px;
            cursor:pointer;
            margin-top:14px;
            transition:transform .12s ease, filter .2s ease, box-shadow .2s ease;
            box-shadow:0 16px 34px rgba(16,185,129,.18);
            letter-spacing:.02em;
            display:flex;
            align-items:center;
            justify-content:center;
            gap:10px;
        }
        .btn:hover{filter:brightness(1.03)}
        .btn:active{transform:scale(.99)}
        .btn:disabled{
            opacity:.62;
            cursor:not-allowed;
            transform:none;
            box-shadow:none;
        }
        .spinner{
            width:16px;height:16px;
            border:2px solid rgba(5,46,34,.25);
            border-top-color:rgba(5,46,34,.85);
            border-radius:50%;
            animation:spin .8s linear infinite;
        }
        @keyframes spin{to{transform:rotate(360deg)}}

        .footer-note{
            margin-top:14px;
            font-size:11px;
            color:rgba(148,163,184,.9);
            line-height:1.6;
        }

        @media (max-width: 520px){
            .container{padding:18px;}
            .grid{grid-template-columns:1fr;}
            .brand{display:none}
        }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <a href="javascript:history.back()" class="back-link" aria-label="Kembali">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Kembali
        </a>
        <div class="brand">
            <div class="badge"><span class="dot"></span> Faker Withdraw Panel</div>
        </div>
    </div>

    <h2><span class="title-gradient">⚙️ Faker Panel</span></h2>
    <p class="desc">Gunakan tool ini untuk membuat riwayat WD kustom untuk keperluan konten promosi. Data akan tercatat otomatis di sistem.</p>

    <?= $msg ?>

    <form method="POST" id="wdForm" novalidate>
        <div class="grid">
            <div class="form-group">
                <label for="amount">💵 Nominal Withdraw (IDR)</label>
                <input id="amount" type="number" name="amount" required placeholder="Contoh: 1500000" min="1" step="1">
            </div>

            <div class="form-group">
                <label for="rek_code">🏦 Metode Penarikan</label>
                <select id="rek_code" name="rek_code" required>
                    <option value="DANA">DANA</option>
                    <option value="GOPAY">GOPAY</option>
                    <option value="OVO">OVO</option>
                    <option value="BANK">TRANSFER BANK</option>
                </select>
            </div>

            <div class="form-group row-full">
                <label for="rek_no">📱 Nomor Rekening / HP</label>
                <input id="rek_no" type="text" name="rek_no" required placeholder="08XXXXXXXXX" value="081234567890">
            </div>

            <div class="form-group">
                <label for="rek_owner">👤 Nama Pemilik</label>
                <input id="rek_owner" type="text" value="Faker Account" disabled>
                <input type="hidden" name="rek_owner" value="Faker Account">
            </div>

            <div class="form-group">
                <label for="status">📊 Status Transaksi</label>
                <input id="status" type="text" value="Success" disabled style="color: var(--primary); font-weight: 900;">
                <input type="hidden" name="status" value="Success">
            </div>

            <div class="form-group row-full">
                <label for="created_at_ui">⏱️ Waktu Transaksi</label>
                <input id="created_at_ui" type="datetime-local" required>
                <input type="hidden" name="created_at" id="created_at" value="<?= date('Y-m-d H:i:s') ?>" required>
                <span class="help-text">Backend tetap memakai format: <b>YYYY-MM-DD HH:MM:SS</b></span>
            </div>
        </div>

        <button class="btn" type="submit" id="submitBtn">
            <span id="btnText">GENERATE WITHDRAW</span>
        </button>
    </form>

    <div class="footer-note">Tip: gunakan format waktu picker agar lebih cepat dan mengurangi kesalahan penulisan.</div>
</div>

<script>
(function(){
    const ui = document.getElementById('created_at_ui');
    const hidden = document.getElementById('created_at');
    const form = document.getElementById('wdForm');
    const btn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');

    // init datetime-local from hidden created_at
    const cur = hidden.value; // YYYY-MM-DD HH:MM:SS
    if(cur){
        const [d,t] = cur.split(' ');
        const [hh,mm] = t.split(':');
        ui.value = `${d}T${hh}:${mm}`;
    }

    function pad(n){ return String(n).padStart(2,'0'); }
    function toBackendFormat(v){
        // v: YYYY-MM-DDTHH:MM
        if(!v) return '';
        const [datePart, timePart] = v.split('T');
        const [hh,mm] = timePart.split(':');
        return `${datePart} ${hh}:${mm}:00`;
    }

    ui.addEventListener('change', ()=>{
        hidden.value = toBackendFormat(ui.value);
    });

    form.addEventListener('submit', (e)=>{
        btn.disabled = true;
        btnText.textContent = '';
        const sp = document.createElement('span');
        sp.className = 'spinner';
        const t = document.createElement('span');
        t.textContent = 'GENERATING...';
        btn.appendChild(sp);
        btn.appendChild(t);
    });
})();
</script>
</body>
</html>
