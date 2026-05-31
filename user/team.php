<?php
require __DIR__ . '/../app/config/mainconfig.php';
require __DIR__ . '/../app/middlewares/check_session.php';
$page_type = 'Referral';
$page_name = 'Team Detail';
require __DIR__ . '/../app/views/layouts/header_user.php';

$settingsQ = mysqli_query($db, "SELECT * FROM settings WHERE id='1' LIMIT 1");
$settings  = ($settingsQ && $settingsQ !== false) ? mysqli_fetch_assoc($settingsQ) : [];

$level = max(1, min(3, (int)($_GET['level'] ?? 1)));

$uplink_level  = strtolower($login['uplink_level'] ?? 'biasa');
$commission_l1 = ($uplink_level === 'promotor')
    ? (float)($settings['commission_promotor'] ?? 50)
    : (float)($settings['commission_biasa']    ?? 10);
$commission_l2 = (float)($settings['commission_lvl_2'] ?? 3);
$commission_l3 = (float)($settings['commission_lvl_3'] ?? 2);

$lvl2_on = ($settings['referral_lvl2_status'] ?? 'off') === 'on';
$lvl3_on = ($settings['referral_lvl3_status'] ?? 'off') === 'on';

/* redirect if level not enabled */
if ($level === 2 && !$lvl2_on) { header("Location: " . base_url('user/agent')); exit; }
if ($level === 3 && !$lvl3_on) { header("Location: " . base_url('user/agent')); exit; }

$comm_map = [1 => $commission_l1, 2 => $commission_l2, 3 => $commission_l3];
$commission = $comm_map[$level];

/* Fetch members for this level */
$members = [];
$uid_safe   = mysqli_real_escape_string($db, (string)$login['id']);

