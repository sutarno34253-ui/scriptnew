<?php
require_once __DIR__ . '/../app/config/mainconfig.php';
$sq = mysqli_query($db, "SELECT title FROM settings LIMIT 1");
$st = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name = htmlspecialchars($st['title'] ?? 'Platform');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title>Kebijakan Privasi — <?= $site_name ?></title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --c1:#6366f1;--c2:#8b5cf6;
  --grad:linear-gradient(135deg,var(--c1),var(--c2));
  --text:#0f172a;--muted:#64748b;
  --glass:rgba(255,255,255,0.6);
  --gb:rgba(255,255,255,0.85);
  --green:#10b981;
}
html,body{
  font-family:'Outfit',sans-serif;
  background:linear-gradient(150deg,#ede9fe 0%,#f5f3ff 50%,#e0e7ff 100%);
  color:var(--text);overscroll-behavior:none;min-height:100dvh;
}
body::before,body::after{content:'';position:fixed;border-radius:50%;z-index:0;pointer-events:none;filter:blur(90px);}
body::before{width:350px;height:350px;background:radial-gradient(circle,rgba(99,102,241,.25),rgba(139,92,246,.15));top:-100px;left:-80px;animation:orb1 9s ease-in-out infinite alternate;}
body::after{width:300px;height:300px;background:radial-gradient(circle,rgba(167,139,250,.2),rgba(196,181,253,.1));bottom:50px;right:-50px;animation:orb2 11s ease-in-out infinite alternate;}
@keyframes orb1{from{transform:translate(0,0) scale(1)}to{transform:translate(50px,30px) scale(1.1)}}
@keyframes orb2{from{transform:translate(0,0) scale(1)}to{transform:translate(-30px,-20px) scale(1.15)}}

.app{max-width:480px;margin:0 auto;min-height:100dvh;padding-bottom:48px;position:relative;z-index:1;}

/* TOP NAVBAR */
.topbar{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;}
.btn-back{
  width:44px;height:44px;border-radius:14px;background:var(--gb);border:1px solid rgba(255,255,255,0.9);
  display:flex;align-items:center;justify-content:center;color:var(--text);text-decoration:none;
  box-shadow:0 4px 12px rgba(99,102,241,0.08);backdrop-filter:blur(10px);
}
.tb-title{font-size:16px;font-weight:800;color:var(--text);}
.tb-spacer{width:44px;}

/* HERO BANNER */
.hero-banner{
  margin:0 16px 16px;padding:24px 20px;
  background:var(--glass);border:1px solid var(--gb);
  border-radius:24px;text-align:center;
  backdrop-filter:blur(30px);-webkit-backdrop-filter:blur(30px);
  box-shadow:0 8px 32px rgba(99,102,241,.12),0 2px 8px rgba(255,255,255,.8) inset;
  position:relative;overflow:hidden;
}
.hb-icon{
  width:64px;height:64px;border-radius:20px;margin:0 auto 16px;
  background:var(--grad);
  display:flex;align-items:center;justify-content:center;
  box-shadow:0 10px 20px rgba(99,102,241,0.3);font-size:28px;color:#fff;
}
.hb-name{font-size:24px;font-weight:900;color:var(--text);margin-bottom:6px;line-height:1.2;}
.hb-tag{
  display:inline-flex;align-items:center;padding:6px 12px;border-radius:12px;
  background:rgba(99,102,241,0.1);color:var(--c1);font-size:11px;font-weight:800;
  letter-spacing:0.5px;
}

/* CARDS */
.content-area{padding:0 16px;display:flex;flex-direction:column;gap:12px;}

.cb{
  background:var(--gb);border:1px solid rgba(255,255,255,1);
  border-radius:24px;padding:24px 20px;
  backdrop-filter:blur(24px);
  box-shadow:0 8px 24px rgba(99,102,241,0.06);
}
.cb-head{display:flex;align-items:center;gap:12px;margin-bottom:20px;border-bottom:1px dashed rgba(99,102,241,0.15);padding-bottom:16px;}
.cb-icon{
  width:44px;height:44px;border-radius:14px;background:rgba(99,102,241,0.1);
  color:var(--c1);display:flex;align-items:center;justify-content:center;
  font-size:18px;
}
.cb-title{font-size:16px;font-weight:900;color:var(--text);}
.cb-sub{font-size:11px;font-weight:600;color:var(--muted);margin-top:2px;}

.cb-text{font-size:13px;color:var(--muted);line-height:1.7;font-weight:500;}
.cb-text strong{color:var(--text);font-weight:800;}

.list-items{display:flex;flex-direction:column;gap:10px;margin-top:16px;}
.li-item{
  display:flex;align-items:flex-start;gap:12px;
  padding:14px;background:rgba(255,255,255,0.7);
  border:1px solid rgba(255,255,255,0.9);border-radius:16px;
}
.li-ico{width:28px;height:28px;border-radius:8px;background:var(--c1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0;}
.li-txt{font-size:12px;font-weight:500;color:var(--muted);line-height:1.6;}
.li-txt strong{color:var(--text);font-weight:800;display:block;margin-bottom:2px;}

.step-list{display:flex;flex-direction:column;gap:12px;margin-top:16px;}
.step-item{display:flex;align-items:flex-start;gap:12px;position:relative;}
.step-item:not(:last-child)::before{content:'';position:absolute;left:13px;top:28px;bottom:-12px;width:2px;background:rgba(99,102,241,0.15);border-radius:2px;}
.step-dot{width:28px;height:28px;border-radius:50%;background:rgba(99,102,241,0.15);color:var(--c1);font-size:11px;font-weight:900;display:flex;align-items:center;justify-content:center;flex-shrink:0;z-index:1;box-shadow:0 0 0 4px var(--gb);}
.step-txt{font-size:12px;color:var(--muted);line-height:1.6;font-weight:500;padding-top:4px;}

/* highlight */
.highlight{
  display:flex;gap:12px;align-items:flex-start;
  background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);
  border-radius:16px;padding:16px;margin-top:20px;
}
.highlight i{font-size:20px;color:var(--green);margin-top:2px;}
.highlight-txt{font-size:12px;color:#065f46;line-height:1.6;font-weight:600;}

/* Footer */
.pg-footer{margin-top:32px;text-align:center;padding:0 20px;}
.pg-logo{font-size:24px;color:var(--c1);margin-bottom:8px;}
.pg-name{font-size:14px;font-weight:800;color:var(--text);margin-bottom:4px;}
.pg-copy{font-size:11px;font-weight:500;color:var(--muted);}
</style>
</head>
<body>
<div class="app">

<!-- HEADER -->
<div class="topbar">
  <a href="javascript:history.back()" class="btn-back"><i class="fa-solid fa-chevron-left"></i></a>
  <div class="tb-title">Kebijakan Privasi</div>
  <div class="tb-spacer"></div>
</div>

<!-- HERO BANNER -->
<div class="hero-banner">
  <div class="hb-icon"><i class="fa-solid fa-file-shield"></i></div>
  <div class="hb-name">Kebijakan Privasi</div>
  <div class="hb-tag"><i class="fa-regular fa-clock" style="margin-right:6px;"></i> Diperbarui: <?= date('d F Y') ?></div>
</div>

<!-- CONTENT AREA -->
<div class="content-area">
  
  <div class="cb">
    <div class="cb-head">
      <div class="cb-icon"><i class="fa-solid fa-user-shield"></i></div>
      <div>
        <div class="cb-title">Komitmen Privasi Kami</div>
        <div class="cb-sub">Keamanan data Anda prioritas kami</div>
      </div>
    </div>
    <p class="cb-text">Privasi Anda adalah landasan kepercayaan kami. Dokumen ini menjelaskan dengan transparan bagaimana platform <strong><?= $site_name ?></strong> mengumpulkan, mengelola, melindungi, serta memanfaatkan informasi pribadi Anda dalam memberikan pelayanan terbaik.</p>
  </div>

  <div class="cb">
    <div class="cb-head">
      <div class="cb-icon" style="background:rgba(245,158,11,0.1);color:#d97706;"><i class="fa-solid fa-server"></i></div>
      <div>
        <div class="cb-title">Data yang Dikumpulkan</div>
        <div class="cb-sub">Informasi spesifik demi fungsionalitas</div>
      </div>
    </div>
    <div class="list-items">
      <div class="li-item">
        <div class="li-ico"><i class="fa-solid fa-address-card"></i></div>
        <div class="li-txt"><strong>Identitas & Kontak</strong> Nomor handphone, email, kata sandi terenkripsi, dan nama pengguna Anda.</div>
      </div>
      <div class="li-item">
        <div class="li-ico"><i class="fa-solid fa-wallet"></i></div>
        <div class="li-txt"><strong>Aktivitas Transaksi</strong> Riwayat deposit, mutasi saldo, pembelian produk investasi, dan riwayat withdraw.</div>
      </div>
      <div class="li-item">
        <div class="li-ico"><i class="fa-solid fa-desktop"></i></div>
        <div class="li-txt"><strong>Log Perangkat</strong> Alamat IP, jenis browser, serta riwayat interaksi guna keperluan audit dan deteksi penipuan.</div>
      </div>
    </div>
  </div>

  <div class="cb">
    <div class="cb-head">
      <div class="cb-icon" style="background:rgba(16,185,129,0.1);color:#059669;"><i class="fa-solid fa-gears"></i></div>
      <div>
        <div class="cb-title">Tujuan Penggunaan</div>
        <div class="cb-sub">Bagaimana kami menggunakan data Anda</div>
      </div>
    </div>
    <div class="step-list">
      <div class="step-item">
        <div class="step-dot">1</div>
        <div class="step-txt">Memverifikasi keabsahan profil demi mencegah manipulasi dan penipuan (Fraud Prevention).</div>
      </div>
      <div class="step-item">
        <div class="step-dot">2</div>
        <div class="step-txt">Menghitung keuntungan ROI secara otomatis dan memastikan pembayaran dividen masuk ke akun yang benar.</div>
      </div>
      <div class="step-item">
        <div class="step-dot">3</div>
        <div class="step-txt">Memberikan pelayanan bantuan teknis (Customer Service) yang cepat dan akurat.</div>
      </div>
    </div>
  </div>

  <div class="cb">
    <div class="cb-head">
      <div class="cb-icon"><i class="fa-solid fa-handshake-angle"></i></div>
      <div>
        <div class="cb-title">Kerahasiaan Pihak Ketiga</div>
        <div class="cb-sub">Aman dari penyalahgunaan</div>
      </div>
    </div>
    <p class="cb-text">Infrastruktur sekuritas kami dilengkapi dengan standar enkripsi canggih (SSL/TLS). Semua pertukaran data diamankan sepenuhnya di balik firewall ketat kami.</p>
    
    <div class="highlight">
      <i class="fa-solid fa-circle-check"></i>
      <div class="highlight-txt">Kami berjanji secara mutlak untuk <strong>TIDAK AKAN</strong> memperjualbelikan, menyewakan, atau mendistribusikan data sensitif Anda kepada pihak eksternal demi tujuan periklanan manapun.</div>
    </div>
  </div>

</div>

<!-- FOOTER -->
<div class="pg-footer">
  <div class="pg-logo"><i class="fa-solid fa-file-shield"></i></div>
  <div class="pg-name"><?= $site_name ?></div>
  <div class="pg-copy">&copy; <?= date('Y') ?> <?= $site_name ?>. All Rights Reserved.</div>
</div>

</div>
</body>
</html>