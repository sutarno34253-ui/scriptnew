<?php

require __DIR__ . '/../app/config/mainconfig.php';
$page_type = 'login';
$page_name = 'Masuk';

$query_settings = $model->db_query($db, "*", "settings", "id = 1");
$config_web = $query_settings['rows'];

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

if (isset($_SESSION['admin_id']) && isset($_SESSION['admin_uniqueid'])) {
    $check_user = $model->db_query($db, "*", "admins", "id = '" . protect($_SESSION['admin_id']) . "' AND x_uniqueid = '" . protect($_SESSION['admin_uniqueid']) . "'");
    if ($check_user['count'] !== 1) {
        logout_admin();
        exit(header("Location: " . admin_url('login')));
    } else {
        exit(header("Location: " . admin_url('')));
    }
}
if ($_POST) {
    $data = array('username', 'password');
    if (!check_input($_POST, $data)) {
        $_SESSION['result'] = ['response' => 'error', 'title' => 'Ups!', 'msg' => 'Input tidak sesuai.'];
    } elseif (!$csrf_token) {
        $_SESSION['result'] = ['response' => 'error', 'title' => 'Ups!', 'msg' => 'Permintaan tidak diterima, mohon refresh halaman ini.'];
    } else {
        $input_post = array(
            'username' => protect(strtolower(trim($_POST['username']))),
            'password' => trim($_POST['password']),
        );
        if (check_empty($input_post)) {
            $_SESSION['result'] = ['response' => 'error', 'title' => 'Ups!', 'msg' => 'Mohon isi semua input.'];
        } else {
            $check_user = $model->db_query($db, "*", "admins", "BINARY username = '" . $input_post['username'] . "'");
            if ($check_user['count'] == 1) {
                if (password_verify($input_post['password'], $check_user['rows']['password'])) {
                    $uniqueid = time();
                    $_SESSION['admin_id'] = $check_user['rows']['id'];
                    $_SESSION['admin_uniqueid'] = $uniqueid;
                    $model->db_update($db, "admins", array('x_uniqueid' => $uniqueid), "id = '" . $check_user['rows']['id'] . "'");
                    $model->db_insert($db, "admin_login_logs", array('admin_id' => $check_user['rows']['id'], 'ip_address' => get_client_ip(), 'user_agent' => get_client_ip(get_browser: true), 'created_at' => date('Y-m-d H:i:s')));
                    $_SESSION['result'] = ['response' => 'success', 'title' => 'Yeay!', 'msg' => 'Selamat datang <b>' . $check_user['rows']['username'] . '</b>, semoga harimu menyenangkan!'];
                    exit(header("Location: " . admin_url('')));
                } else {
                    $_SESSION['result'] = ['response' => 'error', 'title' => 'Ups!', 'msg' => 'Password tidak sesuai.'];
                }
            } else {
                $_SESSION['result'] = ['response' => 'error', 'title' => 'Ups!', 'msg' => 'Username tidak terdaftar.'];
            }
        }
    }
    exit(header("Location: " . admin_url('login')));
}

