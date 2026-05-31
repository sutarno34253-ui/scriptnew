<?php
require_once __DIR__ . '/../app/config/mainconfig.php';

$sq = mysqli_query($db, "SELECT * FROM settings LIMIT 1");
$st = $sq ? mysqli_fetch_assoc($sq) : [];
$site_name_raw = $st['title'] ?? 'Platform';
$site_name = htmlspecialchars($site_name_raw);
$web_logo = trim((string)($st['web_logo'] ?? ''));
$logo_src = $web_logo !== '' ? base_url('assets/images/' . $web_logo) : base_url('assets/logo.png');
$tg_link = $st['link_telegram'] ?? '#';
$tg_admin = $st['telegram_admin'] ?? '#';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=5.0,viewport-fit=cover">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<meta name="ui-version" content="about-radical-dana-20260521">
<title>Tentang Kami - <?= $site_name ?></title>
<link rel="apple-touch-icon" href="<?= htmlspecialchars($logo_src) ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= htmlspecialchars($logo_src) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#eef8ff;--paper:#fff;--ink:#061a38;--muted:#71839b;--blue:#0878f3;--cyan:#21c2ff;--navy:#061a38;--line:#d9edff;--ok:#10b981;--warn:#f59e0b}
html,body{min-height:100dvh;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);background:linear-gradient(180deg,#dff5ff 0%,#f8fcff 48%,#edf8ff 100%);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 8% 0%,rgba(33,194,255,.32),transparent 30%),radial-gradient(circle at 95% 12%,rgba(8,120,243,.18),transparent 32%),linear-gradient(90deg,rgba(5,98,210,.04) 1px,transparent 1px),linear-gradient(rgba(5,98,210,.04) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;mask-image:linear-gradient(180deg,#000 0%,rgba(0,0,0,.62) 58%,transparent 100%)}
a{text-decoration:none;color:inherit}button{font:inherit;border:0;background:none;color:inherit}button,a{-webkit-tap-highlight-color:transparent}svg{width:20px;height:20px;display:block}
.about-app{position:relative;z-index:1;width:min(100%,480px);min-height:100dvh;margin:0 auto;padding:calc(12px + env(safe-area-inset-top)) 12px 42px}
.hero{position:relative;overflow:hidden;border-radius:34px;padding:12px;background:linear-gradient(135deg,#0789ff 0%,#0667da 54%,#06409c 112%);box-shadow:0 28px 70px rgba(6,96,210,.25)}
.hero::before{content:"";position:absolute;right:-78px;top:-92px;width:248px;height:248px;border-radius:50%;border:40px solid rgba(255,255,255,.15)}.hero::after{content:"";position:absolute;left:-42px;bottom:-72px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.08)}
.topbar{position:relative;z-index:2;display:grid;grid-template-columns:44px 1fr 44px;gap:10px;align-items:center}.top-btn,.brand-logo{width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;background:rgba(255,255,255,.16);box-shadow:inset 0 0 0 1px rgba(255,255,255,.24)}.brand-logo{overflow:hidden;background:#fff;padding:4px}.brand-logo img{width:100%;height:100%;border-radius:50%;object-fit:cover}.top-copy small{display:block;color:rgba(255,255,255,.72);font-size:10px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.top-copy strong{display:block;margin-top:4px;color:#fff;font-size:19px;line-height:1.05;font-weight:900;letter-spacing:-.04em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hero-main{position:relative;z-index:1;margin-top:17px;padding:15px;border-radius:28px;color:#fff;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px)}
.brand-row{display:grid;grid-template-columns:70px 1fr;gap:13px;align-items:center}.brand-mark{width:70px;height:70px;border-radius:28px;display:grid;place-items:center;background:#fff;box-shadow:0 18px 32px rgba(0,0,0,.14);overflow:hidden;padding:6px}.brand-mark img{width:100%;height:100%;border-radius:22px;object-fit:cover}.brand-copy small{height:30px;display:inline-flex;align-items:center;gap:7px;padding:0 11px;border-radius:999px;background:#fff;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.brand-copy h1{margin-top:11px;font-size:30px;line-height:1.02;font-weight:950;letter-spacing:-.07em;word-break:break-word}.brand-copy p{margin-top:8px;color:rgba(255,255,255,.76);font-size:12px;line-height:1.5;font-weight:750}
.commit-suite{position:relative;margin-top:14px;border-radius:30px;background:linear-gradient(180deg,#ffffff,#f4fbff);border:1px solid rgba(255,255,255,.92);box-shadow:0 24px 54px rgba(6,74,160,.14);overflow:hidden}.commit-suite::before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(7,135,255,.08),transparent 38%,rgba(33,194,255,.1));pointer-events:none}.commit-card{position:relative;margin:10px;padding:13px;border-radius:25px;color:#fff;background:linear-gradient(135deg,#071d3b 0%,#075fca 60%,#08a9ff 118%);box-shadow:0 22px 42px rgba(6,96,210,.22);overflow:hidden}.commit-card::before{content:"";position:absolute;right:-54px;top:-70px;width:178px;height:178px;border-radius:50%;border:32px solid rgba(255,255,255,.13)}.commit-card::after{content:"";position:absolute;right:18px;bottom:18px;width:46px;height:46px;border-radius:18px;background:#fff;box-shadow:0 16px 30px rgba(0,0,0,.16)}.commit-copy{position:relative;z-index:1;max-width:calc(100% - 72px)}.commit-copy span{display:block;color:rgba(255,255,255,.65);font-size:10px;font-weight:950;letter-spacing:.14em;text-transform:uppercase}.commit-copy b{display:block;margin-top:7px;font-size:18px;line-height:1.22;font-weight:950;letter-spacing:-.03em}.commit-emblem{position:absolute;right:18px;bottom:18px;z-index:1;width:46px;height:46px;border-radius:18px;display:grid;place-items:center;color:#0878f3;background:#fff;box-shadow:0 16px 30px rgba(0,0,0,.16)}.commit-emblem::before{content:"";position:absolute;inset:7px;border-radius:13px;border:1px solid #cce8ff}.commit-emblem svg{position:relative;z-index:1;width:24px;height:24px;stroke-width:2.6}.commit-metrics{position:relative;z-index:1;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding:0 10px 10px}.metric{display:grid;grid-template-columns:44px 1fr;gap:9px;align-items:center;min-height:66px;padding:8px;border-radius:20px;background:linear-gradient(180deg,#fbfeff,#eef8ff);border:1px solid #d7ecff;box-shadow:inset 0 1px 0 rgba(255,255,255,.96),0 10px 24px rgba(6,74,160,.07)}.metric-icon{position:relative;width:44px;height:44px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#27c8ff 0%,#0878f3 54%,#0457bf 100%);box-shadow:0 13px 24px rgba(7,120,243,.24),inset 0 1px 0 rgba(255,255,255,.38);overflow:hidden}.metric-icon::before{content:"";position:absolute;inset:6px;border-radius:13px;border:1px solid rgba(255,255,255,.42)}.metric-icon::after{content:"";position:absolute;right:-8px;top:-10px;width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.22)}.metric-icon svg{position:relative;z-index:1;width:25px;height:25px;stroke-width:2.9}.metric-glyph{position:relative;z-index:1;color:#fff;font-size:16px;line-height:1;font-weight:950;letter-spacing:-.06em;text-transform:none}.metric-copy{min-width:0}.metric-copy b{display:block;color:#061a38;font-size:13px;line-height:1;font-weight:950;letter-spacing:-.02em;text-transform:none}.metric-copy small{display:block;margin-top:5px;color:#71839b;font-size:8px;line-height:1.25;font-weight:950;text-transform:uppercase;letter-spacing:.08em}
.panel{margin-top:12px;border-radius:28px;background:#fff;border:1px solid var(--line);box-shadow:0 20px 46px rgba(6,74,160,.09);overflow:hidden}.panel-pad{padding:14px}.panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:12px}.panel-title span{display:block;color:#0875e8;font-size:10px;font-weight:900;letter-spacing:.13em;text-transform:uppercase}.panel-title b{display:block;margin-top:4px;font-size:18px;line-height:1.08;font-weight:950;letter-spacing:-.04em}.panel-head p{margin-top:6px;color:#71839b;font-size:11px;line-height:1.5;font-weight:750}.mini-badge{height:31px;display:inline-flex;align-items:center;gap:6px;padding:0 10px;border-radius:999px;color:#0875e8;background:#eef8ff;font-size:10px;font-weight:900;white-space:nowrap}
.story-card{padding:14px;border-radius:24px;color:#fff;background:linear-gradient(135deg,#071d3b 0%,#075fca 66%,#08a9ff 120%);box-shadow:0 22px 48px rgba(6,96,210,.18);position:relative;overflow:hidden}.story-card::before{content:"";position:absolute;right:-56px;top:-72px;width:180px;height:180px;border-radius:50%;border:31px solid rgba(255,255,255,.12)}.story-card p{position:relative;z-index:1;color:rgba(255,255,255,.78);font-size:12px;line-height:1.75;font-weight:750}.story-card strong{color:#fff}
.principle-list{display:grid;gap:9px}.principle{position:relative;display:grid;grid-template-columns:48px 1fr;gap:11px;align-items:center;padding:10px 12px;border-radius:21px;background:linear-gradient(135deg,#fff,#f3fbff);border:1px solid #dbeeff;box-shadow:inset 0 1px 0 rgba(255,255,255,.9);overflow:hidden}.principle::after{content:"";position:absolute;right:-28px;top:-34px;width:92px;height:92px;border-radius:50%;background:radial-gradient(circle,rgba(8,135,255,.14),rgba(8,135,255,0) 68%);pointer-events:none}.principle-icon{position:relative;width:48px;height:48px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22c1ff 0%,#0878f3 54%,#0458bf 100%);box-shadow:0 14px 26px rgba(7,120,243,.24),inset 0 1px 0 rgba(255,255,255,.35)}.principle-icon::before{content:"";position:absolute;inset:7px;border-radius:14px;border:1px solid rgba(255,255,255,.38)}.principle-icon svg{position:relative;z-index:1;width:22px;height:22px}.principle-copy{position:relative;z-index:1}.principle-copy b{display:block;font-size:13px;font-weight:950}.principle-copy small{display:block;margin-top:4px;color:#71839b;font-size:11px;line-height:1.45;font-weight:750}
.feature-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.feature{min-height:132px;padding:12px;border-radius:22px;background:linear-gradient(180deg,#f7fcff,#eef8ff);border:1px solid #dcefff}.feature-icon{width:42px;height:42px;border-radius:17px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#22b9ff,#0666d8);box-shadow:0 12px 22px rgba(7,120,243,.2)}.feature b{display:block;margin-top:10px;font-size:12px;line-height:1.25;font-weight:950}.feature small{display:block;margin-top:5px;color:#71839b;font-size:10px;line-height:1.55;font-weight:750}
.notice{display:grid;grid-template-columns:46px 1fr;gap:11px;margin-top:12px;padding:12px;border-radius:24px;background:#fff9eb;border:1px solid #fde7b4;box-shadow:0 18px 38px rgba(245,158,11,.08)}.notice-icon{width:46px;height:46px;border-radius:18px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,#fbbf24,#f59e0b)}.notice b{display:block;font-size:14px;font-weight:950}.notice p{margin-top:4px;color:#7b6744;font-size:11px;line-height:1.55;font-weight:750}
.contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.contact-btn{min-height:58px;display:flex;align-items:center;justify-content:center;gap:8px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#20b8ff,#0878f3 52%,#044fb4);box-shadow:0 14px 28px rgba(7,135,255,.2);font-size:12px;font-weight:950}.contact-btn.secondary{color:#0875e8;background:#eef8ff;box-shadow:none;border:1px solid #d8edff}
.footer{margin-top:14px;text-align:center;color:#71839b;font-size:11px;line-height:1.5;font-weight:750}.footer-logo{width:56px;height:56px;margin:0 auto 10px;border-radius:22px;padding:5px;background:#fff;border:1px solid var(--line);box-shadow:0 14px 28px rgba(6,74,160,.08);overflow:hidden}.footer-logo img{width:100%;height:100%;border-radius:17px;object-fit:cover}.footer b{display:block;color:#061a38;font-size:14px;font-weight:950}
@media(max-width:390px){.about-app{padding-left:10px;padding-right:10px}.brand-row,.commit-metrics,.feature-grid,.contact-grid{grid-template-columns:1fr}.brand-mark{width:64px;height:64px}.mini-badge{display:none}.commit-copy{max-width:100%}.commit-card::after{display:none}}
@media(min-width:700px){.about-app{padding-top:28px}}
</style>
</head>
<body>
<main class="about-app">
  <section class="hero">
    <header class="topbar">
      <a href="javascript:history.back()" class="top-btn" aria-label="Kembali">
        <svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="top-copy">
        <small>Brand Profile</small>
        <strong>Tentang <?= $site_name ?></strong>
      </div>
      <a href="<?= base_url('index') ?>" class="brand-logo" aria-label="<?= $site_name ?>">
        <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= $site_name ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
      </a>
    </header>

    <div class="hero-main">
      <div class="brand-row">
        <div class="brand-mark">
          <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= $site_name ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'">
        </div>
        <div class="brand-copy">
          <small>
            <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg>
            Mobile Finance
          </small>
          <h1><?= $site_name ?></h1>
          <p>Platform investasi digital dengan pengalaman mobile yang rapi, cepat, dan terasa premium untuk memantau aktivitas finansial harian.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="commit-suite">
    <div class="commit-card">
      <div class="commit-copy">
        <span>Komitmen Utama</span>
        <b>Transparansi data, alur yang mudah dipahami, dan tampilan yang nyaman digunakan setiap hari.</b>
      </div>
      <span class="commit-emblem">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/></svg>
      </span>
    </div>
    <div class="commit-metrics">
      <article class="metric">
        <span class="metric-icon"><span class="metric-glyph">24</span></span>
        <span class="metric-copy"><b>24/7</b><small>Akses mobile</small></span>
      </article>
      <article class="metric">
        <span class="metric-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13h3l2-5 4 10 2-5h5"/><circle cx="18" cy="7" r="2.2" fill="currentColor" stroke="none"/></svg></span>
        <span class="metric-copy"><b>Realtime</b><small>Ringkasan akun</small></span>
      </article>
      <article class="metric">
        <span class="metric-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/></svg></span>
        <span class="metric-copy"><b>Aman</b><small>Kontrol akun</small></span>
      </article>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title">
          <span>Profil Brand</span>
          <b>Ruang Finansial Digital</b>
          <p>Dirancang untuk membuat aktivitas investasi terasa lebih tertata dan mudah dipantau dari ponsel.</p>
        </div>
        <span class="mini-badge">
          <svg fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
          Fokus
        </span>
      </div>
      <div class="story-card">
        <p><strong><?= $site_name ?></strong> hadir untuk memberi pengalaman investasi yang lebih bersih, modern, dan nyaman digunakan. Setiap bagian dirancang agar pengguna bisa melihat informasi penting, mengikuti aktivitas akun, dan memahami alur finansial tanpa tampilan yang membingungkan.</p>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title">
          <span>Pilar Layanan</span>
          <b>Arah Pengembangan</b>
          <p>Tiga prinsip utama yang menjadi dasar pengalaman pengguna.</p>
        </div>
      </div>
      <div class="principle-list">
        <div class="principle">
          <span class="principle-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 16V9m5 7V5m5 11v-4"/></svg></span>
          <span class="principle-copy"><b>Pertumbuhan terukur</b><small>Data saldo, profit, dan aktivitas disajikan agar lebih mudah dipahami.</small></span>
        </div>
        <div class="principle">
          <span class="principle-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.55-2.93 8.5-7 10-4.07-1.5-7-5.45-7-10V6l7-3z"/></svg></span>
          <span class="principle-copy"><b>Kontrol akun</b><small>Rute deposit, withdraw, dan profil ditata untuk membantu pengguna bergerak cepat.</small></span>
        </div>
        <div class="principle">
          <span class="principle-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/></svg></span>
          <span class="principle-copy"><b>Pengalaman mobile</b><small>Tampilan dibuat ringan, ringkas, dan tetap terasa premium di layar kecil.</small></span>
        </div>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title">
          <span>Lapisan Platform</span>
          <b>Keunggulan Pengalaman</b>
        </div>
      </div>
      <div class="feature-grid">
        <div class="feature"><span class="feature-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 11v5m0-8h.01"/><circle cx="12" cy="12" r="9"/></svg></span><b>Informasi jelas</b><small>Konten disusun singkat agar mudah dipindai.</small></div>
        <div class="feature"><span class="feature-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg></span><b>Akses cepat</b><small>Navigasi utama dibuat langsung ke kebutuhan pengguna.</small></div>
        <div class="feature"><span class="feature-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="3"/><path stroke-linecap="round" d="M8 11h8M8 15h5"/></svg></span><b>Rute finansial</b><small>Deposit, withdraw, dan rekening berada dalam alur yang tertata.</small></div>
        <div class="feature"><span class="feature-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13a8 8 0 0116 0v3a3 3 0 01-3 3h-2"/><path stroke-linecap="round" d="M7 14v2m10-2v2"/></svg></span><b>Dukungan akun</b><small>Pengguna dapat mengakses bantuan resmi saat diperlukan.</small></div>
      </div>
    </div>
  </section>

  <section class="notice">
    <span class="notice-icon"><svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
    <span>
      <b>Pahami keputusan investasi dengan tenang.</b>
      <p>Setiap penempatan dana sebaiknya dilakukan dengan pertimbangan matang, tujuan yang jelas, dan disiplin dalam mengelola risiko pribadi.</p>
    </span>
  </section>

  <section class="panel">
    <div class="panel-pad">
      <div class="panel-head">
        <div class="panel-title">
          <span>Kontak Resmi</span>
          <b>Bantuan dan Komunitas</b>
        </div>
      </div>
      <div class="contact-grid">
        <a href="<?= htmlspecialchars($tg_link) ?>" target="_blank" class="contact-btn">
          <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 4L3 11l7 3 3 7 8-17z"/></svg>
          Grup Resmi
        </a>
        <a href="<?= htmlspecialchars($tg_admin) ?>" target="_blank" class="contact-btn secondary">
          <svg fill="none" stroke="currentColor" stroke-width="2.35" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 13a8 8 0 0116 0v3a3 3 0 01-3 3h-2"/><path stroke-linecap="round" d="M7 14v2m10-2v2"/></svg>
          Hubungi Admin
        </a>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="footer-logo"><img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= $site_name ?>" onerror="this.src='<?= base_url() ?>assets/logo.png'"></div>
    <b><?= $site_name ?></b>
    <p>&copy; <?= date('Y') ?> <?= $site_name ?>. All rights reserved.</p>
  </footer>
</main>
</body>
</html>