if ($level === 1) {
    // Level 1: direct referrals
    $q = mysqli_query($db, "
        SELECT u.id, u.username, u.phone, u.uplink_level, u.status, u.created_at,
               COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u.id), 0) AS komisi_dari_dia
        FROM users u
        WHERE u.uplink = '$uid_safe'
        ORDER BY u.created_at DESC
    ");
} elseif ($level === 2) {
    // Level 2: referrals of referrals
    $q = mysqli_query($db, "
        SELECT u2.id, u2.username, u2.phone, u2.uplink_level, u2.status, u2.created_at,
               COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u2.id), 0) AS komisi_dari_dia
        FROM users u1
        INNER JOIN users u2 ON u2.uplink = u1.id
        WHERE u1.uplink = '$uid_safe'
        ORDER BY u2.created_at DESC
    ");
} else {
    // Level 3: 3 levels deep
    $q = mysqli_query($db, "
        SELECT u3.id, u3.username, u3.phone, u3.uplink_level, u3.status, u3.created_at,
               COALESCE((SELECT SUM(r.amount) FROM refferals r WHERE r.user_id='$uid_safe' AND r.from_id=u3.id), 0) AS komisi_dari_dia
        FROM users u1
        INNER JOIN users u2 ON u2.uplink = u1.id
        INNER JOIN users u3 ON u3.uplink = u2.id
        WHERE u1.uplink = '$uid_safe'
        ORDER BY u3.created_at DESC
    ");
}

if ($q && $q !== false) {
    while ($row = mysqli_fetch_assoc($q)) $members[] = $row;
}

/* Total stats for this level */
$total_users  = count($members);
$level_safe   = "Level $level";
$q_stat = mysqli_query($db, "SELECT COALESCE(SUM(amount),0) AS total_komisi FROM refferals WHERE user_id='$uid_safe' AND level='$level_safe'");
$stat   = ($q_stat && $q_stat !== false) ? mysqli_fetch_assoc($q_stat) : [];
$total_komisi = (float)($stat['total_komisi'] ?? 0);

$badge_colors = [
  1 => ['bg' => '#fef9c3', 'fill' => '#f59e0b', 'stroke' => '#d97706', 'label' => 'Gold'],
  2 => ['bg' => '#eef2f6', 'fill' => '#94a3b8', 'stroke' => '#64748b', 'label' => 'Silver'],
  3 => ['bg' => '#f0fdf4', 'fill' => '#22c55e', 'stroke' => '#16a34a', 'label' => 'Bronze'],
];
$bc = $badge_colors[$level];

$av_colors = [
  '#237fad','#38bdf8','#6366f1','#ec4899',
  '#14b8a6','#8b5cf6','#f59e0b','#10b981',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0">
<title>Detail Team LV<?= $level ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Poppins', sans-serif; background: #fdfdfd; color: #1a2332; -webkit-font-smoothing: antialiased; padding-bottom: 90px; }
    .app { max-width: 480px; margin: 0 auto; min-height: 100vh; background: #f6f6f6; position: relative; }

    /* ====== TOP BACKGROUND HEADER ====== */
    .top-bg {
        background: #a34e94; height: 160px;
        position: relative; padding: 25px 20px; color: #fff;
    }
    .th-nav {
        display: flex; align-items: center; gap: 12px; margin-bottom: 25px;
    }
    .th-back {
        width: 34px; height: 34px; background: rgba(255,255,255,0.2); border-radius: 8px;
        display: flex; align-items: center; justify-content: center; text-decoration: none;
    }
    .th-back svg { width: 20px; height: 20px; stroke: #fff; fill: none; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round; }
    .th-title { font-size: 17px; font-weight: 800; color: #fff; }

    /* Level Selector in Header */
    .lvl-pills { display: flex; gap: 8px; position: absolute; right: 20px; top: 30px; }
    .lvl-pill {
        padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 800;
        background: rgba(255,255,255,0.15); color: #fff; text-decoration: none; transition: 0.2s;
    }
    .lvl-pill.active { background: #fff; color: #a34e94; }

    /* ====== OVERLAPPING STATS CARD ====== */
    .stats-card {
        background: #fff; margin: -50px 20px 20px;
        padding: 20px 20px; border-radius: 16px; box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        display: flex; justify-content: space-between; align-items: center;
        position: relative; z-index: 10;
    }
    .sc-col { flex: 1; }
    .sc-col:last-child { text-align: right; }
    .sc-title { font-size: 11.5px; font-weight: 600; color: #888; margin-bottom: 3px; }
    .sc-val { font-size: 18px; font-weight: 800; color: #000; font-family: 'Times New Roman', serif; }

    /* ====== SEARCH BAR ====== */
    .search-row { margin: 0 20px 20px; }
    .search-wrap {
        display: flex; align-items: center; gap: 10px;
        background: #fff; border: 1.5px solid #ebebeb; border-radius: 12px; padding: 10px 15px;
        transition: 0.3s;
    }
    .search-wrap:focus-within { border-color: #a34e94; box-shadow: 0 0 0 3px rgba(163,78,148,0.1); }
    .search-wrap svg { width: 18px; height: 18px; stroke: #a34e94; fill: none; stroke-width: 2.5; stroke-linecap: round; flex-shrink: 0; }
    .search-wrap input { 
        flex: 1; min-width: 0; border: none; outline: none; background: transparent; 
        font-size: 12.5px; font-weight: 600; font-family: 'Poppins', sans-serif; color: #000; 
    }
    .search-wrap input::placeholder { color: #a1a1aa; font-weight: 500;}

    /* ====== MEMBER LIST ====== */
    .list-wrap { padding: 0 20px 30px; }
    .filter-count { font-size: 12px; font-weight: 800; color: #000; margin-bottom: 15px; }
    .filter-count span { color: #a34e94; }
    
    .m-card {
        background: #fff; border-radius: 14px; padding: 15px; display: flex; align-items: center; gap: 15px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.02); margin-bottom: 12px; border: 1px solid #f1f5f9;
    }
    .m-avatar {
        width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
        font-size: 15px; font-weight: 800; color: #a34e94; background: #fdf5fc; flex-shrink: 0;
    }
    .m-body { flex: 1; min-width: 0; }
    .m-name { font-size: 14px; font-weight: 800; color: #000; margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    
    .m-meta { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .m-date { font-size: 10.5px; color: #64748b; font-weight: 600; }
    
    .m-status {
        font-size: 9px; font-weight: 800; padding: 3px 8px; border-radius: 6px; text-transform: uppercase;
    }
    .m-status.active { background: #dcfce7; color: #16a34a; }
    .m-status.inactive { background: #f1f5f9; color: #94a3b8; }
    
    .m-komisi { text-align: right; flex-shrink: 0; }
    .m-komisi-val { font-size: 15px; font-weight: 800; color: #a34e94; line-height: 1.2; font-family: 'Times New Roman', serif;}
    .m-komisi-lbl { font-size: 10.5px; font-weight: 700; color: #94a3b8; }

    /* ====== EMPTY STATE ====== */
    .empty-state { text-align: center; padding: 40px 15px; background: #fff; border-radius: 16px; border: 1px dashed #cbd5e1; }
    .empty-icon { width: 60px; height: 60px; border-radius: 50%; background: #fdf5fc; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; }
    .empty-icon svg { width: 28px; height: 28px; stroke: #a34e94; fill: none; stroke-width: 2; }
    .empty-state h3 { font-size: 15px; font-weight: 800; color: #000; margin-bottom: 8px; }
    .empty-state p { font-size: 12px; font-weight: 500; color: #64748b; line-height: 1.6; }

    .no-result { display: none; text-align: center; padding: 40px 20px; font-size: 13px; font-weight: 600; color: #94a3b8; }

</style>
</head>
<body>
<div class="app">

  <!-- TOP HEADER -->
  <div class="top-bg">
    <div class="th-nav">
          <a href="<?= base_url('user/agent') ?>" class="th-back">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
          </a>
          <div class="th-title">Detail Team</div>
      </div>
      <!-- Level switch pills -->
      <div class="lvl-pills">
        <a href="?level=1" class="lvl-pill <?= $level===1?'active':'' ?>">LV1</a>
        <?php if ($lvl2_on): ?>
        <a href="?level=2" class="lvl-pill <?= $level===2?'active':'' ?>">LV2</a>
        <?php endif; ?>
        <?php if ($lvl3_on): ?>
        <a href="?level=3" class="lvl-pill <?= $level===3?'active':'' ?>">LV3</a>
        <?php endif; ?>
      </div>
    </div>

   <!-- OVERLAPPING STATS CARD -->
  <div class="stats-card">
      <div class="sc-col">
          <div class="sc-title">Total Anggota (LV<?= $level ?>)</div>
          <div class="sc-val"><?= $total_users ?></div>
      </div>
      <div class="sc-col">
          <div class="sc-title">Total Komisi</div>
          <div class="sc-val">Rp.<?= number_format($total_komisi,2,'.',',') ?></div>
      </div>
  </div>


  <!-- SEARCH ROW -->
  <div class="search-row">
    <div class="search-wrap">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" id="searchInput" placeholder="Cari nama atau nomor HP member...">
    </div>
  </div>

  <!-- MEMBER LIST TARGET -->
  <div class="list-wrap" id="mainWrapper">
    <div class="filter-count">
      Anggota Team (<span id="shownCount"><?= count($members) ?></span>)
    </div>
    
    <!-- MEMBER LIST -->
    <?php if (empty($members)): ?>
    <div class="empty-state">
      <div class="empty-icon">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      </div>
      <h3>Tim Masih Kosong</h3>
      <p>Ajak teman bergabung menggunakan kode referral kamu dan dapatkan rentetan passive income!</p>
      <a href="<?= base_url('user/agent') ?>" class="empty-btn">
        <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
        Undang Sekarang
      </a>
    </div>
    <?php else: ?>

    <div id="memberList">
      <?php foreach ($members as $mi => $m):
        $avColor = $av_colors[$mi % count($av_colors)];
        $rawPhone = preg_replace('/[^0-9]/', '', $m['phone'] ?? '');
        $ini = strtoupper(substr($rawPhone, -3, 2) ?: 'M' . ($mi+1));
        $displayName = $m['username'] ?: ($m['phone'] ? substr($m['phone'],0,6).'...' : 'Member #'.($mi+1));
        $isActive = ($m['status'] ?? '') === 'Active';
        $joinDate = $m['created_at'] ? date('d M Y', strtotime($m['created_at'])) : '-';
        $searchStr = strtolower(($m['username'] ?? '') . ' ' . ($m['phone'] ?? ''));
      ?>
      <div class="m-card" data-search="<?= htmlspecialchars($searchStr) ?>">
        <div class="m-avatar" style="background:<?= $avColor ?>;"><?= htmlspecialchars($ini) ?></div>
        <div class="m-body">
          <div class="m-name"><?= htmlspecialchars($displayName) ?></div>
          <div class="m-meta">
            <span class="m-date"><?= $joinDate ?></span>
            <span class="m-status <?= $isActive ? 'active' : 'inactive' ?>">
              <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </div>
        </div>
        <div class="m-komisi">
          <div class="m-komisi-val">+Rp<?= number_format($m['komisi_dari_dia'],0,',','.') ?></div>
          <div class="m-komisi-lbl">Komisi</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="no-result" id="noResult">Mmm.. member tidak ditemukan.</div>

    <?php endif; ?>
  </div>

</div><!-- .app -->

<div class="toast" id="toast"></div>

<script>
let sortAsc = false;

/* Search Script */
document.getElementById('searchInput')?.addEventListener('input', function() {
  const q = this.value.toLowerCase().trim();
  const cards = document.querySelectorAll('.m-card');
  let shown = 0;
  cards.forEach(c => {
    const match = !q || c.dataset.search.includes(q);
    c.style.display = match ? 'flex' : 'none';
    if(match) shown++;
  });
  
  const el = document.getElementById('shownCount');
  if(el) el.textContent = shown;
  
  const nr = document.getElementById('noResult');
  if(nr) nr.style.display = (q && shown === 0) ? 'block' : 'none';
});

/* Sort Script */
function toggleSort() {
  sortAsc = !sortAsc;
  const list = document.getElementById('memberList');
  if(!list) return;
  const cards = Array.from(list.querySelectorAll('.m-card'));
  cards.sort((a,b) => {
    const aK = parseFloat(a.querySelector('.m-komisi-val')?.textContent.replace(/[^0-9]/g,'') || 0);
    const bK = parseFloat(b.querySelector('.m-komisi-val')?.textContent.replace(/[^0-9]/g,'') || 0);
    return sortAsc ? aK - bK : bK - aK;
  });
  list.innerHTML = '';
  cards.forEach(c => list.appendChild(c));
  showToast(sortAsc ? 'Diurutkan: Komisi Terkecil' : 'Diurutkan: Komisi Terbesar');
}

/* Toast */
function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = '✓ ' + msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2000);
}
</script>

<?php require __DIR__ . '/../app/views/layouts/footer_user.php'; ?>
</body>
</html>