csrf_token(true);
$config['csrf_token'] = $_SESSION['token'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="<?= htmlspecialchars($config['meta']['description'] ?? ''); ?>">
    <meta name="keywords" content="<?= htmlspecialchars($config['meta']['keyword'] ?? ''); ?>">
    <title><?= htmlspecialchars($config_web['title'] ?? base_title()); ?> - <?= htmlspecialchars($page_name); ?></title>
    <link rel="apple-touch-icon" href="<?= base_url('assets/images/'.$config_web['web_logo']); ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= base_url('assets/images/'.$config_web['web_logo']); ?>">
    <style>
        *{box-sizing:border-box}html,body{min-height:100%;margin:0}body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;background:#05060d;color:#fff;overflow-x:hidden}button,input{font:inherit}body:before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background:linear-gradient(90deg,rgba(56,189,248,.045) 1px,transparent 1px),linear-gradient(rgba(139,92,246,.035) 1px,transparent 1px),radial-gradient(circle at 88% 10%,rgba(37,99,235,.28),transparent 34%),radial-gradient(circle at 12% 88%,rgba(124,58,237,.2),transparent 36%),#05060d;background-size:42px 42px,42px 42px,100% 100%,100% 100%,100% 100%}.login-shell{position:relative;z-index:1;min-height:100vh;display:grid;grid-template-columns:minmax(0,1.15fr) minmax(390px,.85fr);gap:24px;padding:22px}.login-stage{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;min-height:calc(100vh - 44px);padding:28px;border-radius:34px;background:linear-gradient(135deg,#070914 0%,#101735 48%,#071f38 100%);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.08)}.login-stage:before{content:"";position:absolute;inset:-1px;background:linear-gradient(126deg,transparent 0 50%,rgba(56,189,248,.12) 50% 64%,transparent 64%),radial-gradient(circle at 86% 0%,rgba(99,102,241,.34),transparent 30%);pointer-events:none}.brand-row,.hero-copy,.stage-footer{position:relative;z-index:1}.brand-row{display:flex;align-items:center;justify-content:space-between;gap:14px}.brand-lockup{display:flex;align-items:center;gap:12px}.brand-logo{width:52px;height:52px;border-radius:20px;display:grid;place-items:center;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.13);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.brand-logo img{max-width:34px;max-height:34px;object-fit:contain;filter:drop-shadow(0 10px 18px rgba(0,0,0,.34))}.brand-lockup b{display:block;color:#fff;font-size:15px;font-weight:950}.brand-lockup span{display:block;margin-top:3px;color:#94a3b8;font-size:11px;font-weight:800;text-transform:uppercase}.status-pill{height:36px;display:inline-flex;align-items:center;gap:9px;padding:0 13px;border-radius:999px;color:#dbeafe;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.11);font-size:12px;font-weight:900}.status-dot{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 6px rgba(34,197,94,.13)}.hero-copy{max-width:790px;margin:auto 0}.kicker{display:inline-flex;align-items:center;gap:9px;height:34px;padding:0 13px;border-radius:999px;color:#a5f3fc;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.2);font-size:11px;font-weight:950;text-transform:uppercase}.hero-copy h1{margin:18px 0 0;color:#fff;font-size:clamp(42px,6vw,86px);line-height:.92;font-weight:950;letter-spacing:0}.hero-copy p{max-width:650px;margin:18px 0 0;color:#a8b3cf;font-size:15px;line-height:1.72;font-weight:700}.stage-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:28px;max-width:760px}.stage-metric{position:relative;overflow:hidden;min-height:118px;padding:15px;border-radius:24px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.11);box-shadow:0 22px 64px rgba(0,0,0,.22)}.stage-metric:before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#38bdf8,#2563eb,#8b5cf6)}.stage-metric span{display:block;margin-top:12px;color:#94a3b8;font-size:10px;font-weight:950;text-transform:uppercase}.stage-metric b{display:block;margin-top:8px;color:#fff;font-size:20px;font-weight:950}.stage-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#7f90b2;font-size:12px;font-weight:800}.form-panel{display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 44px)}.login-card{width:100%;max-width:460px;padding:20px;border-radius:34px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);box-shadow:0 34px 100px rgba(0,0,0,.43),inset 0 1px 0 rgba(255,255,255,.08);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px)}.card-inner{position:relative;z-index:2;padding:24px;border-radius:26px;background:linear-gradient(180deg,rgba(255,255,255,.08),rgba(255,255,255,.045));border:1px solid rgba(255,255,255,.1)}.mobile-logo{display:none;width:58px;height:58px;margin:0 auto 16px;border-radius:22px;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.13);place-items:center}.mobile-logo img{max-width:38px;max-height:38px}.login-title{margin:0;color:#fff;font-size:30px;line-height:1;font-weight:950;text-align:center}.login-sub{max-width:320px;margin:12px auto 24px;color:#94a3b8;text-align:center;font-size:13px;line-height:1.6;font-weight:750}.form-group{margin-bottom:14px}.field-label{display:block;margin:0 0 8px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.input-wrap{position:relative}.input-icon{position:absolute;left:14px;top:50%;width:20px;height:20px;transform:translateY(-50%);color:#38bdf8;pointer-events:none}.form-control{width:100%;height:54px;padding:0 16px 0 48px;border:1px solid rgba(255,255,255,.12);border-radius:18px;background:rgba(4,8,20,.68);color:#fff;outline:0;font-size:14px;font-weight:850;transition:.2s}.form-control::placeholder{color:#697a99}.form-control:focus{border-color:rgba(56,189,248,.72);box-shadow:0 0 0 4px rgba(56,189,248,.12),0 18px 38px rgba(37,99,235,.16)}.password-toggle{position:absolute;right:8px;top:8px;width:38px;height:38px;border:0;border-radius:14px;background:rgba(255,255,255,.08);color:#dbeafe;display:grid;place-items:center;cursor:pointer}.password-toggle svg{width:18px;height:18px}.login-actions{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:4px 0 18px;color:#7f90b2;font-size:12px;font-weight:850}.login-actions span{display:inline-flex;align-items:center;gap:8px}.login-actions i{width:8px;height:8px;border-radius:50%;background:#38bdf8;box-shadow:0 0 0 5px rgba(56,189,248,.12)}.btn-login{position:relative;z-index:5;overflow:hidden;width:100%;height:54px;border:0;border-radius:18px;color:#fff;background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#8b5cf6);box-shadow:0 18px 40px rgba(37,99,235,.34);font-size:15px;font-weight:950;cursor:pointer;transition:.2s;pointer-events:auto}.btn-login:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.28),transparent);transform:translateX(-120%);transition:.45s;pointer-events:none}.btn-login:hover{transform:translateY(-2px);box-shadow:0 24px 48px rgba(37,99,235,.44)}.btn-login:hover:before{transform:translateX(120%)}.security-strip{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}.security-item{padding:12px;border-radius:18px;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09)}.security-item span{display:block;color:#94a3b8;font-size:10px;font-weight:950;text-transform:uppercase}.security-item b{display:block;margin-top:5px;color:#fff;font-size:13px;font-weight:950}.login-footer{margin-top:18px;text-align:center;color:#7f90b2;font-size:12px;font-weight:800}.swal2-popup.login-popup{border-radius:28px!important;background:linear-gradient(145deg,#070914,#0b1022 55%,#071b33)!important;border:1px solid rgba(125,211,252,.18)!important;color:#fff!important;box-shadow:0 42px 120px rgba(0,0,0,.68)!important}.swal2-popup.login-popup .swal2-title{color:#fff!important;font-weight:950!important}.swal2-popup.login-popup .swal2-html-container{color:#a8b3cf!important;font-weight:750!important}.login-confirm{border:0!important;border-radius:15px!important;padding:12px 22px!important;background:linear-gradient(135deg,#38bdf8,#2563eb)!important;color:#fff!important;font-weight:950!important;box-shadow:0 14px 32px rgba(37,99,235,.35)!important}@media(max-width:1024px){.login-shell{grid-template-columns:1fr}.login-stage{min-height:auto}.form-panel{min-height:auto}.stage-footer{margin-top:42px}.mobile-logo{display:grid}}@media(max-width:640px){.login-shell{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:12px}.login-stage{display:none}.form-panel{width:100%;min-height:auto}.login-card{border-radius:26px;padding:12px}.card-inner{padding:18px;border-radius:22px}.security-strip{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <main class="login-shell">
        <section class="login-stage" aria-label="Admin access introduction">
            <div class="brand-row">
                <div class="brand-lockup">
                    <div class="brand-logo">
                        <img src="<?= base_url('assets/images/'.$config_web['web_logo']); ?>" alt="<?= htmlspecialchars($config_web['title'] ?? 'Logo'); ?>">
                    </div>
                    <div>
                        <b><?= htmlspecialchars($config_web['title'] ?? base_title()); ?></b>
                        <span>Admin Command Center</span>
                    </div>
                </div>
                <div class="status-pill"><i class="status-dot"></i> Secure gateway</div>
            </div>

            <div class="hero-copy">
                <span class="kicker">Restricted Area</span>
                <h1>Premium Admin Access</h1>
                <p>Masuk ke pusat kontrol untuk memantau konfigurasi, transaksi, user, withdraw, dan seluruh operasi internal.</p>
                <div class="stage-metrics">
                    <div class="stage-metric"><span>Session</span><b>Protected</b></div>
                    <div class="stage-metric"><span>Audit</span><b>Login Logs</b></div>
                    <div class="stage-metric"><span>Mode</span><b>Admin Only</b></div>
                </div>
            </div>

            <div class="stage-footer">
                <span>&copy; <?= date('Y'); ?> <?= htmlspecialchars($config_web['title'] ?? 'Admin System'); ?></span>
                <span><?= date('d M Y H:i'); ?> WIB</span>
            </div>
        </section>

        <section class="form-panel" aria-label="Login form">
            <div class="login-card">
                <div class="card-inner">
                    <div class="mobile-logo">
                        <img src="<?= base_url('assets/images/'.$config_web['web_logo']); ?>" alt="<?= htmlspecialchars($config_web['title'] ?? 'Logo'); ?>">
                    </div>
                    <h2 class="login-title">Masuk Admin</h2>
                    <p class="login-sub">Gunakan kredensial admin yang valid untuk membuka dashboard.</p>

                    <form method="POST" id="loginForm" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                        <div class="form-group">
                            <label class="field-label" for="username">Username</label>
                            <div class="input-wrap">
                                <svg class="input-icon" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/></svg>
                                <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="field-label" for="password">Password</label>
                            <div class="input-wrap">
                                <svg class="input-icon" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="3"/><path stroke-linecap="round" d="M8 10V7a4 4 0 018 0v3"/></svg>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                                <button type="button" class="password-toggle" id="passwordToggle" aria-label="Tampilkan password">
                                    <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="login-actions">
                            <span><i></i> Protected request</span>
                            <span>CSRF active</span>
                        </div>

                        <button type="submit" class="btn-login" id="loginButton">Masuk Dashboard</button>
                    </form>

                    <div class="security-strip">
                        <div class="security-item"><span>IP Log</span><b>Recorded</b></div>
                        <div class="security-item"><span>Browser</span><b>Verified</b></div>
                    </div>

                    <div class="login-footer">Admin access only</div>
                </div>
            </div>
        </section>
    </main>

    <script src="<?= admin_url('app-assets/vendors/js/vendors.min.js'); ?>"></script>
    <script src="<?= admin_url('app-assets/vendors/js/extensions/sweetalert2.all.js'); ?>"></script>
   <script>
(function () {
    var form = document.getElementById('loginForm');
    var button = document.getElementById('loginButton');
    var password = document.getElementById('password');
    var toggle = document.getElementById('passwordToggle');
    var defaultButtonText = 'Masuk Dashboard';

    function resetLoginButton() {
        if (!button) return;
        button.disabled = false;
        button.textContent = defaultButtonText;
        button.style.pointerEvents = 'auto';
    }

    if (toggle && password) {
        toggle.addEventListener('click', function () {
            password.type = password.type === 'password' ? 'text' : 'password';
        });
    }

    if (form && button) {
        form.addEventListener('submit', function () {
            button.disabled = true;
            button.textContent = 'Memproses...';

            setTimeout(resetLoginButton, 3000);
        });
    }

    window.addEventListener('pageshow', resetLoginButton);
    window.addEventListener('focus', resetLoginButton);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) resetLoginButton();
    });

    resetLoginButton();
})();
</script>
    <?php if (!empty($_SESSION['result']['msg'])) { ?>
        <script>
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '<?= ($_SESSION['result']['response']=='success')?'Yeay!':'Ups!'; ?>',
                    icon: '<?= ($_SESSION['result']['response']=='success')?'success':'error'; ?>',
                    html: '<?= $_SESSION['result']['msg']; ?>',
                    customClass: { popup: 'login-popup', confirmButton: 'login-confirm' },
                    buttonsStyling: false,
                    confirmButtonText: 'Mengerti'
                });
            }
        </script>
    <?php unset($_SESSION['result']); } ?>

   <script>
window.addEventListener('load', function () {
    document.querySelectorAll('.swal2-container').forEach(function(el) {
        el.remove();
    });

    document.body.classList.remove('swal2-shown', 'swal2-height-auto');
    document.documentElement.classList.remove('swal2-shown', 'swal2-height-auto');
});
</script>
</body>
</html>
