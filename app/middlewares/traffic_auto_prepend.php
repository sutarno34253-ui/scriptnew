<?php
/**
 * Traffic Auto-Prepend Logger
 * Di-inject via php_value auto_prepend_file di .htaccess
 * Berjalan PERTAMA sebelum kode PHP manapun di seluruh aplikasi
 */
if (defined('TRAFFIC_AUTOPREPEND_DONE')) return;
define('TRAFFIC_AUTOPREPEND_DONE', true);

if (PHP_SAPI === 'cli') return;

// ── Filter URI awal ───────────────────────────────────────────
$_tl_uri = $_SERVER['REQUEST_URI'] ?? '';

// Skip aset statis
if (preg_match('/\.(css|js|png|jpg|jpeg|gif|ico|svg|woff2?|ttf|eot|map|webp)(\?.*)?$/i', $_tl_uri)) return;
// Skip cron & auto-prepend
if (preg_match('#/(cron|api/telehook)/#', $_tl_uri)) return;
// Skip action AJAX qr_image
if (str_contains($_tl_uri, 'action=qr_image')) return;

// Mendaftarkan logger untuk berjalan pada akhir eksekusi request (shutdown)
// supaya ia punya akses langsung ke var global `$db` dari mainconfig/database.php
register_shutdown_function(function() use ($_tl_uri) {
    global $db;
    
    // Jika koneksi db ternyata gagal/tidak ada, diam-diam skip saja
    if (!isset($db) || !is_object($db) || !($db instanceof mysqli) || $db->connect_errno) {
        return;
    }

    // Skip admin panel if ADMIN_PATH is defined
    $admin_p = defined('ADMIN_PATH') ? ADMIN_PATH : '231198';
    if (preg_match('#/' . $admin_p . '/#', $_tl_uri)) return;

    try {
        $__uri       = $_tl_uri;
        $__method    = $_SERVER['REQUEST_METHOD']  ?? 'GET';
        $__ua        = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $__referer   = substr($_SERVER['HTTP_REFERER']    ?? '', 0, 500);
        $__qs        = substr($_SERVER['QUERY_STRING']    ?? '', 0, 500);
        $__sess_id   = (session_status() === PHP_SESSION_ACTIVE) ? session_id() : '';
        $__page_file = basename(parse_url($__uri, PHP_URL_PATH) ?? '');
        if (empty($__page_file)) $__page_file = 'index.php';
        $__post_keys = !empty($_POST) ? substr(implode(',', array_keys($_POST)), 0, 300) : null;

        // ── IP (support Cloudflare & proxy) ─────────────────────
        $__ip = '0.0.0.0';
        foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $__k) {
            if (!empty($_SERVER[$__k])) {
                $__c = trim(explode(',', $_SERVER[$__k])[0]);
                if (filter_var($__c, FILTER_VALIDATE_IP)) { $__ip = $__c; break; }
            }
        }

        // ── User dari session ────────────────────────────────────
        $__user_id    = null;
        $__user_phone = null;
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!empty($_SESSION['user_id']))        $__user_id    = (int)$_SESSION['user_id'];
            if (!empty($_SESSION['user']['phone']))  $__user_phone = $_SESSION['user']['phone'];
            if (!empty($_SESSION['user']['id']))     $__user_id    = (int)$_SESSION['user']['id'];
        }

        // ── Risk score & deteksi ─────────────────────────────────
        $__score  = 0;
        $__reason = [];
        $__hay    = strtolower($__uri . $__qs);

        foreach (['union select','drop table','exec(','sleep(','benchmark(','load_file','information_schema','outfile','xp_cmdshell'] as $__p) {
            if (str_contains($__hay, $__p)) { $__score += 30; $__reason[] = "SQLi:$__p"; break; }
        }
        if (preg_match('/\.\.(\/|\\\\)/', $__uri . $__qs))             { $__score += 40; $__reason[] = 'PathTraversal'; }
        if (preg_match('/<script|javascript:|onerror=|onload=/i', $__hay)){ $__score += 30; $__reason[] = 'XSS'; }
        if (preg_match('/(\beval\b|\bbase64_decode\b|\bsystem\b|\bexec\b|\bpassthru\b)/i', $__qs)) { $__score += 50; $__reason[] = 'ShellQS'; }
        if (preg_match('/\.(php|phtml|phar)\.(jpg|png|gif)/i', $__uri)){ $__score += 60; $__reason[] = 'DoubleExt'; }
        if (preg_match('/file_(put_contents|write)|fwrite/i', $__qs))  { $__score += 70; $__reason[] = 'FileWrite'; }
        foreach (['sqlmap','nikto','nmap','masscan','burpsuite','nuclei','dirbuster','gobuster','wfuzz','acunetix','nessus','openvas','havij','w3af','hydra'] as $__b) {
            if (str_contains(strtolower($__ua), $__b)) { $__score += 60; $__reason[] = "BotUA:$__b"; break; }
        }
        if (empty(trim($__ua))) { $__score += 15; $__reason[] = 'EmptyUA'; }

        $__is_s = (int)($__score >= 20);
        $__risk  = min($__score, 100);
        $__rsn   = implode(', ', $__reason);

        $__stmt = $db->prepare(
            "INSERT INTO traffic_logs
             (page_uri,page_file,method,ip,user_agent,referer,user_id,user_phone,
              session_id,query_string,post_keys,is_suspicious,suspicious_reason,risk_score)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        if ($__stmt) {
            $__stmt->bind_param('sssssssissssis',
                $__uri,$__page_file,$__method,$__ip,$__ua,$__referer,
                $__user_id,$__user_phone,$__sess_id,$__qs,$__post_keys,
                $__is_s,$__rsn,$__risk
            );
            $__stmt->execute();
            $__stmt->close();
        }
        
    } catch (Throwable $__e) {
        error_log('[TL-AutoPrepend] ' . $__e->getMessage());
    }
});
